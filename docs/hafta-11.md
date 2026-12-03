# Hafta 11 – İleri Modül: Öğrenci Doğrulama Modülü

## Haftanın amacı
Sadece kampüs öğrencilerinin katılımını sağlayan bir doğrulama modülü geliştirmek.

**Yöntem:** Öğrenci, Hesabım sayfasında okul e-postasını yazar. Sistem o adrese **6 haneli, 15 dakika geçerli, tek kullanımlık** bir kod gönderir. Kodu siteye giren kişi o okul posta kutusunun sahibidir, yani gerçekten o okulun öğrencisidir. Kod, Hafta 9'da kurulan **Brevo** e-posta servisiyle gider.

**Erişim kısıtı:** Doğrulanmamış hesap siteyi gezebilir ve ilanlara bakabilir. Ama **ilan veremez, teklif veremez, yeni mesaj başlatamaz ve yapay zekâ önerisi alamaz.**

**Önceki haftalardan farkı:** Hafta 5'te `@bingol.edu.tr` ile kayıt olan hesap **otomatik olarak** doğrulanmış sayılıyordu. Bu zayıftı, çünkü bir adresi yazmak o adresin sahibi olmak demek değil: başkasının okul e-postasıyla kayıt olmak mümkündü. Artık adresin sahibi olunduğu kodla kanıtlanıyor (V7).

## Bu hafta eklenen / değişen dosyalar

| Katman | Dosya | Ne yapar |
|---|---|---|
| **Veri** | `migrations/016_ogrenci_dogrulama.sql` | `users` tablosuna `school_email` (UNIQUE), `verified_at`, `verified_until`, `verify_method` eklendi. Yeni `student_verifications` tablosu (kod özeti, deneme sayısı, durum, süre) |
| | `Repositories/VerificationRepository.php` | Kod kaydı, bekleyen kod, sayaçlar (V4), "adres başka hesapta mı" (V5), doğrula/doğrulamayı kaldır, yönetim özeti |
| **İş** | `Services/StudentVerificationService.php` | Kod gönder, kodu doğrula, durum, yönetici doğrulaması, süre dolması (V1–V8) |
| | `Services/AuthService.php` | Kayıtta otomatik doğrulama kaldırıldı (V7); her istekte süre kontrolü (V8) |
| | `Services/MessageService.php` | Doğrulanmamış kullanıcı yeni konuşma başlatamaz (V6) |
| | `Services/NotificationListeners.php` | Doğrulanınca site içi bildirim |
| **Yetki** | `Core/Auth.php` | `Auth::requireVerified()`: giriş yoksa 401, doğrulanmamışsa 403 |
| **API** | `Controllers/VerificationController.php` | `GET /api/verification`, `POST /api/verification/request`, `POST /api/verification/confirm`, `GET /api/admin/verifications` |
| | `ListingController`, `OfferController`, `AiController` | İlan verme, teklif verme ve yapay zekâ önerisi uçlarında `requireVerified` |
| | `AdminController::setVerified()` | Yönetici doğrulaması da 1 yıl geçerli ve yöntemi `yonetici` |
| **Test** | `tests/dogrulama_test.php` | Sahte e-posta ve sahte saatle **65 test** (veritabanı sunucusu gerekmez) |
| | `tests/auth_test.php`, `tests/api_integration_test.php` | V7'ye ve yeni sütunlara göre güncellendi |
| **Frontend** | `js/dogrulama.js` (yeni), `pages/hesabim.html`, `js/hesabim.js` | Hesabım'da "🎓 Öğrenci doğrulaması" kartı |
| | `js/ilan-ver.js`, `js/ilan.js` | Doğrulanmamış kullanıcıya form ve butonlar yerine "doğrulama gerekli" kutusu |
| | `js/yonetim.js` | Doğrulama yöntemi ve geçerlilik tarihi, son 7 günün özeti |
| | `pages/kayit.html`, `js/giris.js`, `css/style.css` | Kayıt metinleri, yeni stiller |
| **Örnek veri** | `seeds/seed.php` | Doğrulanmış örnek hesaplar okul e-postası ve 1 yıllık geçerlilikle; demo hesabı `deniz.soylu1` her zaman doğrulanmış |

## Akış

