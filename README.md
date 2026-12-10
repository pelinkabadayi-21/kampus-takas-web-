# 📚 Kampüs Takas

Kampüs içi ikinci el kitap ve eşya **ilan, takas ve mesajlaşma** platformu.

> Bilgisayar Uygulamaları I – Proje Tabanlı Ders · **P20 – Kampüs İkinci El Kitap ve Eşya Takas** · Zorluk: Orta

## Problem
Öğrenciler ders kitaplarını ve eşyalarını değerinde alıp satamıyor, çoğu çöpe gidiyor. Bu platform dairesel ekonomiye katkı sağlayarak hem tasarruf hem israfın azalmasını hedefler.

## Modüller
| Modül | Durum |
|---|---|
| Proje iskeleti, mimari, veri modeli | ✅ Hafta 3 |
| Veritabanı, migration, örnek veri, CRUD veri erişim katmanı | ✅ Hafta 4 |
| Kayıt / giriş, parola hash, oturum, rol tabanlı erişim (öğrenci/yönetici) | ✅ Hafta 5 |
| İlan oluşturma (form, fotoğraf yükleme, düzenleme, yayından kaldırma) | ✅ Hafta 6 |
| Kategori / arama / filtre | ✅ Hafta 4 + 6 |
| Mesajlaşma (gelen kutusu, sohbet, okundu bilgisi, spam/flood koruması) | ✅ Hafta 7 |
| Takas teklifi (durum makinesi: kabul/red/geri çek/tamamla/vazgeç) | ✅ Hafta 7 |
| Değerlendirme (yıldız + yorum, satıcı puanı) | ✅ Hafta 8 |
| Bildirim (olay tabanlı kanca, menü sayaçları) | ✅ Hafta 7 |
| Harici API: Cloudinary görsel depolama + Brevo e-posta bildirimi (hata, zaman aşımı, hız sınırı yönetimi) | ✅ Hafta 9 |
| Yapay zekâ: kategori ve fiyat önerisi (Gemini, çıktı doğrulama, kural tabanlı yedek, AI kullanım günlüğü) | ✅ Hafta 10 |
| Öğrenci doğrulama (okul e-postasına kod, erişim kısıtı, kötüye kullanım önleme, yıllık yenileme) | ✅ Hafta 11 |
| İlan/işlem istatistikleri (grafikler, CSV dışa aktarma, haftalık özet bildirimi) | ✅ Hafta 12 |
| Test ve hata ayıklama (birim, entegrasyon, uçtan uca, sınır testleri; tek komutla test raporu; hata listesi) | ✅ Hafta 13 |
| Bağış modu · Konum bazlı buluşma | 🟡 Bağış ilanı ve önerilen buluşma noktaları (Hafta 6) |

## Teknolojiler
- **Backend:** PHP 8 (katmanlı mimari, PDO), REST/JSON API
- **Veritabanı:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3, JavaScript (fetch API)
- **Harici servisler:** Cloudinary (görsel depolama), Brevo (e-posta), Google Gemini (yapay zekâ önerisi) — anahtarlar ortam değişkeninde
- **Ortam:** XAMPP, Git/GitHub

## Klasör Yapısı
```
backend/    PHP API  (Controllers → Services → Repositories)
  database/   migrations/, seeds/, migrate.php, schema.sql
  tests/      modül testleri (api_integration_test.php veritabanı sunucusu olmadan çalışır)
  .env.example  API anahtarlarının adları (gerçek .env GitHub'a yüklenmez)
frontend/   HTML/CSS/JS arayüz
docs/       ER diyagramı, mimari şema, güvenlik notu, haftalık raporlar
```
Ayrıntı: [docs/mimari.md](docs/mimari.md) · Veri modeli: [docs/er-diyagrami.md](docs/er-diyagrami.md)

## 🌐 Canlı Yayın (Render)

Proje Docker ile Render'da ücretsiz yayınlanır. Tek konteynerde PHP 8.2 + Apache + MariaDB çalışır (`Dockerfile`, `docker/start.sh`).

