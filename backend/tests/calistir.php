<?php
/**
 * TEST ÇALIŞTIRICI (Hafta 13)
 *
 * Bütün test dosyalarını sırayla çalıştırır, sonucu özetler ve isteğe bağlı olarak
 * docs/test-sonuc-raporu.md dosyasına test sonuç raporu yazar.
 *
 * Kullanım:
 *   php backend/tests/calistir.php                 # sadece ekrana özet
 *   php backend/tests/calistir.php --rapor         # + docs/test-sonuc-raporu.md
 *   php backend/tests/calistir.php --rapor --canli # + gerçek dış servisler (Brevo, Cloudinary, Gemini)
 *   php backend/tests/calistir.php --api=http://localhost/kampus-takas-web-/backend/public/api
 *   php backend/tests/calistir.php --site=http://localhost/kampus-takas-web-   # final senaryosu için kök adres (Hafta 15)
 *
 * Test piramidi (alttan üste: çok, hızlı → az, yavaş):
 *   birim        : tek servis, sahte bağımlılıklar, bellek içi veritabanı (sunucu gerekmez)
 *   entegrasyon  : servis + gerçek MySQL veritabanı
 *   uçtan uca    : çalışan siteye gerçek HTTP istekleri (Apache + MySQL açık olmalı)
 *   canlı        : gerçek dış servisler (isteğe bağlı, --canli)
 */
if (PHP_SAPI !== 'cli') exit('Sadece komut satırından çalışır.');
$dir  = __DIR__;
$root = dirname(__DIR__, 2);
$opts = ['rapor' => in_array('--rapor', $argv, true), 'canli' => in_array('--canli', $argv, true), 'api' => null];
$opts['site'] = null;
foreach ($argv as $a) {
    if (str_starts_with($a, '--api=')) $opts['api'] = substr($a, 6);
    if (str_starts_with($a, '--site=')) $opts['site'] = rtrim(substr($a, 7), '/');
}
// Hafta 15: --api verildiyse sitenin kök adresi ondan çıkarılır (…/backend/public/api → …)
if (!$opts['site'] && $opts['api']) $opts['site'] = preg_replace('#/backend/public/api/?$#', '', $opts['api']);

$suites = [
    ['istatistik_test',      'birim',       'İstatistik hesapları (Hafta 12)'],
    ['dogrulama_test',       'birim',       'Öğrenci doğrulama (Hafta 11)'],
    ['ai_test',              'birim',       'Yapay zekâ önerisi (Hafta 10)'],
    ['api_integration_test', 'birim',       'Harici API istemcisi, Cloudinary, Brevo (Hafta 9)'],
    ['config_test',          'birim',       'Ayarlar ve ortam değişkenleri (Hafta 14)'],
    ['crud_test',            'entegrasyon', 'Veritabanı CRUD, CHECK, FK, CASCADE (Hafta 4)'],
    ['auth_test',            'entegrasyon', 'Kayıt, giriş, kilit, roller (Hafta 5)'],
    ['listing_test',         'entegrasyon', 'İlan kuralları ve fotoğraf (Hafta 6)'],
    ['offer_message_test',   'entegrasyon', 'Mesaj, teklif, değerlendirme (Hafta 7–8)'],
    ['ogrenci_test',         'entegrasyon', 'Öğrenci kuralları (Hafta 4–7)'],
    ['sinir_test',           'entegrasyon', 'Sınır ve hata senaryoları (Hafta 13)'],
    ['e2e_test',             'uçtan uca',   'Kayıttan değerlendirmeye HTTP akışı (Hafta 13)'],
    ['senaryo_test',         'uçtan uca',   'Final demo senaryosu: 11 modül birlikte (Hafta 15)'],
];
if ($opts['canli']) $suites[] = ['api_canli_test', 'canlı', 'Gerçek Brevo / Cloudinary / Gemini (Hafta 9–10)'];

