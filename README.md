# 📚 Kampüs Takas

Üniversite öğrencileri için ikinci el **kitap ve eşya ilan, takas ve mesajlaşma** platformu.

**🌐 Canlı:** https://kampus-takas.onrender.com &nbsp;·&nbsp; **Sürüm:** [`v1.0.0`](CHANGELOG.md) (final) &nbsp;·&nbsp; **Ders:** Bilgisayar Uygulamaları I – Proje Tabanlı · **P20 – Kampüs İkinci El Kitap ve Eşya Takas** · Bingöl Üniversitesi, Bilgisayar Programcılığı

![İlanlar sayfası](docs/img/ilanlar.png)

## İçindekiler
[Ne işe yarar](#ne-işe-yarar) · [Hızlı başlangıç](#hızlı-başlangıç-xampp) · [Kullanım](#kullanım) · [Ortam değişkenleri](#ortam-değişkenleri) · [Testler](#testler) · [Canlıya alma](#canlıya-alma) · [Proje yapısı](#proje-yapısı) · [Dokümantasyon](#dokümantasyon) · [Sorun giderme](#sorun-giderme) · [Öğrenci bölümleri](#öğrencinin-kendi-geliştirdiği-bölümler) · [Sürümler](#sürümler) · [Haftalık ilerleme](#haftalık-ilerleme)

## Ne işe yarar
Öğrenciler ders kitaplarını ve eşyalarını değerinde satamıyor, çoğu çöpe gidiyor. Kampüs Takas'ta öğrenci ilan açar; diğerleri **satın almak, takas etmek veya bağış istemek** için teklif verir, ilan üzerinden mesajlaşır, takas bitince birbirini değerlendirir.

| Özellik | Açıklama |
|---|---|
| 🔐 Hesap ve roller | Kayıt, giriş, öğrenci / yönetici rolü, hatalı denemede hesap kilidi |
| 🎓 Öğrenci doğrulama | Okul e-postasına 6 haneli kod; doğrulanmamış hesap ilan/teklif veremez |
| 📝 İlanlar | Satış / takas / bağış, 5 fotoğrafa kadar, arama, kategori ve fiyat filtresi |
| 🤖 Yapay zekâ önerisi | Başlık ve fotoğraftan kategori + fiyat önerisi (Gemini; yoksa kural tabanlı) |
| 💬 Mesajlaşma | İlan üzerinden sohbet, okundu bilgisi, spam koruması |
| 🔄 Takas teklifi | Kabul / red / geri çek / tamamla; kabul edilince diğer teklifler otomatik kapanır |
| ⭐ Değerlendirme | Tamamlanan takastan sonra 1–5 yıldız ve yorum |
| 🔔 Bildirim | Site içi bildirim ve isteğe bağlı e-posta (Brevo) |
| 📊 İstatistikler | Grafikler, CSV dışa aktarma, yöneticiye haftalık özet |
| ♿ Erişilebilirlik | Klavyeyle kullanım, ekran okuyucu etiketleri, yeterli renk kontrastı, telefona uygun |

**Teknolojiler:** PHP 8 (katmanlı mimari, PDO) · MySQL / MariaDB · HTML, CSS, JavaScript (kütüphanesiz) · Cloudinary, Brevo, Google Gemini (isteğe bağlı) · Docker + Render

## Hızlı başlangıç (XAMPP)
Gerekenler: [XAMPP](https://www.apachefriends.org) (PHP 8.1+). Git isteğe bağlı.

1. **İndir** → `C:\xampp\htdocs\` içine:
   ```bash
   git clone https://github.com/pelinkabadayi-21/kampus-takas-web-.git
   ```
   Git yoksa: GitHub → **Code → Download ZIP** → çıkar → klasör adı `kampus-takas-web-` olsun.
2. **XAMPP Kontrol Paneli** → **Apache** ve **MySQL** → *Start*.
3. **Veritabanını kur** (XAMPP Kontrol Paneli → **Shell**):
   ```bash
   cd C:\xampp\htdocs\kampus-takas-web-
   php backend/database/migrate.php --fresh --seed
   ```
4. **Kontrol et:**
   ```bash
   php backend/scripts/kontrol.php --url=http://localhost/kampus-takas-web-
   ```
   → `SONUÇ: Hata yok ✔` (API anahtarı yoksa birkaç ⚠ uyarı normal).
5. **Aç:** http://localhost/kampus-takas-web-/frontend/ → "API çalışıyor" ve "Veritabanı bağlı" yazmalı.

`config.php` oluşturmak gerekmez. MySQL şifren varsa veya harici servisleri açmak istiyorsan `backend/.env.example` dosyasını `backend/.env` olarak kopyalayıp doldur ([ortam değişkenleri](#ortam-değişkenleri)). Ayrıntılı kurulum ve sorunlar: [docs/dagitim.md](docs/dagitim.md).

## Kullanım
Örnek veride bütün kişiler ve ilanlar **uydurmadır**.

| Rol | E-posta | Parola |
|---|---|---|
| Öğrenci (doğrulanmış) | `deniz.soylu1@ogrenci.example.com` | `Test1234!` |
| Öğrenci (doğrulanmamış) | `mert.soylu3@ogrenci.example.com` | `Test1234!` |
| Yönetici | `yonetici@ogrenci.example.com` | `Yonetici1234!` |

**5 dakikalık tur:**
1. **İlanlar** → arama kutusu ve filtreler (kategori, tür, fiyat) → bir ilana tıkla.
2. Deniz ile giriş yap → **＋ İlan Ver** → başlığı yaz → **✨ Öneri al** → kategori ve fiyat önerisi → yayınla.
3. Başka birinin ilanında **💰 Fiyat teklif et** (takas ilanında **🔄 Takas teklif et**) ve **Mesaj gönder**.
4. İlan sahibi olarak **🔄 Teklifler** → teklifi kabul et → takas bitince tamamla → **Değerlendir**.
5. **📊 İstatistikler** → grafikler, CSV indir. Yönetici ile **🛡️ Yönetim** → kullanıcılar, harici servisler, yapay zekâ günlüğü.

Mert ile giriş yapınca ilan veremediğini, **Hesabım → 🎓 Öğrenci doğrulaması** ile okul e-postasına kod alması gerektiğini görürsün.

| Masaüstü | Telefon |
|---|---|
| ![İstatistikler](docs/img/istatistikler.png) | ![Telefonda ilanlar](docs/img/mobil.png) |

## Ortam değişkenleri
Gizli bilgiler ve ortama göre değişen ayarlar **koda yazılmaz**; sunucunun ortam değişkenlerinden (Render → Environment) veya `backend/.env` dosyasından okunur. `.env` GitHub'a yüklenmez ve tarayıcıdan açılamaz. Hepsi isteğe bağlıdır; boş bırakılan özellik yedek yolla çalışır.

| Değişken | Ne için | Boşsa |
|---|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Veritabanı | XAMPP: `root@127.0.0.1/kampus_takas`, şifresiz |
| `APP_ENV` | `production` → hata ayrıntıları gizlenir | `development` |
| `COOKIE_SECURE` | `true` → oturum çerezi sadece HTTPS'te | `false` |
| `CLOUDINARY_URL` | Fotoğraf depolama | Fotoğraflar sunucu diskine |
| `BREVO_API_KEY`, `MAIL_FROM` | E-posta bildirimi ve doğrulama kodu | E-posta gönderilmez |
| `GEMINI_API_KEY` | Yapay zekâ önerisi | Kural tabanlı öneri |
| `SITE_URL` | E-postadaki bağlantılar | Render'ın kendi adresi |

Tam liste ve öncelik sırası: [docs/dagitim.md#2-ortam-değişkenleri](docs/dagitim.md#2-ortam-değişkenleri)

## Testler
```bash
php backend/tests/calistir.php            # 13 test dosyası, ~470 kontrol, kural kapsamı
php backend/tests/senaryo_test.php        # final demo senaryosu (S1–S9), 44 kontrol
php backend/tests/calistir.php --rapor    # + docs/test-sonuc-raporu.md yazar
php backend/tests/sinir_test.php          # tek bir dosya
```
Uçtan uca testler (`e2e_test`, `senaryo_test`) Apache açıkken siteye gerçek istek atar; kapalıysa "atlandı" der. Gerçek dış servislerle deneme: `--canli` (`.env` gerekir). Son rapor: [docs/test-sonuc-raporu.md](docs/test-sonuc-raporu.md) · Bulunan ve düzeltilen hatalar: [docs/hata-listesi.md](docs/hata-listesi.md)

## Canlıya alma
Site Docker ile Render'da yayında; `main` dalına her push otomatik yayınlanır.
1. render.com → **New → Web Service** → bu depo → Language **Docker** → Plan **Free** (ya da **New → Blueprint**, `render.yaml`).
2. **Environment** → istersen API anahtarları.
3. Logs'ta `Kampüs Takas yayında` ve dağıtım kontrolü sonucu görünür.

Ücretsiz planda 15 dakika kullanılmazsa servis uyur (ilk açılış ~1 dk) ve veritabanı her açılışta örnek veriyle yeniden kurulur. Ayrıntı, dağıtım seçenekleri ve kontrol listesi: [docs/dagitim.md](docs/dagitim.md)

## Proje yapısı
```
backend/
  public/        tek dışa açık klasör: index.php (API giriş noktası), uploads/
  src/           Core/ · Controllers/ (sunum) · Services/ (iş kuralları) · Repositories/ (SQL)
  database/      migrations/ (001–017), seeds/, migrate.php
  scripts/       kontrol.php (dağıtım öncesi kontrol), surum.php (son sürüm kontrolü), haftalik_ozet.php (zamanlanmış görev)
  tests/         birim, entegrasyon ve uçtan uca testler + calistir.php
  .env.example   ortam değişkenlerinin adları
frontend/        index.html, pages/ (12 sayfa), js/, css/
docker/          canlı sunucu açılış betiği ve ayarları
docs/            teknik dokümantasyon ve haftalık raporlar
VERSION          sürümün tek kaynağı (1.0.0) · CHANGELOG.md sürüm notları
```

## Dokümantasyon
| Belge | İçerik |
|---|---|
| [Mimari](docs/mimari.md) | Katmanlar, bir isteğin yolculuğu, klasörler, güvenlik katmanları, ortamlar |
| [Modüller](docs/moduller.md) | Her modülün görevi, dosyaları, kuralları ve testleri |
| [API](docs/api.md) | Bütün uçlar, istek/cevap biçimi, hata kodları, curl örnekleri |
| [Kurulum ve dağıtım](docs/dagitim.md) | Ortam değişkenleri, yeni bilgisayara kurulum, Render, kontrol listesi, sorunlar |
| [Veri modeli (ER)](docs/er-diyagrami.md) | Tablolar ve ilişkiler |
| [Güvenlik notu](docs/guvenlik-notu.md) | Parola, oturum, yetki, XSS/SQL enjeksiyonu önlemleri |
| [Test raporu](docs/test-sonuc-raporu.md) · [Hata listesi](docs/hata-listesi.md) | Test sonuçları, kural kapsamı, düzeltilen hatalar |
| [Sürüm notları (CHANGELOG)](CHANGELOG.md) | v0.8.0 ve v1.0.0'da neler var |
| [Demo senaryosu](docs/demo-senaryosu.md) | Final demosu (S1–S9), hazırlık listesi, yedek plan |
| [Sunum planı](docs/sunum.md) · [Savunma hazırlığı](docs/savunma-hazirlik.md) | Slayt akışı ve notlar; sözlü sorular, mimari kararların artı/eksileri |

## Sorun giderme
| Belirti | Çözüm |
|---|---|
| Ana sayfada "Veritabanına bağlanılamadı" | XAMPP'te MySQL'i başlat. Şifre varsa `backend/.env` → `DB_PASS=şifre` |
| `migrate.php` "Access denied" | Aynı: kullanıcı/şifre `.env` ile verilir |
| API adresleri 404 | Klasör adı `kampus-takas-web-` mi? Apache'de `mod_rewrite` açık mı? → `kontrol.php` |
| Fotoğraf yüklenmiyor | `php.ini`'de `extension=gd` ve `fileinfo` açık mı? → `kontrol.php` bölüm 1 |
| Öneri hep "kural tabanlı" | `GEMINI_API_KEY` yok veya geçersiz → Yönetim → Harici servisler |
| Canlı site ilk açılışta geç geliyor | Ücretsiz plan uyumuş; ~1 dakika bekle |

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
| 14 | Mimari ve modül açıklamaları (kendi anlatımımla) ve kurulum adımlarının temiz ortamda (ayrı klasör + ayrı veritabanı) doğrulanması | `docs/mimari.md`, `docs/moduller.md`, `docs/dagitim.md`, `backend/scripts/kontrol.php` |
| 15 | Tüm sistemi uçtan uca kendim anlatmak; sunum ve demoyu kendim hazırlamak | `docs/savunma-hazirlik.md`, `docs/sunum.md`, `docs/demo-senaryosu.md`, `frontend/pages/hakkinda.html` |

Ayrıntılar her haftanın raporunda (`docs/hafta-0N.md`), test: `php backend/tests/ogrenci_test.php` (H4–H7), `php backend/tests/api_integration_test.php` (H9), `php backend/tests/ai_test.php` (H10) `php backend/tests/sinir_test.php` (H13) , `php backend/scripts/kontrol.php` (H14) ve `php backend/tests/senaryo_test.php` (H15). Haftalık ilerleme raporları ve AI kullanım günlükleri: `docs/raporlar/`.

## Sürümler
| Sürüm | Tarih | Ne | Demo |
|---|---|---|---|
| **`v1.0.0`** (final) | 16.12.2026 | 11 modülün hepsi, final entegrasyon ve savunma | [demo-senaryosu.md](docs/demo-senaryosu.md) |
| `v0.8.0` (vize) | 12.11.2026 | Çekirdek modüller ve ilk canlı yayın | `git show v0.8.0:docs/demo-senaryosu.md` |

GitHub → **Tags** ve [CHANGELOG.md](CHANGELOG.md). Çalışan sürüm: `/api/health` → `version`, ayrıca her sayfanın alt bilgisi. Etiketlemeden önce: `php backend/scripts/surum.php`.

## Haftalık İlerleme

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
| 14 | Dokümantasyon, Arayüz İyileştirme ve Dağıtım Hazırlığı | [hafta-14.md](docs/hafta-14.md) · [mimari](docs/mimari.md) · [modüller](docs/moduller.md) · [API](docs/api.md) · [dağıtım](docs/dagitim.md) | Ayarlar tek yerden ve ortam değişkenleriyle (`Core/Config.php`: `DB_*`, `APP_ENV`, `COOKIE_SECURE`), dağıtım öncesi kontrol betiği `scripts/kontrol.php` (eklentiler, migration, izinler, gizli anahtar taraması, canlıda debug/çerez/root kontrolü), Docker açılışında otomatik kontrol, 22 kontrollük `config_test.php` | Erişilebilirlik: içeriğe atla bağlantısı, klavye odak çerçevesi, menüde bulunulan sayfa, etiketli filtreler, ekran okuyucuya durum mesajları, hatalı alana odak, WCAG AA renk kontrastı, hareket azaltma; telefonda sıkışan ilan filtreleri düzeltildi; boş sonuçta "Filtreleri temizle"; 404 sayfası; README baştan yazıldı |
| 15 | Final Entegrasyon ve Savunma Hazırlığı | [hafta-15.md](docs/hafta-15.md) · [CHANGELOG](CHANGELOG.md) · [demo](docs/demo-senaryosu.md) · [sunum](docs/sunum.md) · [savunma](docs/savunma-hazirlik.md) | Sürüm bilgisi (`VERSION`, `/api/health` → `version`, `commit`), final demo senaryosunu baştan sona deneyen 44 kontrollük `senaryo_test.php`, son sürüm kontrol betiği `scripts/surum.php`, `v1.0.0` etiketi (ve eksik kalan `v0.8.0`), 468 kontrol geçti | Hakkında / sistem haritası sayfası (sürüm, canlı durum, 11 modül, mimari), her sayfada sürümlü alt bilgi, ana sayfada sürüm rozeti; 14 sayfa × 4 rol × 2 ekran tarandı (JS hatası ve taşma yok) |

---
Bingöl Üniversitesi · Bilgisayar Teknolojileri Bölümü · Bilgisayar Programcılığı · Bilgisayar Uygulamaları I — Pelin KABADAYI (251161033). Örnek verideki bütün kişi ve ilanlar uydurmadır.