1. https://render.com → **GitHub ile kayıt ol** ve Render'a bu depoya erişim izni ver.
2. **+ New → Web Service** → `kampus-takas-web-` deposunu seç.
3. **Language:** `Docker` (otomatik algılanır) · **Region:** Frankfurt · **Instance Type:** `Free` → **Deploy Web Service**.
4. Kurulum 5–8 dakika sürer. Logs'ta `Kampüs Takas yayında` yazısı çıkınca link hazırdır: `https://<servis-adı>.onrender.com` (otomatik olarak `/frontend/` sayfasına yönlenir).

Alternatif: **+ New → Blueprint** → bu depoyu seç (`render.yaml` ayarları otomatik doldurur).

**Harici servisler (Hafta 9, isteğe bağlı):** Servis → **Environment** → aşağıdaki değişkenleri ekle → **Save, rebuild and deploy**. Girilmezse site yine çalışır; fotoğraflar diske kaydedilir, e-posta gönderilmez.

| Değişken | Nereden alınır |
|---|---|
| `CLOUDINARY_URL` | cloudinary.com → Dashboard → *API Environment variable* (`cloudinary://KEY:SECRET@HESAP`) |
| `BREVO_API_KEY` | brevo.com → SMTP & API → API Keys |
| `MAIL_FROM` | Brevo → Senders bölümünde doğrulanmış gönderen adresi |
| `GEMINI_API_KEY` | aistudio.google.com → Get API key (Hafta 10; yoksa öneriler kural tabanlı) |

