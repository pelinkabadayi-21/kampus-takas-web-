# API Başvuru Belgesi

Kampüs Takas'ın arayüzü ile sunucusu arasındaki bütün konuşma bu REST/JSON API üzerinden olur. Bu belgedeki uçlar `backend/public/index.php` dosyasındaki rotalarla birebir aynıdır (Hafta 14'te koddan çıkarılarak kontrol edildi).

## Temel bilgiler

| | |
|---|---|
| **Temel adres (XAMPP)** | `http://localhost/kampus-takas-web-/backend/public/api` |
| **Temel adres (canlı)** | `https://kampus-takas.onrender.com/backend/public/api` |
| **Biçim** | İstek ve cevap gövdesi JSON (`Content-Type: application/json`). Fotoğraf yükleme `multipart/form-data`. |
| **Kimlik** | Girişte sunucu `kt_token` adlı **HttpOnly** çerez koyar; tarayıcı her istekte kendisi gönderir. Tarayıcı dışı istemciler aynı anahtarı `Authorization: Bearer <token>` başlığıyla gönderebilir. |
| **Oturum süresi** | 8 saat (`token_ttl_hours`). Çıkışta anahtar sunucudan silinir. |
| **Karakter** | UTF-8; tarihler `YYYY-MM-DD HH:MM:SS`, Türkiye saati. |

### Erişim simgeleri

🔓 herkese açık · 🔑 giriş gerekli · 🎓 doğrulanmış öğrenci (Hafta 11) · 🛡️ sadece yönetici · *sahibi* = kaydın sahibi veya yönetici

### Cevap biçimi

Başarılı cevaplar her zaman `"success": true` içerir:

```json
{ "success": true, "items": [ { "id": 20, "title": "Su Isıtıcı Kettle", "price": 220, "listing_type": "satis",
  "item_condition": "yipranmis", "status": "aktif", "category_name": "Yurt & Ev Eşyası", "owner_name": "Zeynep Kartal",
  "cover_image": null, "image_count": 0 } ], "total": 25 }
```

Hatalı cevaplarda `success: false`, okunabilir bir `error` ve (form hatalarında) alan alan `errors` bulunur:

```json
{ "success": false, "error": "Formda hatalar var",
  "errors": { "title": "Başlık 3-120 karakter olmalı", "price": "Satış ilanında fiyat zorunlu" } }
```

### Durum kodları

| Kod | Anlamı | Örnek |
|---|---|---|
| 200 / 201 | Başarılı / oluşturuldu | İlan oluşturuldu → 201 |
| 401 | Giriş yapılmamış veya oturum süresi dolmuş | `"Bu işlem için giriş yapmalısınız"` |
| 403 | Giriş var ama yetki yok (başkasının ilanı, öğrenci yönetici ucunu çağırdı, doğrulanmamış hesap) | `"Bu sayfaya erişim yetkiniz yok"` · doğrulama gerekiyorsa `"errors": {"dogrulama": "gerekli"}` |
| 404 | Kayıt veya rota yok | `"Rota bulunamadı: GET /api/yok"` |
| 409 | Çakışma | Hesap zaten doğrulanmış; okul e-postası başka hesapta kullanılıyor |
| 422 | Girdi kurala uymuyor (alan alan `errors`) | Başlık 2 karakter, puan 4,5, liste gönderilen alan (Hafta 13 – B2) |
| 429 | Çok fazla deneme | Hesap kilidi (5 hatalı giriş), dakikada 10 mesaj, doğrulama kodu sınırları, saatlik yapay zekâ önerisi sınırı |
| 500 / 502 | Sunucu veya harici servis hatası | Veritabanına bağlanılamadı |

---

## 1. Sistem

| Yöntem | Adres | Erişim | Açıklama |
|---|---|---|---|
| GET | `/health` | 🔓 | API, veritabanı ve harici servis durumu. Anahtarlar **gösterilmez**, sadece açık/kapalı. Hafta 15: `version` (VERSION dosyası, ör. `1.0.0`) ve `commit` (canlıda çalışan commit, yoksa `null`). |

```json
{ "success": true, "app": "Kampüs Takas", "api": "çalışıyor", "database": { "ok": true, "message": "bağlantı başarılı" },
  "integrations": { "image_storage": "yerel", "email": "kapalı", "ai": "kural", "site_url": false } }
```

## 2. Kimlik ve hesap (Hafta 5, 9)

