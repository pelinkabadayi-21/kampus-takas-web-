# Kurulum, Ortam Değişkenleri ve Dağıtım

Bu belge projenin **yeni bir bilgisayara kurulmasını** ve **canlıya alınmasını** adım adım anlatır. Kısa sürümü README'de; ayrıntı, sorun giderme ve kontrol listesi burada.

## 1. Dağıtım seçenekleri

| Seçenek | Ne zaman | Artı | Eksi |
|---|---|---|---|
| **XAMPP (yerel)** | Geliştirme, derste gösterim | Kurulumu kolay, internetsiz çalışır | Sadece kendi bilgisayarında açılır |
| **Render + Docker (bizim canlı sürüm)** | Herkesin linkle açması | GitHub'a her push'ta otomatik yayın, ücretsiz, HTTPS hazır | Ücretsiz planda 15 dk sonra uyur; disk kalıcı değil (veritabanı her açılışta örnek veriyle kurulur) |
| Paylaşımlı hosting (cPanel) | Kalıcı veriyle küçük site | Ucuz, MySQL kalıcı | Elle FTP yükleme, PHP sürümü sağlayıcıya bağlı |
| VPS (sunucu kiralama) | Büyüyen site | Tam kontrol | Güncelleme, yedek, güvenlik tamamen bizde |

Bu projede **XAMPP** (geliştirme) ve **Render** (canlı) kullanılıyor. Aynı kod ikisinde de değiştirilmeden çalışır; farklar sadece **ortam değişkenlerinde**.

## 2. Ortam değişkenleri

Ortama göre değişen ve gizli kalması gereken her şey koda değil ortama yazılır. Kod bunları `Core/Config.php` ile **tek yerden** okur. Öncelik sırası:

1. `backend/config/config.php` (yoksa `config.example.php` → XAMPP varsayılanları)
2. **Ortam değişkeni** (Render paneli → Environment) veya `backend/.env` dosyası → 1'i ezer
3. Sunucuda tanımlı değişken `.env` dosyasındakinden önceliklidir

| Değişken | Örnek | Ne işe yarar | Boşsa |
|---|---|---|---|
| `APP_ENV` | `production` | Canlı ortam işareti; debug **zorla kapanır** | `development` |
| `APP_DEBUG` | `1` | Hata ayrıntılarını göster (sadece geliştirme) | config'deki değer |
| `DB_HOST` · `DB_PORT` | `127.0.0.1` · `3306` | Veritabanı sunucusu | config'deki değer |
| `DB_NAME` | `kampus_takas_temiz` | Veritabanı adı (ör. ikinci bir temiz kurulumu ayrı veritabanında denemek) | `kampus_takas` |
| `DB_USER` · `DB_PASS` | `kampus` · `***` | Veritabanı kullanıcısı. `DB_PASS=` yazılırsa şifre **bilerek boş** olur | `root` · boş |
| `COOKIE_SECURE` | `true` | Oturum çerezi sadece HTTPS'te gönderilir | `false` |
| `ALLOWED_ORIGIN` | `https://site.com` | Başka adresten API erişimi (CORS) | `*` |
| `CLOUDINARY_URL` | `cloudinary://KEY:SECRET@HESAP` | Fotoğraflar Cloudinary'de | Fotoğraflar sunucu diskine |
| `BREVO_API_KEY` · `MAIL_FROM` | `xkeysib-…` · doğrulanmış adres | E-posta bildirimi, doğrulama kodu | E-posta gönderilmez |
| `GEMINI_API_KEY` · `AI_MODEL` | `AIza…` | Yapay zekâ önerisi | Kural tabanlı öneri |
| `SITE_URL` | `https://kampus-takas.onrender.com` | E-postadaki bağlantılar | Render'da kendi adresi |

**Neden ortam değişkeni?**
- **Güvenlik:** Anahtar GitHub'a gitmez. Depo herkese açık olsa bile anahtar görünmez.
- **Taşınabilirlik:** Aynı kod XAMPP'te `root`/şifresiz, canlıda ayrı kullanıcı/rastgele şifreyle çalışır; kodu değiştirmek gerekmez.
- **Değiştirme kolaylığı:** Anahtar sızarsa yenisi panele yazılır, kod yeniden yazılmaz.

