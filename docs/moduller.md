# Modüller

Bu belge projedeki her modülün **ne işe yaradığını, hangi dosyalardan oluştuğunu, hangi kurallara uyduğunu ve nasıl test edildiğini** anlatır. Katmanların genel yapısı için [mimari.md](mimari.md), uçların ayrıntısı için [api.md](api.md).

Her modül aynı kalıpla yazıldı: **Denetleyici** (isteği alır, cevabı döner) → **Servis** (iş kuralları) → **Depo** (SQL) → **Tablo**. Arayüz tarafında her modülün bir sayfası (`frontend/pages/*.html`) ve bir betiği (`frontend/js/*.js`) var.

| Modül | Hafta | Kurallar | Test |
|---|---|---|---|
| [1. Kimlik ve roller](#1-kimlik-ve-roller) | 5 | G1–G5 | `auth_test`, `sinir_test`, `e2e_test` |
| [2. İlanlar ve katalog](#2-ilanlar-ve-katalog) | 4, 6 | K1–K8 | `crud_test`, `listing_test`, `sinir_test` |
| [3. Mesajlaşma](#3-mesajlaşma) | 7 | M1–M7 | `offer_message_test`, `sinir_test` |
| [4. Takas teklifi](#4-takas-teklifi) | 7 | T1–T8 | `offer_message_test`, `sinir_test` |
| [5. Değerlendirme](#5-değerlendirme) | 8 | R1–R4 | `offer_message_test`, `sinir_test` |
| [6. Bildirimler](#6-bildirimler) | 7, 9 | E1–E5 | `api_integration_test` |
| [7. Harici servisler](#7-harici-servisler-görsel-ve-e-posta) | 9 | E1–E5 | `api_integration_test`, `api_canli_test` |
| [8. Yapay zekâ önerisi](#8-yapay-zekâ-önerisi) | 10 | A1–A7, D1–D8 | `ai_test` |
| [9. Öğrenci doğrulama](#9-öğrenci-doğrulama) | 11 | V1–V8 | `dogrulama_test` |
| [10. İstatistikler](#10-istatistikler) | 12 | I1–I8 | `istatistik_test` |
| [11. Ortak altyapı](#11-ortak-altyapı-core) | 3, 13, 14 | – | `config_test`, bütün testler |

---

## 1. Kimlik ve roller
**Ne yapar:** Kayıt, giriş, çıkış ve rol (öğrenci / yönetici) kontrolü.

- **Dosyalar:** `AuthController` → `AuthService` → `UserRepository`, `AuthTokenRepository` · `Core/Auth.php` (`requireLogin`, `requireRole`, `requireVerified`) · tablolar `users`, `auth_tokens` · sayfalar `giris.html`, `kayit.html`, `hesabim.html`.
- **Nasıl çalışır:** Parola `password_hash` (bcrypt) ile saklanır. Girişte 32 baytlık rastgele bir anahtar üretilir; tarayıcıya **HttpOnly** çerezle gider, veritabanına sadece SHA-256 özeti yazılır. Böylece veritabanı sızsa bile oturum çalınamaz. Her istekte `Auth` çerezi okur, özeti tabloda arar, süresi dolmamışsa kullanıcıyı döndürür.
- **Kurallar:** G1 bcrypt · G2 parola 8–72 bayt, harf + rakam · G3 5 hatalı denemede 15 dk kilit · G4 kayıtta rol seçilemez · G5 çıkışta anahtar silinir.
- **Neden böyle:** Rol kontrolü sadece sunucuda yapılır; arayüzdeki "Yönetim" bağlantısını gizlemek sadece görünüş içindir.

## 2. İlanlar ve katalog
**Ne yapar:** İlan açma, düzenleme, fotoğraf, arama, filtreleme ve sıralama.

- **Dosyalar:** `ListingController` → `ListingService`, `ImageService` → `ListingRepository`, `CategoryRepository` · tablolar `listings`, `listing_images`, `categories` · sayfalar `ilanlar.html`, `ilan.html`, `ilan-ver.html`.
- **Nasıl çalışır:** İlan türü üçe ayrılır: **satış** (fiyat zorunlu), **takas** (karşılığında ürün), **bağış** (fiyat yok). Arama tek bir sorguda kategori, tür, durum, fiyat aralığı ve sıralamayı birleştirir; sayfalama `limit/offset` ile. Fotoğraf yüklenirken dosyanın gerçek türü içeriğinden kontrol edilir, EXIF/GPS bilgisi silinir, büyük fotoğraf küçültülür.
- **Kurallar:** K1 başlık 3–120, açıklama ≤ 2000 · K2 fiyat 0–100.000 ₺ · K3 aktif ilan sınırı · K4 sadece sahibi/yönetici değiştirir · K5 durum geçişleri (tamamlanan ilan tekrar açılmaz) · K6 aynı başlıkta iki aktif ilan olmaz · K7 yapay zekâ fiyatını kullanıcı yazamaz · **K8 (öğrenci kuralı)** başlık tamamen büyük harf olamaz.
- **Veritabanı güvencesi:** Başlık uzunluğu ayrıca `CHECK` kısıtıyla veritabanında da korunur (Hafta 4 öğrenci bölümü).

## 3. Mesajlaşma
**Ne yapar:** Bir ilan üzerinden alıcı ile satıcının yazışması.

- **Dosyalar:** `MessageController` → `MessageService` → `MessageRepository` · tablo `messages` · sayfa `mesajlar.html` (iki panel; telefonda tek panel).
- **Nasıl çalışır:** Konuşma "ilan + iki kişi" ile tanımlanır. Sohbet açıkken sayfa birkaç saniyede bir `?after=sonID` ile sadece yeni mesajları ister (canlı yenileme). Mesaj gönderilince `message.sent` olayı yayınlanır, bildirim modülü bunu dinler.
- **Kurallar:** M1 1–2000 karakter · M2 kendine mesaj yok · M3 taraflardan biri ilan sahibi · M4 ilan sahibi konuşma başlatamaz · M5 kapalı ilanda yeni konuşma yok · M6 dakikada en fazla 10 mesaj · M7 konuşmayı sadece iki taraf okur.

## 4. Takas teklifi
**Ne yapar:** Bir ilana para, ürün veya bağış talebiyle teklif verip sonucunu yönetmek.

- **Dosyalar:** `OfferController` → `TradeOfferService` → `TradeOfferRepository`, `ListingRepository` · tablo `trade_offers` · sayfa `teklifler.html` ve ilan sayfasındaki teklif formu.
- **Nasıl çalışır (durum makinesi):**
  `beklemede → kabul → tamamlandı` (ilan "tamamlandı" olur) · `beklemede → red` (ilan sahibi) · `beklemede → iptal` (teklif veren geri çeker) · `kabul → vazgeçildi` (takas yarıda kalır, ilan tekrar yayına döner).
  Kabul **tek bir transaction** içinde yapılır: teklif kabul edilir, ilan "rezerve" olur, aynı ilana gelen diğer bekleyen teklifler otomatik reddedilir. Biri yarıda kalırsa hepsi geri alınır.
- **Kurallar:** T1 sadece aktif ilana, kendi ilanı dışına · T2 aynı ilana tek bekleyen teklif · T3 türe göre teklif · T4 karşılık ilan teklif verenin olmalı · T5 tutar ve not sınırı · T6 kim neyi yapabilir · T7 kabul toplu işlemde · **T8 (öğrenci kuralı)** satışta fiyatın yarısından az teklif olmaz.

## 5. Değerlendirme
**Ne yapar:** Tamamlanan takastan sonra iki tarafın birbirine 1–5 yıldız ve yorum vermesi; satıcı puanı.

- **Dosyalar:** `ReviewController` → `ReviewService` → `ReviewRepository` · tablo `reviews` · ilan sayfasında satıcı puanı, Hesabım'da aldığım değerlendirmeler.
- **Kurallar:** R1 sadece tamamlanan takas · R2 sadece takasın tarafları · R3 puan 1–5 **tam sayı** (4,5 reddedilir – Hafta 13 B3) · R4 bir takas bir kez.

## 6. Bildirimler
**Ne yapar:** Yeni mesaj, teklif, kabul/red, doğrulama gibi olayları kullanıcıya site içinde (ve isteğe bağlı e-postayla) bildirmek.

- **Dosyalar:** `Core/Events.php` (olay yayınlama) · `NotificationListeners`, `EmailListeners` (olay dinleyicileri) · `NotificationController` → `NotificationRepository` · tablo `notifications` · sayfa `bildirimler.html`, menü sayaçları.
- **Nasıl çalışır:** Servisler bildirimi kendileri göndermez, sadece olay yayınlar (`offer.accepted`, `message.sent`, `student.verified`…). Dinleyiciler bu olayları yakalayıp bildirim kaydı açar ve e-posta gönderir. Böylece teklif kodu e-postadan habersizdir; e-posta servisi çökerse teklif yine kabul edilir (E3).
- **Menü sayaçları:** Tek istek (`/notifications/counts`) ile okunmamış mesaj, bekleyen teklif ve bildirim sayısı; 30 saniyede bir, sekme görünürken.

## 7. Harici servisler (görsel ve e-posta)
**Ne yapar:** Fotoğrafları Cloudinary'de, e-postaları Brevo ile göndermek.

- **Dosyalar:** `Core/HttpClient.php` (zaman aşımı, yeniden deneme, 429) · `Integrations` (hangi servis açık) · `CloudinaryImageStorage` / `LocalImageStorage` (`ImageStorage` arayüzü) · `BrevoMailer` (`Mailer` arayüzü) · `ApiLogRepository` → tablo `external_api_logs`.
- **Nasıl çalışır:** Anahtar ortam değişkeninde varsa gerçek servis, yoksa yedek kullanılır (fotoğraf diske, e-posta gönderilmez). Bu sayede site anahtarsız da çalışır. Her dış çağrı süresi ve sonucuyla günlüğe yazılır (anahtar yazılmaz).
- **Kurallar:** E1 önemli olayda e-posta · E2 kullanıcı kapatabilir · E3 e-posta hatası işlemi bozmaz · E4 kullanıcı metni HTML olarak çalışmaz · **E5 (öğrenci kuralı)** kullanıcıya saatte en fazla 5 e-posta.

## 8. Yapay zekâ önerisi
**Ne yapar:** İlan Ver formunda başlık/açıklama/fotoğraftan kategori ve fiyat önermek.

- **Dosyalar:** `AiController` → `AiSuggestionService` → `GeminiProvider` (`LlmProvider` arayüzü), `AiSuggestionRepository` · tablo `ai_suggestions` · İlan Ver'de "✨ Öneri al" kutusu, yönetim panelinde günlük.
- **Nasıl çalışır:** Kişisel bilgiler (telefon, e-posta) maskelenir, sitenin gerçek fiyat verisi (kategori medyanı) istemle birlikte gönderilir, cevap JSON şemasına göre istenir. Gelen cevap D1–D8 kurallarıyla doğrulanır; geçmezse veya servis yoksa **kural tabanlı yedek** (anahtar kelime + site medyanı) devreye girer. Ekranda kaynak, gerekçe ve güven gösterilir.
- **Kurallar:** A1 öneri sadece öneridir · A2 fiyatı sunucu yazar · A3 kişisel veri gitmez · A4 ilan metnindeki talimata uyulmaz · A5 çıktı doğrulanır · A6 saatlik sınır · A7 kaynak/gerekçe/güven · **D5 (öğrenci kuralı)** önerilen fiyat kategori medyanının ¼'ü ile 4 katı arasında.

## 9. Öğrenci doğrulama
**Ne yapar:** Kullanıcının gerçekten öğrenci olduğunu okul e-postasına gönderilen kodla kanıtlamak.

- **Dosyalar:** `VerificationController` → `StudentVerificationService` → `VerificationRepository` · tablo `student_verifications`, `users.school_email` (UNIQUE) · Hesabım'da doğrulama kartı.
- **Nasıl çalışır:** 6 haneli kod üretilir, veritabanına sadece özeti yazılır, 15 dakika geçerlidir. Doğru girilince hesap 365 gün doğrulanmış olur. Doğrulanmamış hesap ilan veremez, teklif veremez, yeni konuşma başlatamaz (`Auth::requireVerified`, 403).
- **Kurallar:** V1 sadece okul alan adı · V2 kod özetli, 15 dk, tek kullanımlık · V3 5 yanlışta iptal · V4 bekleme ve sınırlar · V5 bir okul e-postası tek hesap · V6 erişim kısıtı · V7 okul e-postasıyla kayıt otomatik doğrulama değil · **V8 (öğrenci kuralı)** 365 gün geçerlilik, 30 gün kala uyarı.

## 10. İstatistikler
**Ne yapar:** İlan ve takas sayılarını grafik, tablo ve CSV olarak göstermek; yöneticilere haftalık özet.

- **Dosyalar:** `StatsController` → `StatsService` → `StatsRepository` · tablo `stat_reports`, `trade_offers.completed_at` · `scripts/haftalik_ozet.php` · sayfa `istatistikler.html`, kendi SVG grafiklerimiz `grafik.js`.
- **Nasıl çalışır:** Sayma işi veritabanında (`COUNT`, `SUM(CASE…)`, `GROUP BY`), medyan ve boş günleri doldurma PHP'de yapılır. Aynı sayılar pano, CSV ve haftalık özette tek servisten gelir.
- **Kurallar:** I1 işlem = kabul + tamamlanmış · I2 yönetici kayıtları sayılmaz · I3 boş gün 0, kısmi hafta işaretli · I4 medyan · I5 payda 0 → "—", az veri işareti · I6 kişisel veri yok · I7 güvenli CSV · **I8 (öğrenci kuralı)** en çok takas edilen kategori.

## 11. Ortak altyapı (Core)
| Dosya | Görevi |
|---|---|
| `Config.php` | **Hafta 14.** Ayarları tek yerden yükler: `config.php` (yoksa örnek) + ortam değişkenleri / `.env`. Canlıda (`APP_ENV=production`) debug zorla kapanır. |
| `Env.php` | `.env` dosyasını okur; sunucuda tanımlı değişken her zaman önceliklidir. Anahtarın değerini göstermeden "parmak izi" verir. |
| `Router.php` | `/api/listings/{id}` gibi adresleri ilgili fonksiyona yönlendirir. |
| `Request.php` | JSON gövdesi ve adres parametreleri; liste gönderilen alanı reddeder (Hafta 13 – B2). |
| `Response.php` | Bütün cevaplar aynı biçimde: `success`, `error`, `errors`. |
| `Auth.php` | Oturum, rol ve doğrulama kontrolü. |
| `Database.php` | PDO bağlantısı (hazır ifadeler, hata modunda istisna, `utf8mb4`). |
| `Events.php` | Olay yayınlama/dinleme (bildirim kancası). |
| `HttpClient.php` | Harici servis çağrıları: zaman aşımı, yeniden deneme, günlük. |
| `ValidationException.php`, `ExternalApiException.php` | Kural ve dış servis hataları; HTTP koduna çevrilir. |
