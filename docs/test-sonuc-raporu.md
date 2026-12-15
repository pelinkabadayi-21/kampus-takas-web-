# Test Sonuç Raporu

> Bu dosya `php backend/tests/calistir.php --rapor` komutuyla **otomatik** üretildi. Elle düzenlemeyin; testleri yeniden çalıştırın.

| | |
|---|---|
| Tarih | 16.12.2026 00:19 |
| Ortam | PHP 8.3.6 · Linux · mysql 10.11.14-MariaDB-0ubuntu0.24.04.1 |
| Sonuç | ✅ **Bütün testler geçti** |
| Kontroller | 468 geçti · 0 kırık |
| Süre | 5.8 sn |
| Kural kapsamı | 59 / 61 kural otomatik testle geçiyor (%97) · 2 kural elle test ediliyor |

## Test piramidi

| Katman | Dosya | Kontrol | Ne test eder |
|---|---|---|---|
| birim | 5 | 259 | Tek servis; sahte e-posta/yapay zekâ/saat, bellek içi veritabanı |
| entegrasyon | 6 | 135 | Servis + gerçek MySQL (kurallar, CHECK, FK, toplu işlem) |
| uçtan uca | 2 | 74 | Çalışan siteye HTTP istekleri (tarayıcının yaptığı akış) |

## Dosyalar

| Dosya | Katman | Konu | ✔ | ✘ | Süre | Durum |
|---|---|---|---|---|---|---|
| `istatistik_test.php` | birim | İstatistik hesapları (Hafta 12) | 67 | 0 | 0.1 sn | ✅ geçti |
| `dogrulama_test.php` | birim | Öğrenci doğrulama (Hafta 11) | 65 | 0 | 1.0 sn | ✅ geçti |
| `ai_test.php` | birim | Yapay zekâ önerisi (Hafta 10) | 55 | 0 | 0.0 sn | ✅ geçti |
| `api_integration_test.php` | birim | Harici API istemcisi, Cloudinary, Brevo (Hafta 9) | 43 | 0 | 2.1 sn | ✅ geçti |
| `config_test.php` | birim | Ayarlar ve ortam değişkenleri (Hafta 14) | 29 | 0 | 0.0 sn | ✅ geçti |
| `crud_test.php` | entegrasyon | Veritabanı CRUD, CHECK, FK, CASCADE (Hafta 4) | 10 | 0 | 0.2 sn | ✅ geçti |
| `auth_test.php` | entegrasyon | Kayıt, giriş, kilit, roller (Hafta 5) | 12 | 0 | 0.4 sn | ✅ geçti |
| `listing_test.php` | entegrasyon | İlan kuralları ve fotoğraf (Hafta 6) | 13 | 0 | 0.3 sn | ✅ geçti |
| `offer_message_test.php` | entegrasyon | Mesaj, teklif, değerlendirme (Hafta 7–8) | 18 | 0 | 0.3 sn | ✅ geçti |
| `ogrenci_test.php` | entegrasyon | Öğrenci kuralları (Hafta 4–7) | 7 | 0 | 0.2 sn | ✅ geçti |
| `sinir_test.php` | entegrasyon | Sınır ve hata senaryoları (Hafta 13) | 75 | 0 | 0.3 sn | ✅ geçti |
| `e2e_test.php` | uçtan uca | Kayıttan değerlendirmeye HTTP akışı (Hafta 13) | 30 | 0 | 0.5 sn | ✅ geçti |
| `senaryo_test.php` | uçtan uca | Final demo senaryosu: 11 modül birlikte (Hafta 15) | 44 | 0 | 0.5 sn | ✅ geçti |

## Kural kapsam matrisi

Her iş kuralının hangi testte, hangi kontrolle denendiği. Durum bu çalıştırmanın gerçek çıktısından okunur.

