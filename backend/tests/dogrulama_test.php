<?php
/**
 * ÖĞRENCİ DOĞRULAMA MODÜLÜ TESTİ (Hafta 11)
 *
 * Gerçek e-posta GİTMEZ: sahte bir Mailer (FakeMailer) gönderilen kodu yakalar.
 * Saat de sahtedir (TestClock): "15 dakika geçti", "1 yıl geçti" gibi durumlar beklemeden denenir.
 * Veritabanı sunucusu gerekmez: tablolar bellek içi SQLite'ta kurulur.
 *
 * Kullanım: php backend/tests/dogrulama_test.php
 */
if (PHP_SAPI !== 'cli') exit('Sadece komut satırından çalışır.');
require __DIR__ . '/../src/bootstrap.php';
date_default_timezone_set('Europe/Istanbul');

$fail = 0; $total = 0;
$check = function (string $name, bool $ok) use (&$fail, &$total) { $total++; echo ($ok ? "  ✔ " : "  ✘ ") . $name . PHP_EOL; if (!$ok) $fail++; };
/** Fonksiyon ValidationException fırlatırsa onu döndürür, fırlatmazsa null */
$err = function (callable $fn): ?ValidationException { try { $fn(); return null; } catch (ValidationException $e) { return $e; } };

// ---------------------------------------------------------------- Bellek içi veritabanı
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT, email TEXT UNIQUE, school_email TEXT UNIQUE,
    password_hash TEXT, student_no TEXT UNIQUE, department TEXT, is_verified INT DEFAULT 0, verified_at TEXT, verified_until TEXT,
    verify_method TEXT, role TEXT DEFAULT 'ogrenci', avatar_url TEXT, failed_login_count INT DEFAULT 0, locked_until TEXT,
    last_login_at TEXT, email_notifications INT DEFAULT 1, created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE student_verifications (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, school_email TEXT, code_hash TEXT,
    attempts INT DEFAULT 0, status TEXT DEFAULT 'bekliyor', expires_at TEXT, used_at TEXT, created_at TEXT)");
