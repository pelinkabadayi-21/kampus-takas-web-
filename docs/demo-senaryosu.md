# Demo Senaryosu – Final (v1.0.0)

> Süre: yaklaşık **8 dakika** · İki tarayıcı penceresi (biri normal, biri gizli pencere).
> Adres: canlı link `https://kampus-takas.onrender.com` veya XAMPP'te `http://localhost/kampus-takas-web-/`
> Vize demosu (v0.8.0) Git geçmişinde: `git show v0.8.0:docs/demo-senaryosu.md`

Bu senaryonun her adımı **otomatik olarak** da denenir: `php backend/tests/senaryo_test.php` (44 kontrol). Başlıklardaki S1…S9 test çıktısındaki adımlarla aynıdır. Sunumdan önce bu test geçiyorsa demo sırasında bir adımın bozulma ihtimali çok düşüktür.

## Hazırlık (sunumdan 10 dakika önce)
- [ ] Canlı linki aç. Ücretsiz sunucu uyuyorsa ilk açılış ~1 dakika sürer. Alt bilgide **v1.0.0** yazdığını gör.
- [ ] Canlı sitede de senaryoyu dene: `php backend/tests/senaryo_test.php https://kampus-takas.onrender.com` → `44/44` (canlıda doğrulama kodu e-postaya gider, test yönetici onayına geçer).
- [ ] Yedek: XAMPP'te Apache + MySQL açık, `php backend/database/migrate.php --fresh --seed` yapılmış. Canlı site açılmazsa buradan devam.
- [ ] Normal pencere: **Deniz** ile giriş. Gizli pencere: boş (kayıt orada yapılacak).
- [ ] İlan Ver formunda kullanılacak fotoğraf masaüstünde hazır.
- [ ] Ekran yakınlaştırma %125; bildirimler kapalı.

| Hesap | E-posta | Parola |
|---|---|---|
| Öğrenci (doğrulanmış) | `deniz.soylu1@ogrenci.example.com` | `Test1234!` |
| Öğrenci (doğrulanmamış) | `mert.soylu3@ogrenci.example.com` | `Test1234!` |
| Yönetici | `yonetici@ogrenci.example.com` | `Yonetici1234!` |

---

## S1. Tanıtım ve sistem durumu (40 sn)
"Kampüs Takas, öğrencilerin ders kitabı ve eşyalarını satabildiği, takas edebildiği ya da bağışlayabildiği bir platform. Backend PHP ve MySQL ile katmanlı mimaride, arayüz kütüphanesiz HTML/CSS/JavaScript."
- Ana sayfa → **Sistem Durumu**: API çalışıyor, veritabanı bağlı, harici servisler, **Sürüm v1.0.0**.
- **Sistem hakkında →** sayfasında 11 modül tablosunu kısaca göster: "Şimdi bu modüllerin hepsini tek bir akışta göstereceğim."

## S2. Katalog ve arama (40 sn) — Hafta 4, 6
- **İlanlar** → kategori *Ders Kitabı*, tür **Satılık**, sıralama **En ucuz** → bir ilana tıkla.
- Detayda kategori, durum, 📍 buluşma noktası, satıcının ⭐ puanı.

## S3. Kayıt, güvenlik ve öğrenci doğrulama (1 dk 15 sn) — Hafta 5, 11
- **Gizli pencere** → *Kayıt Ol*: önce zayıf parola → kurallar kırmızı. Sonra güçlü parolayla kayıt ol.
- **＋ İlan Ver** → form yerine doğrulama gerekli kutusu çıkar (V6; sunucu da 403 döndürür).
- **Hesabım → 🎓 Öğrenci doğrulaması** → `…@bingol.edu.tr` → kod gelir → önce yanlış kod (kalan hak azalır), sonra doğru kod → **Doğrulanmış**.
  - Canlıda e-posta servisi kapalıysa: yönetici penceresinden **Yönetim → Doğrulanmış** kutusunu işaretle ("kod e-postaya gidiyor, demo için yönetici onayı").
- Adres çubuğuna `pages/yonetim.html` → **erişim yetkiniz yok** (sunucu 403).

