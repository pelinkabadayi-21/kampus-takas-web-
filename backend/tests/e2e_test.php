<?php
/**
 * UÇTAN UCA (E2E) TEST – Hafta 13
 *
 * Çalışan siteye gerçek HTTP istekleri atar; tarayıcının yaptığını tarayıcısız yapar.
 * Kayıt → giriş → doğrulama kısıtı (V6) → yönetici doğrulaması → ilan → teklif → mesaj → kabul →
 * tamamlama → değerlendirme → istatistik → CSV → çıkış akışının baştan sona çalıştığını gösterir.
 *
 * Kullanım (XAMPP'te Apache ve MySQL açıkken):
 *   php backend/tests/e2e_test.php
 *   php backend/tests/e2e_test.php http://localhost/kampus-takas-web-/backend/public/api
 *
 * Örnek veriyle kurulmuş veritabanı gerekir (migrate.php --seed): yönetici ve deniz.soylu1 hesapları kullanılır.
 * Sonunda oluşturduğu test kullanıcısını veritabanından siler.
 */
if (PHP_SAPI !== 'cli') exit('Sadece komut satırından çalışır.');
require __DIR__ . '/../src/bootstrap.php';

$base = rtrim($argv[1] ?? getenv('KT_API') ?: 'http://localhost/kampus-takas-web-/backend/public/api', '/');
$fail = 0; $total = 0;
$check = function (string $name, bool $ok, $got = null) use (&$fail, &$total) {
    $total++; echo ($ok ? "  ✔ " : "  ✘ ") . $name . (!$ok && $got !== null ? '  → bulunan: ' . mb_substr(json_encode($got, JSON_UNESCAPED_UNICODE), 0, 300) : '') . PHP_EOL;
    if (!$ok) $fail++;
};

/** Her kullanıcı kendi çerez dosyasıyla (tarayıcı gibi) istek atar */
function http(string $method, string $url, ?array $body = null, ?string $jar = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
    if ($jar) { curl_setopt($ch, CURLOPT_COOKIEJAR, $jar); curl_setopt($ch, CURLOPT_COOKIEFILE, $jar); }
    $raw = curl_exec($ch);
    if ($raw === false) { $e = curl_error($ch); curl_close($ch); return ['status' => 0, 'error' => $e, 'json' => null, 'headers' => '', 'body' => '']; }
    $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE); $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
    $text = substr($raw, $hs);
    return ['status' => $status, 'headers' => substr($raw, 0, $hs), 'body' => $text, 'json' => json_decode($text, true)];
}

echo "Adres: $base\n";
$health = http('GET', "$base/health");
if ($health['status'] !== 200) {
    echo "  ⚠ Site çalışmıyor ({$health['status']} {$health['error']}). XAMPP'te Apache ve MySQL'i açıp tekrar deneyin.\n";
    echo "\nUçtan uca test ATLANDI\n";
    exit(2);   // 2 = atlandı (test çalıştırıcı bunu ayrı gösterir)
}

$tmp = sys_get_temp_dir();
$jarU = tempnam($tmp, 'e2eU'); $jarD = tempnam($tmp, 'e2eD'); $jarA = tempnam($tmp, 'e2eA');
$stamp = date('His') . random_int(10, 99);
$email = "e2e_$stamp@test.example.com";
$uid = null;

