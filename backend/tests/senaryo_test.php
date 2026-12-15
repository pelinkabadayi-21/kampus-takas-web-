<?php
/**
 * FİNAL SENARYO DOĞRULAMASI – Hafta 15
 *
 * Final savunmasında gösterilecek demo akışını (docs/demo-senaryosu.md, S1–S9) çalışan siteye gerçek
 * HTTP istekleriyle baştan sona dener. e2e_test (Hafta 13) çekirdek akışı test ediyordu; bu test
 * 11 modülün HEPSİNİN birlikte çalıştığını gösterir: sistem durumu ve sürüm, katalog, kayıt, öğrenci
 * doğrulama (kodla), yapay zekâ önerisi, ilan + fotoğraf, mesaj, teklif, bildirim, tamamlama,
 * değerlendirme, istatistik, yönetim paneli ve güvenlik sınırları.
 *
 * Amaç: "demo sırasında bir adım bozulur mu?" sorusunu sunumdan ÖNCE cevaplamak.
 * Her adımın başlığı demo senaryosundaki adımla aynıdır (S1…S9).
 *
 * Kullanım (XAMPP'te Apache ve MySQL açıkken):
 *   php backend/tests/senaryo_test.php
 *   php backend/tests/senaryo_test.php http://localhost/kampus-takas-web-
 *   php backend/tests/senaryo_test.php https://kampus-takas.onrender.com      (canlı sitede)
 *
 * Adres sitenin KÖK adresidir (frontend/ ve backend/ bunun altında). Site kapalıysa "atlandı" der (çıkış kodu 2).
 * Örnek veriyle kurulmuş veritabanı gerekir (migrate.php --seed). Oluşturduğu test kullanıcısını sonunda siler.
 * Canlı sitede (debug kapalı) doğrulama kodu ekranda gösterilmediği için o adımda yönetici onayı kullanılır.
 */
if (PHP_SAPI !== 'cli') exit('Sadece komut satırından çalışır.');
require __DIR__ . '/../src/bootstrap.php';

$site = rtrim($argv[1] ?? getenv('KT_SITE') ?: 'http://localhost/kampus-takas-web-', '/');
$api  = "$site/backend/public/api";
$root = dirname(__DIR__, 2);
$fail = 0; $total = 0; $notes = [];
$check = function (string $name, bool $ok, $got = null) use (&$fail, &$total) {
    $total++;
    echo ($ok ? "  ✔ " : "  ✘ ") . $name . (!$ok && $got !== null ? '  → bulunan: ' . mb_substr(json_encode($got, JSON_UNESCAPED_UNICODE), 0, 300) : '') . PHP_EOL;
    if (!$ok) $fail++;
};

/** Tarayıcı gibi istek: her kullanıcının kendi çerez dosyası var. $file verilirse multipart (fotoğraf) gönderilir. */
function istek(string $method, string $url, ?array $body = null, ?string $jar = null, ?array $file = null): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 30]);
    if ($file) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, ($body ?? []) + ['image' => new CURLFile($file[0], $file[1], basename($file[0]))]);
    } elseif ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($jar) { curl_setopt($ch, CURLOPT_COOKIEJAR, $jar); curl_setopt($ch, CURLOPT_COOKIEFILE, $jar); }
    $raw = curl_exec($ch);
    if ($raw === false) { $e = curl_error($ch); curl_close($ch); return ['status' => 0, 'error' => $e, 'json' => null, 'headers' => '', 'body' => '']; }
    $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE); $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
    $text = substr($raw, $hs);
    return ['status' => $status, 'headers' => substr($raw, 0, $hs), 'body' => $text, 'json' => json_decode($text, true), 'error' => ''];
}

echo "Site: $site\n";
$health = istek('GET', "$api/health");
if ($health['status'] !== 200) {
    echo "  ⚠ Site çalışmıyor ({$health['status']} {$health['error']}). XAMPP'te Apache ve MySQL'i açıp tekrar deneyin.\n";
    echo "\nFinal senaryo doğrulaması ATLANDI\n";
    exit(2);
}

