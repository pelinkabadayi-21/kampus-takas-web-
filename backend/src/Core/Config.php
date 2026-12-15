<?php
/**
 * AYARLAR (Hafta 14 – dağıtım hazırlığı)
 *
 * Bütün betikler (API, migrate, seed, testler, zamanlanmış görev) ayarları TEK yerden, bu sınıftan alır.
 * Öncelik sırası (sonraki öncekini ezer):
 *   1) backend/config/config.php  (yoksa config.example.php – XAMPP varsayılanları)
 *   2) Ortam değişkenleri: sunucunun kendi ortamı (Render → Environment) veya backend/.env dosyası
 *
 * Böylece aynı kod hiç değiştirilmeden XAMPP'te, Docker'da veya başka bir sunucuda çalışır;
 * ortama özel her şey (veritabanı şifresi, API anahtarı, debug) koda değil ortama yazılır.
 */
class Config
{
    /** Ortam değişkeni → ayar yolu ve türü */
    private const ENV_MAP = [
        'DB_HOST'        => ['db', 'host', 'string'],
        'DB_PORT'        => ['db', 'port', 'int'],
        'DB_NAME'        => ['db', 'name', 'string'],
        'DB_USER'        => ['db', 'user', 'string'],
        'DB_PASS'        => ['db', 'pass', 'secret'],     // boş şifre (XAMPP) de geçerli bir değer
        'APP_DEBUG'      => ['app', 'debug', 'bool'],
        'ALLOWED_ORIGIN' => ['app', 'allowed_origin', 'string'],
        'COOKIE_SECURE'  => ['auth', 'cookie_secure', 'bool'],
    ];

    /** @param string|null $backendDir backend/ klasörü (varsayılan: bu dosyaya göre bulunur) */
    public static function load(?string $backendDir = null): array
    {
        $dir = $backendDir ?? dirname(__DIR__, 2);
        Env::load("$dir/.env");

        $file = is_file("$dir/config/config.php") ? "$dir/config/config.php" : "$dir/config/config.example.php";
        $c = require $file;

        // Eski config.php dosyalarında olmayan bölümler için varsayılanlar
        $c['app'] = ($c['app'] ?? []) + ['name' => 'Kampüs Takas', 'debug' => false, 'allowed_origin' => '*'];
        $c['auth'] = ($c['auth'] ?? []) + [
            'token_ttl_hours' => 8, 'cookie_name' => 'kt_token', 'cookie_secure' => false,
            'max_failed_logins' => 5, 'lock_minutes' => 15, 'student_email_domains' => [],
        ];
        $c['integrations'] = ($c['integrations'] ?? []) + Integrations::defaults();

        foreach (self::ENV_MAP as $key => [$section, $field, $type]) {
            if ($type === 'secret') {
                // getenv false → hiç tanımlı değil; "" → bilerek boş şifre
                $raw = getenv($key);
                if ($raw === false && !array_key_exists($key, $_ENV)) continue;
                $c[$section][$field] = trim((string) ($raw === false ? $_ENV[$key] : $raw));
                continue;
            }
            $v = Env::get($key);
            if ($v === '') continue;
            $c[$section][$field] = match ($type) {
                'int'  => (int) $v,
                'bool' => in_array(strtolower($v), ['1', 'true', 'evet', 'on', 'yes'], true),
                default => $v,
            };
        }

        // Ortam adı: production'da debug her zaman kapalı (hata ayrıntısı ziyaretçiye gösterilmez)
        $c['app']['env'] = Env::get('APP_ENV', $c['app']['env'] ?? 'development');
        if ($c['app']['env'] === 'production') $c['app']['debug'] = false;

        // Hafta 15: sürüm bilgisi. Tek kaynak depo kökündeki VERSION dosyası (Git etiketi v1.0.0 ile aynı olmalı).
        // GIT_COMMIT: canlıda hangi commit'in çalıştığı (Render RENDER_GIT_COMMIT'i start.sh ile .env'e yazar).
        $c['app']['version'] = self::version(dirname($dir));
        $commit = Env::get('GIT_COMMIT');
        $c['app']['commit'] = preg_match('/^[0-9a-f]{7,40}$/i', $commit) ? substr(strtolower($commit), 0, 7) : null;
        return $c;
    }

    /**
     * Hafta 15: Uygulama sürümü (anlamsal sürüm: ANA.ARA.YAMA, ör. 1.0.0).
     * VERSION dosyası yoksa veya biçimi bozuksa "geliştirme" döner; site yine çalışır.
     */
    public static function version(string $rootDir): string
    {
        $file = "$rootDir/VERSION";
        $v = is_file($file) ? trim((string) file_get_contents($file)) : '';
        return preg_match('/^\d+\.\d+\.\d+(-[0-9A-Za-z.]+)?$/', $v) ? $v : 'geliştirme';
    }
}
