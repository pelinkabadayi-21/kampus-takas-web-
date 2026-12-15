# Hata Listesi (Düzeltilen ve Bilinen Hatalar)

Projede bulunan hatalar, nasıl bulunduğu, nedeni, düzeltmesi ve **tekrar çıkmasını engelleyen test** (regresyon testi).
Hafta 13'te test yazarken bulunan hatalar **B1–B5**, önceki haftalarda bulunan ve düzeltilenler **Ö1–Ö12** olarak numaralandı.

Durum: ✅ düzeltildi ve testi var · 🟡 düzeltildi, otomatik testi yok (elle denendi) · ⚠️ bilinen, açık

---

## Hafta 13'te bulunan hatalar

| # | Hata | Etki | Nasıl bulundu | Düzeltme | Regresyon testi | Durum |
|---|---|---|---|---|---|---|
| **B1** | Arama kutusuna `%` veya `_` yazınca **bütün ilanlar** geliyordu | Yanlış arama sonucu; "50%" araması alakasız ilanları da getiriyordu | Sınır testi: `sinir_test` → "ARAMA" | `ListingRepository::escapeLike()` ile `%`, `_`, `!` kaçırılıyor, sorguda `LIKE ? ESCAPE '!'` | `sinir_test` (5 kontrol), `e2e_test` | ✅ |
| **B2** | Bir alan **liste** olarak gönderilince (`{"body": ["merhaba"]}` veya `?q[]=a`) PHP listeyi `"Array"` yazısına çeviriyordu | Veritabanına **"Array"** yazan mesaj ve teklif notu kaydediliyordu; aramada PHP uyarısı | Hata senaryosu testi (beklenmeyen girdi) + sunucu günlüğündeki `Array to string conversion` uyarısı | `Request::json()` ve `Request::query()` her alanın tek değer olduğunu kontrol ediyor; liste gelirse hangi alan olduğu yazılarak **422** dönüyor | `sinir_test` (4 kontrol), `e2e_test` (2 kontrol) | ✅ |
| **B3** | Değerlendirmede **4,5** puan sessizce **4**, `"5 yıldız"` sessizce **5** olarak kaydediliyordu | Kullanıcının verdiği puan habersizce değişiyordu (R3 delinmiş) | Sınır testi: puan için 1, 5, 4.5, metin, `true` | `ReviewController::intOrZero()` sadece tam sayıyı kabul ediyor; diğerleri "Puan 1-5 arası olmalı" ile reddediliyor | `sinir_test` (4), `e2e_test` (1) | ✅ |
| **B4** | T8 hata mesajı sınırı yuvarlıyordu: 99 ₺'lik ilanda "**50 ₺**'den az olamaz" yazıyor ama **49,50 ₺**'yi kabul ediyordu | Mesaj ile kural çelişiyordu; kullanıcı yanlış yönlendiriliyordu | Sınır testi: tam sınır (49,50) ve bir altı (49,49) | Kuruşlu sınırlarda mesaj iki ondalıkla yazılıyor ("49,50 ₺"), tam sayılarda değişmedi ("50 ₺") | `sinir_test` (3) | ✅ |
| **B5** | Başında/sonunda boşluk olan arama (`"  defter  "`) **hiçbir şey** bulmuyordu | Telefonda otomatik eklenen boşlukla arama boş dönüyordu | B1'i test ederken eski kodla çalıştırılan sınır testinde ortaya çıktı | Arama metni `trim()` ile kırpılıyor; sadece boşluksa filtre uygulanmıyor | `sinir_test` (1) | ✅ |

### B2'nin adım adım ayıklanması (öğrenci bölümü)

1. **Belirti:** Sınır testlerini yazarken "beklenmedik girdi" olarak mesaj metnini liste (`["merhaba"]`) gönderdim. Beklenen 422'ydi, gelen **201 Created** oldu.
2. **Yeniden üretme:** Aynı isteği yerel sunucuya `curl` ile attım:
   `POST /api/messages {"listing_id":5,"body":["merhaba"]}` → 201, dönen mesajın `body` alanı **"Array"**. Yani veritabanına gerçekten "Array" yazılmıştı.
