# Hafta 14 – Dokümantasyon, Arayüz İyileştirme ve Dağıtım Hazırlığı

## Haftanın amacı
Teknik dokümantasyonu tamamlamak, kullanılabilirliği iyileştirmek ve projeyi dağıtıma hazırlamak. PDF'teki teknik çalışmalar şöyle karşılandı:

- **README ve kurulum yönergesi:** README baştan yazıldı: ne işe yaradığı, 5 adımda kurulum, kullanım turu, ortam değişkenleri, testler, canlıya alma, proje yapısı, sorun giderme, ekran görüntüleri.
- **Teknik dokümantasyon (mimari, modüller, API):** [mimari.md](mimari.md) güncellendi, [moduller.md](moduller.md) ve [api.md](api.md) yeni yazıldı. API belgesi koddaki rotalarla birebir karşılaştırıldı.
- **Arayüz / kullanılabilirlik:** Kendi yazdığımız erişilebilirlik denetimi 13 sayfada **102 sorun** buldu, hepsi düzeltildi (**0**). Telefonda okunamayan ilan filtreleri düzeltildi.
- **Ortam değişkenleri ve dağıtım hazırlığı:** Ayarlar tek yerden ve ortam değişkenleriyle (`Core/Config.php`), dağıtım öncesi kontrol betiği (`scripts/kontrol.php`), [dagitim.md](dagitim.md). Kurulum **temiz ortamda** doğrulandı.

**Teslim edilenler:** Tamamlanmış README · teknik dokümantasyon (mimari, modüller, API, dağıtım) · güncellenmiş arayüz.

## Bu hafta eklenen / değişen dosyalar

| Katman | Dosya | Ne yapar |
|---|---|---|
| **Belge** | `README.md` | Baştan yazıldı (yukarıda) |
| | `docs/mimari.md` | Katmanlar, "teklifi kabul et" isteğinin yolculuğu, güncel klasör yapısı, güvenlik katmanları, XAMPP/Render ortamları |
| | `docs/moduller.md` (yeni) | 11 modülün görevi, dosyaları, nasıl çalıştığı, kuralları ve testleri |
| | `docs/api.md` (yeni) | Bütün uçlar, cevap biçimi, durum kodları, curl örneği |
| | `docs/dagitim.md` (yeni) | Dağıtım seçenekleri, ortam değişkenleri, yeni bilgisayara kurulum, temiz ortam doğrulaması, Render, kontrol listesi, sorunlar |
| | `docs/img/` | README ekran görüntüleri |
| **Backend** | `src/Core/Config.php` (yeni) | Ayarları tek yerden yükler: `config.php` (yoksa örnek) + ortam değişkenleri. `production`'da debug zorla kapalı |
| | `index.php`, `migrate.php`, `seed.php`, `haftalik_ozet.php`, testler | Ayarı kendileri okumak yerine `Config::load()` (aynı kod 12 yerde tekrar ediyordu) |
| | `scripts/kontrol.php` (yeni) | Dağıtım öncesi kontrol: PHP eklentileri, ayarlar, migration, izinler, gizli anahtar taraması, `--uretim`, `--url` |
| | `tests/config_test.php` (yeni, 22 kontrol) | Ortam değişkeni öncelikleri, boş şifre, `.env` okuma, production'da debug, gizli anahtarın depoda olmaması |
| | `.env.example` | `APP_ENV`, `DB_*`, `COOKIE_SECURE`, `APP_DEBUG` açıklamalarıyla |
| **Dağıtım** | `docker/start.sh`, `docker/apache.conf` | Açılışta `APP_ENV=production` ve `kontrol.php --uretim`; Apache'nin İngilizce hata sayfası yerine kendi 404 sayfamız |
| **Arayüz** | `js/auth.js` | Bütün sayfalarda: "İçeriğe atla", menüde bulunulan sayfa (`aria-current`), Çıkış buton oldu, durum mesajları ekran okuyucuya, hatalı alana odak |
| | `pages/ilanlar.html`, `js/ilanlar.js` | Görünür etiketli filtreler, telefon düzeni, "Filtreleri temizle" |
| | `css/style.css` | Odak çerçevesi, kontrast, hareket azaltma, filtre düzeni |
| | `404.html` (yeni), `index.html`, `mesajlar.html`, `bildirimler.html`, `yonetim.js`, `hesabim.js` | 404 sayfası, güncel modül listesi, eksik başlık, `href="#"` bağlantılar, etiketsiz rol seçimi |

