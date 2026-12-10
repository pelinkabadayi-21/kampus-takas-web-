<?php
/**
 * İLAN/İŞLEM İSTATİSTİKLERİ TESTİ (Hafta 12)
 *
 * Elle hazırlanmış küçük bir veri setinde her sayının doğru hesaplandığını kontrol eder.
 * Beklenen değerler aşağıdaki açıklamalarda elle hesaplanmıştır.
 * Veritabanı sunucusu gerekmez (bellek içi SQLite), saat sabittir: 10.12.2026 12:00 (perşembe).
 *
 * Kullanım: php backend/tests/istatistik_test.php
 */
if (PHP_SAPI !== 'cli') exit('Sadece komut satırından çalışır.');
require __DIR__ . '/../src/bootstrap.php';
date_default_timezone_set('Europe/Istanbul');

$fail = 0; $total = 0;
$check = function (string $name, bool $ok, $got = null) use (&$fail, &$total) {
    $total++; echo ($ok ? "  ✔ " : "  ✘ ") . $name . (!$ok && $got !== null ? '  → bulunan: ' . json_encode($got, JSON_UNESCAPED_UNICODE) : '') . PHP_EOL;
    if (!$ok) $fail++;
};
$err = function (callable $fn): ?ValidationException { try { $fn(); return null; } catch (ValidationException $e) { return $e; } };

// ---------------------------------------------------------------- Şema
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, full_name TEXT, email TEXT, role TEXT DEFAULT 'ogrenci', email_notifications INT DEFAULT 1)");
$pdo->exec("CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT, slug TEXT)");
$pdo->exec("CREATE TABLE listings (id INTEGER PRIMARY KEY, user_id INT, category_id INT, title TEXT, listing_type TEXT, price REAL,
    status TEXT, created_at TEXT)");
$pdo->exec("CREATE TABLE trade_offers (id INTEGER PRIMARY KEY, listing_id INT, offerer_id INT, status TEXT, created_at TEXT,
    responded_at TEXT, completed_at TEXT)");