3. **Kanıt toplama:** Sunucu günlüğünde `PHP Warning: Array to string conversion in MessageController.php on line 32` vardı. Aynı istek teklif notu için de denendi: `TradeOfferService.php line 67`, not = "Array".
4. **Kök neden:** Denetleyiciler JSON'dan gelen değeri `(string) $d['body']` ile metne çeviriyor. PHP bir listeyi metne çevirince hata vermiyor, sadece uyarı yazıp **"Array"** sonucunu veriyor. Hata tek bir yerde değil, JSON okuyan **her** uçta olabilirdi.
5. **Düzeltme yeri seçimi:** Her denetleyiciye ayrı kontrol eklemek yerine, bütün JSON'un geçtiği **tek yere**, `Request::json()`'a kontrol eklendi. Adres çubuğu parametreleri için de `Request::query()` yazıldı. İlan arama, istatistik ve yapay zekâ uçları bunu kullanacak şekilde değiştirildi.
6. **Doğrulama:** Önce testi yazıp eski kodda kırıldığını gördüm (`e2e_test`: *"Liste olarak gönderilen mesaj → 422 … bulunan: success:true"*). Düzeltmeden sonra aynı test geçti; diğer 360+ kontrol de geçmeye devam etti (başka bir şey bozulmadı).
7. **Regresyon:** Test kalıcı olarak `sinir_test.php` ve `e2e_test.php` içinde duruyor; hata tekrar çıkarsa test kırılır.

### Eski kodla / yeni kodla test sonucu

| Test | Eski kod (düzeltmeden önce) | Yeni kod |
|---|---|---|
| `sinir_test.php` | ✘ `%` araması 13 ilanın hepsini buldu · ✘ `_` araması hepsini buldu · ✘ `"  defter  "` hiçbir şey bulmadı · ardından eksik metot yüzünden durdu | ✔ 75/75 |
| `e2e_test.php` | **5 / 30 kırık:** B2 (mesaj "Array" kaydedildi), B3 (4,5 puan kabul edildi), B1 (`%` → 25/25 ilan), B2 (`?q[]=a` → 200) | ✔ 30/30 |

---

## Önceki haftalarda bulunan ve düzeltilen hatalar

