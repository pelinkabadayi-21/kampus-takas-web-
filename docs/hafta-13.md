# Hafta 13 – Test ve Hata Ayıklama

## Haftanın amacı
Projenin kritik kurallarını testlerle güvenceye almak, hataları bulup düzeltmek ve belgelemek. PDF'teki teknik çalışmalar şöyle karşılandı:

- **Kritik iş kuralları için birim testleri:** İstatistik, doğrulama, yapay zekâ ve harici API servisleri sahte bağımlılıklarla (sahte e-posta, sahte yapay zekâ, sahte saat) tek başına test ediliyor.
- **Temel entegrasyon / uçtan uca test:** Servisler gerçek MySQL ile test ediliyor. Yeni `e2e_test.php` çalışan siteye gerçek HTTP istekleri atıyor: kayıt → doğrulama → ilan → teklif → mesaj → kabul → tamamla → değerlendirme → istatistik → çıkış.
- **Sınır ve hata senaryoları:** Yeni `sinir_test.php` her kuralın tam sınırını, bir altını ve bir üstünü, boş/bozuk/beklenmeyen girdiyi ve yetkisiz erişimi deniyor (75 kontrol).
- **Hata ayıklama ve düzeltme:** Testler 5 gerçek hata buldu (B1–B5). Hepsi düzeltildi, her birine regresyon testi eklendi.

**Teslim edilenler:** test dosyaları · test sonuç raporu ([test-sonuc-raporu.md](test-sonuc-raporu.md)) · düzeltilen hata listesi ([hata-listesi.md](hata-listesi.md)).

## Bu hafta eklenen / değişen dosyalar

| Katman | Dosya | Ne yapar |
|---|---|---|
| **Test** | `tests/sinir_test.php` (yeni, 75 kontrol) | Sınır ve hata senaryoları: başlık 2/3/120/121, fiyat 0/−1/100.000/100.000,01, açıklama 2000/2001, K8 5–6 harf, arama `%` `_` boşluk ve SQL enjeksiyonu, sayfalama, liste girdisi, ondalık puan, T8 tam sınırı, mesaj 1–2000, parola 7/8/72/73 bayt, yetkisiz silme/kabul/iptal. Önceden testi olmayan M2, M5, M6, T1, T3, T4, T6, K4, K5 kuralları |
| | `tests/e2e_test.php` (yeni, 30 kontrol) | Uçtan uca HTTP akışı (curl + çerez). Site çalışmıyorsa "atlandı" der, testi kırmaz |
| | `tests/calistir.php` (yeni) | Bütün testleri tek komutla çalıştırır, katmana göre sayar, kural kapsamını hesaplar, `--rapor` ile `docs/test-sonuc-raporu.md` yazar |
| | `tests/kapsam.php` (yeni) | 61 iş kuralının hangi testte, hangi kontrolle denendiği (kapsam haritası) |
| **Düzeltme** | `Core/Request.php` | B2: `assertScalars()` ve `query()` – liste olarak gelen alan 422 ile reddediliyor |
| | `Repositories/ListingRepository.php` | B1: `escapeLike()` + `LIKE ? ESCAPE '!'` · B5: arama metni `trim()` |
| | `Controllers/ReviewController.php` | B3: `intOrZero()` – puan sadece tam sayı |
| | `Services/TradeOfferService.php` | B4: T8 mesajında kuruşlu sınır doğru yazılıyor |
| | `Controllers/ListingController.php`, `StatsController.php`, `AiController.php` | Adres çubuğu ve form girdisi `Request::query()` / `assertScalars()` üzerinden |
| **Belge** | `docs/hata-listesi.md`, `docs/test-sonuc-raporu.md` | Hata listesi (B1–B5, önceki haftalardan Ö1–Ö12, bilinen açık konular) ve otomatik test raporu |
| **Araç** | `hafta13-test.bat` (sadece yerel) | XAMPP'te MySQL ve Apache'yi kontrol edip bütün testleri çalıştırır |

## Test piramidi

| Katman | Dosya | Kontrol | Ne test eder | Hız |
|---|---|---|---|---|
| **Birim** | `istatistik`, `dogrulama`, `ai`, `api_integration` | 230 | Tek servis; dış dünya sahte (bellek içi veritabanı, sahte e-posta/yapay zekâ/saat) | < 3 sn |
| **Entegrasyon** | `crud`, `auth`, `listing`, `offer_message`, `ogrenci`, `sinir` | 135 | Servis + gerçek MySQL: kurallar, CHECK, yabancı anahtar, transaction | ~4 sn |
| **Uçtan uca** | `e2e` | 30 | Çalışan siteye HTTP: yönlendirici, çerez, yetki, JSON, durum kodları | ~23 sn |