$results = [];
$started = microtime(true);
echo "Kampüs Takas – bütün testler\n" . str_repeat('=', 60) . "\n";
foreach ($suites as [$name, $type, $desc]) {
    // KT_TEST_WRAPPER: testi başka bir betik üzerinden çalıştırmak için (ör. MySQL olmayan ortamda SQLite düzeneği)
    $wrap = getenv('KT_TEST_WRAPPER');
    $cmd = escapeshellarg(PHP_BINARY) . ($wrap ? ' ' . escapeshellarg($wrap) : '') . ' ' . escapeshellarg("$dir/$name.php");
    if ($name === 'e2e_test' && $opts['api']) $cmd .= ' ' . escapeshellarg($opts['api']);
    if ($name === 'senaryo_test' && $opts['site']) $cmd .= ' ' . escapeshellarg($opts['site']);
    $t0 = microtime(true);
    $out = []; $code = 0;
    exec("$cmd 2>&1", $out, $code);
    $ms = (int) round((microtime(true) - $t0) * 1000);
    $text = implode("\n", $out);
    $passed = preg_match_all('/^\s*✔ /mu', $text);
    $failed = preg_match_all('/^\s*✘ /mu', $text);
    // Çıkış kodu: 0 geçti, 2 atlandı (ör. site kapalı), diğer → kırık. PHP hatası da kırık sayılır.
    $status = $code === 2 ? 'atlandı' : ($code === 0 && !$failed ? 'geçti' : 'BAŞARISIZ');
    $results[$name] = compact('name', 'type', 'desc', 'passed', 'failed', 'ms', 'status', 'text', 'code');
    printf("%-22s %-12s %4d ✔ %3d ✘ %6.1f sn  %s\n", $name, $type, $passed, $failed, $ms / 1000, $status === 'geçti' ? '✔ geçti' : ($status === 'atlandı' ? '⚠ atlandı' : '✘ BAŞARISIZ'));
    if ($status === 'BAŞARISIZ') {
        foreach ($out as $line) if (preg_match('/✘|Fatal|Uncaught|SQLSTATE/u', $line)) echo "      $line\n";
    }
}
$elapsed = microtime(true) - $started;

// ---------------------------------------------------------------- Özet
$sum = ['passed' => 0, 'failed' => 0];
$byType = [];
foreach ($results as $r) {
    $sum['passed'] += $r['passed']; $sum['failed'] += $r['failed'];
    $byType[$r['type']] ??= ['files' => 0, 'checks' => 0];
    $byType[$r['type']]['files']++; $byType[$r['type']]['checks'] += $r['passed'] + $r['failed'];
}
$broken  = array_filter($results, fn($r) => $r['status'] === 'BAŞARISIZ');
$skipped = array_filter($results, fn($r) => $r['status'] === 'atlandı');

// ---------------------------------------------------------------- Kural kapsamı
$rules = require "$dir/kapsam.php";
$cov = [];
foreach ($rules as $code => [$module, $desc, $suite, $needle]) {
    if ($suite === 'elle') { $state = 'elle'; }
    elseif (!isset($results[$suite]) || $results[$suite]['status'] === 'atlandı') { $state = 'çalışmadı'; }
    else {
        $state = 'testi yok';
        foreach (explode("\n", $results[$suite]['text']) as $line) {
            if (!str_contains($line, $needle)) continue;
            $state = str_contains($line, '✔') ? 'geçiyor' : (str_contains($line, '✘') ? 'kırık' : $state);
            break;
        }
    }
    $cov[$code] = compact('module', 'desc', 'suite', 'needle', 'state');
}
$auto = count(array_filter($cov, fn($c) => $c['state'] === 'geçiyor'));
$manual = count(array_filter($cov, fn($c) => $c['state'] === 'elle'));
$pct = round($auto / count($cov) * 100);

echo str_repeat('=', 60) . "\n";
printf("Toplam: %d kontrol geçti, %d kırık · %d dosya · %.1f sn\n", $sum['passed'], $sum['failed'], count($results), $elapsed);
printf("Kural kapsamı: %d / %d kural otomatik testle geçiyor (%%%d), %d kural elle test ediliyor\n", $auto, count($cov), $pct, $manual);
foreach ($cov as $code => $c) if (!in_array($c['state'], ['geçiyor', 'elle'], true)) echo "  ⚠ $code ({$c['desc']}): {$c['state']}\n";
if ($skipped) echo "Atlanan: " . implode(', ', array_keys($skipped)) . " (site kapalı olabilir)\n";
echo $broken ? "SONUÇ: BAŞARISIZ\n" : "SONUÇ: Bütün testler geçti ✔\n";