| Yöntem | Adres | Erişim | Gövde | Açıklama |
|---|---|---|---|---|
| POST | `/auth/register` | 🔓 | `{full_name, email, password, student_no?, department?}` | Kayıt. Rol gönderilse bile `ogrenci` olur. Parola 8–72 bayt, harf + rakam. |
| POST | `/auth/login` | 🔓 | `{email, password}` | Giriş. Çerez + `{user, token, expires_in}`. 5 hatalı denemede 15 dk kilit (429). |
| POST | `/auth/logout` | 🔑 | – | Çıkış; anahtar sunucudan silinir. |
| GET | `/auth/me` | 🔑 | – | Giriş yapmış kullanıcı. |
| PUT | `/me/preferences` | 🔑 | `{email_notifications: true\|false}` | E-posta bildirimi aç/kapat. |

## 3. Öğrenci doğrulama (Hafta 11)

| Yöntem | Adres | Erişim | Gövde | Açıklama |
|---|---|---|---|---|
| GET | `/verification` | 🔑 | – | Doğrulama durumu, bekleyen kod, geçerlilik sonu. |
| POST | `/verification/request` | 🔑 | `{school_email}` | Okul e-postasına 6 haneli kod (15 dk). 60 sn bekleme, saatlik/günlük sınır. |
| POST | `/verification/confirm` | 🔑 | `{code}` | Kodu doğrula. 5 yanlışta kod iptal. Doğrulama 365 gün geçerli. |
| GET | `/admin/verifications` | 🛡️ | – | Son 7 günün özeti. |

## 4. Kategoriler ve ilanlar (Hafta 4, 6, 10)

| Yöntem | Adres | Erişim | Açıklama |
|---|---|---|---|
| GET | `/categories` | 🔓 | Kategoriler ve aktif ilan sayıları. |
| GET | `/listings` | 🔓 | Yayındaki ilanlar. Filtreler: `q`, `category_id`, `listing_type` (satis/takas/bagis), `item_condition`, `min_price`, `max_price`, `sort` (yeni/ucuz/pahali), `limit` (≤ 50), `offset`. |
| GET | `/listings/options` | 🔓 | Form seçenekleri: durumlar, buluşma noktaları, sınırlar. |
| GET | `/listings/{id}` | 🔓 | İlan detayı, sahibi, fotoğrafları. Kaldırılmış ilanı sadece sahibi/yönetici görür. |
| GET | `/me/listings` | 🔑 | Kendi ilanlarım (bütün durumlar). |
| POST | `/listings` | 🎓 | İlan oluştur `{title, description?, category_id, listing_type, item_condition, price?, meeting_point?}`. Kurallar K1–K8. |
| PUT | `/listings/{id}` | 🔑 *sahibi* | Kısmi güncelleme; `status` ile yayından kaldır / tamamlandı. |
| DELETE | `/listings/{id}` | 🔑 *sahibi* | İlanı ve fotoğraflarını sil. |
| POST | `/listings/{id}/images` | 🔑 *sahibi* | `multipart/form-data`, alan `image`. JPG/PNG/WEBP, ≤ 5 MB, ≤ 5 adet. Cevapta `storage`: `cloudinary` veya `yerel`. |
| DELETE | `/listings/{id}/images/{imageId}` | 🔑 *sahibi* | Fotoğraf sil. |
| PUT | `/listings/{id}/images/{imageId}/cover` | 🔑 *sahibi* | Kapak fotoğrafı yap. |
| POST | `/ai/suggest` | 🎓 | Kategori ve fiyat önerisi `{title, description?, item_condition?}` veya multipart (+ `image`). Kaynak (`gemini`/`kural`), gerekçe, güven döner. |

Arama notu (Hafta 13): `q` içindeki `%` ve `_` harf olarak aranır (B1), baştaki/sondaki boşluk silinir (B5). Bir parametre liste olarak gönderilirse (`?q[]=a`) **422** döner (B2).

## 5. Mesajlar (Hafta 7)

| Yöntem | Adres | Erişim | Açıklama |
|---|---|---|---|
| GET | `/messages` | 🔑 | Gelen kutusu (konuşma başına son mesaj, okunmamış sayısı). |
| GET | `/messages/{ilanId}/{kisiId}` | 🔑 taraflar | Konuşma; `?after=ID` sadece yeni mesajları getirir. Açınca okundu işaretlenir. |
| POST | `/messages` | 🔑 (yeni konuşma 🎓) | `{listing_id, receiver_id?, body}`. 1–2000 karakter, dakikada en fazla 10 mesaj (M1–M7). |