## S4. Yapay zekâ önerisi, ilan ve fotoğraf (1 dk 15 sn) — Hafta 6, 9, 10
- **＋ İlan Ver** → başlık: *Calculus 1 ders kitabı, az kullanılmış* → **✨ Öneri al**.
- Öneri kutusu: kategori, fiyat ve **makul aralık**, kaynak (yapay zekâ / kural tabanlı), gerekçe, güven. "Önerinin fiyatını sunucu doğruluyor; kategori medyanının ¼'ü ile 4 katı dışındaysa düzeltiliyor (D5)."
- Önerileri uygula → fotoğraf ekle → yayınla. Başlığı TAMAMEN BÜYÜK yazmayı dene → K8 hatası.

## S5. Mesaj ve takas teklifi (1 dk) — Hafta 7
- **Normal pencere (Deniz)** → yeni ilan → **Mesaj gönder** → **💰 Fiyat teklif et** (100 ₺).
- **Gizli pencere** → menüde 💬 ve 🔄 sayaçları arttı → mesaja cevap → ilan sayfası **Gelen teklifler → Kabul et** → ilan **Rezerve**.

## S6. Bildirim, tamamlama ve değerlendirme (45 sn) — Hafta 7, 8
- **Deniz** → 🔔 *"teklifiniz kabul edildi"*.
- Satıcı **Teklifler → ✅ Takas tamamlandı**; Deniz **⭐ Değerlendir** → 5 yıldız + yorum.
- Satıcının **Hesabım** sayfasında değerlendirme görünür.

## S7. İstatistikler (40 sn) — Hafta 12
- **📊** → son 7 gün: KPI kutuları, çizgi/çubuk/huni grafikleri (kendi yazdığımız SVG), **en çok takas edilen kategori** (I8) → **CSV indir**.

## S8. Yönetim paneli (45 sn) — Hafta 5, 9, 10, 11, 12
- **Yönetici** ile giriş → **🛡️ Yönetim**: kullanıcılar ve doğrulama durumu, **harici servisler** kartı (anahtar değeri gösterilmez), **yapay zekâ günlüğü** (az önceki Calculus önerisi orada).

## S9. Güvenlik sınırları ve kapanış (40 sn) — Hafta 5, 13, 14, 15
- Çıkış yap → adres çubuğuna `pages/hesabim.html` → giriş sayfasına yönlendirir (oturum sunucuda silindi).
- Terminal (yedek ekran görüntüsü): `php backend/tests/calistir.php` → **468 kontrol geçti, 0 kırık**.
- GitHub → **Tags / Releases → v1.0.0** ve **CHANGELOG.md**.

**Kapanış:** "On bir modül tek sistemde, uçtan uca çalışıyor. Bu demonun her adımı otomatik testle de doğrulanıyor. Final sürüm GitHub'da **v1.0.0** etiketiyle işaretli; canlı site de bu sürümü çalıştırıyor."

---

### Sorun çıkarsa
| Sorun | Çözüm |
|---|---|
| Canlı link açılmıyor / yavaş | Uyku modu: 1 dk bekle. Açılmazsa XAMPP yedeğine geç (aynı senaryo) |
| "Veritabanına bağlanılamadı" | Render → Logs'ta "MariaDB hazır" yazısını bekle. XAMPP'te MySQL açık mı? |
| Doğrulama kodu gelmiyor | Canlıda e-posta kapalı olabilir → yönetici panelinden doğrula (S3 notu) |
| Öneri "kural tabanlı" çıktı | Normal: Gemini anahtarı yok veya kota doldu; sistem yedek yoldan çalışıyor (A7). Bunu anlatmak artı puan |
| Eklediğim ilan kayboldu | Ücretsiz planda veritabanı her yeniden başlatmada sıfırlanır (bilinen sınır) |
| Bir adım hiç çalışmıyor | Atla, sonraki adıma geç; sözlüde "testte nasıl doğrulandığını" göster (`senaryo_test` çıktısı) |

### Prova kaydı
| Tarih | Ortam | Süre | `senaryo_test` | Not |
|---|---|---|---|---|
| 16.12.2026 | Bulut (Apache + MariaDB 10.11, PHP 8.3) | – | ✔ 44/44 | Arayüz akışı tarayıcıda otomatik denendi; JS hatası yok |
| | XAMPP (kendi bilgisayarım) | | | Prova 1 – sesli, süre tutarak |
| | Canlı (Render) | | | Prova 2 – sunum günü sabahı |