```
Hesabım → "Okul e-postanız" → [Kod gönder] ──► POST /api/verification/request {school_email}
     V1 okul alan adı mı? · V5 adres başka hesapta mı? · V4 60 sn / günde 5 / adrese saatte 5
     V2 eski kodları iptal et → random_int ile 6 haneli kod → SHA-256 özetini 15 dk süreyle kaydet
     Brevo ile okul e-postasına gönder (gönderilemezse kod iptal, 502)
                                   │
E-postadaki kod → [Doğrula] ──► POST /api/verification/confirm {code}
     bekleyen kod var mı, süresi doldu mu? (410)
     hash_equals ile karşılaştır → yanlışsa deneme +1, V3: 5. yanlışta kod iptal (429)
     doğruysa TOPLU İŞLEM: kod "dogrulandi" + users.is_verified=1, school_email, verified_until = +365 gün
     olay: student.verified → site içi bildirim
                                   │
Her istekte (AuthService::userFromToken): verified_until geçtiyse → is_verified = 0 (V8)
İlan / teklif / yeni mesaj / AI önerisi → Auth::requireVerified() → doğrulanmamışsa 403 {"dogrulama":"gerekli"}
```

## Kurallar (V1–V8)

| Kod | Kural | Neden |
|---|---|---|
| **V1** | Sadece okulun alan adları kabul edilir (`@bingol.edu.tr` ve alt alan adları). `bingol.edu.tr.sahte.com` gibi taklitler reddedilir | Gmail/Hotmail ile herkes hesap açabilir |
| **V2** | Kod 6 haneli, `random_int` ile rastgele. Veritabanında **kodun kendisi yok**, SHA-256 özeti var. 15 dk geçerli, tek kullanımlık; yeni kod istenince eskisi iptal | Veritabanını gören biri kodu okuyamasın; eski kodlar ortada kalmasın |
| **V3** | Bir koda en fazla **5 yanlış deneme**; sonra kod iptal | 1.000.000 olasılıktan 5 deneme: tahminle bulma şansı yok |
| **V4** | Yeni kod için **60 sn** bekleme; hesap başına **günde 5**, okul adresi başına **saatte 5** kod | Siteyi başkasının posta kutusunu doldurmak için kullanmayı ve e-posta kotasını tüketmeyi engeller |
| **V5** | Bir okul e-postası **yalnızca bir hesabı** doğrulayabilir (`school_email` UNIQUE + serviste kontrol). Başka bir hesabın kayıt e-postası da kullanılamaz | Bir öğrencinin birçok sahte hesap açmasını engeller |
| **V6** | **Erişim kısıtı:** Doğrulanmamış hesap ilan veremez, teklif veremez, yeni konuşma başlatamaz, yapay zekâ önerisi alamaz. Kendisine yazılan mesaja ve kendi eski ilanlarına cevap verebilir. Yöneticiler muaf | Platform sadece öğrencilere açık olsun; eski kullanıcıların yarım kalan işleri bozulmasın |
| **V7** | Okul alan adıyla kayıt artık otomatik doğrulama değil | Adresi yazmak, sahibi olmak değildir |
| **V8** | **ÖĞRENCİ BÖLÜMÜ:** Doğrulama **365 gün** geçerli. Süresi dolan hesap otomatik doğrulanmamış olur; bitmesine 30 gün kala uyarı ve yenileme formu çıkar | Mezun olan veya okuldan ayrılan kişi süresiz "öğrenci" kalmasın |

## Hata durumları

| Durum | HTTP | Kullanıcının gördüğü |
|---|---|---|
| Geçersiz biçim / okul adresi değil | 422 | Alanın altında "Okul e-postanızı yazın (@bingol.edu.tr…)" |
| Adres başka hesapta / zaten doğrulanmış | 409 | "Bu okul e-postası başka bir hesapta kullanılıyor…" |
| 60 sn dolmadı / günlük-saatlik sınır | 429 | Butonda geri sayım; "Yeni kod için 42 saniye bekleyin" |
| E-posta gönderilemedi (Brevo hatası, zaman aşımı) | 502 | "Kod gönderilemedi. Biraz sonra tekrar deneyin." Kod iptal edilir |
| E-posta servisi kapalı (canlıda) | 503 | "E-posta servisi şu an kapalı. Doğrulama için yöneticiye başvurun." |
| Kod yanlış | 422 | "Kod hatalı (kalan hak: 3)" |
| 5. yanlış / süresi doldu | 429 / 410 | Kart yenilenir, "yeni kod isteyin" |
| Doğrulanmamış hesap ilan/teklif/mesaj denedi | 403 | "İlan vermek için öğrenci doğrulaması gerekli" + **Şimdi doğrula →** butonu |