try {
    echo "1. SİTE AYAKTA\n";
    $check('GET /health → 200, veritabanı bağlı', ($health['json']['database']['ok'] ?? false) === true, $health['json']);

    echo "2. KAYIT VE GİRİŞ\n";
    $r = http('POST', "$base/auth/register", ['full_name' => 'E2E Test Öğrencisi', 'email' => $email, 'password' => 'E2eTest123', 'password_confirm' => 'E2eTest123']);
    $check('Kayıt → 201', $r['status'] === 201, $r['json']);
    $uid = (int) ($r['json']['user']['id'] ?? $r['json']['data']['id'] ?? 0);
    $r = http('POST', "$base/auth/register", ['full_name' => 'E2E Tekrar', 'email' => $email, 'password' => 'E2eTest123']);
    $check('Aynı e-postayla ikinci kayıt → 422', $r['status'] === 422);
    $r = http('POST', "$base/auth/login", ['email' => strtoupper($email), 'password' => 'yanlis1234'], $jarU);
    $check('Yanlış parola → 401', $r['status'] === 401);
    $r = http('POST', "$base/auth/login", ['email' => "  " . strtoupper($email) . " ", 'password' => 'E2eTest123'], $jarU);
    $check('Doğru parola (e-posta büyük harf ve boşluklu yazılsa da) → 200', $r['status'] === 200, $r['json']);
    $check('Oturum HttpOnly çerezle açıldı', (bool) preg_match('/Set-Cookie:[^\r\n]*HttpOnly/i', $r['headers']));
    $me = http('GET', "$base/auth/me", null, $jarU);
    $uid = $uid ?: (int) ($me['json']['user']['id'] ?? 0);
    $check('GET /auth/me → giriş yapan kullanıcı', ($me['json']['user']['email'] ?? '') === $email, $me['json']);

    echo "3. ERİŞİM KISITI (V6) VE YÖNETİCİ DOĞRULAMASI\n";
    $listing = ['title' => '[E2E] Test kitabı', 'category_id' => 1, 'listing_type' => 'satis', 'price' => 100, 'item_condition' => 'iyi', 'meeting_point' => 'Merkez Kütüphane önü'];
    $r = http('POST', "$base/listings", $listing, $jarU);
    $check('Doğrulanmamış hesap ilan veremez → 403 + "dogrulama"', $r['status'] === 403 && ($r['json']['errors']['dogrulama'] ?? '') === 'gerekli', $r['json']);
    $r = http('POST', "$base/auth/login", ['email' => 'yonetici@ogrenci.example.com', 'password' => 'Yonetici1234!'], $jarA);
    $check('Yönetici girişi', $r['status'] === 200, $r['json']);
    $r = http('PUT', "$base/admin/users/$uid/verify", ['is_verified' => true], $jarU);
    $check('Öğrenci yönetici işlemi yapamaz → 403', $r['status'] === 403);
    $r = http('PUT', "$base/admin/users/$uid/verify", ['is_verified' => true], $jarA);
    $check('Yönetici hesabı doğruladı', $r['status'] === 200, $r['json']);

    echo "4. İLAN → TEKLİF → MESAJ → KABUL → TAMAMLAMA\n";
    $r = http('POST', "$base/listings", $listing, $jarU);
    $check('Doğrulanınca ilan verildi → 201', $r['status'] === 201, $r['json']);
    $lid = (int) ($r['json']['data']['id'] ?? 0);
    $r = http('POST', "$base/listings", $listing + ['title' => 'ACİL SATILIK DERS KİTABI'], $jarU);
    $check('K8: Tamamen büyük harf başlık → 422', $r['status'] === 422);
    $r = http('POST', "$base/auth/login", ['email' => 'deniz.soylu1@ogrenci.example.com', 'password' => 'Test1234!'], $jarD);
    $check('İkinci öğrenci (Deniz) girişi', $r['status'] === 200, $r['json']);
    $r = http('POST', "$base/offers", ['listing_id' => $lid, 'offered_amount' => 40], $jarD);
    $check('T8: Fiyatın yarısından az teklif → 422', $r['status'] === 422, $r['json']);
    $r = http('POST', "$base/offers", ['listing_id' => $lid, 'offered_amount' => 80, 'note' => 'Yarın alabilirim'], $jarD);
    $check('Teklif verildi → 201', $r['status'] === 201, $r['json']);
    $oid = (int) ($r['json']['data']['id'] ?? 0);
    $r = http('POST', "$base/messages", ['listing_id' => $lid, 'body' => 'Merhaba, kitap duruyor mu?'], $jarD);
    $check('Mesaj gönderildi → 201', $r['status'] === 201, $r['json']);
    $r = http('POST', "$base/messages", ['listing_id' => $lid, 'body' => ['liste']], $jarD);
    $check('Hata B2: Liste olarak gönderilen mesaj → 422 (eskiden "Array" kaydediliyordu)', $r['status'] === 422 && isset($r['json']['errors']['body']), $r['json']);
    $r = http('PUT', "$base/offers/$oid/accept", null, $jarD);
    $check('Teklifi veren kendi teklifini kabul edemez → 403', $r['status'] === 403);
    $r = http('PUT', "$base/offers/$oid/accept", null, $jarU);
    $check('İlan sahibi kabul etti; ilan rezerve', $r['status'] === 200 && (http('GET', "$base/listings/$lid", null, $jarU)['json']['data']['status'] ?? '') === 'rezerve', $r['json']);
    $r = http('PUT', "$base/offers/$oid/complete", null, $jarU);
    $check('Takas tamamlandı; ilan tamamlandi', $r['status'] === 200 && (http('GET', "$base/listings/$lid", null, $jarU)['json']['data']['status'] ?? '') === 'tamamlandi', $r['json']);

    echo "5. DEĞERLENDİRME\n";
    $r = http('POST', "$base/reviews", ['trade_offer_id' => $oid, 'rating' => 4.5], $jarD);
    $check('Hata B3: 4,5 puan → 422 (eskiden 4 olarak kaydediliyordu)', $r['status'] === 422, $r['json']);
    $r = http('POST', "$base/reviews", ['trade_offer_id' => $oid, 'rating' => 5, 'comment' => 'Sorunsuz'], $jarD);
    $check('5 puan verildi → 201', $r['status'] === 201, $r['json']);
    $r = http('POST', "$base/reviews", ['trade_offer_id' => $oid, 'rating' => 5], $jarD);
    $check('R4: Aynı takas ikinci kez değerlendirilemez', $r['status'] >= 400);

    echo "6. ARAMA, İSTATİSTİK, DIŞA AKTARMA\n";
    $all = http('GET', "$base/listings?limit=1")['json']['total'] ?? -1;
    $pct = http('GET', "$base/listings?limit=1&q=%25")['json']['total'] ?? -1;
    $check("Hata B1: \"%\" araması bütün ilanları getirmiyor ($pct / $all)", $pct >= 0 && $pct < $all, [$pct, $all]);
    $r = http('GET', "$base/listings?q%5B%5D=a");
    $check('Hata B2: ?q[]=a → 422', $r['status'] === 422, $r['json']);
    $r = http('GET', "$base/stats?range=7", null, $jarU);
    $check('İstatistik: son 7 günde en az 1 tamamlanan işlem', ($r['json']['data']['kpis']['completed'] ?? 0) >= 1, $r['json']['data']['kpis'] ?? $r['json']);
    $r = http('GET', "$base/stats/export?range=7&dataset=ozet", null, $jarU);
    $check('CSV indirme: text/csv ve dosya adı', $r['status'] === 200 && stripos($r['headers'], 'text/csv') !== false && stripos($r['headers'], 'attachment;') !== false);
    $r = http('GET', "$base/stats?range=7");
    $check('Giriş yapmadan istatistik → 401', $r['status'] === 401);

    echo "7. ÇIKIŞ\n";
    http('POST', "$base/auth/logout", null, $jarU);
    $check('Çıkıştan sonra /auth/me → 401', http('GET', "$base/auth/me", null, $jarU)['status'] === 401);
} finally {
    // Temizlik: test kullanıcısını sil (ilanı, teklifi, mesajı, değerlendirmesi CASCADE ile silinir)
    try {
        $root = dirname(__DIR__);
        $config = file_exists("$root/config/config.php") ? require "$root/config/config.php" : require "$root/config/config.example.php";
        if ($uid) (new UserRepository(Database::connect($config['db'])))->delete($uid);
    } catch (Throwable $e) { echo "  (temizlik yapılamadı: {$e->getMessage()})\n"; }
    foreach ([$jarU, $jarD, $jarA] as $j) @unlink($j);
}
echo PHP_EOL . ($fail ? "$fail / $total test BAŞARISIZ" : "Tüm uçtan uca testler başarılı ✔ ($total/$total)") . PHP_EOL;
exit($fail ? 1 : 0);
