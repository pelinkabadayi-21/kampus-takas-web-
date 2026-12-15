<?php
/**
 * SON SÜRÜM KONTROLÜ VE ETİKETLEME HAZIRLIĞI (Hafta 15)
 *
 * "v1.0.0" etiketini atmadan önce sürümün gerçekten hazır olduğunu tek komutla kontrol eder:
 *   1) Sürüm tutarlılığı : VERSION dosyası = CHANGELOG'daki son sürüm = README'deki sürüm
 *   2) Git durumu         : kaydedilmemiş değişiklik yok, etiket zaten var mı, nereyi gösteriyor
 *   3) Dağıtım kontrolü   : scripts/kontrol.php (eklentiler, migration, izinler, gizli anahtar taraması)
 *   4) Bütün testler      : tests/calistir.php (birim + entegrasyon + uçtan uca + final senaryosu)
 * Hepsi geçerse etiketleme komutlarını yazar. Etiketi kendisi ATMAZ: son kararı geliştirici verir.
 *
 * Kullanım:
 *   php backend/scripts/surum.php
 *   php backend/scripts/surum.php --site=http://localhost/kampus-takas-web-
 *   php backend/scripts/surum.php --hizli          # testleri atla (sadece sürüm ve git kontrolü)
 *
 * Çıkış kodu: 0 = etiketlemeye hazır, 1 = hazır değil.
 */
if (PHP_SAPI !== 'cli') exit('Sadece komut satırından çalışır.');
require __DIR__ . '/../src/bootstrap.php';

$root  = dirname(__DIR__, 2);
$hizli = in_array('--hizli', $argv, true);
$site  = 'http://localhost/kampus-takas-web-';
foreach ($argv as $a) if (str_starts_with($a, '--site=')) $site = rtrim(substr($a, 7), '/');

$hata = 0; $uyari = 0;
$sonuc = function (string $durum, string $metin) use (&$hata, &$uyari) {
    $isaret = ['ok' => '✔', 'uyari' => '⚠', 'hata' => '✘'][$durum];
    if ($durum === 'hata') $hata++;
    if ($durum === 'uyari') $uyari++;
    echo "  $isaret $metin\n";
};

echo "Kampüs Takas – son sürüm kontrolü\n" . str_repeat('=', 60) . "\n";

// ---------------------------------------------------------------- 1) Sürüm tutarlılığı
echo "1. SÜRÜM TUTARLILIĞI\n";
$surum = Config::version($root);
$etiket = "v$surum";
$surum === 'geliştirme'
    ? $sonuc('hata', 'VERSION dosyası yok veya biçimi bozuk (ör. 1.0.0 olmalı)')
    : $sonuc('ok', "VERSION: $surum → etiket $etiket");

$changelog = (string) @file_get_contents("$root/CHANGELOG.md");
if (!preg_match('/^## \[(\d+\.\d+\.\d+[^\]]*)\]/m', $changelog, $m)) {
    $sonuc('hata', 'CHANGELOG.md yok veya "## [1.0.0] – tarih" biçiminde sürüm başlığı yok');
} else {
    $m[1] === $surum ? $sonuc('ok', "CHANGELOG.md son sürüm: {$m[1]}")
                     : $sonuc('hata', "CHANGELOG.md son sürüm {$m[1]}, VERSION $surum – ikisi aynı olmalı");
}
str_contains((string) @file_get_contents("$root/README.md"), $etiket)
    ? $sonuc('ok', "README.md $etiket sürümünü anıyor")
    : $sonuc('uyari', "README.md'de $etiket geçmiyor (Haftalık ilerleme / Sürümler bölümü)");

// ---------------------------------------------------------------- 2) Git durumu
echo "2. GIT DURUMU\n";
$git = function (string $args) use ($root): ?string {
    $out = []; $code = 0;
    exec('git -C ' . escapeshellarg($root) . " $args 2>&1", $out, $code);
    return $code === 0 ? rtrim(implode("\n", $out)) : null;
};
$head = $git('rev-parse --short HEAD');
if ($head === null) {
    $sonuc('uyari', 'Git bulunamadı veya bu klasör bir Git deposu değil (ZIP ile indirilmiş olabilir); etiketleme GitHub\'dan yapılır');
} else {
    $dal = $git('rev-parse --abbrev-ref HEAD');
    $sonuc($dal === 'main' ? 'ok' : 'uyari', "Dal: $dal · son commit: $head");
    $kirli = $git('status --porcelain');
    $kirli === '' ? $sonuc('ok', 'Kaydedilmemiş değişiklik yok')
                  : $sonuc('hata', "Kaydedilmemiş değişiklik var – önce commit edin:\n      " . str_replace("\n", "\n      ", $kirli));
    $etiketCommit = $git("rev-list -n 1 --abbrev-commit $etiket");
    if ($etiketCommit === null) {
        $sonuc('ok', "$etiket etiketi henüz yok (atılmaya hazır)");
    } elseif (str_starts_with($git('rev-parse HEAD') ?? '', $git("rev-list -n 1 $etiket") ?? '-')) {
        $sonuc('ok', "$etiket etiketi zaten bu commit'te ($etiketCommit)");
    } else {
        $sonuc('hata', "$etiket etiketi başka bir commit'i gösteriyor ($etiketCommit). Aynı etiket iki kez kullanılmaz: VERSION'ı artırın (ör. 1.0.1)");
    }
}

// ---------------------------------------------------------------- 3–4) Dağıtım kontrolü ve testler
$calistir = function (string $baslik, string $betik, array $args) use ($root, $sonuc): void {
    echo "$baslik\n";
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$root/$betik");
    foreach ($args as $a) $cmd .= ' ' . escapeshellarg($a);
    $out = []; $code = 0;
    exec("$cmd 2>&1", $out, $code);
    $ozet = array_values(array_filter($out, fn($l) => preg_match('/SONUÇ|Toplam:|Kural kapsamı|Atlanan/u', $l)));
    foreach ($ozet as $l) echo "      " . trim($l) . "\n";
    $code === 0 ? $sonuc('ok', "$betik geçti") : $sonuc('hata', "$betik başarısız (ayrıntı için tek başına çalıştırın)");
};
if ($hizli) {
    echo "3–4. DAĞITIM KONTROLÜ VE TESTLER\n";
    $sonuc('uyari', '--hizli: dağıtım kontrolü ve testler atlandı');
} else {
    $calistir('3. DAĞITIM KONTROLÜ', 'backend/scripts/kontrol.php', ["--url=$site"]);
    $calistir('4. BÜTÜN TESTLER (final senaryosu dahil)', 'backend/tests/calistir.php', ["--site=$site"]);
}

// ---------------------------------------------------------------- Sonuç
echo str_repeat('=', 60) . "\n";
if ($hata) {
    echo "SONUÇ: Etiketlemeye HAZIR DEĞİL ($hata hata, $uyari uyarı)\n";
    exit(1);
}
echo "SONUÇ: $etiket etiketlemeye hazır ✔" . ($uyari ? " ($uyari uyarı)" : '') . "\n\n";
echo "Etiketlemek için:\n";
echo "  git tag -a $etiket -m \"Kampüs Takas $etiket – final sürüm\"\n";
echo "  git push origin $etiket\n";
echo "Sonra GitHub → Releases → \"Draft a new release\" → $etiket → CHANGELOG'daki $surum notlarını yapıştır.\n";
exit(0);