**Geliştirme modu:** XAMPP'te Brevo anahtarı yoksa ve `debug` açıksa kod ekranda sarı bir kutuda gösterilir (🧪 Geliştirme modu). Canlıda `debug` kapalı olduğu için kod **asla** API cevabında dönmez.

## Veri modeli

```
users  (+ Hafta 11)
  school_email   VARCHAR(150) UNIQUE   doğrulamada kullanılan okul e-postası
  verified_at    DATETIME              doğrulama zamanı
  verified_until DATETIME              geçerlilik sonu (365 gün)
  verify_method  VARCHAR(20)           eposta / yonetici

student_verifications
  id, user_id (FK → users, CASCADE), school_email, code_hash CHAR(64),
  attempts (yanlış deneme), status (bekliyor / dogrulandi / iptal),
  expires_at (15 dk), used_at, created_at
  indeksler: (user_id, created_at) ve (school_email, created_at) → V4 sayaçları hızlı
```

`student_verifications` aynı zamanda bir **denetim kaydı**: kim, hangi adrese, ne zaman kod istedi, kaç yanlış deneme yaptı. Yönetim panelindeki "Son 7 gün" özeti bu tablodan geliyor.

## API uçları

| Yöntem | Adres | Erişim | Açıklama |
|---|---|---|---|
| GET | `/api/verification` | 🔑 | Durum: doğrulandı mı, okul e-postası (maskeli), geçerlilik sonu, kalan gün, bekleyen kod, kalan deneme, bekleme süresi |
| POST | `/api/verification/request` | 🔑 | `{school_email}` → kod gönderir. Cevap: `sent_to` (maskeli), `expires_in`, `resend_in` |
| POST | `/api/verification/confirm` | 🔑 | `{code}` → doğrular, güncel durumu döndürür |
| GET | `/api/admin/verifications` | 🛡️ | Son 7 gün: gönderilen kod, doğrulama, yanlış deneme, kilitlenen kod |
| POST | `/api/listings`, `/api/offers`, `/api/ai/suggest` | 🎓 | Doğrulanmış öğrenci (yönetici muaf) |
| POST | `/api/messages` | 🔑 / 🎓 | Var olan konuşmaya cevap 🔑, yeni konuşma 🎓 |

## Önceki modüllerle tutarlılık
- **Hafta 5 (yetki):** `requireVerified()`, `requireUser()` ve `requireRole()` ile aynı yerde ve aynı biçimde (401/403). Kontrol **sunucuda**; arayüzdeki uyarılar sadece kolaylık.
- **Hafta 6 (ilan limiti):** Doğrulanmış öğrenci için 20 aktif ilan sınırı aynen duruyor. Doğrulanmamışlar için 3 ilan sınırının yerini artık V6 aldı (hiç yeni ilan veremiyorlar), ama eski ilanlarını düzenleyebiliyorlar.
- **Hafta 7 (olaylar):** Doğrulama `student.verified` olayını yayınlıyor; bildirim, teklif servisine dokunulmadan dinleyiciyle yazılıyor.
- **Hafta 9 (Brevo):** Kod, mevcut `Mailer` arayüzüyle gidiyor; hata yönetimi (zaman aşımı, yeniden deneme, günlük) aynen kullanılıyor.
- **Hafta 10 (AI kotası):** Öneri ucu artık sadece doğrulanmış öğrencilere açık; böylece sahte hesaplar Gemini kotasını tüketemiyor.

## Kurulum
1. **XAMPP:** `php backend/database/migrate.php` (yeni migration 016 çalışır) ya da baştan kurmak için `--fresh --seed`.
2. `php backend/tests/dogrulama_test.php` → 65 testin hepsi geçmeli.
3. Brevo anahtarı yoksa kod ekranda gösterilir (geliştirme modu). Gerçek e-posta için Hafta 9'daki `BREVO_API_KEY` ve `MAIL_FROM` yeterli; yeni anahtar gerekmez.
4. **Render:** Ek ayar yok. `start.sh` açılışta migration'ları çalıştırır.