$tmp = sys_get_temp_dir();
$jarU = tempnam($tmp, 'snU'); $jarD = tempnam($tmp, 'snD'); $jarA = tempnam($tmp, 'snA');
$stamp = date('His') . random_int(10, 99);
$email = "final_$stamp@test.example.com";
$okul  = "final$stamp@bingol.edu.tr";
$uid = null; $foto = null;

try {
    // -------------------------------------------------------------------------------------------
    echo "S1. SİSTEM DURUMU VE SÜRÜM\n";
    $h = $health['json'];
    $check('API çalışıyor, veritabanı bağlı', ($h['api'] ?? '') === 'çalışıyor' && ($h['database']['ok'] ?? false) === true, $h);
    $beklenen = Config::version($root);
    $check("Çalışan sürüm VERSION dosyasıyla aynı ($beklenen)", ($h['version'] ?? '') === $beklenen, $h['version'] ?? null);
    $check('Harici servis durumu raporlanıyor (anahtar değeri gösterilmeden)', is_array($h['integrations'] ?? null) && !preg_match('/key|secret|api_?key/i', json_encode($h['integrations'])), $h['integrations'] ?? null);
    $sayfalar = ['frontend/', 'frontend/404.html'];
    foreach (['ilanlar', 'ilan', 'giris', 'kayit', 'hesabim', 'ilan-ver', 'mesajlar', 'teklifler', 'bildirimler', 'istatistikler', 'yonetim', 'hakkinda'] as $p) $sayfalar[] = "frontend/pages/$p.html";
    $acilmayan = [];
    foreach ($sayfalar as $p) if (istek('GET', "$site/$p")['status'] !== 200) $acilmayan[] = $p;
    $check(count($sayfalar) . ' arayüz sayfasının hepsi açılıyor (200)', !$acilmayan, $acilmayan);

    // -------------------------------------------------------------------------------------------
    echo "S2. KATALOG VE ARAMA (Hafta 4, 6)\n";
    $cats = istek('GET', "$api/categories")['json']['data'] ?? [];
    $check('Kategoriler geliyor (en az 8)', count($cats) >= 8, count($cats));
    $r = istek('GET', "$api/listings?listing_type=satis&sort=ucuz&limit=20");
    $fiyatlar = array_map(fn($l) => (float) $l['price'], $r['json']['items'] ?? []);
    $sirali = $fiyatlar; sort($sirali);
    $check('Satılık filtresi + "en ucuz" sıralaması doğru', $r['status'] === 200 && $fiyatlar && $fiyatlar === $sirali
        && !array_filter($r['json']['items'], fn($l) => $l['listing_type'] !== 'satis'), $fiyatlar);
    $ilk = $r['json']['items'][0]['id'] ?? 0;
    $d = istek('GET', "$api/listings/$ilk")['json']['data'] ?? [];
    $check('İlan detayında kategori, durum, buluşma noktası var', isset($d['category_name'], $d['item_condition']) && array_key_exists('meeting_point', $d), array_keys($d));

    // -------------------------------------------------------------------------------------------
    echo "S3. KAYIT, GÜVENLİK VE ÖĞRENCİ DOĞRULAMA (Hafta 5, 11)\n";
    $r = istek('POST', "$api/auth/register", ['full_name' => 'Final Test Öğrencisi', 'email' => $email, 'password' => 'zayif', 'password_confirm' => 'zayif']);
    $check('Zayıf parola reddedilir → 422', $r['status'] === 422, $r['json']);
    $r = istek('POST', "$api/auth/register", ['full_name' => 'Final Test Öğrencisi', 'email' => $email, 'password' => 'FinalTest123', 'password_confirm' => 'FinalTest123']);
    $check('Kayıt → 201', $r['status'] === 201, $r['json']);
    $uid = (int) ($r['json']['user']['id'] ?? $r['json']['data']['id'] ?? 0);
    $r = istek('POST', "$api/auth/login", ['email' => $email, 'password' => 'FinalTest123'], $jarU);
    $check('Giriş → 200, oturum HttpOnly çerezde', $r['status'] === 200 && preg_match('/Set-Cookie:[^\r\n]*HttpOnly/i', $r['headers']), $r['json']);
    $uid = $uid ?: (int) (istek('GET', "$api/auth/me", null, $jarU)['json']['user']['id'] ?? 0);
    $check('Öğrenci yönetim API\'sine giremez → 403', istek('GET', "$api/admin/users", null, $jarU)['status'] === 403);
    $r = istek('POST', "$api/listings", ['title' => 'Deneme', 'category_id' => 1, 'listing_type' => 'bagis', 'item_condition' => 'iyi'], $jarU);
    $check('V6: Doğrulanmamış hesap ilan veremez → 403', $r['status'] === 403, $r['json']);

    $r = istek('POST', "$api/verification/request", ['school_email' => $okul], $jarU);
    $check('Okul e-postasına kod istendi', $r['status'] === 200, $r['json']);
    $kod = $r['json']['data']['dev_code'] ?? null;
    if ($kod) {
        $yanlis = $kod === '000000' ? '111111' : '000000';
        $r = istek('POST', "$api/verification/confirm", ['code' => $yanlis], $jarU);
        $check('Yanlış kod reddedilir, kalan hak söylenir', $r['status'] === 422 && str_contains($r['json']['error'] ?? '', 'Kalan'), $r['json']);
        $r = istek('POST', "$api/verification/confirm", ['code' => $kod], $jarU);
        $check('Doğru kodla hesap doğrulandı', $r['status'] === 200, $r['json']);
    } else {
        // Canlı sitede kod e-postaya gider, cevapta yoktur: demo için yönetici onayı
        $notes[] = 'Doğrulama kodu e-postaya gitti (canlı mod); hesap yönetici onayıyla doğrulandı.';
        istek('POST', "$api/auth/login", ['email' => 'yonetici@ogrenci.example.com', 'password' => 'Yonetici1234!'], $jarA);
        $r = istek('PUT', "$api/admin/users/$uid/verify", ['is_verified' => true], $jarA);
        $check('Hesap doğrulandı (yönetici onayı)', $r['status'] === 200, $r['json']);
    }

    // -------------------------------------------------------------------------------------------
    echo "S4. YAPAY ZEKÂ ÖNERİSİ, İLAN VE FOTOĞRAF (Hafta 6, 9, 10)\n";
    $r = istek('POST', "$api/ai/suggest", ['title' => 'Calculus 1 ders kitabı, az kullanılmış', 'description' => 'Matematik bölümü birinci sınıf', 'item_condition' => 'iyi', 'listing_type' => 'satis'], $jarU);
    $o = $r['json']['data'] ?? [];
    $check('Öneri geldi: kategori + fiyat + kaynak (ai/kural)', $r['status'] === 200 && !empty($o['category']['id']) && in_array($o['source'] ?? '', ['ai', 'kural'], true), $r['json']);
    $check('D5: Önerilen fiyat aralığın içinde', $o && $o['price'] === null || ((float) $o['price_min'] <= (float) $o['price'] && (float) $o['price'] <= (float) $o['price_max']), $o);
    $ilan = ['title' => "[Final] Calculus 1 ders kitabı $stamp", 'category_id' => (int) ($o['category']['id'] ?? 1), 'listing_type' => 'satis',
             'price' => 120, 'item_condition' => 'iyi', 'meeting_point' => 'Merkez Kütüphane önü', 'description' => 'Final demo ilanı',
             'ai_suggestion_id' => $o['suggestion_id'] ?? null];
    $r = istek('POST', "$api/listings", ['title' => 'CALCULUS DERS KİTABI'] + $ilan, $jarU);
    $check('K8: Tamamen büyük harf başlık → 422', $r['status'] === 422, $r['json']);
    $r = istek('POST', "$api/listings", $ilan, $jarU);
    $check('İlan yayınlandı → 201', $r['status'] === 201, $r['json']);
    $lid = (int) ($r['json']['data']['id'] ?? 0);

    if (function_exists('imagecreatetruecolor')) {
        $img = imagecreatetruecolor(320, 240);
        imagefill($img, 0, 0, imagecolorallocate($img, 40, 90, 160));
        $foto = "$tmp/final_$stamp.jpg"; imagejpeg($img, $foto, 85); imagedestroy($img);
        $r = istek('POST', "$api/listings/$lid/images", null, $jarU, [$foto, 'image/jpeg']);
        $check('Fotoğraf yüklendi → 201 (' . ($r['json']['storage'] ?? '?') . ')', $r['status'] === 201, $r['json']);
        $d = istek('GET', "$api/listings/$lid")['json']['data'] ?? [];
        $check('Fotoğraf ilan detayında görünüyor', count($d['images'] ?? []) === 1, $d['images'] ?? null);
    } else {
        $notes[] = 'GD eklentisi yok; fotoğraf adımı atlandı.';
    }

    // -------------------------------------------------------------------------------------------
    echo "S5. MESAJ VE TEKLİF (Hafta 7)\n";
    $r = istek('POST', "$api/auth/login", ['email' => 'deniz.soylu1@ogrenci.example.com', 'password' => 'Test1234!'], $jarD);
    $check('İkinci öğrenci (Deniz) girişi', $r['status'] === 200, $r['json']);
    $did = (int) ($r['json']['user']['id'] ?? istek('GET', "$api/auth/me", null, $jarD)['json']['user']['id'] ?? 0);
    $r = istek('POST', "$api/messages", ['listing_id' => $lid, 'body' => 'Merhaba, kitap hâlâ duruyor mu?'], $jarD);
    $check('Deniz mesaj gönderdi → 201', $r['status'] === 201, $r['json']);
    $r = istek('POST', "$api/offers", ['listing_id' => $lid, 'offered_amount' => 100, 'note' => 'Yarın kütüphanede alabilirim'], $jarD);
    $check('Deniz 100 ₺ teklif verdi → 201', $r['status'] === 201, $r['json']);
    $oid = (int) ($r['json']['data']['id'] ?? 0);
    $c = istek('GET', "$api/notifications/counts", null, $jarU)['json']['data'] ?? [];
    $check('İlan sahibinin menü sayaçları arttı (💬 ve 🔄)', ($c['messages'] ?? 0) >= 1 && ($c['pending_offers'] ?? 0) >= 1, $c);
    $r = istek('POST', "$api/messages", ['listing_id' => $lid, 'receiver_id' => $did, 'body' => 'Evet duruyor, yarın 12:00 uygun.'], $jarU);
    $check('İlan sahibi cevap verdi → 201', $r['status'] === 201, $r['json']);
    $r = istek('PUT', "$api/offers/$oid/accept", null, $jarU);
    $ilanDurum = istek('GET', "$api/listings/$lid")['json']['data']['status'] ?? '';
    $check('Teklif kabul edildi, ilan rezerve', $r['status'] === 200 && $ilanDurum === 'rezerve', [$r['json'], $ilanDurum]);

    // -------------------------------------------------------------------------------------------
    echo "S6. BİLDİRİM, TAMAMLAMA VE DEĞERLENDİRME (Hafta 7, 8)\n";
    $bild = istek('GET', "$api/notifications", null, $jarD)['json']['data'] ?? [];
    $check('Deniz "teklifiniz kabul edildi" bildirimini aldı', (bool) array_filter($bild, fn($n) => stripos(json_encode($n, JSON_UNESCAPED_UNICODE), 'kabul') !== false), array_slice($bild, 0, 2));
    $r = istek('PUT', "$api/offers/$oid/complete", null, $jarU);
    $check('Takas tamamlandı', $r['status'] === 200 && (istek('GET', "$api/listings/$lid")['json']['data']['status'] ?? '') === 'tamamlandi', $r['json']);
    $r = istek('POST', "$api/reviews", ['trade_offer_id' => $oid, 'rating' => 5, 'comment' => 'Kitap anlatıldığı gibiydi, teşekkürler'], $jarD);
    $check('Deniz 5 yıldız verdi → 201', $r['status'] === 201, $r['json']);
    $rev = istek('GET', "$api/users/$uid/reviews")['json'] ?? [];
    $check('Değerlendirme satıcının profilinde görünüyor', str_contains(json_encode($rev, JSON_UNESCAPED_UNICODE), 'anlatıldığı gibiydi'), $rev);

    // -------------------------------------------------------------------------------------------
    echo "S7. İSTATİSTİKLER (Hafta 12)\n";
    $r = istek('GET', "$api/stats?range=7", null, $jarU);
    $check('Pano: son 7 günde en az 1 tamamlanan işlem', $r['status'] === 200 && ($r['json']['data']['kpis']['completed'] ?? 0) >= 1, $r['json']['data']['kpis'] ?? $r['json']);
    $r = istek('GET', "$api/stats/me", null, $jarU);
    $check('Benim istatistiklerim açılıyor', $r['status'] === 200, $r['json']);
    $r = istek('GET', "$api/stats/export?range=7&dataset=ozet", null, $jarU);
    $check('CSV indirme çalışıyor', $r['status'] === 200 && stripos($r['headers'], 'text/csv') !== false);

    // -------------------------------------------------------------------------------------------
    echo "S8. YÖNETİM PANELİ (Hafta 5, 9, 10, 11, 12)\n";
    $r = istek('POST', "$api/auth/login", ['email' => 'yonetici@ogrenci.example.com', 'password' => 'Yonetici1234!'], $jarA);
    $check('Yönetici girişi', $r['status'] === 200, $r['json']);
    $users = istek('GET', "$api/admin/users", null, $jarA);
    $check('Kullanıcı listesi', $users['status'] === 200 && str_contains($users['body'], $email));
    $check('Harici servisler kartı', istek('GET', "$api/admin/integrations", null, $jarA)['status'] === 200);
    $log = istek('GET', "$api/admin/ai-log", null, $jarA);
    $check('Yapay zekâ günlüğünde bu ilanın önerisi var', $log['status'] === 200 && str_contains($log['body'], 'Calculus'), $log['json']['data'][0] ?? $log['json']);
    $check('Doğrulama özeti', istek('GET', "$api/admin/verifications", null, $jarA)['status'] === 200);
    $check('Haftalık özet raporları', istek('GET', "$api/admin/stats/reports", null, $jarA)['status'] === 200);

    // -------------------------------------------------------------------------------------------
    echo "S9. GÜVENLİK SINIRLARI VE ÇIKIŞ (Hafta 5, 14)\n";
    $check('Giriş yapmadan istatistik → 401', istek('GET', "$api/stats?range=7")['status'] === 401);
    $check('Başkasının ilanını silemez → 403', istek('DELETE', "$api/listings/$lid", null, $jarD)['status'] === 403);
    $check('backend/ klasörü tarayıcıya kapalı (.env, ayar, kaynak kod → 403)',
        istek('GET', "$site/backend/.env")['status'] === 403 && istek('GET', "$site/backend/config/config.example.php")['status'] === 403
        && istek('GET', "$site/backend/src/Core/Config.php")['status'] === 403);
    istek('POST', "$api/auth/logout", null, $jarU);
    $check('Çıkıştan sonra oturum geçersiz → 401', istek('GET', "$api/auth/me", null, $jarU)['status'] === 401);
} finally {
    // Temizlik: test kullanıcısı silinir; ilanı, fotoğrafı, teklifi, mesajları, değerlendirmesi CASCADE ile gider.
    try {
        $config = Config::load("$root/backend");
        if ($uid) (new UserRepository(Database::connect($config['db'])))->delete($uid);
    } catch (Throwable $e) { echo "  (temizlik yapılamadı – canlı sitede normal: {$e->getMessage()})\n"; }
    foreach ([$jarU, $jarD, $jarA, $foto] as $f) if ($f) @unlink($f);
}
foreach ($notes as $n) echo "  ℹ $n\n";
echo PHP_EOL . ($fail ? "$fail / $total adım BAŞARISIZ – demodan önce düzeltin" : "Final senaryosu baştan sona çalışıyor ✔ ($total/$total)") . PHP_EOL;
exit($fail ? 1 : 0);