## Arayüz ve kullanılabilirlik iyileştirmeleri

### Nasıl ölçüldü?
Tarayıcıyı otomatik süren bir betikle 13 sayfa (giriş yapmadan, öğrenci ve yönetici olarak) tek tek açıldı ve şu kurallar denetlendi: sayfa dili ve başlığı, tek `h1` ve başlık sırası, `main` bölgesi, "içeriğe atla" bağlantısı, etiketsiz form alanı, adı olmayan buton/bağlantı, `href="#"` ile buton taklidi, menüde bulunulan sayfa, durum mesajlarının ekran okuyucuya bildirilmesi, **renk kontrastı (WCAG AA 4,5:1)**, odak stili, hareket azaltma, telefonda yatay taşma ve JavaScript hatası.

| | Önce | Sonra |
|---|---|---|
| Toplam sorun | **102** | **0** |
| Etiketsiz form alanı | 22 | 0 |
| Kontrastı yetersiz yazı | 10 (en kötüsü yıldızlar 2,17:1) | 0 |
| Ekran okuyucuya bildirilmeyen mesaj | 11 | 0 |
| İçeriğe atla / menüde bulunulan sayfa / odak stili | hiçbir sayfada yok | her sayfada |
| Klavyede ilk Tab | Logo | **İçeriğe atla** |