## Gösterilecek ilerleme (örnek veriyle)
1. **Kısıt:** `mert.soylu3@ogrenci.example.com` / `Test1234!` (doğrulanmamış) ile giriş yap. **İlan Ver** → form yerine "🎓 İlan vermek için öğrenci doğrulaması gerekli" kutusu. Bir ilanın sayfasında Mesaj/Teklif butonları yerine aynı kutu.
2. **Sunucu kontrolü:** Aynı kullanıcıyla `POST /api/listings` isteği → `403 {"dogrulama":"gerekli"}` (Postman veya tarayıcı konsolu).
3. **Hesabım → Öğrenci doğrulaması:** Önce `mert@gmail.com` yaz → "Sadece okul e-postası". Sonra okul adresini yaz → **Kod gönder** → buton 60 sn geri sayar.
4. Yanlış kod `000000` → "Kod hatalı (kalan hak: 4)". Doğru kodu yaz → 🎉 "Öğrenci doğrulamanız tamamlandı", geçerlilik **03.12.2027**. 🔔 bildirim gelir.
5. **İlan Ver** artık açık.
6. **Yönetici** (`yonetici@ogrenci.example.com`) → Yönetim Paneli: kullanıcının yanında "📧 okul e-postası · 03.12.2027'e kadar" ve "Son 7 gün: 1 kod gönderildi · 1 doğrulama · 1 yanlış deneme".
7. **Canlı sitede** gerçek bir `@bingol.edu.tr` adresiyle yeni hesap açılıp kod e-postayla alınabilir (örnek hesapların `ogrenci.example.com` adresleri gerçek olmadığı için onlara e-posta gelmez).

## Test sonucu
- **`dogrulama_test.php`: 65/65 geçti.** Sahte e-posta servisi gönderilen kodu yakalıyor, sahte saat "15 dakika geçti", "1 yıl geçti" durumlarını beklemeden deniyor. Kapsadığı konular:
  - V7: okul adresiyle kayıt otomatik doğrulamıyor.
  - V1: Gmail, taklit alan adı, bozuk biçim reddi; alt alan adı ve büyük harf kabulü.
  - V2: kod 6 haneli; veritabanında kodun kendisi yok; 15 dk süre; e-posta içeriği; süresi dolan kod.
  - V3: kalan deneme mesajı; biçim hatası deneme hakkı yemiyor; 5. yanlışta iptal; iptal edilen kod doğru yazılsa da geçmiyor.
  - V4: 60 sn bekleme; yeni kod gelince eskisi iptal; günde 5 kod; adrese saatte 5 kod.
  - V5: başkasının doğruladığı adres, başkasının kayıt adresi, kod beklerken adresin başka hesapta doğrulanması (yarış durumu), veritabanında UNIQUE.
  - E-posta hatasında 502 ve kodun iptali; e-posta servisi yokken canlıda 503, geliştirme modunda `dev_code`.
  - V8: 365 gün, 20 gün kala uyarı, son 30 günde yenileme, oturum açıkken sürenin dolması, yönetici doğrulaması ve kaldırması.
  - V6: `requireVerified` 401/403/geçer/yönetici muaf; ilan, teklif ve AI uçlarında kullanılıyor; mesajda yeni konuşma engeli, cevap serbest.
- **Diğer testler:** `ai_test.php` ve `api_integration_test.php` (SQLite) geçti. `crud`, `auth`, `listing`, `offer_message`, `ogrenci` testleri bu ortamda MySQL yerine SQLite'a çevrilmiş şemayla çalıştırıldı ve geçti. Tek istisna, sadece MySQL'de denenebilen Hafta 4 CHECK kısıtı. **XAMPP'te MySQL ile tekrar çalıştırılmalı.**
- **Tarayıcıda uçtan uca (yerel sunucu, geliştirme modu):** Doğrulanmamış hesapla İlan Ver ve ilan sayfasındaki kutular, Gmail reddi, yanlış kod (kalan hak 4), doğru kodla doğrulama, bildirim, İlan Ver'in açılması ve yönetim paneli özeti denendi. Telefon genişliğinde (390 px) yatay taşma yok.