// ---------------------------------------------------------------- Rapor
if ($opts['rapor']) {
    $env = 'PHP ' . PHP_VERSION . ' · ' . PHP_OS_FAMILY;
    try {
        require_once "$dir/../src/bootstrap.php";
        $pdo = Database::connect(Config::load("$root/backend")['db']);
        $env .= ' · ' . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . ' ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
    } catch (Throwable $e) { $env .= ' · veritabanı: ' . $e->getMessage(); }

    $md  = "# Test Sonuç Raporu\n\n";
    $md .= "> Bu dosya `php backend/tests/calistir.php --rapor` komutuyla **otomatik** üretildi. Elle düzenlemeyin; testleri yeniden çalıştırın.\n\n";
    $md .= "| | |\n|---|---|\n";
    $md .= "| Tarih | " . date('d.m.Y H:i') . " |\n| Ortam | $env |\n";
    $md .= "| Sonuç | " . ($broken ? '❌ **BAŞARISIZ**' : '✅ **Bütün testler geçti**') . " |\n";
    $md .= "| Kontroller | {$sum['passed']} geçti · {$sum['failed']} kırık |\n";
    $md .= sprintf("| Süre | %.1f sn |\n", $elapsed);
    $md .= "| Kural kapsamı | $auto / " . count($cov) . " kural otomatik testle geçiyor (%$pct) · $manual kural elle test ediliyor |\n\n";

    $md .= "## Test piramidi\n\n| Katman | Dosya | Kontrol | Ne test eder |\n|---|---|---|---|\n";
    $what = ['birim' => 'Tek servis; sahte e-posta/yapay zekâ/saat, bellek içi veritabanı', 'entegrasyon' => 'Servis + gerçek MySQL (kurallar, CHECK, FK, toplu işlem)',
             'uçtan uca' => 'Çalışan siteye HTTP istekleri (tarayıcının yaptığı akış)', 'canlı' => 'Gerçek dış servisler'];
    foreach ($byType as $t => $v) $md .= "| $t | {$v['files']} | {$v['checks']} | {$what[$t]} |\n";

    $md .= "\n## Dosyalar\n\n| Dosya | Katman | Konu | ✔ | ✘ | Süre | Durum |\n|---|---|---|---|---|---|---|\n";
    foreach ($results as $r) {
        $md .= sprintf("| `%s.php` | %s | %s | %d | %d | %.1f sn | %s |\n", $r['name'], $r['type'], $r['desc'], $r['passed'], $r['failed'], $r['ms'] / 1000,
            $r['status'] === 'geçti' ? '✅ geçti' : ($r['status'] === 'atlandı' ? '⚠️ atlandı' : '❌ BAŞARISIZ'));
    }
    if ($broken) {
        $md .= "\n## Kırık kontroller\n\n";
        foreach ($broken as $r) {
            $md .= "**{$r['name']}**\n\n```\n";
            foreach (explode("\n", $r['text']) as $line) if (preg_match('/✘|Fatal|Uncaught|SQLSTATE/u', $line)) $md .= trim($line) . "\n";
            $md .= "```\n\n";
        }
    }

    $md .= "\n## Kural kapsam matrisi\n\nHer iş kuralının hangi testte, hangi kontrolle denendiği. Durum bu çalıştırmanın gerçek çıktısından okunur.\n\n";
    $md .= "| Kural | Modül | Açıklama | Test | Durum |\n|---|---|---|---|---|\n";
    $icon = ['geçiyor' => '✅ geçiyor', 'kırık' => '❌ kırık', 'testi yok' => '⚠️ testi yok', 'çalışmadı' => '⚠️ test çalışmadı', 'elle' => '🖐 elle'];
    foreach ($cov as $code => $c) {
        $md .= "| **$code** | {$c['module']} | {$c['desc']} | " . ($c['suite'] === 'elle' ? $c['needle'] : "`{$c['suite']}` — {$c['needle']}") . " | {$icon[$c['state']]} |\n";
    }
    $md .= "\n## Neden %100 kod kapsamı hedeflenmedi?\n\n";
    $md .= "- Kapsam, testlerin **kodun hangi satırlarını çalıştırdığını** ölçer; satırın **doğru** çalıştığını değil. %100 kapsamlı ama hiçbir şeyi kontrol etmeyen test yazılabilir.\n";
    $md .= "- Son %10–20'yi kapsamak için hata mesajı metinleri, basit getter'lar, yönetici ekranının HTML'i gibi az riskli satırlara çok test yazmak gerekir; emek, bulduğu hataya değmez.\n";
    $md .= "- Bu yüzden kapsamı **iş kuralı** üzerinden ölçtük: her kuralın sınırı ve hata durumu testli mi? Arayüz davranışı olan birkaç kural (A1, A7) tarayıcıda elle test edilir.\n";
    $md .= "- XAMPP'te satır kapsamı ölçen Xdebug/PCOV kurulu değil; kurulursa `XDEBUG_MODE=coverage` ile satır kapsamı da alınabilir.\n";

    file_put_contents("$root/docs/test-sonuc-raporu.md", $md);
    echo "Rapor yazıldı: docs/test-sonuc-raporu.md\n";
}
exit($broken ? 1 : 0);