> **Ücretsiz plan sınırları:** 15 dakika kullanılmazsa servis uyur, ilk açılış yaklaşık 1 dakika sürer. Disk kalıcı değildir; her açılışta veritabanı örnek veriyle yeniden kurulur. `CLOUDINARY_URL` girilmediyse yüklenen fotoğraflar da silinir (girildiyse Cloudinary'de kalıcıdır).

## Kurulum (XAMPP)
1. Depoyu `C:\xampp\htdocs\` içine klonla:
   ```bash
   git clone https://github.com/pelinkabadayi-21/kampus-takas-web-.git
   ```
2. XAMPP'ten **Apache** ve **MySQL**'i başlat.
3. `backend/config/config.example.php` dosyasını kopyalayıp adını `config.php` yap, gerekirse şifreyi düzenle.
   İsteğe bağlı (Hafta 9): `backend/.env.example` dosyasını `backend/.env` olarak kopyalayıp Cloudinary / Brevo anahtarlarını yaz. **Anahtarlar `config.php`'ye veya koda yazılmaz.**
4. XAMPP Kontrol Paneli → **Shell** → veritabanını kur ve örnek veriyi yükle:
   ```bash
   cd C:\xampp\htdocs\kampus-takas-web-
   php backend/database/migrate.php --fresh --seed
   php backend/tests/crud_test.php
   php backend/tests/auth_test.php
   php backend/tests/listing_test.php
   php backend/tests/offer_message_test.php
   php backend/tests/ogrenci_test.php
   php backend/tests/api_integration_test.php   # Hafta 9 (sahte servis cevaplarıyla)
   php backend/tests/ai_test.php                # Hafta 10 (sahte yapay zekâ cevaplarıyla)
   php backend/tests/dogrulama_test.php         # Hafta 11 (sahte e-posta ve saatle)
   php backend/tests/istatistik_test.php        # Hafta 12 (elle hesaplanmış küçük veriyle)
   php backend/tests/sinir_test.php             # Hafta 13 (sınır ve hata senaryoları)
   php backend/tests/e2e_test.php               # Hafta 13 (uçtan uca HTTP; Apache açık olmalı)
   php backend/tests/calistir.php --rapor       # Hafta 13: hepsini çalıştırır, docs/test-sonuc-raporu.md yazar
   php backend/tests/api_canli_test.php         # Hafta 9 (gerçek servislerle; .env gerekir)
   ```
   (Alternatif: phpMyAdmin → İçe aktar → `backend/database/schema.sql`. Bu yolla sadece tablolar ve kategoriler gelir.)
5. Test:
   - API: http://localhost/kampus-takas-web-/backend/public/api/health
   - Site: http://localhost/kampus-takas-web-/frontend/

Örnek hesaplar (tüm veriler uydurmadır):

| Rol | E-posta | Parola |
|---|---|---|
| Öğrenci (doğrulanmış) | `deniz.soylu1@ogrenci.example.com` | `Test1234!` |
| Öğrenci (doğrulanmamış, Hafta 11 denemesi için) | `mert.soylu3@ogrenci.example.com` | `Test1234!` |
| Yönetici | `yonetici@ogrenci.example.com` | `Yonetici1234!` |

Ana sayfada **"API çalışıyor"** ve **"Veritabanı bağlı"** yazıyorsa kurulum tamamdır.

## API Uç Noktaları
🔓 herkese açık · 🔑 giriş gerekli · 🎓 doğrulanmış öğrenci (Hafta 11) · 🛡️ sadece yönetici

| Yöntem | Adres | Erişim | Açıklama |
|---|---|---|---|
| GET | `/api/health` | 🔓 | API, veritabanı ve harici servis durumu (anahtarlar gösterilmez) |
| POST | `/api/auth/register` | 🔓 | Kayıt ol |
| POST | `/api/auth/login` | 🔓 | Giriş yap (HttpOnly çerez + token döner) |
| POST | `/api/auth/logout` | 🔑 | Çıkış yap (token sunucudan silinir) |
| GET | `/api/auth/me` | 🔑 | Giriş yapmış kullanıcı |
| POST | `/api/ai/suggest` | 🎓 | Kategori ve fiyat önerisi (Hafta 10). JSON veya multipart (+ `image`) |
| GET | `/api/verification` | 🔑 | Öğrenci doğrulama durumu, bekleyen kod, geçerlilik sonu (Hafta 11) |
| POST | `/api/verification/request` | 🔑 | Okul e-postasına 6 haneli kod gönder `{school_email}` (Hafta 11) |
| POST | `/api/verification/confirm` | 🔑 | Kodu doğrula `{code}` (Hafta 11) |
| GET | `/api/admin/verifications` | 🛡️ | Son 7 günün doğrulama özeti (Hafta 11) |
| GET | `/api/stats` | 🔑 | İlan/işlem istatistikleri `?range=7/30/90/365` veya `?from=&to=`, `&category=` (Hafta 12) |
| GET | `/api/stats/me` | 🔑 | Kendi istatistiklerim (Hafta 12) |
| GET | `/api/stats/export` | 🔑 | CSV indir `?dataset=ozet/seri/kategori/tur` + aynı filtreler (Hafta 12) |
| POST | `/api/admin/stats/weekly-summary` | 🛡️ | Geçen haftanın özetini yöneticilere bildir `{week_start?, force?}` (Hafta 12) |
| GET | `/api/admin/stats/reports` | 🛡️ | Gönderilen haftalık özetler (Hafta 12) |
| PUT | `/api/me/preferences` | 🔑 | E-posta bildirimi aç/kapat `{email_notifications}` (Hafta 9) |
| GET | `/api/categories` | 🔓 | Kategori listesi (aktif ilan sayısıyla) |
| GET | `/api/listings` | 🔓 | İlan listesi (sadece yayındakiler). Filtreler: `q`, `category_id`, `listing_type`, `item_condition`, `min_price`, `max_price`, `sort` (yeni/ucuz/pahali), `limit`, `offset` |
| GET | `/api/listings/options` | 🔓 | Form seçenekleri (durumlar, buluşma noktaları, limitler) |
| GET | `/api/listings/{id}` | 🔓 | İlan detayı (kategori, sahip, fotoğraflar); kaldırılmış ilanı sadece sahibi/yönetici görür |
| GET | `/api/me/listings` | 🔑 | Kendi ilanlarım (tüm durumlar) |
| POST | `/api/listings` | 🎓 | İlan oluştur (sahibi oturumdan alınır) |
| PUT | `/api/listings/{id}` | 🔑 sahibi / 🛡️ | İlan güncelle (JSON, kısmi) |
| DELETE | `/api/listings/{id}` | 🔑 sahibi / 🛡️ | İlan sil (fotoğraf dosyaları da silinir) |
| POST | `/api/listings/{id}/images` | 🔑 sahibi / 🛡️ | Fotoğraf yükle (`multipart/form-data`, alan: `image`; JPG/PNG/WEBP, ≤ 5 MB, ≤ 5 adet). Cloudinary ayarlıysa oraya, değilse diske; cevaptaki `storage` alanı nereye kaydedildiğini söyler |
| DELETE | `/api/listings/{id}/images/{imageId}` | 🔑 sahibi / 🛡️ | Fotoğraf sil |
| PUT | `/api/listings/{id}/images/{imageId}/cover` | 🔑 sahibi / 🛡️ | Kapak fotoğrafı yap |
| GET | `/api/admin/users` | 🛡️ | Kullanıcı listesi |
| PUT | `/api/admin/users/{id}/role` | 🛡️ | Rol değiştir (`ogrenci` / `yonetici`) |
| PUT | `/api/admin/users/{id}/verify` | 🛡️ | Öğrenci doğrulamasını aç/kapat |
| GET | `/api/admin/stats` | 🛡️ | Yönetici istatistikleri (öğrenci bölümü, Hafta 5) |
| GET | `/api/admin/ai-log` | 🛡️ | Yapay zekâ kullanım günlüğü: 7 günlük özet, son öneriler (Hafta 10) |
| GET | `/api/admin/integrations` | 🛡️ | Harici servis durumu, son 24 saat özeti, son çağrılar (Hafta 9) |
| POST | `/api/admin/integrations/test` | 🛡️ | `{service: "email"\|"image"}` canlı deneme (Hafta 9) |
| GET | `/api/messages` | 🔑 | Gelen kutusu |
| GET | `/api/messages/{ilanId}/{kisiId}` | 🔑 taraflar | Konuşma (`?after=ID` ile sadece yeni mesajlar) |
| POST | `/api/messages` | 🔑 (yeni konuşma 🎓) | Mesaj gönder `{listing_id, receiver_id?, body}` |
| GET | `/api/offers` | 🔑 | Gelen ve gönderdiğim teklifler |
| GET | `/api/listings/{id}/offers` | 🔑 | İlanın teklifleri (sahibi hepsini, diğerleri kendininkini görür) |
| POST | `/api/offers` | 🎓 | Teklif ver `{listing_id, offered_listing_id?, offered_amount?, note?}` |
| PUT | `/api/offers/{id}/accept\|reject\|cancel\|complete\|withdraw` | 🔑 ilgili taraf | Teklif durumunu değiştir |
| GET | `/api/notifications` | 🔑 | Bildirimler |
| GET | `/api/notifications/counts` | 🔑 | Menü sayaçları |
| PUT | `/api/notifications/{id}/read`, `/read-all` | 🔑 | Okundu yap |
| POST | `/api/reviews` | 🔑 takas tarafı | Değerlendirme `{trade_offer_id, rating, comment?}` (sadece tamamlanan takas) |
| GET | `/api/users/{id}/reviews` | 🔓 | Kullanıcının puan ortalaması ve yorumları |

Güvenlik önlemlerinin özeti: [docs/guvenlik-notu.md](docs/guvenlik-notu.md)

## Öğrencinin Kendi Geliştirdiği Bölümler

| Hafta | Eklenen | Dosya |
|---|---|---|
| 4 | Başlık uzunluğu CHECK kısıtı (`chk_listing_title_len`) | `database/migrations/013_ogrenci_kisitlari.sql` |
| 5 | Rol kontrollü uç `GET /api/admin/stats` | `AdminController::stats()` |
| 6 | K8: Başlık tamamen büyük harf olamaz | `ListingService::validate()` |
| 7 | T8: Satılık ilanda teklif fiyatın yarısından az olamaz | `TradeOfferService::create()` |
| 10 | İstem tasarımı ve çıktı işleme; AI çıktısını doğrulama — D5: önerilen fiyat kategori medyanının ¼'ü ile 4 katı arasında | `AiSuggestionService::buildPrompt()`, `parse()`, `validate()` |
| 9 | API çağrısını kendim yazıp test etmek, anahtarı ortam değişkeninde saklamak, E5: kullanıcıya saatte en fazla 5 e-posta | `BrevoMailer::send()`, `backend/.env`, `EmailListeners::notify()`, `tests/api_canli_test.php` |
| 11 | V8: Öğrenci doğrulaması 365 gün geçerli; süresi dolan hesap otomatik doğrulanmamış olur, 30 gün kala uyarı | `StudentVerificationService::applyExpiry()`, `status()` |
| 12 | Metrik/hesap mantığı ve görselleştirme — I8: en çok takas edilen kategori (işlem sayısı → ilgi oranı → medyan süre, en az 3 işlem); SVG grafikler ve haftalık özet bildirimi | `StatsService::topCategory()`, `buckets()`, `rate()`, `median()`, `frontend/js/grafik.js` |
| 13 | Kendi testlerim (sınır ve hata senaryoları: T8 tam sınırı, arama özel karakterleri, liste girdisi, ondalık puan, parola bayt sınırı) ve B2 hatasının adım adım ayıklanması | `backend/tests/sinir_test.php`, `Request::assertScalars()`, `docs/hata-listesi.md` |

Ayrıntılar her haftanın raporunda (`docs/hafta-0N.md`), test: `php backend/tests/ogrenci_test.php` (H4–H7), `php backend/tests/api_integration_test.php` (H9), `php backend/tests/ai_test.php` (H10) ve `php backend/tests/sinir_test.php` (H13). Haftalık ilerleme raporları ve AI kullanım günlükleri: `docs/raporlar/`.

## Haftalık İlerleme

**Ara sürüm (vize): `v0.8.0`** — GitHub → Releases / Tags.

Her haftanın commit mesajı **"Hafta N [backend] / [frontend] / [docs]"** ile başlar. GitHub'da **Commits** sayfasında hangi haftada neyin eklendiğini, commit'e tıklayınca da değişen satırları görebilirsin. Haftanın ayrıntılı açıklaması `docs/hafta-NN.md` raporundadır.

| Hafta | Konu | Rapor | Backend | Frontend |
|---|---|---|---|---|
| 3 | Kurulum, Mimari ve Veri Modeli | [hafta-03.md](docs/hafta-03.md) | Katmanlı iskelet, `/api/health`, `/api/categories` | Ana sayfa, sistem durumu |
| 4 | Veritabanı Tasarımı ve Veri Erişim Katmanı | [hafta-04.md](docs/hafta-04.md) | 10 migration, indeksler, sentetik veri, 8 repository (CRUD), servisler, transaction, ilan CRUD API, CRUD testi | İlan listesi (arama, filtre, sıralama), ilan detayı, ana sayfada son ilanlar |
| 5 | Kullanıcı Yönetimi ve Kimlik Doğrulama | [hafta-05.md](docs/hafta-05.md) · [güvenlik notu](docs/guvenlik-notu.md) | Kayıt/giriş/çıkış API, bcrypt, token (SHA-256 + HttpOnly çerez), hesap kilidi, rol ve sahiplik kontrolü, yönetim API, auth testi | Giriş, kayıt, hesabım (korumalı), yönetim paneli, giriş durumuna göre menü |
| 6 | Çekirdek Modül A: İlan Oluşturma ve Katalog | [hafta-06.md](docs/hafta-06.md) | 7 iş kuralı (ilan limiti, durum geçişleri, mükerrer ilan…), fotoğraf yükleme (içerik kontrolü, EXIF/GPS silme, küçültme), kapak seçme, kendi ilanlarım, ürün durumu filtresi, ilan testi | İlan ver / düzenle formu, fotoğraf önizleme, galeri, sahibine düzenle/kaldır/sil, ilanlarım (durumlarla) |
| 7 | Çekirdek Modül B: Mesajlaşma ve Takas Teklifi + Entegrasyon | [hafta-07.md](docs/hafta-07.md) | Mesaj kuralları M1–M7, teklif durum makinesi ve kuralları T1–T7, transaction ile kabul (çakışan teklifleri kapatma), olay tabanlı bildirim kancası, mesaj/teklif/bildirim uçları, migration 012, test | Mesajlar (iki panel, canlı yenileme, mobil), teklif formu (ilan türüne göre), gelen teklifler, teklifler sayfası, bildirimler, menü sayaçları |
| 8 | VİZE: Ara Sürüm, Entegrasyon ve Sözlü Hazırlık | [hafta-08.md](docs/hafta-08.md) · [demo senaryosu](docs/demo-senaryosu.md) | Değerlendirme modülü (R1–R4), bilinen hataların giderilmesi (backend klasör erişimi, MySQL GROUP BY uyumu), Docker + Render canlı yayın, `v0.8.0` | API adresi otomatik (localhost bağımlılığı kaldırıldı), değerlendirme formu, satıcı puanı, aldığım değerlendirmeler |
| 9 | Harici API Entegrasyonu: Görsel/Bildirim | [hafta-09.md](docs/hafta-09.md) | `HttpClient` (zaman aşımı, yeniden deneme, 429/Retry-After, günlük), Cloudinary imzalı yükleme/silme + diske yedekleme, Brevo e-posta kancası (E1–E5), ortam değişkenleri (`.env`), migration 014, API günlüğü, yönetici uçları, 42 testlik entegrasyon testi | Cloudinary adresleri + boyuta göre küçültülmüş fotoğraf, Hesabım'da e-posta tercihi, yönetim panelinde harici servisler kartı ve test butonları, ana sayfada servis durumu |
| 10 | Yapay Zekâ Bileşeni: Kategori ve Fiyat Önerisi | [hafta-10.md](docs/hafta-10.md) | `AiSuggestionService` (girdi hazırlama, maskeleme, site verisi, sürümlü istem, JSON şeması, D1–D8 doğrulama, kural tabanlı yedek), `GeminiProvider`, migration 015 `ai_suggestions` günlüğü, `POST /api/ai/suggest`, `GET /api/admin/ai-log`, önerilen fiyatı sunucunun yazması (K7), 56 testlik `ai_test.php` | İlan Ver'de "✨ Öneri al" kutusu (kaynak, gerekçe, güven, site verisi, uyarılar, uygula butonları), yönetim panelinde yapay zekâ günlüğü kartı |
| 11 | İleri Modül: Öğrenci Doğrulama Modülü | [hafta-11.md](docs/hafta-11.md) | `StudentVerificationService` (okul e-postasına 6 haneli kod, V1–V8), migration 016 (`student_verifications`, `users.school_email` UNIQUE, geçerlilik süresi), `Auth::requireVerified()` erişim kısıtı, `/api/verification` uçları, 65 testlik `dogrulama_test.php` | Hesabım'da doğrulama kartı (kod gönder/doğrula, geri sayım, kalan deneme), İlan Ver ve ilan sayfasında "doğrulama gerekli" kutusu, yönetim panelinde doğrulama özeti ve yöntem/geçerlilik bilgisi |
| 12 | Raporlama/Bildirim: İlan/İşlem İstatistikleri | [hafta-12.md](docs/hafta-12.md) | `StatsRepository` (GROUP BY toplulaştırma sorguları), `StatsService` (I1–I8: işlem tanımı, boş günleri 0 ile doldurma, medyan, az veri, en çok takas edilen kategori), CSV dışa aktarma, haftalık özet bildirimi + `scripts/haftalik_ozet.php` zamanlanmış görev, migration 017 (`completed_at`, `stat_reports`), 67 testlik `istatistik_test.php` | İstatistik panosu (`istatistikler.html`): KPI kutuları, kendi yazdığımız SVG grafikler (çizgi, çubuk, sütun, huni), tablo görünümü, filtreler, CSV ve yazdır/PDF, benim istatistiklerim, yönetici haftalık özet butonu |
| 13 | Test ve Hata Ayıklama | [hafta-13.md](docs/hafta-13.md) · [test raporu](docs/test-sonuc-raporu.md) · [hata listesi](docs/hata-listesi.md) | 75 kontrollük `sinir_test.php`, 30 kontrollük uçtan uca `e2e_test.php`, test çalıştırıcı `calistir.php` (katman, kural kapsamı %97, otomatik rapor), 5 hatanın düzeltilmesi: B1 arama `%`/`_`, B2 liste girdisi → "Array", B3 ondalık puan, B4 T8 mesajı, B5 boşluklu arama | — (arama düzeltmeleri sunucu tarafında; sayfalar değişmedi) |
