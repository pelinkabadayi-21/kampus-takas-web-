<?php
/**
 * HAFTALIK ÖZET – ZAMANLANMIŞ GÖREV (Hafta 12)
 *
 * Geçen haftanın (pazartesi–pazar) ilan/işlem özetini yöneticilere site içi bildirim ve
 * (e-posta servisi açıksa) e-posta olarak gönderir.
 * Aynı hafta için bir kez gönderir; zamanlayıcı her gün çalıştırsa bile tekrar etmez (stat_reports tablosu).
 *
 * Elle:        php backend/scripts/haftalik_ozet.php
 * Belli hafta: php backend/scripts/haftalik_ozet.php 2026-11-30
 * Zorla:       php backend/scripts/haftalik_ozet.php 2026-11-30 --force
 *
 * Zamanlama:
 *  - Windows (XAMPP): Görev Zamanlayıcı → her pazartesi 09:00 →
 *      C:\xampp\php\php.exe C:\xampp\htdocs\kampus-takas-web-\backend\scripts\haftalik_ozet.php
 *  - Linux: crontab →  0 9 * * 1  php /yol/backend/scripts/haftalik_ozet.php
 *  - Render ücretsiz planda zamanlayıcı yok: yönetici, İstatistikler sayfasındaki "Haftalık özeti gönder" butonunu kullanır.
 */
if (PHP_SAPI !== 'cli') exit('Sadece komut satırından çalışır.');
require __DIR__ . '/../src/bootstrap.php';
Env::load(__DIR__ . '/../.env');
date_default_timezone_set('Europe/Istanbul');
$configFile = file_exists(__DIR__ . '/../config/config.php') ? __DIR__ . '/../config/config.php' : __DIR__ . '/../config/config.example.php';
$config = require $configFile;
$config['integrations'] = ($config['integrations'] ?? []) + Integrations::defaults();

$pdo = Database::connect($config['db']);
$integrations = new Integrations($config['integrations'], fn() => $pdo);
$service = new StatsService(new StatsRepository($pdo), new NotificationRepository($pdo), $integrations->mailer());

$week  = $argv[1] ?? null;
if ($week === '--force') $week = null;
$force = in_array('--force', $argv, true);
try {
    $r = $service->weeklySummary($week, $force);
    if ($r['sent']) {
        echo "Gönderildi: {$r['period_start']} – {$r['period_end']} · {$r['recipients']} yönetici · {$r['emails']} e-posta\n{$r['text']}\n";
    } else {
        echo "Gönderilmedi: {$r['reason']} ({$r['period_start']} – {$r['period_end']})\n";
    }
} catch (ValidationException $e) {
    fwrite(STDERR, 'Hata: ' . $e->getMessage() . "\n");
    exit(1);
}