Altta çok ve hızlı test, üstte az ve yavaş test var. Uçtan uca test az ama "parçalar birlikte çalışıyor mu" sorusunu sadece o cevaplıyor (B2'yi en net o gösterdi).

## Hangi senaryolar test edildi, neden?
- **Mutlu yol:** Normal kullanım çalışıyor mu (ilan aç, teklif ver, kabul et, tamamla).
- **Sınır değerleri:** Hatalar çoğunlukla sınırda çıkar (`<` yerine `<=`). Her sınırın kendisi ve bir yanı denendi: başlık 3 ✔ / 2 ✘, 120 ✔ / 121 ✘; fiyat 100.000 ✔ / 100.000,01 ✘; 99 ₺'lik ilanda teklif 49,50 ✔ / 49,49 ✘.
- **Hatalı ve beklenmeyen girdi:** Boş metin, sadece boşluk, harf yerine sayı, ondalık puan, liste gönderilen alan, `%` ve `_` içeren arama, SQL enjeksiyonu denemesi.
- **Yetki:** Başkasının ilanını silme, teklifi teklif verenin kabul etmesi, giriş yapmadan istatistik, öğrencinin yönetici işlemi.
- **Durum geçişleri:** Kapalı ilana teklif/mesaj, tamamlanan ilanı tekrar açma, aynı ilana ikinci bekleyen teklif.
- **Kötüye kullanım:** Dakikada 11. mesaj, kilitlenen hesap.

Seçim ölçütü: **en çok zarar verecek yer** (para, yetki, veri bütünlüğü) ve **en çok hata çıkan yer** (sınırlar, kullanıcı girdisi).

## Bulunan ve düzeltilen hatalar (özet)

| # | Hata | Düzeltme |
|---|---|---|
| **B1** | Aramaya `%` veya `_` yazınca bütün ilanlar geliyordu | `LIKE` özel karakterleri kaçırılıyor |
| **B2** | Liste olarak gönderilen alan veritabanına `"Array"` olarak yazılıyordu | `Request` tek noktada kontrol ediyor, 422 |
| **B3** | 4,5 puan sessizce 4 kaydediliyordu | Sadece tam sayı kabul |
| **B4** | T8 mesajı "50 ₺" diyor ama 49,50 ₺'yi kabul ediyordu | Mesajda kuruşlu sınır |
| **B5** | Başında/sonunda boşluk olan arama hiçbir şey bulmuyordu | Arama metni kırpılıyor |

Ayrıntı (nasıl bulundu, neden, regresyon testi), B2'nin adım adım ayıklanması ve önceki haftalarda düzeltilen 12 hata: **[hata-listesi.md](hata-listesi.md)**.

**Eski kodla / yeni kodla:** Testler önce düzeltmeden önceki kodla çalıştırıldı: `sinir_test` arama bölümünde kırıldı, `e2e_test` 30 kontrolden 5'inde kırıldı. Düzeltmeden sonra ikisi de tamamen geçti; eski testlerin hiçbiri bozulmadı.

## Kapsam
- **Kural kapsamı:** 61 iş kuralından **59'u otomatik testle geçiyor (%97)**. Kalan 2'si (A1, A7) arayüz davranışı; tarayıcıda elle deneniyor. Kapsam matrisi test raporunda.
- **Neden %100 kod kapsamı hedeflenmedi:** Kapsam bir satırın *çalıştığını* ölçer, *doğru* olduğunu değil. Son %10–20 için hata mesajı metni, getter, HTML gibi az riskli satırlara çok emek gerekir. Biz kapsamı iş kuralı ve sınır üzerinden ölçtük.

## Kurulum ve çalıştırma
1. XAMPP'te MySQL ve Apache açık olmalı (`hafta13-test.bat` ikisini de kontrol edip gerekirse açıyor).
2. Bütün testler + rapor:
   ```bash
   php backend/tests/calistir.php --rapor
   ```
   veya proje klasöründe **`hafta13-test.bat`**'a çift tıkla → sonuç `hafta13-test-sonucu.txt`, rapor `docs/test-sonuc-raporu.md`.
3. Tek tek: `php backend/tests/sinir_test.php` · `php backend/tests/e2e_test.php` (başka adres: `php backend/tests/e2e_test.php https://kampus-takas.onrender.com/api`).
4. Gerçek dış servisleri de denemek için `--canli` (`.env` anahtarları gerekir).

## Gösterilecek ilerleme
1. `hafta13-test.bat` → konsolda 11 dosya, **395 kontrol geçti, 0 kırık**, kural kapsamı %97.
2. `docs/test-sonuc-raporu.md` → piramit tablosu, dosya tablosu, kapsam matrisi.
3. Sitede B1: ilan aramasına `%` yaz → artık "sonuç yok" (önceden bütün ilanlar).
4. Sitede B5: aramaya `  defter  ` yaz → defter ilanları geliyor.
5. `docs/hata-listesi.md` → B2'nin adım adım ayıklanması.

## Test sonucu
XAMPP'te (PHP 8.2.12, MariaDB 10.4.32, Windows) `calistir.php --rapor` ile, 11.12.2026:

| Dosya | Katman | Sonuç |
|---|---|---|
| istatistik_test | birim | 67/67 |
| dogrulama_test | birim | 65/65 |
| ai_test | birim | 55/55 |
| api_integration_test | birim | 43/43 |
| crud_test | entegrasyon | 10/10 |
| auth_test | entegrasyon | 12/12 |
| listing_test | entegrasyon | 13/13 |
| offer_message_test | entegrasyon | 18/18 |
| ogrenci_test | entegrasyon | 7/7 |
| sinir_test | entegrasyon | 75/75 |
| e2e_test | uçtan uca | 30/30 |
| **Toplam** | | **395 geçti, 0 kırık · 31,2 sn** |

## Yapay zekâ kullanımı
Claude şu işlerde kullanıldı:
- Hangi kuralların sınırlarının test edileceğinin listelenmesi ve test iskeletinin taslağı.
- Uçtan uca testin curl/çerez kısmının ve test çalıştırıcının (rapor üretimi) taslağı.
- Hata kayıtlarının (sunucu uyarısı, test çıktısı) yorumlanmasında yardım.

Bulunan her hata **önce testle gerçekten üretildi**, sonra düzeltildi, sonra aynı testin geçtiği görüldü. Testlerin beklenen değerleri kural tablolarından elle yazıldı; yapay zekânın "doğru" dediği bir sonuç test edilmeden kabul edilmedi.

---

## Öğrencinin kendi geliştirdiği bölümler

### 1. Kendi yazdığım testler (`sinir_test.php`)
- **T8 tam sınırı:** 99 ₺'lik ilanda 49,49 ✘ / 49,50 ✔, 100 ₺'lik ilanda mesaj "50 ₺". Bu test B4'ü buldu.
- **Arama:** `%`, `_`, `50%`, `!`, SQL enjeksiyonu metni, boşluklu arama. B1 ve B5'i buldu.
- **Liste girdisi:** `{"body": ["merhaba"]}` ve `?q[]=a`. B2'yi buldu.
- **Puan:** 1, 5, 4.5, `"5 yıldız"`, `true`. B3'ü buldu.
- **Parola:** 7/8/72/73 bayt ve Türkçe karakterin bayt uzunluğu (`ş` 2 bayt).
- **Testi olmayan kurallar:** M2, M5, M6, T1, T3, T4, T6, K4, K5.

### 2. Bir hatanın adım adım ayıklanması: B2
Belirti (201 yerine 422 bekleniyordu) → yeniden üretme (`curl`, mesaj "Array") → kanıt (sunucu günlüğünde `Array to string conversion`) → kök neden (`(string)` dönüşümü listeyi "Array" yapıyor) → düzeltme yeri (her denetleyici yerine tek nokta: `Request`) → doğrulama (eski kodda kırılan test yeni kodda geçti, diğer testler bozulmadı) → regresyon testi kalıcı. Tam metin: [hata-listesi.md](hata-listesi.md#b2nin-adım-adım-ayıklanması-öğrenci-bölümü).

---

## Sözlü sınav hazırlık notları

**1) Birim test ile entegrasyon testi arasındaki fark nedir?**
Birim test tek bir parçayı yalnız başına dener; veritabanı, e-posta gibi dış şeyleri sahtesiyle değiştiririm, o yüzden hızlıdır ve hata nerede hemen belli olur. Entegrasyon testi parçaları birlikte dener, mesela servis gerçek MySQL ile çalışıyor mu. Uçtan uca test de siteye gerçekten istek atıp baştan sona akışı dener. Birim "bu fonksiyon doğru mu", entegrasyon "bunlar birlikte çalışıyor mu" sorusunu cevaplar.

**2) Hangi senaryoları test ettin, neden?**
Önce mutlu yolu, sonra her kuralın sınırını: başlık 3 geçer 2 geçmez, 120 geçer 121 geçmez gibi. Boş, bozuk ve beklenmeyen girdiyi, bir de yetkiyi, yani başkasının ilanını silmeyi denedim. Bunları seçtim çünkü hatalar en çok sınırlarda ve kullanıcı girdisinde çıkıyor, zarar da en çok yetki ve parayla ilgili yerlerde oluyor.

