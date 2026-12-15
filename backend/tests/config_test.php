<?php
/**
 * AYAR / ORTAM DEĞİŞKENİ TESTİ (Hafta 14)
 *
 * Config::load() geçici bir klasörde, sahte config.php ve .env dosyalarıyla denenir.
 * Gerçek ayarlara ve veritabanına dokunmaz. Kullanım: php backend/tests/config_test.php
 */
if (PHP_SAPI !== 'cli') exit('Sadece komut satırından çalışır.');
require __DIR__ . '/../src/bootstrap.php';

$fail = 0; $total = 0;
$check = function (string $name, bool $ok) use (&$fail, &$total) { $total++; echo ($ok ? "  ✔ " : "  ✘ ") . $name . PHP_EOL; if (!$ok) $fail++; };

$KEYS = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS', 'APP_DEBUG', 'APP_ENV', 'ALLOWED_ORIGIN', 'COOKIE_SECURE'];
/** Her senaryodan önce ortamı temizler: önceki testin değişkeni sonrakini etkilemesin */
$clean = function () use ($KEYS) { foreach ($KEYS as $k) { putenv($k); unset($_ENV[$k]); } };
/** Geçici backend klasörü: config/config.example.php (+ isteğe bağlı config.php ve .env) */
$make = function (?string $configPhp = null, ?string $env = null): string {
    $d = sys_get_temp_dir() . '/kt_cfg_' . bin2hex(random_bytes(4));
    mkdir("$d/config", 0777, true);
    copy(__DIR__ . '/../config/config.example.php', "$d/config/config.example.php");
    if ($configPhp !== null) file_put_contents("$d/config/config.php", $configPhp);
    if ($env !== null) file_put_contents("$d/.env", $env);
    return $d;
};
$dirs = [];

echo "VARSAYILANLAR (XAMPP)\n";
$clean(); $dirs[] = $d = $make();
$c = Config::load($d);
$check('config.php yoksa config.example.php kullanılır (kampus_takas, root)', $c['db']['name'] === 'kampus_takas' && $c['db']['user'] === 'root');
$check('XAMPP varsayılanı: boş veritabanı şifresi', $c['db']['pass'] === '');
$check('Ortam adı belirtilmezse "development"', $c['app']['env'] === 'development');
$check('Eksik bölümler varsayılanla dolar (integrations.timeout)', isset($c['integrations']['timeout']));

echo "config.php ÖNCELİĞİ\n";
$clean(); $dirs[] = $d = $make("<?php return ['db' => ['host' => '10.0.0.5', 'port' => 3307, 'name' => 'benim_db', 'user' => 'pelin', 'pass' => 'x', 'charset' => 'utf8mb4'], 'app' => ['debug' => true]];");
$c = Config::load($d);
$check('config.php varsa o okunur (benim_db)', $c['db']['name'] === 'benim_db' && $c['db']['port'] === 3307);
$check('Eski config.php\'de auth bölümü yoksa varsayılan gelir', $c['auth']['cookie_name'] === 'kt_token');

echo "ORTAM DEĞİŞKENİ config'i EZER\n";
$clean(); putenv('DB_NAME=kampus_takas_temiz'); putenv('DB_PORT=3310'); putenv('COOKIE_SECURE=true'); putenv('APP_DEBUG=0');
$c = Config::load($d);
$check('DB_NAME ortam değişkeni config.php\'yi ezer', $c['db']['name'] === 'kampus_takas_temiz');
$check('DB_PORT sayıya çevrilir (3310)', $c['db']['port'] === 3310);
$check('COOKIE_SECURE=true → true', $c['auth']['cookie_secure'] === true);
$check('APP_DEBUG=0 → false', $c['app']['debug'] === false);
$check('Tanımsız değişken config değerine dokunmaz (DB_HOST 10.0.0.5)', $c['db']['host'] === '10.0.0.5');

echo "BOŞ ŞİFRE\n";
$clean(); putenv('DB_PASS=');
$c = Config::load($d);
$check('DB_PASS="" bilerek boş şifre olarak uygulanır', $c['db']['pass'] === '');
$clean(); putenv('DB_PASS=  gizli123  ');
$check('Şifrenin başındaki/sonundaki boşluk silinir', Config::load($d)['db']['pass'] === 'gizli123');