| # | Hafta | Hata | Düzeltme | Durum |
|---|---|---|---|---|
| Ö1 | 6 | Öğrenci kuralı K8 (büyük harf başlık), "USB 64 GB" gibi kısaltmalı başlıkları da reddediyordu | Kural en az **6 harf** içeren başlıklara uygulanıyor (rakamlar harf sayılmıyor) | ✅ `ogrenci_test`, `sinir_test` |
| Ö2 | 8 | `config.js`'te API adresi `localhost`'a sabitti; site canlıda API'ye ulaşamıyordu | Adres sayfanın kendi konumundan hesaplanıyor | 🟡 canlı sitede elle denendi |
| Ö3 | 8 | `backend/config`, `src`, `tests` klasörleri tarayıcıdan açılabiliyordu | `backend/.htaccess` → `Require all denied` | 🟡 tarayıcıda elle denendi |
| Ö4 | 8 | Gelen kutusu sorgusu (`GROUP BY CASE …`) MySQL'in `ONLY_FULL_GROUP_BY` modunda hata verebilirdi | Takma adla gruplama | ✅ `offer_message_test` |
| Ö5 | 8 | Değerlendirme, takas tamamlanmadan yapılabiliyordu | R1: sadece tamamlanan takas | ✅ `offer_message_test` |
| Ö6 | 8 | Proje kök adresi klasör listesi gösteriyordu | Kökteki `index.php` siteye yönlendiriyor | 🟡 elle denendi |
| Ö7 | 9 | Migration 014'ün açıklamasındaki `;` işaretini `migrate.php` SQL sanıyordu (XAMPP'te kurulum hata verdi) | Açıklamalarda `;` kullanılmıyor | ✅ her kurulumda çalışan `migrate.php` |
| Ö8 | 9 | Entegrasyon testi Windows'ta olmayan `/dev/null` dosyasını kullanıyordu | Windows'ta `NUL` | ✅ `api_integration_test` (XAMPP'te geçti) |
| Ö9 | 10 | Render'da yapay zekâ önerisi hep "kural tabanlı" geliyordu: Gemini 401 | Ortam değişkenindeki boşluk/satır sonu siliniyor; anahtar parmak izi eklendi; asıl neden geçersiz anahtardı, yenilendi | ✅ `api_integration_test` ("boşluk ve satır sonu silindi") |
| Ö10 | 11 | Okul adresi başına saatte 3 kod sınırı, öğrencinin kendi tekrar denemelerini de engelliyordu | Sınır 5'e çıkarıldı, hesap başına günlük sınır ayrı | ✅ `dogrulama_test` |
| Ö11 | 12 | Site önceki dönemde yokken özet "önceki döneme göre +46" gibi yanıltıcı artış yazıyordu | İlk ilan tarihine bakılıyor; "önceki dönemde veri yok" | ✅ `istatistik_test` |
| Ö12 | 12 | Telefonda grafiğin son iki tarih etiketi üst üste biniyordu | Son etiket öncekine çok yakınsa yazılmıyor | 🟡 telefon genişliğinde ekran görüntüsüyle denendi |

---

## Bilinen hatalar ve sınırlar (açık)

| # | Konu | Açıklama | Neden şimdilik bırakıldı |
|---|---|---|---|
| A1 | Veritabanı sıfırlanması | Ücretsiz Render planında veritabanı her açılışta örnek veriyle sıfırlanıyor | Kalıcı veritabanı ücretli; ders için örnek veri yeterli |
| A2 | Okul e-postası mezuniyetten sonra | Doğrulama 1 yıl geçerli (V8), ama okulun öğrenci bilgi sistemiyle bağlantı yok | Okul sistemine erişim yok |
| A3 | Spam klasörü | Brevo e-postaları ücretsiz gönderen adresi nedeniyle Spam'e düşebiliyor | Kendi alan adı gerekiyor |
| A4 | Zamanlanmış görev | Render ücretsiz planında haftalık özet otomatik çalışmıyor (butonla gönderiliyor) | Ücretsiz planda cron yok |
| A5 | Fiyatta virgül | Fiyat alanına klavyeyle "12,5" yazılırsa sunucu reddeder (sayı kutusu tarayıcıda zaten noktaya çevirir) | Formdaki sayı kutusu bunu engellediği için kullanıcıya yansımıyor |
| A6 | Satır kapsamı | XAMPP'te Xdebug/PCOV yok; kapsam iş kuralı üzerinden ölçülüyor | Kurulum ders kapsamı dışında |
| A7 | SQLite düzeneği | CHECK kısıtı testi (`chk_listing_title_len`) sadece MySQL'de çalışır | MySQL'de geçiyor; geliştirme ortamındaki sınırlama |
| A8 | Eşzamanlı kabul (Hafta 15 final kontrolü) | Teklif kabulünde "ilan hâlâ aktif mi" kontrolü transaction'dan önce yapılıyor. Aynı ilana gelen iki teklif **aynı anda** kabul edilirse ikisi de geçebilir | Tek ilan sahibinin iki butona aynı milisaniyede basması gerekir; düzeltme (`SELECT … FOR UPDATE` ile kontrolü transaction içine almak) final sürümünden sonra yapılacak: son gün büyük değişiklik yapılmadı |
| A9 | Anonim sayfalarda konsol mesajı (Hafta 15) | Giriş yapmadan açılan her sayfada `/auth/me` 401 döner ve tarayıcı konsolunda "Failed to load resource" yazar | Beklenen davranış (giriş yok); kullanıcıya görünmez, işlevi etkilemez |
| A10 | XAMPP'te 404 sayfası | `404.html` stil dosyasını kök adresten (`/frontend/…`) yükler; XAMPP alt klasöründe stilsiz görünür | Canlı sunucuda (kök adres) doğru çalışıyor |
