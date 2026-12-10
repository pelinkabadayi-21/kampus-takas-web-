<?php
/**
 * SINIR VE HATA SENARYOLARI TESTİ (Hafta 13)
 *
 * Her kuralın tam sınırını dener: sınırın bir altı, tam sınır, bir üstü.
 * Ayrıca hatalı/beklenmedik girdileri (boş, sadece boşluk, liste, joker karakter, kesirli puan) dener.
 * Hafta 13'te bu testlerle bulunan ve düzeltilen hatalar: B1–B5 (docs/hata-listesi.md).
 *
 * Geçici test kullanıcıları oluşturur, sonunda siler.
 * Kullanım: php backend/tests/sinir_test.php
 */
if (PHP_SAPI !== 'cli') exit('Sadece komut satırından çalışır.');
require __DIR__ . '/../src/bootstrap.php';
$root   = dirname(__DIR__);
$config = file_exists("$root/config/config.php") ? require "$root/config/config.php" : require "$root/config/config.example.php";
$pdo    = Database::connect($config['db']);

$fail = 0; $total = 0;
$check = function (string $name, bool $ok, $got = null) use (&$fail, &$total) {
    $total++; echo ($ok ? "  ✔ " : "  ✘ ") . $name . (!$ok && $got !== null ? '  → bulunan: ' . json_encode($got, JSON_UNESCAPED_UNICODE) : '') . PHP_EOL;
    if (!$ok) $fail++;
};
/** Hata fırlatırsa hatayı, fırlatmazsa null döndürür */
$err = function (callable $fn): ?ValidationException { try { $fn(); return null; } catch (ValidationException $e) { return $e; } };
$ok  = fn(callable $fn) => $err($fn) === null;

$users    = new UserRepository($pdo);
$listings = new ListingRepository($pdo);
$cats     = new CategoryRepository($pdo);
$lsvc     = new ListingService($listings, $cats, new ImageService($listings, sys_get_temp_dir() . '/kt_sinir'));
$osvc     = new TradeOfferService(new TradeOfferRepository($pdo), $listings);
$msvc     = new MessageService(new MessageRepository($pdo), $listings);
$catId    = (int) $cats->all()[0]['id'];
$s = time() . random_int(100, 999);
$a = $users->create(['full_name' => 'Sınır Test A', 'email' => "sinir_a$s@test.example.com", 'password' => 'Parola123', 'is_verified' => 1]);
$b = $users->create(['full_name' => 'Sınır Test B', 'email' => "sinir_b$s@test.example.com", 'password' => 'Parola123', 'is_verified' => 1]);
$c = $users->create(['full_name' => 'Sınır Test C', 'email' => "sinir_c$s@test.example.com", 'password' => 'Parola123', 'is_verified' => 1]);
$A = ['id' => $a, 'role' => 'ogrenci', 'is_verified' => 1];
$C = ['id' => $c, 'role' => 'ogrenci', 'is_verified' => 1];
$B = ['id' => $b, 'role' => 'ogrenci', 'is_verified' => 1];
$n = 0;
$mk = function (array $d) use ($lsvc, $A, $catId, &$n) {
    $n++;
    return $lsvc->create($d + ['category_id' => $catId, 'listing_type' => 'bagis', 'title' => "Sınır ilanı $n"], $A);
};