### Yapılanlar
1. **Telefonda ilan filtreleri okunmuyordu** (en görünür sorun): Hafta 6'da eklenen 8 sütunlu kural, telefon kuralından sonra yazıldığı için onu eziyordu; 7 kutu 390 piksele sıkışıyor, içleri okunmuyordu. Filtreler artık **görünür etiketli** ("Kategori", "Tür", "En az ₺"…), telefonda iki sütun, Ara butonu tam genişlik.
2. **Klavye ile kullanım:** "İçeriğe atla" bağlantısı (Tab'a ilk basışta çıkar, menüyü atlar); klavyeyle gezerken turuncu **odak çerçevesi** (fareyle tıklayınca çıkmaz); Çıkış bağlantı değil **buton** (Enter/Boşluk ile çalışır).
3. **Ekran okuyucu:** Menüde bulunulan sayfa işaretli (`aria-current`, görsel olarak da altı çizili); form ve durum mesajları `role="status"` (içerik değişince okunur); hatalı alan `aria-invalid` ve hata metnine bağlı; form gönderilince **ilk hatalı alana odaklanılır**; mesajlar sayfasına gizli başlık, yönetim panelinde rol seçimlerine ad.
4. **Renk kontrastı:** Yeşil/turuncu rozetler, yıldızlar, "doğrulanmış" kutusu koyulaştırıldı; hepsi en az 4,5:1.
5. **Hareket azaltma:** İşletim sisteminde "animasyonları azalt" açık olan kullanıcıda geçişler kapalı.
6. **Boş sonuç ve hata durumları:** Aramada sonuç yoksa "Filtreleri temizle" butonu; canlı sunucuda bulunamayan sayfa için Türkçe 404 sayfası.
7. **Güncellik:** Ana sayfadaki modül listesi Hafta 10'da kalmıştı (hatta bir modül iki kez yazılıydı); doğrulama ve istatistik eklendi.

## Ortam değişkenleri ve dağıtım hazırlığı
- **Önce:** Ayar dosyası 12 ayrı yerde ayrı ayrı okunuyordu. Veritabanı adı/şifresi sadece `config.php` ile değişebiliyordu; canlıda bunun için ayrı bir `config.docker.php` gerekiyordu.
- **Sonra:** `Config::load()` tek yer. Öncelik: `config.php` (yoksa örnek) → ortam değişkeni / `.env`. Aynı kod XAMPP'te `root`/şifresiz, canlıda ayrı kullanıcı ve rastgele şifreyle değiştirilmeden çalışıyor. `APP_ENV=production` ise debug ne yazılırsa yazılsın kapalı.
- **Dağıtım öncesi kontrol (`kontrol.php`):** PHP sürümü ve eklentiler · hangi ayar dosyası, hangi veritabanı · anahtarların tanımlı olup olmadığı (değeri **yazılmaz**) · migration'ların hepsi çalışmış mı · `uploads/` yazılabilir mi, `.htaccess`'ler yerinde mi · **depoda gizli anahtar var mı** (Gemini, Brevo, Cloudinary, özel anahtar kalıpları) · `--uretim`: debug kapalı mı, çerez HTTPS mi, root kullanılıyor mu, şifre boş mu · `--url`: site açılıyor mu, `.env` ve kaynak kod tarayıcıya kapalı mı.
- **Gizli anahtar depoda yok:** Bütün Git geçmişi tarandı, anahtar bulunmadı. `.env` ve `config.php` hiçbir commit'te yok.

## Temiz ortamda kurulum doğrulaması
"Benim bilgisayarımda çalışıyor" yetmez; kurulum README'yi hiç görmemiş biri gibi sıfırdan denendi. Asıl proje bozulmasın diye ayrı klasöre ve **ayrı veritabanına** kuruldu (`hafta14-temiz-kurulum.bat`):

| Adım | Ne yapıldı | Sonuç |
|---|---|---|
| 1 | GitHub'dan **ZIP** indirildi (git kullanılmadan), `C:\xampp\htdocs\kt-temiz`'e çıkarıldı | ✔ İndirilen kopyada `.env` ve `config.php` **yok** |
| 2 | `backend/.env` içine sadece `DB_NAME=kampus_takas_temiz` | ✔ Ortam değişkeniyle ayrı veritabanı |
| 3 | `php backend/database/migrate.php --fresh --seed` | ✔ 17 migration + örnek veri |
| 4 | `php backend/scripts/kontrol.php --url=http://localhost/kt-temiz` | ✔ **Hata yok** (4 uyarı: anahtar yok, git yok – beklenen). `.env`, `config`, kaynak kod tarayıcıya **403** |
| 5 | `php backend/tests/calistir.php` (uçtan uca test kt-temiz adresine) | ✔ **417 kontrol geçti, 0 kırık** · 12 dosya · kural kapsamı %97 |
| 6 | http://localhost/kt-temiz/frontend/ | ✔ HTTP 200 |

Ortam: Windows, XAMPP, PHP 8.2.12, MariaDB 10.4.32, 11.12.2026. Ayrıca GitHub'dan temiz `git clone` ile bulut ortamında da denendi: bütün PHP dosyaları hatasız, `config_test` 22/22, uçtan uca test 30/30.

## Kurulum
1. `php backend/database/migrate.php` (bu hafta migration yok; Hafta 13'teki veritabanı geçerli).
2. `php backend/scripts/kontrol.php --url=http://localhost/kampus-takas-web-` → `Hata yok ✔`.
3. `php backend/tests/calistir.php` → bütün testler geçmeli.
4. Render: ek ayar yok. Açılışta Logs'ta dağıtım kontrolü sonucu görünür.

## Gösterilecek ilerleme (dokümantasyondan yola çıkarak)
1. GitHub'da **README**'yi aç → "Hızlı başlangıç" adımlarını sırayla göster (yukarıdaki temiz kurulum tablosu bunun kanıtı).
2. `kontrol.php --url=…` çıktısını göster: eklentiler, veritabanı, `.env` 403, gizli anahtar taraması.
3. README → **Kullanım** turu: İlanlar → filtreler (telefon genişliğinde de) → ilan → teklif → istatistikler.
4. **Klavyeyle:** ilk Tab → "İçeriğe atla" → Enter → içerik; odak çerçevesi; menüde altı çizili bulunulan sayfa.
5. [docs/api.md](api.md) → curl örneğiyle giriş ve `/auth/me`.
6. [docs/dagitim.md](dagitim.md) → ortam değişkenleri tablosu ve kontrol listesi.

## Yapay zekâ kullanımı
Claude şu işlerde kullanıldı:
- README'nin bölüm düzeni ve dokümantasyon taslakları (mimari, modüller, API, dağıtım).
- Erişilebilirlik denetim betiği ve düzeltmelerin taslağı.
- `Config` sınıfı, `kontrol.php` ve temiz kurulum betiğinin taslağı.

Dokümantasyon **koda karşı** kontrol edildi: API belgesi rotalardan çıkarıldı; yazılan her durum kodu, sınır ve teklif durumu kodda arandı. Yanlış çıkanlar düzeltildi (ör. taslakta `withdraw` "teklifi geri çekme" diye yazılmıştı, kodda "kabulden sonra vazgeçme"; tablo sayısı 15 değil 14; 429 kodunun nerelerde kullanıldığı). Kurulum adımları temiz ortamda gerçekten çalıştırılarak doğrulandı.

---

## Öğrencinin kendi geliştirdiği bölümler

### 1. Mimari ve modül açıklamaları
[mimari.md](mimari.md) ve [moduller.md](moduller.md) projeyi kendi anlatımımla açıklıyor: neden katmanlı yapı, bir isteğin hangi dosyalardan geçtiği ("teklifi kabul et" örneği), her modülün kuralları ve neden öyle seçildiği (ör. bildirimlerin olayla gönderilmesi: e-posta çökse bile teklif kabul edilir).

### 2. Kurulum adımlarını temiz ortamda doğrulamak
README'deki adımlar, GitHub'dan sıfırdan indirilen kopyada ayrı klasör ve ayrı veritabanıyla uygulandı; 417 kontrolün hepsi geçti (yukarıdaki tablo). Bunu kolaylaştırmak için veritabanı adının ortam değişkeniyle değişebilmesi (`DB_NAME`) bu hafta eklendi.

---

## Sözlü sınav hazırlık notları

**1) README'de hangi bölümler olmalı?**
Önce projenin ne olduğu ve ne işe yaradığı. Sonra kurulum adımları: ne gerekiyor, hangi komutlar, sırayla. Sonra nasıl kullanılacağı, yani demo hesaplar ve kısa bir tur. Ortam değişkenleri, testlerin nasıl çalıştırılacağı, canlıya alma, proje yapısı ve sorun giderme. Benim README'mde ayrıca ekran görüntüleri ve diğer belgelere bağlantılar var.

**2) Ortam değişkenlerini neden kullanıyorsun?**
İki sebeple. Birincisi güvenlik: API anahtarı ve şifre koda yazılırsa GitHub'a gider, herkes görür. Ortam değişkeninde olunca depoda hiç yer almıyor. İkincisi aynı kodun farklı yerlerde çalışması: bilgisayarımda veritabanı root ve şifresiz, canlıda ayrı kullanıcı ve şifre. Kodu değiştirmeden sadece ortamı değiştiriyorum.

