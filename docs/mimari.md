# Mimari

Kampüs Takas iki parçadan oluşur: tarayıcıda çalışan **arayüz** (HTML/CSS/JavaScript) ve sunucuda çalışan **API** (PHP). İkisi sadece JSON ile konuşur. API kendi içinde üç katmana ayrılır: **sunum → iş → veri**.

> Hafta 3'te iskelet olarak kuruldu, Hafta 14'te projenin son hâline göre güncellendi. Modüllerin tek tek açıklaması: [moduller.md](moduller.md) · Uçlar: [api.md](api.md) · Veri modeli: [er-diyagrami.md](er-diyagrami.md) · Kurulum ve canlıya alma: [dagitim.md](dagitim.md)

```mermaid
flowchart TB
    subgraph FE["🖥️ ARAYÜZ  (frontend/)"]
        HTML["12 sayfa<br/>index.html, pages/*.html"]
        JS["js/api.js → fetch()<br/>js/auth.js → menü, oturum, erişilebilirlik"]
        HTML --> JS
    end

    subgraph BE["⚙️ API  (backend/)"]
        IDX["public/index.php<br/>tek giriş noktası + Router"]
        CFG["Core/Config<br/>config.php + ortam değişkenleri"]
        C["SUNUM KATMANI · Controllers<br/>isteği al, yetkiyi kontrol et, JSON döndür"]
        S["İŞ KATMANI · Services<br/>kurallar (K, M, T, R, V, I…), transaction, olay yayınlama"]
        R["VERİ KATMANI · Repositories<br/>sadece SQL (PDO, hazır ifadeler)"]
        EV["Core/Events → Listeners<br/>bildirim + e-posta"]
        CFG --> IDX --> C --> S --> R
        S -. olay .-> EV
    end

    DB[("🗄️ MySQL / MariaDB<br/>kampus_takas · 14 tablo")]
    CLD["☁️ Cloudinary<br/>fotoğraf"]
    BRV["✉️ Brevo<br/>e-posta"]
    GEM["🤖 Google Gemini<br/>kategori/fiyat önerisi"]

    JS -- "HTTP + JSON<br/>HttpOnly çerez" --> IDX
    R --> DB
    S -- "HttpClient (zaman aşımı, yeniden deneme)" --> CLD
    EV -- HttpClient --> BRV
    S -- HttpClient --> GEM
```

## Katmanlar ve görevleri

| Katman | Klasör | Ne yapar | Ne yapmaz |
|---|---|---|---|
| **Sunum** | `src/Controllers` | İstekten veriyi alır (`Request`), kimin istediğine bakar (`Auth`), servisi çağırır, sonucu `Response::json` ile döner | Kural bilmez, SQL yazmaz |
| **İş** | `src/Services` | Bütün iş kuralları burada: "teklif fiyatın yarısından az olamaz", "aynı ilana iki bekleyen teklif olmaz". Birden fazla tabloyu değiştiren işlemleri transaction içinde yapar, olay yayınlar | HTTP'den habersizdir (çerez, başlık bilmez) — bu yüzden testlerde doğrudan çağrılabilir |
| **Veri** | `src/Repositories` | Sadece SQL. Her tablo için bir depo; ortak işler `BaseRepository`'de | Kural koymaz |
| **Ortak** | `src/Core` | Ayarlar, yönlendirme, oturum, olaylar, dış servis istemcisi | |

**Neden katmanlı?** Bir şeyi değiştirince nereye bakacağım belli: SQL değişirse sadece depo, kural değişirse sadece servis değişir. Servisler HTTP bilmediği için testlerde veritabanı ve sahte e-posta ile doğrudan denenebiliyor (Hafta 13'teki 400'e yakın kontrolün çoğu böyle).

## Bir isteğin yolculuğu: "Teklifi kabul et"

`PUT /api/offers/42/accept`

1. **Tarayıcı** — `teklifler.js` → `apiPut('/offers/42/accept')`; çerez otomatik gider.
2. **Giriş noktası** — `public/index.php`: `Config::load()` ayarları okur, güvenlik başlıklarını yazar, `Router` adresi `OfferController` fonksiyonuna eşler.
3. **Sunum** — `OfferController`: `Auth::requireLogin()` → giriş yoksa **401**. Kullanıcıyı servise verir.
4. **İş** — `TradeOfferService::accept()`:
   - Teklif var mı (yoksa **404**), bu kişi ilan sahibi mi (değilse **403**), teklif hâlâ beklemede mi (değilse **422**)?
   - **Transaction:** teklif `kabul`, ilan (takasta karşılık ilan da) `rezerve`, aynı ilana gelen diğer bekleyen teklifler `red`, rezerve olan ilanlara verilmiş başka teklifler `iptal`. Biri hata verirse hepsi geri alınır.
   - `Events::emit('offer.accepted')`.
