<?php
/**
 * DAĞITIM ÖNCESİ KONTROL (Hafta 14)
 *
 * Projeyi yeni bir bilgisayara kurduktan sonra veya canlıya almadan önce "her şey yerinde mi?" sorusunu cevaplar.
 * Hiçbir şeyi değiştirmez; sadece okur. Anahtarların DEĞERİNİ asla yazmaz (sadece "tanımlı / değil").
 *
 * Kullanım:
 *   php backend/scripts/kontrol.php                       → yerel kurulum (XAMPP)
 *   php backend/scripts/kontrol.php --uretim              → canlı sunucu kuralları da (debug kapalı, HTTPS çerezi…)
 *   php backend/scripts/kontrol.php --url=http://localhost/kampus-takas-web-   → siteye istek atıp da dener
 *
 * Çıkış kodu: 0 = hata yok (uyarı olabilir), 1 = en az bir hata var.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Sadece komut satırından çalışır.'); }
require __DIR__ . '/../src/bootstrap.php';

$backend = dirname(__DIR__);
$root    = dirname($backend);
$opts    = ['uretim' => false, 'url' => null];
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--uretim') $opts['uretim'] = true;
    elseif (str_starts_with($a, '--url=')) $opts['url'] = rtrim(substr($a, 6), '/');
}

$err = 0; $warn = 0;
$ok   = function (string $m) { echo "  ✔ $m\n"; };
$bad  = function (string $m) use (&$err) { echo "  ✘ $m\n"; $err++; };
$uyar = function (string $m) use (&$warn) { echo "  ⚠ $m\n"; $warn++; };
$bas  = fn(string $t) => print("\n$t\n");

echo "Kampüs Takas – dağıtım öncesi kontrol" . ($opts['uretim'] ? ' (CANLI SUNUCU kuralları)' : '') . "\n";

// ------------------------------------------------------------------ 1) PHP
$bas('1) PHP ve eklentiler');
version_compare(PHP_VERSION, '8.1', '>=') ? $ok('PHP ' . PHP_VERSION) : $bad('PHP ' . PHP_VERSION . ' – en az 8.1 gerekli');
foreach (['pdo_mysql' => 'veritabanı', 'mbstring' => 'Türkçe metin', 'curl' => 'harici API (Cloudinary, Brevo, Gemini)',
          'gd' => 'fotoğraf küçültme', 'fileinfo' => 'yüklenen dosyanın türü'] as $ext => $why) {
    extension_loaded($ext) ? $ok("$ext ($why)") : $bad("$ext eklentisi yok – $why çalışmaz (php.ini'de ;extension=$ext satırının başındaki ; silinmeli)");
}
extension_loaded('exif') ? $ok('exif (fotoğraftaki konum bilgisini silme)') : $uyar('exif yok – fotoğraf yönü ve GPS bilgisi temizlenemez');

// ------------------------------------------------------------------ 2) Ayarlar
$bas('2) Ayarlar ve ortam değişkenleri');
$config = Config::load($backend);
is_file("$backend/config/config.php") ? $ok('config/config.php kullanılıyor') : $ok('config.php yok → config.example.php (XAMPP varsayılanları) kullanılıyor');
is_file("$backend/.env") ? $ok('backend/.env bulundu') : $uyar('backend/.env yok – harici servisler kapalı çalışır (isteğe bağlı: .env.example\'ı kopyalayın)');
$ok("Ortam: {$config['app']['env']} · veritabanı: {$config['db']['user']}@{$config['db']['host']}:{$config['db']['port']}/{$config['db']['name']}");
$i = $config['integrations'];
foreach (['Cloudinary (görsel depolama)' => $i['cloudinary_url'], 'Brevo (e-posta)' => $i['brevo_api_key'], 'Gemini (yapay zekâ)' => $i['gemini_api_key']] as $name => $v) {
    $v !== '' ? $ok("$name: anahtar tanımlı") : $uyar("$name: anahtar yok – özellik yedek yolla çalışır");
}
if ($i['brevo_api_key'] !== '' && $i['mail_from'] === '') $bad('BREVO_API_KEY var ama MAIL_FROM boş – e-posta gönderilemez');
if (preg_match('/\s/', $i['cloudinary_url'] . $i['brevo_api_key'] . $i['gemini_api_key'])) $bad('Bir API anahtarının içinde boşluk var (yapıştırırken bozulmuş olabilir)');

if ($opts['uretim']) {
    $config['app']['debug'] ? $bad('Canlıda debug AÇIK – hata ayrıntıları ziyaretçiye görünür (APP_ENV=production yapın)') : $ok('debug kapalı');
    $config['auth']['cookie_secure'] ? $ok('Oturum çerezi sadece HTTPS (cookie_secure)') : $bad('cookie_secure kapalı – canlıda COOKIE_SECURE=true olmalı');
    $config['db']['user'] === 'root' ? $bad('Canlıda veritabanına root ile bağlanılıyor – ayrı kullanıcı açın') : $ok('Veritabanı kullanıcısı root değil');
    $config['db']['pass'] === '' ? $bad('Canlıda veritabanı şifresi boş') : $ok('Veritabanı şifresi tanımlı');
    if ($i['site_url'] === '') $uyar('SITE_URL boş – e-postalardaki bağlantılar eksik olur');
}

// ------------------------------------------------------------------ 3) Veritabanı
$bas('3) Veritabanı');
try {
    $pdo = Database::connect($config['db']);
    $ok('Bağlantı başarılı (' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . ')');
    $files = array_map('basename', glob("$backend/database/migrations/*.sql"));
    try {
        $done = $pdo->query('SELECT filename FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $pending = array_values(array_diff($files, $done));
        $pending ? $bad(count($pending) . ' migration çalıştırılmamış (' . implode(', ', $pending) . ') → php backend/database/migrate.php')
                 : $ok('Bütün migration\'lar çalışmış (' . count($files) . ')');
        $n = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
        $n > 0 ? $ok("Kategoriler yüklü ($n)") : $bad('Kategori tablosu boş → php backend/database/migrate.php --seed');
    } catch (Throwable $e) {
        $bad('Tablolar yok → php backend/database/migrate.php --fresh --seed');
    }
} catch (Throwable $e) {
    $bad('Bağlanılamadı: ' . $e->getMessage() . ' (XAMPP\'te MySQL açık mı? Şifre/veritabanı adı doğru mu?)');
}

// ------------------------------------------------------------------ 4) Dosyalar ve izinler
$bas('4) Dosyalar ve izinler');
$up = "$backend/public/uploads";
is_dir($up) && is_writable($up) ? $ok('uploads/ klasörüne yazılabiliyor (fotoğraf yükleme)') : $bad('backend/public/uploads yazılamıyor');
is_file("$backend/.htaccess") && str_contains((string) file_get_contents("$backend/.htaccess"), 'Require all denied')
    ? $ok('backend/.htaccess: kaynak kod, config ve .env tarayıcıya kapalı') : $bad('backend/.htaccess eksik – .env ve config tarayıcıdan okunabilir!');
is_file("$backend/public/.htaccess") ? $ok('public/.htaccess (adres yönlendirme) var') : $bad('backend/public/.htaccess eksik – API adresleri 404 verir');

// ------------------------------------------------------------------ 5) Gizli bilgi depoda mı?
$bas('5) Gizli anahtar depoda mı?');
$tracked = [];
if (is_dir("$root/.git")) {
    exec('git -C ' . escapeshellarg($root) . ' ls-files 2>' . (PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null'), $tracked, $code);
    if ($code !== 0) $tracked = [];
}
if (!$tracked) {   // git yoksa (zip ile indirilmiş kopya) klasördeki dosyalara bakılır; .env ve config.php zaten gizli olabilir
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
        if (preg_match('#(^|/)(\.git|node_modules|vendor|uploads)/#', $rel) || preg_match('#(^|/)\.env$|config/config\.php$#', $rel)) continue;
        $tracked[] = $rel;
    }
    $uyar('git deposu bulunamadı – klasördeki dosyalar tarandı');
}
foreach ($tracked as $t) {
    if (preg_match('#(^|/)\.env$#', $t) || $t === 'backend/config/config.php') $bad("$t depoda! (.gitignore'a eklenmeli ve geçmişten silinmeli)");
}
$patterns = [
    'Google/Gemini anahtarı' => '/AIza[0-9A-Za-z_\-]{30,}/',
    'Brevo anahtarı'         => '/xkeysib-[0-9a-f]{20,}/',
    'Cloudinary adresi'      => '#cloudinary://\d+:[A-Za-z0-9_\-]{10,}@#',
    'Özel anahtar'           => '/-----BEGIN [A-Z ]*PRIVATE KEY-----/',
];
$found = 0;
foreach ($tracked as $t) {
    $p = "$root/$t";
    if (!is_file($p) || filesize($p) > 2_000_000 || preg_match('/\.(png|jpe?g|webp|gif|docx|pdf|zip|ico)$/i', $t)) continue;
    $s = (string) file_get_contents($p);
    foreach ($patterns as $name => $re) {
        if (preg_match($re, $s)) { $bad("$t içinde $name var!"); $found++; }
    }
}
if (!$found) $ok(count($tracked) . ' dosya tarandı: API anahtarı, şifre veya özel anahtar yok');

// ------------------------------------------------------------------ 6) Çalışan site (isteğe bağlı)
if ($opts['url']) {
    $bas("6) Çalışan site: {$opts['url']}");
    $get = function (string $u): array {
        $c = curl_init($u);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false]);
        $body = curl_exec($c); $code = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE); curl_close($c);
        return [$code, (string) $body];
    };
    [$c, $b] = $get($opts['url'] . '/backend/public/api/health');
    $h = json_decode($b, true);
    $c === 200 && ($h['database']['ok'] ?? false) ? $ok('API ve veritabanı çalışıyor (/api/health)') : $bad("/api/health → $c");
    foreach (['/backend/.env', '/backend/config/config.example.php', '/backend/src/Core/Config.php', '/backend/database/seeds/seed.php'] as $secret) {
        [$c, $b] = $get($opts['url'] . $secret);
        in_array($c, [403, 404], true) ? $ok("$secret tarayıcıya kapalı ($c)") : $bad("$secret tarayıcıdan açılıyor ($c)!");
    }
    [$c] = $get($opts['url'] . '/frontend/');
    $c === 200 ? $ok('Arayüz açılıyor (/frontend/)') : $bad("/frontend/ → $c");
}

echo "\n" . ($err ? "SONUÇ: $err hata, $warn uyarı ✘" : "SONUÇ: Hata yok ✔" . ($warn ? " ($warn uyarı)" : '')) . "\n";
exit($err ? 1 : 0);