$pdo->exec("CREATE TABLE reviews (id INTEGER PRIMARY KEY, reviewed_id INT, rating INT)");
$pdo->exec("CREATE TABLE notifications (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, type TEXT, content TEXT, link TEXT,
    is_read INT DEFAULT 0, created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE stat_reports (id INTEGER PRIMARY KEY AUTOINCREMENT, kind TEXT, period_start TEXT, period_end TEXT,
    summary TEXT, recipients INT, created_at TEXT, UNIQUE (kind, period_start))");

// ---------------------------------------------------------------- Veri
$pdo->exec("INSERT INTO users (id, full_name, email, role) VALUES (1,'Yönetici','y@x','yonetici'), (2,'Ayşe','a@x','ogrenci'),
    (3,'Mehmet','m@x','ogrenci'), (4,'Zeynep','z@x','ogrenci')");
$pdo->exec("INSERT INTO categories VALUES (1,'Ders Kitabı','ders-kitabi'), (2,'Elektronik','elektronik'), (3,'Giyim','giyim')");
// id, sahip, kategori, tür, fiyat, durum, açılış
$L = [
  [1, 2, 1, 'satis', 100,  'tamamlandi', '2026-12-01 10:00:00'],
  [2, 2, 1, 'satis', 200,  'tamamlandi', '2026-12-02 10:00:00'],
  [3, 3, 1, 'takas', null, 'tamamlandi', '2026-12-03 10:00:00'],
  [4, 3, 2, 'satis', 1800, 'tamamlandi', '2026-12-01 10:00:00'],
  [5, 4, 2, 'satis', 300,  'tamamlandi', '2026-12-04 10:00:00'],
  [6, 4, 2, 'satis', 50,   'tamamlandi', '2026-12-05 10:00:00'],
  [7, 2, 3, 'bagis', null, 'aktif',      '2026-12-06 10:00:00'],
  [8, 1, 1, 'satis', 999,  'tamamlandi', '2026-12-06 10:00:00'],   // YÖNETİCİ ilanı → sayılmaz (I2)
  [9, 2, 2, 'satis', 400,  'tamamlandi', '2026-11-21 10:00:00'],   // önceki dönem
  [10, 4, 3, 'satis', 80,  'rezerve',    '2026-12-08 10:00:00'],
  [11, 4, 2, 'satis', 120, 'aktif',      '2026-12-09 10:00:00'],   // teklifsiz → Elektronik ilgi oranı 3/4
];
$st = $pdo->prepare('INSERT INTO listings (id, user_id, category_id, title, listing_type, price, status, created_at) VALUES (?,?,?,?,?,?,?,?)');
foreach ($L as $l) $st->execute([$l[0], $l[1], $l[2], "İlan {$l[0]}", $l[3], $l[4], $l[5], $l[6]]);
// id, ilan, teklif veren, durum, teklif zamanı, yanıt, tamamlanma
$O = [
  [1, 1, 3, 'kabul', '2026-12-01 12:00:00', '2026-12-02 10:00:00', '2026-12-03 10:00:00'],   // 2,0 gün
  [2, 2, 4, 'kabul', '2026-12-02 12:00:00', '2026-12-03 10:00:00', '2026-12-06 10:00:00'],   // 4,0 gün
  [3, 3, 4, 'kabul', '2026-12-03 12:00:00', '2026-12-04 10:00:00', '2026-12-04 10:00:00'],   // 1,0 gün · tarih TAHMİNİ (= yanıt)
  [4, 4, 2, 'kabul', '2026-12-01 12:00:00', '2026-12-02 10:00:00', '2026-12-09 10:00:00'],   // 8,0 gün
  [5, 5, 2, 'kabul', '2026-12-04 12:00:00', '2026-12-04 20:00:00', '2026-12-05 10:00:00'],   // 1,0 gün
  [6, 6, 2, 'kabul', '2026-12-05 12:00:00', '2026-12-06 10:00:00', '2026-12-08 10:00:00'],   // 3,0 gün
  [7, 1, 4, 'red',   '2026-12-01 13:00:00', '2026-12-02 10:00:00', null],
  [8, 5, 3, 'iptal', '2026-12-04 13:00:00', '2026-12-04 14:00:00', null],
  [9, 8, 2, 'kabul', '2026-12-06 12:00:00', '2026-12-06 13:00:00', '2026-12-07 10:00:00'],   // yönetici ilanı → sayılmaz
  [10, 9, 3, 'kabul', '2026-11-21 12:00:00', '2026-11-21 13:00:00', '2026-11-22 10:00:00'],  // önceki dönem
  [11, 7, 3, 'beklemede', '2026-12-07 12:00:00', null, null],
  [12, 10, 2, 'kabul', '2026-12-08 12:00:00', '2026-12-08 13:00:00', null],                  // kabul ama tamamlanmadı
];
$st = $pdo->prepare('INSERT INTO trade_offers (id, listing_id, offerer_id, status, created_at, responded_at, completed_at) VALUES (?,?,?,?,?,?,?)');
foreach ($O as $o) $st->execute($o);

class TestStats extends StatsService { public int $clock; protected function now(): int { return $this->clock; } }
class FakeMailer implements Mailer
{
    public array $sent = [];
    public function name(): string { return 'sahte'; }
    public function send(string $to, string $name, string $subject, string $html, ?int $userId = null): void { $this->sent[] = compact('to', 'subject', 'html'); }
}
$mailer = new FakeMailer();
$svc = new TestStats(new StatsRepository($pdo), new NotificationRepository($pdo), $mailer);
$svc->clock = strtotime('2026-12-10 12:00:00');

// ================================================================ 1-10 Aralık
echo "Toplulaştırma: 01.12–10.12 (10 gün, günlük)\n";
$o = $svc->overview(['from' => '2026-12-01', 'to' => '2026-12-10']);
$k = $o['kpis'];
$check('Günlük gruplama (31 günden kısa)', $o['range']['bucket'] === 'gun' && $o['range']['days'] === 10);
$check('Yeni ilan = 9 (yönetici ilanı ve önceki dönem hariç)', $k['new_listings'] === 9, $k['new_listings']);
$check('Teklif = 10 (yönetici ilanına gelen ve önceki dönemdeki hariç)', $k['offers'] === 10, $k['offers']);
$check('Tamamlanan işlem = 6 (I1: kabul + tamamlanma tarihi; rezerve olan sayılmaz)', $k['completed'] === 6, $k['completed']);
$check('Teklif kabul oranı = 7 / (7 kabul + 1 red) = 0,875 (bekleyen ve iptal paydada yok)',
    $k['acceptance_rate']['value'] === 0.875 && $k['acceptance_rate']['den'] === 8, $k['acceptance_rate']);
$check('Tamamlama oranı = 6 / 7 kabul', abs($k['completion_rate']['value'] - 6 / 7) < 0.0001, $k['completion_rate']);
$check('Medyan süre = (2 + 3) / 2 = 2,5 gün  [1,1,2,3,4,8]', $k['median_days'] === 2.5, $k['median_days']);
$check('Medyan fiyat = 120 (ortalama 378,6 olurdu; 1800 ₺ medyanı bozmaz, I4)', $k['median_price'] === 120.0, $k['median_price']);
$check('Şu an aktif ilan = 2 (7 ve 11), rezerve = 1', $k['active_now'] === 2 && $k['reserved_now'] === 1, [$k['active_now'], $k['reserved_now']]);

echo "Seri ve boş günler (I3)\n";
$s = $o['series'];
$check('10 günün hepsi var (boş günler dahil)', count($s) === 10 && $s[0]['start'] === '2026-12-01' && $s[9]['start'] === '2026-12-10');
$check('10.12: hiçbir kayıt yok → 0 (boşluk değil)', $s[9]['new_listings'] === 0 && $s[9]['offers'] === 0 && $s[9]['completed'] === 0);
$check('01.12: 2 yeni ilan (1 ve 4), 3 teklif (1, 4, 7)', $s[0]['new_listings'] === 2 && $s[0]['offers'] === 3, $s[0]);
$check('Seri toplamları KPI ile aynı', array_sum(array_column($s, 'completed')) === 6 && array_sum(array_column($s, 'new_listings')) === 9);

echo "Kategoriler ve I8 (öğrenci bölümü)\n";
$cats = array_column($o['categories'], null, 'name');
$check('Ders Kitabı: 3 ilan, 3 teklif alan, ilgi 1,0, 3 işlem', $cats['Ders Kitabı']['new_listings'] === 3 && $cats['Ders Kitabı']['interest_rate']['value'] === 1.0
    && $cats['Ders Kitabı']['completed'] === 3, $cats['Ders Kitabı']);
$check('Elektronik: 4 ilan, ilgi 3/4 = 0,75, 3 işlem', $cats['Elektronik']['new_listings'] === 4 && $cats['Elektronik']['interest_rate']['value'] === 0.75
    && $cats['Elektronik']['completed'] === 3, $cats['Elektronik']);
$check('Giyim: 0 işlem, işlem payı 0', $cats['Giyim']['completed'] === 0 && $cats['Giyim']['share']['value'] === 0.0);
$check('Medyan süre: Ders Kitabı 2, Elektronik 3 gün', $cats['Ders Kitabı']['median_days'] === 2.0 && $cats['Elektronik']['median_days'] === 3.0);
$check('Pay: Ders Kitabı 3/6 = 0,5', $cats['Ders Kitabı']['share']['value'] === 0.5);
$check('Sıralama: Ders Kitabı, Elektronik, Giyim', array_column($o['categories'], 'name') === ['Ders Kitabı', 'Elektronik', 'Giyim'], array_column($o['categories'], 'name'));
$top = $o['top_category'];
$check('En çok takas edilen: Ders Kitabı (işlem eşit, ilgi oranı yüksek)', ($top['category']['name'] ?? '') === 'Ders Kitabı'
    && str_contains($top['reason'], 'eşit') && str_contains($top['reason'], 'ilgi oranı'), $top);
// Süre ile eşitlik bozma ve "en az 3 işlem" kuralı (doğrudan sıralı listeyle)
$c = fn($name, $done, $interest, $days) => ['id' => 1, 'name' => $name, 'completed' => $done, 'interest_rate' => StatsService::rate((int) round($interest * 10), 10),
    'median_days' => $days, 'share' => StatsService::rate($done, 10)];
$t = StatsService::topCategory([$c('Hızlı', 4, 0.5, 2.0), $c('Yavaş', 4, 0.5, 9.0)]);
$check('İşlem ve ilgi eşitse daha kısa sürede tamamlanan seçilir', $t['category']['name'] === 'Hızlı' && str_contains($t['reason'], 'kısa sürede'), $t);
$t = StatsService::topCategory([$c('Az', 2, 1.0, 1.0)]);
$check('En az 3 işlem yoksa "en çok" denmez', $t['category'] === null && str_contains($t['reason'], 'yeterli veri yok') && str_contains($t['reason'], 'Az, 2 işlem'), $t);
$check('Hiç işlem yoksa da "yeterli veri yok"', StatsService::topCategory([])['category'] === null);

echo "İlan türü ve teklif hunisi\n";
$types = array_column($o['types'], null, 'type');
$check('Türler: satış 7 ilan / 5 işlem, takas 1 / 1, bağış 1 / 0', $types['satis']['new_listings'] === 7 && $types['satis']['completed'] === 5
    && $types['takas']['completed'] === 1 && $types['bagis']['new_listings'] === 1 && $types['bagis']['completed'] === 0, $o['types']);
$f = $o['funnel'];
$check('Huni: 10 teklif → 7 kabul → 6 tamamlandı; 1 red, 1 iptal, 1 bekliyor', $f === ['offers' => 10, 'accepted' => 7, 'completed' => 6,
    'rejected' => 1, 'cancelled' => 1, 'pending' => 1], $f);

echo "Önceki dönem ve özet metni\n";
$check('Önceki dönem 21.11–30.11: 1 ilan, 1 işlem', $o['previous']['from'] === '2026-11-21' && $o['previous']['to'] === '2026-11-30'
    && $o['previous']['new_listings'] === 1 && $o['previous']['completed'] === 1 && $o['previous']['available'], $o['previous']);
$check('Özet: sayılar hesaplananlarla aynı', str_contains($o['summary_text'], '9 ilan açıldı, 10 teklif verildi ve 6 işlem tamamlandı (önceki döneme göre +5)')
    && str_contains($o['summary_text'], 'Ders Kitabı (3 işlem)') && str_contains($o['summary_text'], '%87,5') && str_contains($o['summary_text'], 'medyan 2,5 günde'), $o['summary_text']);

echo "Veri kalitesi (yanlış/eksik veri)\n";
$check('Tahmini tamamlanma tarihli 1 işlem bildirildi (teklif 3)', $o['quality']['estimated_completions'] === 1
    && str_contains(implode(' ', $o['quality']['notes']), 'tahmini'), $o['quality']);
$pdo->exec("INSERT INTO listings VALUES (20, 3, 1, 'Eksik', 'satis', 10, 'tamamlandi', '2026-12-02 10:00:00')");
$pdo->exec("INSERT INTO trade_offers VALUES (20, 20, 4, 'kabul', '2026-12-02 11:00:00', '2026-12-02 12:00:00', NULL)");
$o2 = $svc->overview(['from' => '2026-12-01', 'to' => '2026-12-10']);
$check('Tarihi eksik tamamlanmış işlem: sayılmadı ve uyarı yazıldı', $o2['kpis']['completed'] === 6
    && str_contains(implode(' ', $o2['quality']['notes']), '1 tamamlanmış işlemin tarihi yok'), $o2['quality']['notes']);
$pdo->exec('DELETE FROM trade_offers WHERE id = 20'); $pdo->exec('DELETE FROM listings WHERE id = 20');
$check('Yönetici kayıtlarının sayılmadığı yazıyor', str_contains(implode(' ', $o['quality']['notes']), 'Yönetici'));

echo "Kategori filtresi\n";
$oc = $svc->overview(['from' => '2026-12-01', 'to' => '2026-12-10', 'category' => '2']);
$check('Sadece Elektronik: 4 ilan, 3 işlem, medyan fiyat (50, 120, 300, 1800) → 210', $oc['kpis']['new_listings'] === 4 && $oc['kpis']['completed'] === 3
    && $oc['kpis']['median_price'] === 210.0, $oc['kpis']);

echo "Tarih aralığı kuralları (I3)\n";
$r = $svc->range(['range' => '7']);
$check('Son 7 gün = 04.12–10.12', $r['from'] === '2026-12-04' && $r['to'] === '2026-12-10' && $r['days'] === 7);
$check('Bilinmeyen hazır aralık → varsayılan 90 gün', $svc->range(['range' => '13'])['days'] === 90);
$check('Gelecek tarih bugüne çekilir', $svc->range(['from' => '2026-12-01', 'to' => '2027-01-01'])['to'] === '2026-12-10');
$check('Başlangıç bitişten sonra → 422', ($e = $err(fn() => $svc->range(['from' => '2026-12-09', 'to' => '2026-12-01']))) && $e->getCode() === 422);
$check('Bozuk tarih (31.02) → 422', $err(fn() => $svc->range(['from' => '2026-02-31'])) !== null);
$check('366 günden uzun → 422', $err(fn() => $svc->range(['from' => '2025-01-01', 'to' => '2026-12-10'])) !== null);
$o90 = $svc->overview(['range' => '90']);
$check('90 gün → haftalık gruplama, haftalar pazartesi başlar', $o90['range']['bucket'] === 'hafta' && date('N', strtotime($o90['series'][1]['start'])) === '1');
$check('Kısmi ilk/son hafta işaretli', $o90['series'][0]['partial'] === true && end($o90['series'])['partial'] === true);
$check('Haftalık toplam = günlük toplam (7 işlem: 6 + önceki dönemdeki 1)', array_sum(array_column($o90['series'], 'completed')) === 7, array_sum(array_column($o90['series'], 'completed')));

echo "Yardımcı hesaplar\n";
$check('Oran: payda 0 → değer yok (null), %0 değil (I5)', StatsService::rate(0, 0)['value'] === null);
$check('Oran: payda < 5 → az veri', StatsService::rate(2, 3)['low_data'] === true && StatsService::rate(5, 10)['low_data'] === false);
$check('Medyan: tek / çift / boş', StatsService::median([5, 1, 3]) === 3.0 && StatsService::median([4, 1, 3, 2]) === 2.5 && StatsService::median([]) === null);
$check('Sayı biçimi: 12,5 ve 3', StatsService::num(12.5) === '12,5' && StatsService::num(3.0) === '3');

echo "CSV dışa aktarma (I7)\n";
$csv = $svc->csv(['from' => '2026-12-01', 'to' => '2026-12-10'], 'kategori');
$lines = explode("\r\n", trim($csv['content']));
$check('Dosya adı veri seti ve tarih aralığını içeriyor', $csv['filename'] === 'kampus-takas-kategori-2026-12-01_2026-12-10.csv');
$check('UTF-8 BOM ile başlıyor (Excel Türkçe harfler)', str_starts_with($csv['content'], "\xEF\xBB\xBF"));
$check('Başlık satırı ";" ile ayrılmış', str_contains($lines[0], 'Kategori;Yeni ilan;Teklif alan ilan'));
$check('Ondalık virgülle: Elektronik ilgi oranı 75, medyan fiyat 210', $lines[2] === '2;Elektronik;4;3;75;3;50;3;210', $lines[2]);
$inj = StatsService::toCsv([['=HYPERLINK("http://x")', '-5', '@SUM(A1)', 'a;b', 'normal']]);
$check('Formül enjeksiyonu engellendi; negatif sayı bozulmadı; ";" içeren hücre tırnakta',
    str_contains($inj, "\"'=HYPERLINK(\"\"http://x\"\")\"") && str_contains($inj, ';-5;') && str_contains($inj, "'@SUM(A1)") && str_contains($inj, '"a;b"'), $inj);
$check('Bilinmeyen veri seti → 422', $err(fn() => $svc->csv([], 'sifreler')) !== null);
foreach (['seri', 'tur', 'ozet'] as $ds) $check("'$ds' veri seti üretiliyor", substr_count($svc->csv(['range' => '30'], $ds)['content'], "\r\n") >= 3);

echo "Kişisel istatistik (I6)\n";
$m = $svc->mine(['id' => 2]);
$check('Ayşe: 3 tamamlanmış + 1 aktif ilan', $m['listings'] === ['aktif' => 1, 'tamamlandi' => 3], $m['listings']);
$check('Ayşe: aldığı 5, verdiği 5 teklif', $m['offers_received'] === 5 && $m['offers_sent'] === 5, [$m['offers_received'], $m['offers_sent']]);
$check('Ayşe: 7 tamamlanmış işlem (ilan sahibi 3 + teklif veren 4)', $m['completed_trades'] === 7, $m['completed_trades']);
$check('Değerlendirme yoksa puan yok (null)', $m['rating_avg'] === null && $m['rating_count'] === 0);
$check('Son 12 haftalık kişisel seri, toplam 7', count($m['series']) >= 12 && array_sum(array_column($m['series'], 'completed')) === 7);

echo "Haftalık özet bildirimi (zamanlama)\n";
$w = $svc->weeklySummary();
$check('Geçen hafta = 30.11–06.12', $w['sent'] && $w['period_start'] === '2026-11-30' && $w['period_end'] === '2026-12-06', $w);
$n = $pdo->query("SELECT * FROM notifications")->fetchAll();
$check('Sadece yöneticiye 1 bildirim, istatistik sayfasına bağlantılı', count($n) === 1 && (int) $n[0]['user_id'] === 1
    && $n[0]['link'] === 'istatistikler.html?from=2026-11-30&to=2026-12-06', $n);
$check('Bildirimde o haftanın sayıları: 4 işlem (teklif 1, 2, 3, 5)', str_contains($n[0]['content'], '4 tamamlanan işlem'), $n[0]['content']);
$check('Yöneticiye e-posta gitti', count($mailer->sent) === 1 && $mailer->sent[0]['to'] === 'y@x' && str_contains($mailer->sent[0]['subject'], 'haftalık özet'));
$w2 = $svc->weeklySummary();
$check('Aynı hafta ikinci kez gönderilmez (zamanlayıcı her gün çalışsa bile)', $w2['sent'] === false && count($pdo->query('SELECT id FROM notifications')->fetchAll()) === 1);
$w3 = $svc->weeklySummary('2026-11-30', true);
$check('"Zorla" ile yeniden gönderilir, kayıt tek kalır', $w3['sent'] && (int) $pdo->query('SELECT COUNT(*) FROM stat_reports')->fetchColumn() === 1);
$check('Bitmemiş hafta gönderilemez (422)', $err(fn() => $svc->weeklySummary('2026-12-07')) !== null);
$pdo->exec('UPDATE users SET email_notifications = 0 WHERE id = 1');
$svc->weeklySummary('2026-11-23');
$check('E-posta bildirimini kapatan yöneticiye e-posta gitmez, site içi bildirim gider', count($mailer->sent) === 2
    && (int) $pdo->query('SELECT COUNT(*) FROM notifications')->fetchColumn() === 3, count($mailer->sent));
$check('Gönderilen özetler listeleniyor', count($svc->reports()) === 2 && $svc->reports()[0]['summary']['kpis']['completed'] === 4);

echo PHP_EOL . ($fail ? "$fail / $total test BAŞARISIZ" : "Tüm istatistik testleri başarılı ✔ ($total/$total)") . PHP_EOL;
exit($fail ? 1 : 0);