## 6. Takas teklifleri ve değerlendirme (Hafta 7, 8)

| Yöntem | Adres | Erişim | Açıklama |
|---|---|---|---|
| GET | `/offers` | 🔑 | Gelen ve gönderdiğim teklifler. |
| GET | `/listings/{id}/offers` | 🔑 | İlan sahibi bütün teklifleri, diğerleri sadece kendininkini görür. |
| POST | `/offers` | 🎓 | `{listing_id, offered_listing_id?, offered_amount?, note?}`. Satışta teklif fiyatın yarısından az olamaz (T8). |
| PUT | `/offers/{id}/{işlem}` | 🔑 ilgili taraf | `accept` / `reject` (ilan sahibi, bekleyen teklif), `cancel` (teklif veren, bekleyen teklifini geri çeker), `complete` / `withdraw` (kabulden sonra: takası tamamla / vazgeç). Kabul transaction içinde çakışan teklifleri kapatır. |
| POST | `/reviews` | 🔑 takas tarafı | `{trade_offer_id, rating (1–5 tam sayı), comment?}`. Sadece tamamlanmış takasta, bir kez (R1–R4). |
| GET | `/users/{id}/reviews` | 🔓 | Kullanıcının puan ortalaması ve yorumları. |

## 7. Bildirimler (Hafta 7)

| Yöntem | Adres | Erişim | Açıklama |
|---|---|---|---|
| GET | `/notifications` | 🔑 | Son bildirimler. |
| GET | `/notifications/counts` | 🔑 | Menü sayaçları `{messages, pending_offers, notifications}`. |
| PUT | `/notifications/{id}/read` | 🔑 | Okundu yap. |
| PUT | `/notifications/read-all` | 🔑 | Hepsini okundu yap. |

## 8. İstatistikler (Hafta 12)

| Yöntem | Adres | Erişim | Açıklama |
|---|---|---|---|
| GET | `/stats` | 🔑 | `?range=7\|30\|90\|365` veya `?from=YYYY-MM-DD&to=YYYY-MM-DD`, `&category=`. Özet metni, KPI'lar, seri, kategoriler, huni, veri notları. Aralık en fazla 366 gün. |
| GET | `/stats/me` | 🔑 | Kendi istatistiklerim. |
| GET | `/stats/export` | 🔑 | CSV (`?dataset=ozet\|seri\|kategori\|tur` + aynı filtreler). UTF-8 BOM, `;` ayırıcı. |
| POST | `/admin/stats/weekly-summary` | 🛡️ | `{week_start?, force?}` geçen haftanın özetini yöneticilere bildir (aynı hafta bir kez). |
| GET | `/admin/stats/reports` | 🛡️ | Gönderilen haftalık özetler. |

## 9. Yönetim (Hafta 5, 9, 10)

| Yöntem | Adres | Erişim | Açıklama |
|---|---|---|---|
| GET | `/admin/users` | 🛡️ | Kullanıcı listesi. |
| PUT | `/admin/users/{id}/role` | 🛡️ | `{role: "ogrenci"\|"yonetici"}`. Yönetici kendi rolünü değiştiremez. |
| PUT | `/admin/users/{id}/verify` | 🛡️ | `{is_verified: true\|false}` elle doğrulama. |
| GET | `/admin/stats` | 🛡️ | Genel sayılar (öğrenci bölümü, Hafta 5). |
| GET | `/admin/integrations` | 🛡️ | Harici servis durumu, anahtar parmak izi (`41 karakter, …bQQs`), son 24 saat çağrıları. |
| POST | `/admin/integrations/test` | 🛡️ | `{service: "email"\|"image"}` canlı deneme. |
| GET | `/admin/ai-log` | 🛡️ | Yapay zekâ önerisi günlüğü. |

---

## Örnek: komut satırından deneme (curl)

```bash
API=http://localhost/kampus-takas-web-/backend/public/api
# Giriş yap, çerezi dosyaya kaydet
curl -c cerez.txt -H "Content-Type: application/json" \
     -d '{"email":"deniz.soylu1@ogrenci.example.com","password":"Test1234!"}' $API/auth/login
# Çerezle korumalı uç
curl -b cerez.txt $API/auth/me
# Filtreli arama
curl "$API/listings?listing_type=takas&sort=ucuz&limit=5"
```

Bu akışın tamamı otomatik olarak `backend/tests/e2e_test.php` ile denenir (30 kontrol).