| Kural | Modül | Açıklama | Test | Durum |
|---|---|---|---|---|
| **K1** | İlan | Başlık 3–120, açıklama ≤ 2000 karakter | `sinir_test` — 3 karakter → kabul (alt sınır) | ✅ geçiyor |
| **K2** | İlan | Satışta fiyat zorunlu, 0–100.000 ₺, bağışta fiyat yok | `sinir_test` — 100.000,01 ₺ → red | ✅ geçiyor |
| **K3** | İlan | Aktif ilan sınırı | `listing_test` — Doğrulanmamış öğrenci 4. ilanı açamadı | ✅ geçiyor |
| **K4** | İlan | Sadece sahibi/yönetici değiştirir ve siler | `sinir_test` — K4: Başkasının ilanını silemez | ✅ geçiyor |
| **K5** | İlan | Durum geçişleri; tamamlanan ilan tekrar açılmaz | `sinir_test` — K5: Tamamlanan ilan tekrar yayına alınamaz | ✅ geçiyor |
| **K6** | İlan | Aynı başlıkta iki aktif ilan olmaz | `listing_test` — Aynı başlıkta ikinci aktif ilan engellendi | ✅ geçiyor |
| **K7** | İlan | Yapay zekâ fiyatını kullanıcı yazamaz | `listing_test` — Kullanıcı yapay zekâ fiyatını yazamadı | ✅ geçiyor |
| **K8** | İlan | ÖĞRENCİ: başlık tamamen büyük harf olamaz | `sinir_test` — "ABCDEF" (6 harf) → red (tam sınır) | ✅ geçiyor |
| **M1** | Mesaj | Mesaj 1–2000 karakter, boşluk kırpılır | `sinir_test` — Sadece boşluk/satır sonu → red | ✅ geçiyor |
| **M2** | Mesaj | Kendine mesaj gönderilemez | `sinir_test` — M2: Kişi kendine mesaj gönderemez | ✅ geçiyor |
| **M3** | Mesaj | Konuşma ilana bağlı, taraflardan biri ilan sahibi | `offer_message_test` — Mesaj ilan sahibine gitti | ✅ geçiyor |
| **M4** | Mesaj | İlan sahibi konuşma başlatamaz | `offer_message_test` — İlan sahibi konuşma başlatamaz | ✅ geçiyor |
| **M5** | Mesaj | Kapalı ilanda yeni konuşma başlamaz | `sinir_test` — M5: Kaldırılmış ilanda yeni konuşma başlatılamaz | ✅ geçiyor |
| **M6** | Mesaj | Dakikada en fazla 10 mesaj | `sinir_test` — M6: Dakikada 11. mesaj engellenir | ✅ geçiyor |
| **M7** | Mesaj | Konuşmayı sadece iki taraf okur; okundu işareti | `offer_message_test` — Konuşmayı üçüncü kişi okuyamaz | ✅ geçiyor |
| **T1** | Teklif | Sadece aktif ilana, kendi ilanı dışına teklif | `sinir_test` — T1: Kaldırılmış ilana teklif verilemez | ✅ geçiyor |
| **T2** | Teklif | Aynı ilana tek bekleyen teklif | `offer_message_test` — Aynı ilana ikinci bekleyen teklif engellendi | ✅ geçiyor |
| **T3** | Teklif | Türe göre teklif (satış/takas/bağış) | `sinir_test` — T3: Takas ilanına ne ilan ne tutar önerilirse red | ✅ geçiyor |
| **T4** | Teklif | Karşılık ilan teklif verenin olmalı | `sinir_test` — T4: Başkasının ilanı karşılık olarak önerilemez | ✅ geçiyor |
| **T5** | Teklif | Tutar 0–100.000 ₺, not ≤ 255 | `sinir_test` — Not 256 karakter → red | ✅ geçiyor |
| **T6** | Teklif | Kim neyi yapabilir (kabul/geri çekme) | `sinir_test` — T6: Teklifi sadece teklif veren geri çekebilir | ✅ geçiyor |
| **T7** | Teklif | Kabul tek toplu işlemde, diğer teklifler kapanır | `offer_message_test` — Kabul: diğer bekleyen teklif otomatik "red" | ✅ geçiyor |
| **T8** | Teklif | ÖĞRENCİ: satışta fiyatın yarısından az teklif olmaz | `sinir_test` — 49,50 ₺ → kabul (tam sınır) | ✅ geçiyor |
| **R1** | Değerlendirme | Sadece tamamlanan takas | `offer_message_test` — R1: Tamamlanmamış takas değerlendirilemez | ✅ geçiyor |
| **R2** | Değerlendirme | Sadece takasın tarafları | `offer_message_test` — R2: Takasın tarafı olmayan değerlendiremez | ✅ geçiyor |
| **R3** | Değerlendirme | Puan 1–5 tam sayı | `sinir_test` — 4.5 → reddedilir | ✅ geçiyor |
| **R4** | Değerlendirme | Bir takas bir kez değerlendirilir | `offer_message_test` — R4: Aynı takas ikinci kez değerlendirilemez | ✅ geçiyor |
| **E1** | E-posta | Önemli olaylarda e-posta | `api_integration_test` — E1: offer.accepted | ✅ geçiyor |
| **E2** | E-posta | Kullanıcı e-postayı kapatabilir | `api_integration_test` — E2: E-posta bildirimini kapatan | ✅ geçiyor |
| **E3** | E-posta | E-posta hatası işlemi bozmaz | `api_integration_test` — E3: Brevo zaman aşımına uğradı | ✅ geçiyor |
| **E4** | E-posta | Kullanıcı metni HTML olarak çalışmaz | `api_integration_test` — E4: Kullanıcının yazdığı başlık | ✅ geçiyor |
| **E5** | E-posta | ÖĞRENCİ: kullanıcıya saatte en fazla 5 e-posta | `api_integration_test` — İlk 5 e-posta gönderildi, 6. ve 7. engellendi | ✅ geçiyor |
| **A1** | Yapay zekâ | Öneri sadece öneri, kullanıcı değiştirebilir | İlan Ver formunda öneri uygulandıktan sonra alanlar elle değiştirilebiliyor (arayüz davranışı) | 🖐 elle |
| **A2** | Yapay zekâ | Önerilen fiyatı sunucu yazar | `ai_test` — A2: ilana yazılacak önerilen fiyatı sunucu verdi | ✅ geçiyor |
| **A3** | Yapay zekâ | Kişisel veri modele gitmez | `ai_test` — A3: telefon, e-posta ve bağlantı maskelendi | ✅ geçiyor |
| **A4** | Yapay zekâ | İlan metnindeki talimata uyulmaz | `ai_test` — A4: İlana gizlenmiş talimata | ✅ geçiyor |
| **A5** | Yapay zekâ | Çıktı doğrulanır (D1–D8) | `ai_test` — D1: kategori/fiyat alanı olmayan cevap | ✅ geçiyor |
| **A6** | Yapay zekâ | Saatte en fazla 20 öneri | `ai_test` — 21. istek reddedildi (429) | ✅ geçiyor |
| **A7** | Yapay zekâ | Kaynak, gerekçe ve güven gösterilir | İlan Ver öneri kartında kaynak/gerekçe/güven görünüyor (arayüz davranışı) | 🖐 elle |
| **D5** | Yapay zekâ | ÖĞRENCİ: fiyat kategori medyanının ¼–4 katı | `ai_test` — 25.000 ₺ önerisi 800 ₺ sınırına çekildi | ✅ geçiyor |
| **V1** | Doğrulama | Sadece okul e-postası | `dogrulama_test` — Gmail reddedildi | ✅ geçiyor |
| **V2** | Doğrulama | Kod özetli, 15 dk, tek kullanımlık | `dogrulama_test` — Veritabanında kodun kendisi YOK | ✅ geçiyor |
| **V3** | Doğrulama | 5 yanlış denemede iptal | `dogrulama_test` — 5. yanlışta kod iptal | ✅ geçiyor |
| **V4** | Doğrulama | Bekleme ve günlük/saatlik sınır | `dogrulama_test` — 60 sn dolmadan yeni kod istenemez | ✅ geçiyor |
| **V5** | Doğrulama | Bir okul e-postası tek hesap | `dogrulama_test` — Ayşe'nin doğruladığı adresle Zeynep doğrulayamaz | ✅ geçiyor |
| **V6** | Doğrulama | Doğrulanmamış hesap ilan/teklif/mesaj başlatamaz | `e2e_test` — Doğrulanmamış hesap ilan veremez → 403 | ✅ geçiyor |
| **V7** | Doğrulama | Okul e-postasıyla kayıt otomatik doğrulama değil | `dogrulama_test` — @bingol.edu.tr ile kayıt → is_verified = 0 | ✅ geçiyor |
| **V8** | Doğrulama | ÖĞRENCİ: doğrulama 365 gün geçerli | `dogrulama_test` — Süresi dolmuş doğrulama: oturum açıkken bile | ✅ geçiyor |
| **I1** | İstatistik | İşlem = kabul + tamamlanmış teklif | `istatistik_test` — Tamamlanan işlem = 6 | ✅ geçiyor |
| **I2** | İstatistik | Yönetici kayıtları sayılmaz | `istatistik_test` — Yeni ilan = 9 (yönetici ilanı | ✅ geçiyor |
| **I3** | İstatistik | Boş günler 0, kısmi hafta işaretli | `istatistik_test` — 10.12: hiçbir kayıt yok → 0 | ✅ geçiyor |
| **I4** | İstatistik | Ortalama yerine medyan | `istatistik_test` — Medyan fiyat = 120 | ✅ geçiyor |
| **I5** | İstatistik | Payda 0 → oran yok, az veri işareti | `istatistik_test` — Oran: payda 0 → değer yok | ✅ geçiyor |
| **I6** | İstatistik | Kişisel istatistik sadece kendi verisi | `istatistik_test` — Ayşe: 7 tamamlanmış işlem | ✅ geçiyor |
| **I7** | İstatistik | CSV: BOM, ayırıcı, formül enjeksiyonu | `istatistik_test` — Formül enjeksiyonu engellendi | ✅ geçiyor |
| **I8** | İstatistik | ÖĞRENCİ: en çok takas edilen kategori | `istatistik_test` — En çok takas edilen: Ders Kitabı | ✅ geçiyor |
| **G1** | Giriş | Parola bcrypt özeti olarak saklanır | `auth_test` — Parola düz metin değil | ✅ geçiyor |
| **G2** | Giriş | Parola 8–72 bayt, harf + rakam | `sinir_test` — 73 bayt → red | ✅ geçiyor |
| **G3** | Giriş | Hatalı denemede hesap kilidi | `auth_test` — hesap kilitlendi -> 429 | ✅ geçiyor |
| **G4** | Giriş | Kayıtta rol seçilemez | `auth_test` — Kayıtta rol gönderilse bile "ogrenci" oldu | ✅ geçiyor |
| **G5** | Giriş | Çıkışta oturum geçersiz olur | `e2e_test` — Çıkıştan sonra /auth/me → 401 | ✅ geçiyor |

## Neden %100 kod kapsamı hedeflenmedi?

- Kapsam, testlerin **kodun hangi satırlarını çalıştırdığını** ölçer; satırın **doğru** çalıştığını değil. %100 kapsamlı ama hiçbir şeyi kontrol etmeyen test yazılabilir.
- Son %10–20'yi kapsamak için hata mesajı metinleri, basit getter'lar, yönetici ekranının HTML'i gibi az riskli satırlara çok test yazmak gerekir; emek, bulduğu hataya değmez.
- Bu yüzden kapsamı **iş kuralı** üzerinden ölçtük: her kuralın sınırı ve hata durumu testli mi? Arayüz davranışı olan birkaç kural (A1, A7) tarayıcıda elle test edilir.
- XAMPP'te satır kapsamı ölçen Xdebug/PCOV kurulu değil; kurulursa `XDEBUG_MODE=coverage` ile satır kapsamı da alınabilir.