**3) Bir edge case örneği ver.**
T8 kuralı: satılık ilanda teklif fiyatın yarısından az olamaz. 99 ₺'lik ilanda sınır 49,50. Tam 49,50'yi ve bir kuruş altını, 49,49'u denedim. Kural doğru çalışıyordu ama mesaj "50 ₺'den az olamaz" diyordu, yani kullanıcıya yanlış sınır söylüyordu. Bunu düzelttim. Bir başka örnek: aramaya `%` yazınca bütün ilanların gelmesi.

**4) Bulduğun hatayı nasıl ayıkladın?**
Mesajı liste olarak gönderince 422 beklerken 201 geldi. Önce curl ile aynı isteği tekrar attım, mesajın "Array" diye kaydedildiğini gördüm. Sunucu günlüğünde "Array to string conversion" uyarısı vardı. Sebep, kodun gelen değeri metne çevirmesiydi; PHP listeyi metne çevirince "Array" yazıyor. Kontrolü her uca ayrı ayrı değil, bütün isteklerin geçtiği Request sınıfına ekledim. Eski kodda kırılan test yeni kodda geçti, diğer testler de bozulmadı.

**5) Neden %100 kapsam hedeflenmez?**
Çünkü kapsam sadece satırın çalıştığını gösterir, doğru çalıştığını değil. Hiçbir şeyi kontrol etmeyen bir test de kapsamı artırır. Son kısımlar da hata mesajı, getter gibi az riskli yerler; oraya test yazmak çok emek ister, az hata bulur. Ben kapsamı iş kuralı üzerinden ölçtüm: 61 kuralın 59'u otomatik testli, kalan 2'si arayüzde elle deneniyor.