5. **Veri** — `TradeOfferRepository` ve `ListingRepository` hazır ifadelerle (`?`) SQL çalıştırır.
6. **Olay dinleyicileri** — `NotificationListeners` teklif verene bildirim yazar; `EmailListeners` e-posta tercihine ve saatlik sınıra (E5) bakıp Brevo ile e-posta gönderir. E-posta hatası kabul işlemini bozmaz.
7. **Cevap** — `{"success": true, "data": {...}}` → arayüz listeyi yeniler, menü sayacı düşer.

## Klasör yapısı

```
kampus-takas-web-/
├── backend/
│   ├── .env.example     → ortam değişkenlerinin listesi (gerçek .env GitHub'a gitmez)
│   ├── .htaccess        → "Require all denied": backend/ tarayıcıya kapalı
│   ├── config/          → config.example.php (XAMPP varsayılanları); config.php gizli
│   ├── database/        → migrations/ (001–017 .sql), seeds/seed.php, migrate.php, schema.sql
│   ├── public/          → DIŞARIYA AÇIK TEK KLASÖR: index.php, .htaccess, uploads/
│   ├── scripts/         → haftalik_ozet.php (zamanlanmış görev), kontrol.php (dağıtım öncesi kontrol)
│   ├── src/
│   │   ├── Core/        → Config, Env, Router, Request, Response, Auth, Database, Events, HttpClient
│   │   ├── Controllers/ → 12 denetleyici (sunum)
│   │   ├── Services/    → 20 servis (iş kuralları, harici servis istemcileri, olay dinleyicileri)
│   │   └── Repositories/→ 14 depo (SQL)
│   └── tests/           → 13 test dosyası + calistir.php (hepsini çalıştırır, rapor yazar)
├── frontend/
│   ├── index.html, 404.html
│   ├── pages/           → 11 sayfa (ilanlar, ilan, ilan-ver, mesajlar, teklifler, …)
│   ├── js/              → api.js (fetch), auth.js (menü/oturum), sayfa başına bir betik, grafik.js
│   └── css/style.css
├── docker/              → canlı sunucu: start.sh, apache.conf, php.ini, config.docker.php
├── Dockerfile, render.yaml
└── docs/                → mimari, modüller, API, dağıtım, ER, güvenlik, test raporu, haftalık raporlar
```

## Güvenlik katmanları (özet)

| Tehdit | Önlem | Nerede |
|---|---|---|
| Kaynak kod / `.env` / `config.php` tarayıcıdan okunması | Sadece `backend/public/` açık, gerisi `Require all denied` | `backend/.htaccess` |
| SQL enjeksiyonu | Her sorgu hazır ifade (`?`); `LIKE` özel karakterleri kaçırılır | Repositories |
| XSS | Arayüzde her metin `esc()` ile yazılır; e-postada kullanıcı metni HTML'e çevrilmez (E4) | `api.js`, `BrevoMailer` |
| Oturum çalma | HttpOnly çerez, veritabanında sadece SHA-256 özeti, 8 saat ömür; canlıda `Secure` | `AuthService` |
| Yetkisiz işlem | Her uçta sunucu tarafı rol/sahiplik/doğrulama kontrolü | `Auth`, servisler |
| Gizli anahtar sızması | Anahtarlar ortam değişkeninde; depoda tarama (`kontrol.php`, `config_test`) | `Env`, `Config` |

Ayrıntı: [guvenlik-notu.md](guvenlik-notu.md)

## Çalışma ortamları

```mermaid
flowchart LR
    subgraph X["💻 Geliştirme: XAMPP (Windows)"]
        XA["Apache + PHP 8.2"] --> XM[("MariaDB<br/>root, şifresiz")]
        XE["backend/.env<br/>API anahtarları"] -.-> XA
    end
    subgraph R["🌐 Canlı: Render (Docker)"]
        RA["Apache + PHP 8.2<br/>APP_ENV=production"] --> RM[("MariaDB<br/>kampus kullanıcısı, rastgele şifre")]
        RE["Render → Environment<br/>API anahtarları"] -.-> RA
    end
    G["GitHub · main"] -- "push → otomatik yayın" --> R
```

Aynı kod iki ortamda da değiştirilmeden çalışır; farklar sadece ayarlardadır. Ayrıntı ve kontrol listesi: [dagitim.md](dagitim.md).