## Yapay zekâ kullanımı
Claude şu işlerde kullanıldı: doğrulama yöntemlerinin karşılaştırılması (okul e-postası kodu, öğrenci belgesi yükleme, okul sistemiyle giriş), kural listesinin ve test senaryolarının tartışılması, kodun ve raporun taslağı. Kodun özetlenmesi, `hash_equals`, deneme ve süre sınırları OWASP'ın tek kullanımlık kod önerileriyle karşılaştırıldı. Kodlar testlerle ve tarayıcıda denenerek kontrol edildi.

---

## Öğrencinin kendi geliştirdiği bölümler

### 1. Modülün çekirdek mantığı (`StudentVerificationService::requestCode()`, `confirm()`)
- **Sıra önemli:** Önce ucuz kontroller (biçim, alan adı), sonra veritabanı kontrolleri (adres başka hesapta mı, bekleme, sınırlar), en son kod üretme ve e-posta. Böylece kural dışı istek hiç e-posta harcamıyor.
- **Kod kaydı:** Kodun özeti kullanıcı numarası ve adresle birlikte alınıyor (`sha256(userId|email|kod)`). Aynı kod iki kullanıcıda farklı özet verir.
- **Doğrulama tek toplu işlemde:** Kodun "dogrulandi" olması ve hesabın doğrulanması birlikte yapılıyor; biri olup diğeri olmazsa yarım kayıt kalmıyor (Hafta 7'deki teklif kabulüyle aynı yaklaşım).
- **Yarış durumu:** Kod doğru olsa bile, kod beklerken aynı adres başka hesapta doğrulandıysa işlem reddediliyor. Ayrıca veritabanındaki UNIQUE kısıtı son güvence.

### 2. Kendi kuralım: V8 – doğrulama 365 gün geçerli
**Kural:** Doğrulama bir öğretim yılı (365 gün) geçerli. Süresi dolan hesap, bir sonraki isteğinde otomatik olarak doğrulanmamış sayılıyor ve ilan/teklif veremiyor. Bitmesine 30 gün kala Hesabım'da "⏳ Doğrulamanızın bitmesine N gün kaldı" uyarısı ve yenileme formu çıkıyor.

**Neden:**
- Okul e-postası mezuniyetten sonra bir süre açık kalabiliyor; doğrulama süresiz olsaydı mezun olan biri yıllarca "öğrenci" görünürdü.
- Yenileme zahmetsiz: aynı formdan tek kodla yapılıyor.
- Yönetici doğrulaması da 1 yıl geçerli; yani kimse süresiz muaf değil.

**Nasıl:** `AuthService::userFromToken()` her istekte `StudentVerificationService::applyExpiry()`'yi çağırıyor. `verified_until` geçmişse `is_verified = 0` yapılıyor; bu yüzden oturum açık olsa bile süre dolduğu anda kısıt devreye giriyor. Ayrı bir zamanlanmış görev gerekmiyor.

**Test:** `dogrulama_test.php` → "V8 – ÖĞRENCİ BÖLÜMÜ" başlığı altındaki 10 test.

---

## Sözlü sınav hazırlık notları

**1) Öğrenci doğrulamasını nasıl yaptın?**
Okul e-postasına kod gönderiyorum. Öğrenci Hesabım'da okul e-postasını yazıyor, oraya 6 haneli bir kod gidiyor, kodu siteye girince hesabı doğrulanıyor. Kodu girebilen kişi o posta kutusunun sahibi, yani o okulun öğrencisi. Kod 15 dakika geçerli, tek kullanımlık ve veritabanında kodun kendisi değil özeti duruyor. Doğrulama bir yıl geçerli.

**2) Sahte hesabı nasıl azalttın?**
- Sadece okul alan adı kabul ediliyor, Gmail gibi adreslerle doğrulama olmuyor.
- Bir okul e-postası sadece bir hesabı doğrulayabiliyor; veritabanında da UNIQUE.
- Adresi yazmak yetmiyor, kodla sahibi olduğunu kanıtlamak gerekiyor.
- Kodu tahmin etmek için sadece 5 deneme hakkı var.
- Doğrulanmamış hesap ilan, teklif ve yeni mesaj yapamıyor; yani sahte hesap açmak bir işe yaramıyor.
- Yönetici şüpheli hesabın doğrulamasını kaldırabiliyor; o okul adresi yeniden kullanılamıyor.