**Gizli anahtar kuralları:**
- `.env` ve `config.php` `.gitignore`'da; `backend/.htaccess` tarayıcıdan okunmalarını engelliyor.
- `backend/.env.example` sadece **adları** içerir, değer içermez (`config_test` bunu kontrol ediyor).
- Anahtar ekranda hiçbir zaman tam gösterilmez; yönetim panelinde sadece "41 karakter, …bQQs" gibi parmak izi.
- Depo ve bütün Git geçmişi Hafta 14'te tarandı: anahtar, şifre veya özel anahtar yok (`kontrol.php` bölüm 5).

## 3. Yeni bilgisayara kurulum (XAMPP, Windows)

Ön koşul: [XAMPP](https://www.apachefriends.org) (PHP 8.1 veya üstü). Git isteğe bağlı.

1. **Kodu indir** — `C:\xampp\htdocs\` içine:
   - Git ile: `git clone https://github.com/pelinkabadayi-21/kampus-takas-web-.git`
   - Git yoksa: GitHub → **Code → Download ZIP** → `C:\xampp\htdocs\` içine çıkar, klasörün adını `kampus-takas-web-` yap.
2. **XAMPP Kontrol Paneli** → **Apache** ve **MySQL** → *Start*.
3. **(İsteğe bağlı) Anahtarlar** — `backend\.env.example` dosyasını kopyala, adını `.env` yap, anahtarları yaz. Yazmazsan site yine çalışır.
4. **Veritabanını kur** — XAMPP Kontrol Paneli → **Shell**:
   ```bash
   cd C:\xampp\htdocs\kampus-takas-web-
   php backend/database/migrate.php --fresh --seed
   ```
   Beklenen son satırlar: `17 migration çalıştırıldı.` ve örnek veri özeti.
5. **Kontrol et:**
   ```bash
   php backend/scripts/kontrol.php --url=http://localhost/kampus-takas-web-
   ```
   `SONUÇ: Hata yok ✔` görmelisin (anahtar yoksa birkaç ⚠ uyarı normal).
6. **Aç:** http://localhost/kampus-takas-web-/frontend/ → ana sayfada "API çalışıyor" ve "Veritabanı bağlı".
7. **Testler:** `php backend/tests/calistir.php` → bütün testler geçmeli.

`config.php` oluşturmak **gerekmez**: yoksa XAMPP varsayılanları (root, şifresiz) kullanılır. MySQL şifren varsa `.env`'e `DB_PASS=şifre` yazman yeterli.

### Temiz ortamda doğrulama
"Benim bilgisayarımda çalışıyor" yetmez; README'yi hiç görmemiş biri gibi sıfırdan kurulmalı. Bunun için ayrı bir klasöre ve **ayrı bir veritabanına** kurulum yapılır, mevcut çalışma bozulmaz:

1. GitHub'dan ZIP indirilip `C:\xampp\htdocs\kt-temiz\` klasörüne çıkarılır (`.env`, `config.php` yok – yeni bilgisayardaki gibi).
2. `.env` dosyasına sadece `DB_NAME=kampus_takas_temiz` yazılır.
3. README'deki adımlar sırayla uygulanır: `migrate.php --fresh --seed` → `kontrol.php --url=http://localhost/kt-temiz` → `calistir.php` (uçtan uca test `KT_API=http://localhost/kt-temiz/backend/public/api` ile).
4. Bir adım eksik veya yanlışsa README düzeltilir ve baştan denenir.

Sonuç [hafta-14.md](hafta-14.md#temiz-ortamda-kurulum-doğrulaması) dosyasında.

## 4. Canlıya alma (Render + Docker)

Canlı adres: **https://kampus-takas.onrender.com**

### İlk kurulum
1. https://render.com → GitHub ile giriş → depoya erişim izni.
2. **New → Web Service** → `kampus-takas-web-` → Language **Docker** → Region **Frankfurt** → Plan **Free** → *Deploy*. (Ya da **New → Blueprint**: `render.yaml` ayarları kendisi doldurur.)
3. **Environment** sekmesi → gerekiyorsa `CLOUDINARY_URL`, `BREVO_API_KEY`, `MAIL_FROM`, `GEMINI_API_KEY` → *Save, rebuild and deploy*.
4. 5–8 dakika sonra **Logs**'ta `Kampüs Takas yayında` yazar.

### Konteyner açılırken ne oluyor (`docker/start.sh`)
1. Apache, Render'ın verdiği porta bağlanır.
2. MariaDB başlar; `kampus` kullanıcısı her açılışta **rastgele şifreyle** oluşturulur (root kullanılmaz).
3. `migrate.php --fresh --seed` → tablolar ve örnek veri.
4. Render'daki anahtarlar + `APP_ENV=production` tarayıcıya kapalı `backend/.env`'e yazılır (anahtar imajda veya GitHub'da değil, sadece çalışan konteynerde).
5. **`kontrol.php --uretim`** çalışır; sonucu Logs'ta görünür (debug kapalı mı, çerez HTTPS mi, root kullanılıyor mu, anahtar sızıntısı var mı).
6. Apache ön planda başlar; `/api/health` sağlık kontrolü (`render.yaml → healthCheckPath`).

### Güncelleme
`main` dalına her push → Render otomatik yeniden kurar. Hatalı sürüm çıkarsa Render → **Events** → önceki sürüm → *Rollback*.

## 5. Dağıtım öncesi kontrol listesi

| | Kontrol | Nasıl |
|---|---|---|
| ☐ | Bütün testler geçiyor | `php backend/tests/calistir.php` |
| ☐ | Gizli anahtar depoda yok | `php backend/scripts/kontrol.php` → bölüm 5 |
| ☐ | Canlıda debug kapalı, çerez HTTPS, root yok | `kontrol.php --uretim` (Render Logs) |
| ☐ | Yeni migration varsa sırası doğru, `;` açıklama içinde değil | `migrate.php --status` |
| ☐ | `.env.example` yeni değişkenleri içeriyor | göz |
| ☐ | README ve `docs/` güncel | göz |
| ☐ | `backend/.env`, `config.php`, `docs/raporlar` imaja girmiyor | `.dockerignore` |
| ☐ | Canlıda `/api/health` → `database.ok: true` | tarayıcı |
| ☐ | Canlıda `/backend/.env` → 403/404 | `kontrol.php --url=https://kampus-takas.onrender.com` |

## 6. Dağıtımda karşılaşılan / karşılaşılabilecek sorunlar

| Sorun | Belirti | Neden | Çözüm |
|---|---|---|---|
| **Canlıda yapay zekâ çalışmıyor** (yaşandı, Hafta 10 – Ö9) | Render'da öneri hep "kural tabanlı", Gemini 401 | Anahtar geçersizdi; ayrıca panele yapıştırırken boşluk/satır sonu eklenebiliyor | Anahtar yenilendi; `Env::get` boşlukları siliyor; yönetim panelinde parmak izi ile karşılaştırma |
| **Migration hata verdi** (yaşandı, Hafta 9 – Ö7) | XAMPP'te kurulum yarıda kaldı | SQL açıklamasının içindeki `;` komutu ikiye böldü | Açıklamalarda `;` kullanılmıyor; `migrate.php --status` |
| **API adresi localhost'a gidiyor** (yaşandı, Hafta 8 – Ö2) | Canlıda "API'ye bağlanılamadı" | Arayüzde adres sabit yazılmıştı | `config.js` adresi sayfanın kendi adresinden hesaplıyor |
| **MySQL GROUP BY hatası** (Hafta 8 – Ö4) | Bir ortamda çalışan sorgu diğerinde hata verebilir | MySQL'in `ONLY_FULL_GROUP_BY` modu sürüme/ayara göre açık | Sorgu takma adla gruplanacak şekilde düzeltildi |
| **İlk açılış yavaş** | 50 sn beklemek | Ücretsiz plan 15 dk sonra uyuyor | Normal; gösterimden önce siteyi bir kez aç |
| **Veriler kayboluyor** | Dün açılan ilan yok | Ücretsiz planda disk kalıcı değil | Bilinçli tercih; kalıcı veri için ücretli disk veya harici MySQL (`DB_HOST`…) |
| **Fotoğraf yüklenmiyor** | 500 hatası | `uploads/` yazılamıyor veya `gd`/`fileinfo` eksik | `kontrol.php` bölüm 1 ve 4 |
| **"Veritabanına bağlanılamadı"** | Ana sayfada kırmızı | MySQL kapalı / şifre yanlış | XAMPP'te MySQL Start; şifre varsa `.env` → `DB_PASS` |
| **Sayfalar 404 (API)** | `/api/...` bulunamadı | `mod_rewrite` kapalı veya `.htaccess` eksik | XAMPP'te varsayılan açık; `kontrol.php` bölüm 4 |