try {
    // ============================================================ İLAN
    echo "İLAN BAŞLIĞI (K1: 3–120 karakter)\n";
    $check('2 karakter → red', $err(fn() => $mk(['title' => 'Ab'])) !== null);
    $check('3 karakter → kabul (alt sınır)', $ok(fn() => $mk(['title' => 'Abc'])));
    $check('120 karakter → kabul (üst sınır)', $ok(fn() => $mk(['title' => 'Kitap ' . str_repeat('a', 114)])));
    $check('121 karakter → red', $err(fn() => $mk(['title' => 'Kitap ' . str_repeat('a', 115)])) !== null);
    $check('"   Ab   " (boşluklar silinince 2) → red', $err(fn() => $mk(['title' => '   Ab   '])) !== null);
    $check('Sadece boşluk → red', $err(fn() => $mk(['title' => '      '])) !== null);
    $check('Türkçe harfler karakter sayılır: "Çığ" (3) → kabul', $ok(fn() => $mk(['title' => 'Çığ'])));

    echo "BÜYÜK HARF (K8: 6 ve daha fazla harf tamamen büyükse red)\n";
    $check('"USB 64 GB" (3 harf) → kabul', $ok(fn() => $mk(['title' => 'USB 64 GB'])));
    $check('"ABCDE 12" (5 harf) → kabul (sınırın altı)', $ok(fn() => $mk(['title' => 'ABCDE 12'])));
    $check('"ABCDEF" (6 harf) → red (tam sınır)', $err(fn() => $mk(['title' => 'ABCDEF'])) !== null);
    $check('Türkçe büyük harf "İĞNE ŞİŞ" → red', $err(fn() => $mk(['title' => 'İĞNE ŞİŞ'])) !== null);
    $check('Aynısı küçük "iğne şiş" → kabul', $ok(fn() => $mk(['title' => 'iğne şiş'])));

    echo "FİYAT (K2: 0–100.000 ₺, satışta zorunlu)\n";
    $sale = fn($p) => fn() => $mk(['listing_type' => 'satis', 'price' => $p]);
    $check('0 ₺ → kabul', $ok($sale(0)));
    $check('-1 ₺ → red', $err($sale(-1)) !== null);
    $check('100.000 ₺ → kabul (üst sınır)', $ok($sale(100000)));
    $check('100.000,01 ₺ → red', $err($sale(100000.01)) !== null);
    $check('"abc" → red', $err($sale('abc')) !== null);
    $check('Satışta boş fiyat → red', $err($sale('')) !== null);
    $check('Bağışta fiyat yazılsa da kaydedilmez', $mk(['listing_type' => 'bagis', 'price' => 50])['price'] === null);
    $check('12,345 → 12,35 olarak yuvarlanır', (float) $mk(['listing_type' => 'satis', 'price' => 12.345])['price'] === 12.35);

    echo "AÇIKLAMA (en fazla 2000)\n";
    $check('2000 karakter → kabul', $ok(fn() => $mk(['description' => str_repeat('a', 2000)])));
    $check('2001 karakter → red', $err(fn() => $mk(['description' => str_repeat('a', 2001)])) !== null);

    // ============================================================ ARAMA
    echo "ARAMA – Hata B1 (LIKE joker karakterleri)\n";
    $mk(['title' => 'Yüzde 50% indirimli kitap']);
    $mk(['title' => 'Alt_çizgili defter']);
    $find = fn(string $q) => array_column($listings->search(['user_id' => $a, 'q' => $q, 'limit' => 50]), 'title');
    $check('"%" araması sadece içinde % olan ilanı bulur (eskiden HEPSİNİ buluyordu)', $find('%') === ['Yüzde 50% indirimli kitap'], $find('%'));
    $check('"_" araması sadece içinde _ olan ilanı bulur', $find('_') === ['Alt_çizgili defter'], $find('_'));
    $check('"50%" araması doğru ilanı bulur', $find('50%') === ['Yüzde 50% indirimli kitap']);
    $check('Kaçırma karakteri "!" da harfi harfine aranır', $find('!') === []);
    $check('Normal arama bozulmadı ("defter")', $find('defter') === ['Alt_çizgili defter']);
    $check('SQL enjeksiyonu denemesi sadece metin olarak aranır', $find("' OR 1=1 --") === []);
    $check('Hata B5: Boşluklu arama kırpılır ("  defter  ")', $find('  defter  ') === ['Alt_çizgili defter']);
    $check('escapeLike: "a%b_c!" → "a!%b!_c!!"', ListingRepository::escapeLike('a%b_c!') === 'a!%b!_c!!');

    echo "SAYFALAMA SINIRLARI\n";
    $check('limit=0 → en az 1 ilan döner', count($listings->search(['user_id' => $a, 'limit' => 0])) === 1);
    $check('limit=999 → en fazla 50', count($listings->search(['user_id' => $a, 'limit' => 999, 'status' => 'hepsi'])) <= 50);
    $check('offset=-5 → 0 kabul edilir (hata yok)', count($listings->search(['user_id' => $a, 'offset' => -5])) > 0);
    $check('Bilinmeyen sıralama → varsayılan (hata yok)', count($listings->search(['user_id' => $a, 'sort' => 'DROP TABLE'])) > 0);

    // ============================================================ GİRDİ BİÇİMİ
    echo "LİSTE GÖNDERİLEN ALANLAR – Hata B2\n";
    $e = $err(fn() => Request::assertScalars(['listing_id' => 5, 'body' => ['merhaba']]));
    $check('{"body": ["merhaba"]} → 422 ve hangi alan olduğu söylenir (eskiden "Array" kaydediliyordu)',
        $e && $e->getCode() === 422 && isset($e->errors['body']) && !isset($e->errors['listing_id']));
    $check('Tek değerli alanlar geçer (metin, sayı, true, null)', $ok(fn() => Request::assertScalars(['a' => 'x', 'b' => 3, 'c' => true, 'd' => null])));
    $_GET = ['q' => ['a'], 'category_id' => '2', 'x' => 'yok'];
    $e = $err(fn() => Request::query(['q', 'category_id']));
    $check('?q[]=a → 422 (eskiden PHP uyarısı ve boş sonuç)', $e && isset($e->errors['q']));
    $_GET = ['q' => 'kitap', 'category_id' => '2', 'x' => 'yok'];
    $check('Request::query sadece izin verilen parametreleri alır', Request::query(['q', 'category_id']) === ['q' => 'kitap', 'category_id' => '2']);
    $_GET = [];

    echo "PUAN – Hata B3 (R3: 1–5 tam sayı)\n";
    $int = (new ReflectionMethod(ReviewController::class, 'intOrZero'));
    $r = fn($v) => $int->invoke(null, $v);
    $check('5 → 5, "3" → 3', $r(5) === 5 && $r('3') === 3);
    $check('4.5 → reddedilir (eskiden sessizce 4 oluyordu)', $r(4.5) === 0);
    $check('"5 yıldız" → reddedilir (eskiden 5 oluyordu)', $r('5 yıldız') === 0);
    $check('true / null / "" → reddedilir', $r(true) === 0 && $r(null) === 0 && $r('') === 0);

    // ============================================================ TEKLİF
    echo "TEKLİF TUTARI (T8: satışta fiyatın yarısından az olamaz) – Hata B4\n";
    $l99 = $mk(['title' => 'Doksan dokuz liralık ürün', 'listing_type' => 'satis', 'price' => 99]);
    $offer = fn($amount) => fn() => $osvc->create(['listing_id' => $l99['id'], 'offered_amount' => $amount], $B);
    $e = $err($offer(49.49));
    $check('99 ₺ ilana 49,49 ₺ → red', $e !== null);
    $check('Hata mesajı gerçek sınırı yazar: "49,50 ₺" (eskiden "50 ₺" yazıyordu)', $e && str_contains($e->errors['offered_amount'] ?? '', '49,50 ₺'), $e?->errors);
    $check('-1 ₺ → red', $err($offer(-1)) !== null);
    $check('100.000,01 ₺ → red', $err($offer(100000.01)) !== null);
    $check('Not 256 karakter → red', $err(fn() => $osvc->create(['listing_id' => $l99['id'], 'offered_amount' => 60, 'note' => str_repeat('n', 256)], $B)) !== null);
    $check('49,50 ₺ → kabul (tam sınır)', $ok($offer(49.50)));
    $l100 = $mk(['title' => 'Yüz liralık ürün', 'listing_type' => 'satis', 'price' => 100]);
    $e = $err(fn() => $osvc->create(['listing_id' => $l100['id'], 'offered_amount' => 49.99], $B));
    $check('100 ₺ ilanda mesaj tam sayı kalır: "50 ₺"', $e && str_contains($e->errors['offered_amount'] ?? '', '(50 ₺)'), $e?->errors);
    $check('100 ₺ ilana 50 ₺ → kabul', $ok(fn() => $osvc->create(['listing_id' => $l100['id'], 'offered_amount' => 50], $B)));
    $check('Kendi ilanına teklif → red', $err(fn() => $osvc->create(['listing_id' => $l100['id'], 'offered_amount' => 80], $A)) !== null);
    $check('Olmayan ilana teklif → 404', ($e = $err(fn() => $osvc->create(['listing_id' => 999999999, 'offered_amount' => 80], $B))) && $e->getCode() === 404);

    // ============================================================ MESAJ
    echo "MESAJ (M1: 1–2000 karakter)\n";
    $send = fn($body) => fn() => $msvc->send((int) $l100['id'], $B, null, $body);
    $check('Boş mesaj → red', $err($send('')) !== null);
    $check('Sadece boşluk/satır sonu → red', $err($send("   \n\t ")) !== null);
    $check('2001 karakter → red', $err($send(str_repeat('m', 2001))) !== null);
    $check('2000 karakter → kabul', $ok($send(str_repeat('m', 2000))));
    $check('Olmayan ilana mesaj → 404', ($e = $err(fn() => $msvc->send(999999999, $B, null, 'Merhaba'))) && $e->getCode() === 404);

    // ============================================================ DAHA ÖNCE TESTİ OLMAYAN KURALLAR
    // Hafta 13'te kural kapsam matrisi çıkarıldığında bu kuralların otomatik testi olmadığı görüldü.
    echo "HATA SENARYOLARI – daha önce testi olmayan kurallar\n";
    $check('M2: Kişi kendine mesaj gönderemez', $err(fn() => $msvc->send((int) $l100['id'], $A, $a, 'Kendime not')) !== null);
    $closed = $mk(['title' => 'Kaldırılmış ilan', 'listing_type' => 'satis', 'price' => 40]);
    $lsvc->update($closed['id'], ['status' => 'kaldirildi'], $A);
    $check('M5: Kaldırılmış ilanda yeni konuşma başlatılamaz', $err(fn() => $msvc->send((int) $closed['id'], $C, null, 'Duruyor mu?')) !== null);
    $check('T1: Kaldırılmış ilana teklif verilemez', $err(fn() => $osvc->create(['listing_id' => $closed['id'], 'offered_amount' => 40], $C)) !== null);
    $swap = $mk(['title' => 'Takaslık hesap makinesi', 'listing_type' => 'takas']);
    $check('T3: Takas ilanına ne ilan ne tutar önerilirse red', $err(fn() => $osvc->create(['listing_id' => $swap['id']], $C)) !== null);
    $bOwn = $lsvc->create(['category_id' => $catId, 'title' => 'B kişisinin kitabı', 'listing_type' => 'bagis'], $B);
    $check('T4: Başkasının ilanı karşılık olarak önerilemez', $err(fn() => $osvc->create(['listing_id' => $swap['id'], 'offered_listing_id' => $bOwn['id']], $C)) !== null);
    $gift = $mk(['title' => 'Bağışlık defter seti', 'listing_type' => 'bagis']);
    $gid = $osvc->create(['listing_id' => $gift['id'], 'offered_amount' => 500], $C);
    $check('T3: Bağış ilanına yazılan tutar kaydedilmez', $osvc->get($gid)['offered_amount'] === null);
    $check('T6: Teklifi sadece teklif veren geri çekebilir (403)', ($e = $err(fn() => $osvc->cancel($gid, $A))) && $e->getCode() === 403);
    $check('T6: Teklifi ilan sahibi dışındaki kişi kabul edemez (403)', ($e = $err(fn() => $osvc->accept($gid, $B))) && $e->getCode() === 403);
    $osvc->accept($gid, $A); $osvc->complete($gid, $A);
    $check('K5: Tamamlanan ilan tekrar yayına alınamaz', $err(fn() => $lsvc->update($gift['id'], ['status' => 'aktif'], $A)) !== null);
    $check('K4: Başkasının ilanını silemez (403)', ($e = $err(fn() => $lsvc->delete($swap['id'], $C))) && $e->getCode() === 403);
    $flood = $mk(['title' => 'Mesaj sınırı ilanı']);
    for ($i = 0; $i < 10; $i++) $msvc->send((int) $flood['id'], $C, null, "Mesaj $i");
    $check('M6: Dakikada 11. mesaj engellenir (flood koruması)', $err(fn() => $msvc->send((int) $flood['id'], $C, null, 'Mesaj 11')) !== null);

    // ============================================================ KAYIT / PAROLA
    echo "KAYIT VE PAROLA\n";
    $pp = fn($p) => AuthService::passwordProblem($p, 'ornek@test.example.com');
    $check('7 karakter → red', $pp('Abcde12') !== null);
    $check('8 karakter → kabul', $pp('Abcdef12') === null);
    $check('72 bayt → kabul', $pp(str_repeat('a', 70) . '12') === null);
    $check('73 bayt → red (bcrypt 72 baytı aşanı görmez)', $pp(str_repeat('a', 71) . '12') !== null);
    $check('Türkçe harfle 37 karakter = 74 bayt → red (sınır bayt olarak ölçülür)', $pp(str_repeat('ş', 36) . '1') !== null);
    $check('Sadece harf → red, sadece rakam → red', $pp('abcdefgh') !== null && $pp('12345678') !== null);
    $check('E-postanın @ öncesiyle aynı parola → red', AuthService::passwordProblem('ornek123', 'ornek123@test.example.com') !== null);
} finally {
    // Test kullanıcılarını sil (ilanları, teklifleri, mesajları CASCADE ile silinir)
    $users->delete($a); $users->delete($b); $users->delete($c);
}
echo PHP_EOL . ($fail ? "$fail / $total test BAŞARISIZ" : "Tüm sınır ve hata senaryosu testleri başarılı ✔ ($total/$total)") . PHP_EOL;
exit($fail ? 1 : 0);