## Teorik kavramlar (kısa)
- **Birim testi:** En küçük parçayı (fonksiyon, servis) dış bağımlılıkları sahteyle değiştirerek tek başına test etmek. Hızlı, hatanın yerini net gösterir.
- **Entegrasyon testi:** Birden fazla parçayı (servis + veritabanı, istemci + sunucu) birlikte test etmek. Parçalar arası uyumsuzluğu yakalar.
- **Uçtan uca test:** Sistemi kullanıcı gibi dışarıdan, baştan sona denemek.
- **Edge case (uç durum):** Sınırda veya beklenmeyen girdi: tam sınır değeri, boş değer, çok uzun metin, özel karakter, yanlış tür.
- **Regresyon:** Düzeltilmiş bir hatanın ya da çalışan bir özelliğin sonradan tekrar bozulması. Her düzeltmeye kalıcı test eklenerek önlenir; testler her değişiklikte yeniden çalıştırılır.
- **Test kapsamı:** Testlerin kodun / kuralların ne kadarını denediği. Satır kapsamı, dal kapsamı, kural kapsamı gibi türleri var; yüksek kapsam tek başına kalite göstermez.

## Kaçınılan sık hatalar
- **Sadece mutlu yolu test etmek:** `sinir_test` tamamen sınır, hata ve yetki senaryolarından oluşuyor; 5 hatanın hepsi mutlu yolda değil, sınırda bulundu.
- **Testleri sona bırakmak:** Her haftanın kendi testi vardı (Hafta 4'ten beri); bu hafta onlar tek komutla çalışan bir pakete toplandı. Hatalarda önce test yazıldı, sonra düzeltildi.
- **Hataları belgelememek:** Her hata için belirti, nasıl bulunduğu, neden, düzeltme ve regresyon testi `hata-listesi.md`'de. Önceki haftalarda düzeltilenler de (Ö1–Ö12) geriye dönük eklendi.

## Bilinen sınırlar
- Satır kapsamı ölçülmüyor (XAMPP'te Xdebug/PCOV yok); kapsam kural bazında.
- `e2e_test` çalışan bir site ister; Apache kapalıysa "atlandı" der.
- Gerçek dış servis testi (`api_canli_test`) varsayılan pakette yok, `--canli` ile çalışıyor; sebep: kota harcamasın ve internet yokken kırılmasın.
- Arayüz davranışları (A1, A7, grafikler, mobil görünüm) tarayıcıda elle test ediliyor; otomatik tarayıcı testi yok.
