# Sürüm Notları (CHANGELOG)

Bu dosya projenin **etiketli sürümlerini** ve her sürümde neyin değiştiğini listeler.
Sürüm numarası [anlamsal sürümleme](https://semver.org/lang/tr/) kuralına uyar: `ANA.ARA.YAMA`.

- **ANA** (1.x.x): geriye uyumsuz büyük değişiklik (ör. API adreslerinin değişmesi)
- **ARA** (x.1.x): yeni özellik, eskisini bozmadan
- **YAMA** (x.x.1): sadece hata düzeltmesi

Sürümün tek kaynağı depo kökündeki `VERSION` dosyasıdır. Çalışan sitenin sürümü `GET /api/health` cevabında ve her sayfanın alt bilgisinde görünür. Etiketlemeden önce `php backend/scripts/surum.php` çalıştırılır.

---

## [1.0.0] – 2026-12-16 · Final sürüm

Final savunmasında gösterilen sürüm. Ara sürümden (v0.8.0) sonra **5 yeni modül** eklendi; bütün modüller tek sistemde birlikte çalışıyor ve final demo senaryosu otomatik testle doğrulandı.

### Eklenenler
- **Harici API entegrasyonu** (Hafta 9): Cloudinary fotoğraf depolama (erişilemezse sunucu diskine yedek), Brevo e-posta bildirimi (E1–E5), zaman aşımı ve yeniden denemeli `HttpClient`, API günlüğü, yönetim panelinde servis kartı.
- **Yapay zekâ önerisi** (Hafta 10): İlan başlığından kategori ve fiyat önerisi (Google Gemini; anahtar yoksa kural tabanlı), kişisel bilgi maskeleme, sürümlü istem, JSON şeması, D1–D8 çıktı doğrulama, öneri günlüğü.
- **Öğrenci doğrulama** (Hafta 11): Okul e-postasına 6 haneli kod (V1–V8), doğrulanmamış hesaba ilan/teklif/mesaj kısıtı, 365 gün geçerlilik.
- **İlan/işlem istatistikleri** (Hafta 12): Toplulaştırma sorguları, SVG grafikler, CSV dışa aktarma, yöneticiye haftalık özet bildirimi ve zamanlanmış görev.
- **Test altyapısı** (Hafta 13): Sınır ve hata testleri, uçtan uca HTTP testi, tek komutla test çalıştırıcı ve kural kapsam raporu.
- **Dokümantasyon ve dağıtım hazırlığı** (Hafta 14): README baştan, mimari / modüller / API / dağıtım belgeleri, ayarların ortam değişkenleriyle tek yerden okunması (`Config`), dağıtım öncesi kontrol betiği, erişilebilirlik iyileştirmeleri, 404 sayfası.
- **Final entegrasyon** (Hafta 15): Sürüm bilgisi (`VERSION`, `/api/health` → `version`, `commit`), final demo senaryosunu baştan sona deneyen `senaryo_test.php` (44 kontrol), son sürüm kontrol betiği `scripts/surum.php`, Hakkında / sistem haritası sayfası, her sayfada sürümlü alt bilgi.

### Düzeltilenler
- B1: Aramaya `%` veya `_` yazınca bütün ilanların gelmesi.
- B2: Liste olarak gönderilen alanın veritabanına `"Array"` diye yazılması.
- B3: 4,5 puanın sessizce 4 kaydedilmesi.
- B4: T8 hata mesajındaki kuruşsuz sınır.
- B5: Başında/sonunda boşluk olan aramanın sonuç vermemesi.
- Telefonda ilan filtrelerinin okunamaması; 102 erişilebilirlik sorunu (→ 0).
- Render'a yapıştırılan API anahtarındaki görünmez satır sonu (Hafta 10).

Ayrıntı: [docs/hata-listesi.md](docs/hata-listesi.md)

### Güvenlik
- API anahtarları ve veritabanı şifresi sadece ortam değişkeninde; bütün Git geçmişi tarandı, anahtar yok.
- Canlıda (`APP_ENV=production`) hata ayrıntısı her durumda kapalı.

### Bilinen sınırlar
- Ücretsiz Render planında veritabanı her açılışta örnek veriyle yeniden kurulur; 15 dakika kullanılmazsa servis uyur.
- Gerçek bir ekran okuyucuyla (NVDA) uzun süreli deneme yapılmadı.

---

## [0.8.0] – 2026-11-12 · Ara sürüm (vize)

Vize sunumunda gösterilen ilk canlı sürüm.

### Eklenenler
- **Kurulum ve mimari** (Hafta 3): Katmanlı PHP iskeleti, `/api/health`, `/api/categories`.
- **Veritabanı** (Hafta 4): 10 migration, indeksler, sentetik veri, repository katmanı, transaction.
- **Kullanıcı yönetimi** (Hafta 5): Kayıt, giriş, bcrypt, HttpOnly çerezli oturum, hesap kilidi, roller.
- **İlan ve katalog** (Hafta 6): İlan kuralları K1–K8, fotoğraf yükleme (EXIF/GPS silme), arama ve filtreler.
- **Mesajlaşma ve takas teklifi** (Hafta 7): M1–M7, teklif durum makinesi T1–T8, olay tabanlı bildirim.
- **Değerlendirme ve canlı yayın** (Hafta 8): R1–R4, Docker + Render.

[1.0.0]: https://github.com/pelinkabadayi-21/kampus-takas-web-/releases/tag/v1.0.0
[0.8.0]: https://github.com/pelinkabadayi-21/kampus-takas-web-/releases/tag/v0.8.0