**3) Projeni başka biri nasıl çalıştırır?**
README'deki adımları izler: XAMPP'i kurar, projeyi GitHub'dan indirip htdocs'a koyar, Apache ve MySQL'i açar, migrate komutuyla veritabanını kurar. Sonra kontrol betiğini çalıştırıp her şeyin yerinde olduğunu görür ve siteyi açar. Bunu kendim temiz bir klasörde ve ayrı bir veritabanında denedim; 417 testin hepsi geçti.

**4) Hangi kullanılabilirlik iyileştirmesini yaptın?**
En önemlisi telefonda ilan filtrelerinin okunmamasıydı; kutular sıkışıyordu. Filtrelere görünür etiketler koydum ve telefonda iki sütun yaptım. Bir de erişilebilirlik: klavyeyle gezen için "içeriğe atla" bağlantısı ve odak çerçevesi ekledim, renk kontrastını düzelttim, mesajların ekran okuyucuya okunmasını sağladım. Kendi yazdığım denetimle 102 sorunu 0'a indirdim.

**5) Dağıtımda karşılaşabileceğin bir sorun nedir?**
Mesela bilgisayarımda çalışıp canlıda çalışmaması. Bunu yaşadım: yapay zekâ anahtarı Render'da geçersiz görünüyordu, anahtar yenilendi, panele yapıştırırken araya girebilen boşluğu da kodda temizliyorum. Başka bir örnek, ücretsiz planda diskin kalıcı olmaması, her açılışta veritabanı sıfırlanıyor. Bunları yakalamak için dağıtım öncesi kontrol betiği yazdım; canlıda her açılışta çalışıyor.