$pdo->exec("CREATE TABLE auth_tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, token_hash TEXT UNIQUE, expires_at TEXT,
    last_used_at TEXT, user_agent TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE messages (id INTEGER PRIMARY KEY AUTOINCREMENT, listing_id INT, sender_id INT, receiver_id INT, body TEXT,
    is_read INT DEFAULT 0, created_at TEXT)");

/** Gönderilen e-postaları yakalayan sahte e-posta servisi; istenirse hata fırlatır */
class FakeMailer implements Mailer
{
    public array $sent = [];
    public bool $fail = false;
    public function name(): string { return 'sahte'; }
    public function send(string $toEmail, string $toName, string $subject, string $html, ?int $userId = null): void
    {
        if ($this->fail) throw new ExternalApiException('Zaman aşımı (sahte)', 'brevo');
        $this->sent[] = compact('toEmail', 'subject', 'html');
    }
    /** Son e-postadaki 6 haneli kod */
    public function lastCode(): ?string
    {
        $last = end($this->sent);
        return $last && preg_match('/(\d{6})/', $last['subject'], $m) ? $m[1] : null;
    }
}

/** Saati elle ileri alınabilen servis (test için) */
class TestVerificationService extends StudentVerificationService
{
    public int $clock;
    protected function now(): int { return $this->clock; }
}

$users  = new UserRepository($pdo);
$repo   = new VerificationRepository($pdo);
$mailer = new FakeMailer();
$domains = ['bingol.edu.tr', 'ogrenci.example.com'];
$svc = new TestVerificationService($repo, $mailer, ['student_email_domains' => $domains, 'debug' => false]);
$svc->clock = strtotime('2026-12-03 10:00:00');
$tick = function (int $seconds) use ($svc) { $svc->clock += $seconds; };

$mk = function (string $name, string $email, string $role = 'ogrenci') use ($users) {
    $id = $users->create(['full_name' => $name, 'email' => $email, 'password' => 'Parola123', 'role' => $role]);
    return $users->findById($id);
};
$ayse   = $mk('Ayşe Yılmaz', 'ayse@gmail.com');
$mehmet = $mk('Mehmet Kaya', 'mehmet.kaya@bingol.edu.tr');
$zeynep = $mk('Zeynep Ak', 'zeynep@hotmail.com');

// ---------------------------------------------------------------- V7: kayıt otomatik doğrulamıyor
echo "V7 – Okul e-postasıyla kayıt otomatik doğrulama değil\n";
$auth = new AuthService($users, new AuthTokenRepository($pdo), ['student_email_domains' => $domains], $repo);
$yeni = $auth->register(['full_name' => 'Ali Veli', 'email' => 'ali.veli@bingol.edu.tr', 'password' => 'Parola123']);
$check('@bingol.edu.tr ile kayıt → is_verified = 0', (int) $yeni['is_verified'] === 0);
$check('Durum ekranı okul e-postasını hazır önerir', $svc->status($yeni)['suggested_email'] === 'ali.veli@bingol.edu.tr');

// ---------------------------------------------------------------- V1: sadece okul alan adı
echo "V1 – Sadece okul e-postası\n";
$e = $err(fn() => $svc->requestCode($ayse, 'ayse@gmail.com'));
$check('Gmail reddedildi (422, school_email alanında hata)', $e && $e->getCode() === 422 && isset($e->errors['school_email']));
$e = $err(fn() => $svc->requestCode($ayse, 'ayse@bingol.edu.tr.sahte.com'));
$check('"bingol.edu.tr.sahte.com" gibi taklit alan adı reddedildi', $e !== null);
$e = $err(fn() => $svc->requestCode($ayse, 'bozuk-adres'));
$check('Geçersiz e-posta biçimi reddedildi', $e !== null);
$check('Alt alan adı kabul edilir (ogr.bingol.edu.tr)', $svc->isSchoolEmail('x@ogr.bingol.edu.tr'));
$check('Büyük harf fark etmez (AYSE@BINGOL.EDU.TR)', $svc->isSchoolEmail('AYSE@BINGOL.EDU.TR'));
$check('Hiç e-posta gönderilmedi', count($mailer->sent) === 0);

// ---------------------------------------------------------------- V2: kod gönderme
echo "V2 – Kod üretme ve saklama\n";
$r = $svc->requestCode($ayse, 'Ayse.Yilmaz@Bingol.edu.tr ');
$code1 = $mailer->lastCode();
$check('Kod okul e-postasına gönderildi', count($mailer->sent) === 1 && $mailer->sent[0]['toEmail'] === 'ayse.yilmaz@bingol.edu.tr');
$check('Kod 6 haneli', (bool) preg_match('/^\d{6}$/', (string) $code1));
$check('Cevapta adres maskeli (ay***@bingol.edu.tr), kod yok', $r['sent_to'] === 'ay***@bingol.edu.tr' && !isset($r['dev_code']));
$row = $pdo->query('SELECT * FROM student_verifications ORDER BY id DESC LIMIT 1')->fetch();
$check('Veritabanında kodun kendisi YOK, 64 karakterlik özet var', !str_contains(json_encode($row), $code1) && strlen($row['code_hash']) === 64);
$check('Kod 15 dakika geçerli', strtotime($row['expires_at']) - $svc->clock === 900);
$check('E-posta HTML\'inde kod ve "15 dakika" yazıyor', str_contains($mailer->sent[0]['html'], $code1) && str_contains($mailer->sent[0]['html'], '15 dakika'));
$st = $svc->status($ayse);
$check('Durum: bekleyen kod var, 5 deneme hakkı', $st['pending'] && $st['pending']['attempts_left'] === 5 && !$st['is_verified']);

// ---------------------------------------------------------------- V4: bekleme süresi
echo "V4 – Tekrar gönderme sınırları\n";
$e = $err(fn() => $svc->requestCode($ayse, 'ayse.yilmaz@bingol.edu.tr'));
$check('60 sn dolmadan yeni kod istenemez (429)', $e && $e->getCode() === 429);
$check('Durumda kalan bekleme süresi 60 sn', $svc->status($ayse)['resend_in'] === 60);
$tick(61);
$svc->requestCode($ayse, 'ayse.yilmaz@bingol.edu.tr');
$code2 = $mailer->lastCode();
$check('61 sn sonra yeni kod gönderildi', count($mailer->sent) === 2);
$check('Yeni kod gelince eski kod iptal edildi', (int) $pdo->query("SELECT COUNT(*) FROM student_verifications WHERE user_id = {$ayse['id']} AND status = 'bekliyor'")->fetchColumn() === 1);
if ($code1 !== $code2) {
    $e = $err(fn() => $svc->confirm($ayse, $code1));
    $check('Eski kod artık geçmiyor', $e !== null);
    $pdo->exec("UPDATE student_verifications SET attempts = 0 WHERE user_id = {$ayse['id']} AND status = 'bekliyor'");
} else {
    $check('Eski kod artık geçmiyor (kodlar tesadüfen aynı, atlandı)', true);
}

// ---------------------------------------------------------------- V3: yanlış deneme
echo "V3 – Yanlış deneme sınırı\n";
$wrong = $code2 === '000000' ? '111111' : '000000';
$e = $err(fn() => $svc->confirm($ayse, $wrong));
$check('Yanlış kod → "kalan deneme hakkı: 4"', $e && str_contains($e->getMessage(), '4'));
$e = $err(fn() => $svc->confirm($ayse, '12ab'));
$check('Rakam olmayan / kısa kod biçim hatası (deneme hakkı yemez)', $e && isset($e->errors['code'])
    && (int) $pdo->query("SELECT attempts FROM student_verifications WHERE user_id = {$ayse['id']} AND status = 'bekliyor'")->fetchColumn() === 1);
for ($i = 0; $i < 3; $i++) $err(fn() => $svc->confirm($ayse, $wrong));
$e = $err(fn() => $svc->confirm($ayse, $wrong));
$check('5. yanlışta kod iptal (429)', $e && $e->getCode() === 429);
$e = $err(fn() => $svc->confirm($ayse, $code2));
$check('İptal edilen kod doğru yazılsa bile geçmez', $e && $e->getCode() === 410);
$check('Hesap hâlâ doğrulanmamış', (int) $users->findById($ayse['id'])['is_verified'] === 0);

// ---------------------------------------------------------------- V2: süre dolması
echo "V2 – Kodun süresi\n";
$tick(61);
$svc->requestCode($ayse, 'ayse.yilmaz@bingol.edu.tr');
$code3 = $mailer->lastCode();
$tick(15 * 60 + 1);
$e = $err(fn() => $svc->confirm($ayse, $code3));
$check('15 dakika sonra doğru kod geçmez (410)', $e && $e->getCode() === 410);

// ---------------------------------------------------------------- Başarılı doğrulama
echo "Başarılı doğrulama\n";
$svc->requestCode($ayse, 'ayse.yilmaz@bingol.edu.tr');
$code4 = $mailer->lastCode();
$events = [];
Events::on('student.verified', function (array $e) use (&$events) { $events[] = $e; });
$st = $svc->confirm($ayse, " $code4 ");
$u = $users->findById($ayse['id']);
$check('Doğru kod (boşluklu yazılsa da) → hesap doğrulandı', (int) $u['is_verified'] === 1 && $st['is_verified']);
$check('Okul e-postası, yöntem (eposta) ve tarih kaydedildi', $u['school_email'] === 'ayse.yilmaz@bingol.edu.tr' && $u['verify_method'] === 'eposta' && $u['verified_at']);
$check('Kod "dogrulandi" oldu, tekrar kullanılamaz', $err(fn() => $svc->confirm($ayse, $code4)) !== null);
$check('student.verified olayı yayınlandı (bildirim için)', count($events) === 1 && $events[0]['user_id'] === (int) $ayse['id']);
$e = $err(fn() => $svc->requestCode($ayse, 'ayse.yilmaz@bingol.edu.tr'));
$check('Doğrulanmış hesap yeni kod isteyemez (409)', $e && $e->getCode() === 409);

// ---------------------------------------------------------------- V5: bir okul e-postası bir hesap
echo "V5 – Bir okul e-postası tek hesap\n";
$e = $err(fn() => $svc->requestCode($zeynep, 'ayse.yilmaz@bingol.edu.tr'));
$check('Ayşe\'nin doğruladığı adresle Zeynep doğrulayamaz (409)', $e && $e->getCode() === 409);
$e = $err(fn() => $svc->requestCode($zeynep, 'mehmet.kaya@bingol.edu.tr'));
$check('Başka bir hesabın KAYIT e-postası da kullanılamaz', $e && $e->getCode() === 409);
$check('Mehmet kendi kayıt e-postasıyla kod isteyebilir', $err(fn() => $svc->requestCode($mehmet, 'mehmet.kaya@bingol.edu.tr')) === null);
// Yarış durumu: Zeynep kodu beklerken aynı adres başka hesapta doğrulanırsa
$tick(61);
$svc->requestCode($zeynep, 'zeynep.ak@bingol.edu.tr');
$zcode = $mailer->lastCode();
$pdo->exec("UPDATE users SET school_email = 'zeynep.ak@bingol.edu.tr' WHERE id = {$mehmet['id']}");
$e = $err(fn() => $svc->confirm($zeynep, $zcode));
$check('Kod beklerken adres başka hesapta doğrulandıysa doğru kod bile geçmez', $e && $e->getCode() === 409);
$pdo->exec("UPDATE users SET school_email = NULL WHERE id = {$mehmet['id']}");
$check('Veritabanında school_email UNIQUE (ikinci kayıt reddedilir)', (function () use ($pdo, $zeynep) {
    try { $pdo->exec("UPDATE users SET school_email = 'ayse.yilmaz@bingol.edu.tr' WHERE id = {$zeynep['id']}"); return false; }
    catch (PDOException $e) { return true; }
})());

// ---------------------------------------------------------------- V4: günlük ve adres başına sınır
echo "V4 – Günlük ve saatlik sınırlar\n";
$hasan = $mk('Hasan Er', 'hasan@gmail.com');
$sentBefore = count($mailer->sent);
for ($i = 0; $i < 5; $i++) { $tick(61); $svc->requestCode($hasan, "hasan$i@bingol.edu.tr"); }
$tick(61);
$e = $err(fn() => $svc->requestCode($hasan, 'hasan9@bingol.edu.tr'));
$check('Bir hesap 24 saatte en fazla 5 kod alır (6. kod 429)', $e && $e->getCode() === 429 && count($mailer->sent) === $sentBefore + 5);
$tick(86400);
$check('24 saat sonra tekrar kod alabilir', $err(fn() => $svc->requestCode($hasan, 'hasan9@bingol.edu.tr')) === null);
// Bir adrese saatte 5 kod: altı farklı hesap aynı (henüz kimsenin olmayan) adrese kod istesin
$k = []; for ($i = 1; $i <= 6; $i++) $k[] = $mk("K$i", "k$i@x.example.com");
foreach (array_slice($k, 0, 5) as $kk) $svc->requestCode($kk, 'ortak@bingol.edu.tr');
$e = $err(fn() => $svc->requestCode($k[5], 'ortak@bingol.edu.tr'));
$check('Bir okul adresine saatte en fazla 5 kod gider (başkasının posta kutusunu doldurma engeli)', $e && $e->getCode() === 429);

// ---------------------------------------------------------------- E-posta hatası
echo "E-posta servisi hatası\n";
$fatma = $mk('Fatma Su', 'fatma@gmail.com');
$mailer->fail = true;
$e = $err(fn() => $svc->requestCode($fatma, 'fatma.su@bingol.edu.tr'));
$check('E-posta gönderilemezse anlaşılır hata (502)', $e && $e->getCode() === 502);
$check('Gönderilemeyen kod iptal edildi (kullanılamaz)', $repo->latestPending((int) $fatma['id']) === null);
$mailer->fail = false;

// ---------------------------------------------------------------- E-posta servisi yokken
echo "E-posta servisi yokken\n";
$dev  = new StudentVerificationService($repo, null, ['student_email_domains' => $domains, 'debug' => true]);
$live = new StudentVerificationService($repo, null, ['student_email_domains' => $domains, 'debug' => false]);
$cem = $mk('Cem Kar', 'cem@gmail.com');
$e = $err(fn() => $live->requestCode($cem, 'cem.kar@bingol.edu.tr'));
$check('Canlıda (debug kapalı) e-posta yoksa kod üretilmez (503)', $e && $e->getCode() === 503);
$r = $dev->requestCode($cem, 'cem.kar@bingol.edu.tr');
$check('Geliştirme modunda kod ekranda gösterilir (dev_code)', isset($r['dev_code']) && preg_match('/^\d{6}$/', $r['dev_code']));
$check('dev_code ile doğrulama çalışır', $dev->confirm($cem, $r['dev_code'])['is_verified'] === true);

// ---------------------------------------------------------------- V8: süre (öğrenci bölümü)
echo "V8 – ÖĞRENCİ BÖLÜMÜ: doğrulama 365 gün geçerli\n";
$u = $users->findById($ayse['id']);
$check('Geçerlilik sonu tam 365 gün sonra', strtotime($u['verified_until']) - strtotime($u['verified_at']) === 365 * 86400);
$st = $svc->status($ayse);
$check('Başta "yakında bitiyor" uyarısı yok', $st['renew_soon'] === false && $st['days_left'] > 300);
$svc->clock = strtotime($u['verified_until']) - 20 * 86400;
$st = $svc->status($ayse);
$check('Bitmesine 20 gün kala uyarı var (renew_soon)', $st['renew_soon'] === true && $st['days_left'] === 20);
$check('Son 30 günde yenileme kodu istenebilir', $err(fn() => $svc->requestCode($ayse, 'ayse.yilmaz@bingol.edu.tr')) === null);
$svc->confirm($ayse, $mailer->lastCode());
$u2 = $users->findById($ayse['id']);
$check('Yenileyince süre bugünden itibaren 365 gün uzadı', strtotime($u2['verified_until']) === $svc->clock + 365 * 86400);

// Oturumdaki kullanıcıya süre kontrolü: her istekte AuthService::userFromToken içinde uygulanır
[$token] = $auth->login('mehmet.kaya@bingol.edu.tr', 'Parola123');
$pdo->exec("UPDATE users SET is_verified = 1, verified_until = '2020-01-01 00:00:00' WHERE id = {$mehmet['id']}");
$me = $auth->userFromToken($token);
$check('Süresi dolmuş doğrulama: oturum açıkken bile is_verified = 0 olur', (int) $me['is_verified'] === 0);
$check('... ve veritabanında da kaldırılır', (int) $users->findById($mehmet['id'])['is_verified'] === 0);
$pdo->exec("UPDATE users SET is_verified = 1, verified_until = NULL WHERE id = {$mehmet['id']}");
$check('Süresiz (eski/yönetici) kayıt etkilenmez', (int) $auth->userFromToken($token)['is_verified'] === 1);

// Yönetici elle doğrulama
$svc->setByAdmin((int) $zeynep['id'], true);
$z = $users->findById($zeynep['id']);
$check('Yönetici doğrulaması: yöntem "yonetici", 1 yıl geçerli', (int) $z['is_verified'] === 1 && $z['verify_method'] === 'yonetici' && $z['verified_until']);
$svc->setByAdmin((int) $zeynep['id'], false);
$check('Yönetici doğrulamayı kaldırabilir', (int) $users->findById($zeynep['id'])['is_verified'] === 0);

// ---------------------------------------------------------------- V6: erişim kısıtı
echo "V6 – Erişim kısıtı\n";
$as = function (?array $u) { $p = new ReflectionProperty(Auth::class, 'resolved'); $p->setValue(null, false); Auth::setResolver(fn() => $u); };
$as(null);
$e = $err(fn() => Auth::requireVerified('İlan vermek'));
$check('Giriş yoksa 401', $e && $e->getCode() === 401);
$as(['id' => 9, 'role' => 'ogrenci', 'is_verified' => 0]);
$e = $err(fn() => Auth::requireVerified('İlan vermek'));
$check('Doğrulanmamış öğrenci: 403 + "dogrulama" alanı', $e && $e->getCode() === 403 && ($e->errors['dogrulama'] ?? '') === 'gerekli'
    && str_contains($e->getMessage(), 'İlan vermek'));
$as(['id' => 9, 'role' => 'ogrenci', 'is_verified' => 1]);
$check('Doğrulanmış öğrenci geçer', $err(fn() => Auth::requireVerified()) === null);
$as(['id' => 1, 'role' => 'yonetici', 'is_verified' => 0]);
$check('Yönetici muaf', $err(fn() => Auth::requireVerified()) === null);
// Uçlarda kullanıldığı yerler
$src = fn($f) => file_get_contents(__DIR__ . '/../src/Controllers/' . $f);
$check('İlan verme ucu requireVerified kullanıyor', str_contains($src('ListingController.php'), "Auth::requireVerified('İlan vermek')"));
$check('Teklif ucu requireVerified kullanıyor', str_contains($src('OfferController.php'), "Auth::requireVerified('Teklif vermek')"));
$check('Yapay zekâ önerisi ucu requireVerified kullanıyor', str_contains($src('AiController.php'), 'Auth::requireVerified('));

// Mesaj: yeni konuşma başlatamaz ama kendisine yazılana cevap verebilir
class StubListings extends ListingRepository
{
    public function __construct(PDO $db, private array $l) { parent::__construct($db); }
    public function findById(int $id): ?array { return $this->l; }
}
$msgs = new MessageService(new MessageRepository($pdo), new StubListings($pdo, ['id' => 7, 'user_id' => 100, 'status' => 'aktif', 'title' => 'Kitap']));
$unv = ['id' => 200, 'role' => 'ogrenci', 'is_verified' => 0, 'full_name' => 'Doğrulanmamış'];
$ver = ['id' => 201, 'role' => 'ogrenci', 'is_verified' => 1, 'full_name' => 'Doğrulanmış'];
$e = $err(fn() => $msgs->send(7, $unv, null, 'Merhaba, kitap duruyor mu?'));
$check('Doğrulanmamış kullanıcı yeni konuşma başlatamaz (403)', $e && $e->getCode() === 403);
$check('Doğrulanmış kullanıcı mesaj gönderebilir', $err(fn() => $msgs->send(7, $ver, null, 'Merhaba')) === null);
$pdo->exec("INSERT INTO messages (listing_id, sender_id, receiver_id, body, created_at) VALUES (7, 100, 200, 'Selam', '2026-12-03 09:00:00')");
$check('Kendisine yazılmış konuşmaya cevap verebilir', $err(fn() => $msgs->send(7, $unv, null, 'Cevap')) === null);
$owner = ['id' => 100, 'role' => 'ogrenci', 'is_verified' => 0];
$check('Doğrulanmamış ilan sahibi kendi ilanındaki konuşmaya cevap verebilir', $err(fn() => $msgs->send(7, $owner, 201, 'Duruyor')) === null);

echo PHP_EOL . ($fail ? "$fail / $total test BAŞARISIZ" : "Tüm öğrenci doğrulama testleri başarılı ✔ ($total/$total)") . PHP_EOL;
exit($fail ? 1 : 0);