**3) Bu modülün verisini nasıl modelledin?**
İki parça var. `users` tablosuna okul e-postası (UNIQUE), doğrulama zamanı, geçerlilik sonu ve yöntem ekledim. Ayrı bir `student_verifications` tablosunda her kod isteği duruyor: kimin, hangi adrese, kodun özeti, kaç yanlış deneme, durumu ve son kullanma zamanı. Bu tablo aynı zamanda denetim kaydı; sınırları da buradan sayıyorum.

**4) Bu modülde hangi iş kuralını neden koydun?**
Kendi kuralım V8: doğrulama 365 gün geçerli. Çünkü okul e-postası mezuniyetten sonra da açık kalabiliyor; süresiz olursa mezun biri hep öğrenci görünür. Süre dolunca hesap kendiliğinden doğrulanmamış oluyor, 30 gün kala da uyarı çıkıyor. Diğer önemli kural V5: bir okul e-postası tek hesap; sahte hesabı asıl o engelliyor.

**5) Bu modülü diğer modüllerle nasıl entegre ettin?**
- Yetki tarafında Hafta 5'teki `requireUser` ve `requireRole` gibi bir `requireVerified` ekledim ve ilan, teklif, yapay zekâ önerisi uçlarına koydum.
- Mesajda yeni konuşma başlatmayı engelledim, cevap vermeyi bıraktım.
- E-postayı Hafta 9'daki Brevo altyapısıyla gönderiyorum.
- Doğrulanınca bildirim, Hafta 7'deki olay sistemiyle gidiyor.
- Arayüzde Hesabım'a doğrulama kartı, İlan Ver ve ilan sayfasına "doğrulama gerekli" kutusu, yönetim paneline özet ekledim.

## Teorik kavramlar (kısa)
- **Veri modeli:** Kullanıcının kalıcı doğrulama bilgisi `users`'ta, geçici ve çok sayıda olabilen kodlar ayrı tabloda (1-N). Kural veritabanında da var: `school_email` UNIQUE.
- **İş kuralı / doğrulama:** V1–V8 tek serviste; her kural testli; hata kodları anlamlı (409 çakışma, 410 süresi dolmuş, 429 çok fazla deneme, 503 servis kapalı).
- **Modülerlik:** Modül kendi servisi, deposu ve denetleyicisiyle ayrı; diğer modüllere sadece `requireVerified` ve bir olayla bağlanıyor.

## Kaçınılan sık hatalar
- **Doğrulamayı atlamak:** Kontrol sadece arayüzde değil sunucuda (`requireVerified`, 403). Arayüzdeki gizleme sadece kolaylık.
- **Erişim/sahiplik kontrolünü unutmak:** Kod sadece kodu isteyen hesaba sayılıyor (özet kullanıcı numarasıyla alınıyor); başkasının kodu işe yaramıyor. Yönetici uçları rol kontrollü.
- **İlişkili kayıtları yönetmemek:** Kodlar kullanıcı silinince `ON DELETE CASCADE` ile siliniyor. Doğrulama ile kodun durumu tek toplu işlemde değişiyor. Yeni kod gelince eski kodlar iptal ediliyor.

## Bilinen sınırlar
- Okul e-postası mezuniyetten sonra da açık kalabiliyor; yıllık yenileme bunu sınırlıyor ama kesin çözüm okulun öğrenci bilgi sistemiyle (ör. e-Devlet/OBS) entegrasyon olurdu.
- Okul e-posta sunucusu Brevo'dan gelen e-postayı gereksiz klasörüne atabilir; kartta "gereksiz klasörünü de kontrol edin" yazıyor.
- Kod özetinde ek bir gizli anahtar (pepper) yok; veritabanı ele geçirilirse 6 haneli kod denenerek bulunabilir. Ama kod 15 dakikada geçersiz olduğu ve tek kullanımlık olduğu için pratik risk düşük.
- Ücretsiz Render planında veritabanı her açılışta sıfırlandığı için canlıda yapılan doğrulama da sıfırlanır (Hafta 8'den beri bilinen sınır).