## Teorik kavramlar (kısa)
- **Teknik dokümantasyon:** Projeyi kurmak, kullanmak ve geliştirmek için gereken bilgi: README (giriş kapısı), mimari, modüller, API başvurusu, kurulum/dağıtım. Kodla birlikte güncel tutulur, yoksa yanıltır.
- **Ortam değişkeni / gizli bilgi yönetimi:** Ortama göre değişen ayarlar ve gizli bilgiler (anahtar, şifre) koddan ayrılır; sunucunun ortamından veya depoya girmeyen bir dosyadan (`.env`) okunur. Depoya sadece değişkenlerin **adları** (`.env.example`) girer.
- **Dağıtım:** Uygulamanın kullanıcıların erişebileceği bir sunucuya kurulması. Yerel sunucu, paylaşımlı hosting, VPS, konteyner/PaaS (bizde Docker + Render) gibi seçenekler var. Dağıtımdan önce kontrol listesi ve otomatik kontrol yapılır.
- **Erişilebilirlik:** Sitenin engelli kullanıcılar dahil herkes tarafından kullanılabilmesi: klavyeyle kullanım, ekran okuyucu için etiket ve başlıklar, yeterli renk kontrastı (WCAG AA 4,5:1), sadece renge dayanmamak, hareket azaltma.

## Kaçınılan sık hatalar
- **Eksik / eski README:** README baştan yazıldı; temiz ortamda adım adım denendi. Eski kalan yerler (ana sayfadaki Hafta 10 modül listesi, mimari.md'deki Hafta 3 klasör yapısı) güncellendi. API belgesi koddan çıkarıldı.
- **Gizli anahtarı depoya koymak:** Bütün Git geçmişi tarandı, anahtar yok. `.env` ve `config.php` `.gitignore`'da; `kontrol.php` ve `config_test` bunu her çalıştırmada kontrol ediyor.
- **Dokümantasyonu son güne bırakmak:** Her haftanın raporu (`hafta-03` … `hafta-14`) o hafta yazıldı; bu hafta onlar tek bir düzenli dokümantasyona toplandı.

## Bilinen sınırlar
- Erişilebilirlik denetimi kendi yazdığımız kurallarla yapıldı (otomatik araç kütüphanesi kurulamadı); gerçek bir ekran okuyucuyla (NVDA) uzun süreli deneme yapılmadı.
- 404 sayfası canlı sunucuda (Apache ayarı) çalışıyor; XAMPP'te Apache'nin kendi sayfası çıkar.
- Ücretsiz Render planında disk kalıcı değil; kalıcı veri için harici veritabanı `DB_HOST`… ile bağlanabilir ama denenmedi.