echo ".env DOSYASI\n";
$clean(); $dirs[] = $d2 = $make(null, "# açıklama\nDB_NAME=envden_gelen\nDB_PASS=\"tirnakli sifre\"\nAPP_ENV=production\nAPP_DEBUG=1\nkucuk_harf=yok\n");
$c = Config::load($d2);
$check('.env dosyasındaki DB_NAME okunur', $c['db']['name'] === 'envden_gelen');
$check('Tırnak içindeki değerin tırnakları atılır', $c['db']['pass'] === 'tirnakli sifre');
$check('APP_ENV=production → debug ZORLA kapalı (APP_DEBUG=1 olsa bile)', $c['app']['env'] === 'production' && $c['app']['debug'] === false);
$check('Küçük harfli anahtar yok sayılır', getenv('kucuk_harf') === false);

echo "SUNUCU DEĞİŞKENİ .env'DEN ÖNCELİKLİ\n";
$clean(); putenv('DB_NAME=sunucudaki');
$check('Sunucuda tanımlı DB_NAME .env\'deki değeri ezer', Config::load($d2)['db']['name'] === 'sunucudaki');

echo "GİZLİ ANAHTAR DEPODA DEĞİL\n";
$root = dirname(__DIR__, 2);
$ignore = (string) @file_get_contents("$root/.gitignore");
$check('.gitignore: .env dosyaları', str_contains($ignore, '.env'));
$check('.gitignore: backend/config/config.php', str_contains($ignore, 'backend/config/config.php'));
$check('.env.example\'da hiçbir anahtarın değeri yok', !preg_match('/^(CLOUDINARY_URL|BREVO_API_KEY|GEMINI_API_KEY|DB_PASS)=\S+/m', (string) file_get_contents("$root/backend/.env.example")));
$check('backend/.htaccess tarayıcı erişimini kapatıyor (.env okunamaz)', str_contains((string) file_get_contents("$root/backend/.htaccess"), 'Require all denied'));

echo "SÜRÜM (Hafta 15)\n";
$vd = sys_get_temp_dir() . "/kt_surum_" . getmypid(); @mkdir($vd);
$check('VERSION dosyası anlamsal sürüm (ANA.ARA.YAMA)', (bool) preg_match('/^\d+\.\d+\.\d+$/', Config::version($root)));
$check('Config::load sürümü ayara koyar', Config::load("$root/backend")['app']['version'] === Config::version($root));
$check('VERSION dosyası yoksa "geliştirme" (site çalışmaya devam eder)', Config::version($vd) === 'geliştirme');
file_put_contents("$vd/VERSION", "bir-sürüm\n");
$check('Bozuk VERSION → "geliştirme"', Config::version($vd) === 'geliştirme');
file_put_contents("$vd/VERSION", " 2.1.0-rc.1 \n");
$check('Ön sürüm eki (2.1.0-rc.1) ve boşluklar kabul', Config::version($vd) === '2.1.0-rc.1');
@unlink("$vd/VERSION"); @rmdir($vd);
putenv('GIT_COMMIT=ABCDEF1234567'); $check('GIT_COMMIT kısaltılır (7 karakter, küçük harf)', Config::load($d2)['app']['commit'] === 'abcdef1');
putenv('GIT_COMMIT=<script>'); $check('Geçersiz commit değeri yok sayılır', Config::load($d2)['app']['commit'] === null);
putenv('GIT_COMMIT');

// Temizlik
$clean();
foreach ($dirs as $d) { @unlink("$d/.env"); @unlink("$d/config/config.php"); @unlink("$d/config/config.example.php"); @rmdir("$d/config"); @rmdir($d); }

echo PHP_EOL . ($fail === 0 ? "Tüm ayar testleri başarılı ✔ ($total/$total)" : "$fail test BAŞARISIZ ✘") . PHP_EOL;
exit($fail === 0 ? 0 : 1);
