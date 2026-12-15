# Final Savunması – Hazırlık

> Cevaplar benim anlatımımla yazıldı; ezberlenmek için değil, **kendi cümlelerimle** söyleyebilmek için. Her cevabın sonunda "gösterebileceğim kanıt" var: jüri "göster" derse açacağım dosya veya ekran.

## Sistem tek bakışta
| | |
|---|---|
| Ne | Öğrenciler arası ikinci el kitap/eşya ilan, takas, mesajlaşma platformu |
| Modül | 11 (hesap, ilan, katalog, mesaj, teklif, değerlendirme, bildirim, harici API, yapay zekâ, öğrenci doğrulama, istatistik) |
| Kod | PHP 8 backend ~5.400 satır (48 API ucu), JavaScript arayüz ~2.000 satır, 12 sayfa, 17 migration, 14 tablo |
| Kalite | 13 test dosyası, 468 kontrol, 61 iş kuralından 59'u otomatik testli |
| Yayın | Docker + Render, `main`'e push → otomatik yayın; final sürüm `v1.0.0` |

---

## Sözlü sınav soruları

### 1) Sistemin tamamını uçtan uca anlat.
Bir öğrenci kayıt oluyor; parolası bcrypt ile saklanıyor, giriş yapınca oturum anahtarı HttpOnly çerezde tutuluyor. İlan verebilmesi için önce okul e-postasına gelen 6 haneli kodla öğrenci olduğunu doğruluyor. İlan verirken başlığı yazıyor, "Öneri al" deyince sistem kategori ve fiyat öneriyor; Gemini varsa yapay zekâ, yoksa sitedeki benzer ilanların medyanı. Fotoğraf yükleniyor, Cloudinary'ye gidiyor, ulaşılamazsa sunucu diskine.

Başka bir öğrenci ilanı arıyor, filtreliyor, ilan üzerinden mesaj atıyor ve teklif veriyor. İlan sahibi teklifi kabul edince tek bir transaction içinde ilan rezerve oluyor ve aynı ilana gelen diğer teklifler kapanıyor. Bu bir olay yayınlıyor; bildirim ve e-posta dinleyicileri onu yakalıyor. E-posta servisi çökse bile kabul işlemi geri alınmıyor. Takas tamamlanınca iki taraf birbirini değerlendiriyor. Bu işlemler istatistik panosuna yansıyor, yöneticiye haftalık özet gidiyor.

Teknik olarak her istek tek giriş noktasından geçiyor: `index.php` → yönlendirici → denetleyici → servis (iş kuralları) → depo (SQL) → MySQL.
*Kanıt:* canlı demo S1–S9 · Hakkında sayfası · `php backend/tests/senaryo_test.php` (44/44)

### 2) Mimari kararlarının artı/eksilerini değerlendir.

| Karar | Neden seçtim (artı) | Bedeli (eksi) | Tekrar seçer miydim? |
|---|---|---|---|
| **Katmanlı mimari** (Controller / Service / Repository) | İş kuralı tek yerde; test edilebilir; SQL değişince kural etkilenmez | Daha çok dosya; basit iş için bile 3 katman | Evet |
| **Çerçevesiz (framework'süz) PHP** | Her satırı anlıyorum; XAMPP'te kurulumu kolay; ders için öğretici | Yönlendirici, doğrulama, oturumu kendim yazdım; hata riski ve emek fazla | Derste evet, gerçek işte Laravel/Symfony |
| **Kütüphanesiz JavaScript** | Hızlı açılış, derleme adımı yok, bağımlılık yok | Sayfalar arası tekrar eden kod (menü, form); büyüdükçe yönetmek zor | Küçük projede evet |
| **HttpOnly çerezde oturum** (JWT yerine) | JavaScript anahtarı göremez → XSS ile çalınamaz; sunucuda iptal edilebilir | Her istekte veritabanından kontrol; farklı alan adından API kullanımı zor | Evet |
| **Olay tabanlı bildirim** | Teklif servisi e-postayı bilmiyor; e-posta çökse de teklif kabul edilir | Akışı takip etmek zor (kim dinliyor?) | Evet |
| **Harici servise yedek yol** (Cloudinary → disk, Gemini → kural) | Anahtar yoksa veya servis çökerse site çalışmaya devam eder | İki yolu da test etmek gerekiyor | Evet |
| **Tek konteynerde Apache + MariaDB** (Render ücretsiz) | Ücretsiz, tek komutla yayın | Disk kalıcı değil, veritabanı her açılışta sıfırlanıyor; ölçeklenmez | Sadece demo için |

*Kanıt:* [mimari.md](mimari.md), [moduller.md](moduller.md)

### 3) Yapay zekâyı nerede, neden kullandın?
İki ayrı yerde.

**Ürünün içinde: ilan önerisi.** Öğrenciler hangi kategoriyi seçeceğini ve kaça satacağını bilmiyordu; ya çok pahalı ya çok ucuz ilan açılıyordu. Başlık ve açıklamadan kategori ve fiyat öneriyor. Modele güvenmiyorum: kişisel bilgileri (e-posta, telefon) göndermeden önce maskeliyorum, cevabı JSON şemasıyla istiyorum, kategori listede yoksa veya fiyat kategori medyanının ¼'ü ile 4 katı dışındaysa düzeltiyorum (D5, kendi kuralım), model hata verirse kural tabanlı öneri veriyorum. Fiyatı kullanıcı uygulasa bile sunucu tekrar kontrol ediyor. Her öneri günlüğe yazılıyor; yönetici kaçının kullanıldığını görüyor.

**Geliştirme sürecinde: Claude.** Taslak kod, test fikirleri, belge taslakları için kullandım. Her haftanın AI günlüğünde istemi, çıktıyı ve **nasıl doğruladığımı** yazdım. Örnek: Hafta 14'te API belgesi taslağı bir işlemi yanlış anlatıyordu (`withdraw`); kodda arayıp düzelttim. Hafta 13'teki 5 hatayı testler buldu. Yapay zekânın yazdığını test etmeden ve anlamadan teslim etmedim.
*Kanıt:* İlan Ver → ✨ Öneri al · Yönetim → Yapay zekâ günlüğü · `docs/raporlar/hafta-NN/ai-log.docx` · `php backend/tests/ai_test.php`

### 4) Projeni nasıl ölçeklendirirsin?
Önce ölçerim, darboğazı bulurum. Sonra sırayla:
1. **Veritabanını ayırırım.** Şu an aynı konteynerde ve kalıcı değil. Yönetilen bir MySQL'e (`DB_HOST` ile, kod değişmeden) taşırım; yedekleme ve kalıcılık gelir.
2. **Web sunucusunu çoğaltırım.** Uygulama durumsuz: oturum veritabanında, fotoğraflar Cloudinary'de. Önüne yük dengeleyici koyup birden çok kopya çalıştırabilirim.
3. **Önbellek.** Kategoriler ve istatistikler sık okunup az değişiyor; Redis gibi bir önbellek veya hazır özet tabloları (Hafta 12'deki `stat_reports` gibi) kullanırım.
4. **Uzun işleri kuyruğa alırım.** E-posta ve yapay zekâ çağrısı isteği bekletmesin; kuyruk ve arka plan işçisi.
5. **Sorgular.** Yavaş sorgu günlüğüne bakarım; indeksler hazır (migration 010), arama büyürse MySQL tam metin araması.
6. **Çok kampüs.** Okul alan adları zaten listede (`student_email_domains`); ilanlara kampüs alanı ekleyip filtrelerim.

*Kanıt:* [dagitim.md](dagitim.md) ortam değişkenleri tablosu · `Config.php`

### 5) Yeniden yapsan neyi farklı yapardın?
- **Testleri baştan yazardım.** Sınır testlerini Hafta 13'te yazınca 5 hata çıktı; ilk haftalarda olsaydı o hatalar hiç yayına çıkmazdı.
- **Ayarları ilk günden ortam değişkeniyle kurardım.** Ayar dosyası 12 yerde ayrı okunuyordu; Hafta 14'te toparladım.
- **Erişilebilirliği tasarımın parçası yapardım.** Sonradan 102 sorunu düzeltmek, baştan doğru yapmaktan daha zor oldu.
- **Kalıcı veritabanıyla yayına alırdım.** Ücretsiz planda demo verisi her açılışta sıfırlanıyor.
- **Sürüm etiketlerini zamanında atardım.** Vize sürümünü README'de `v0.8.0` diye anmıştım ama etiket GitHub'a gönderilmemişti; final haftasında fark edip düzelttim ve etiketlemeyi `surum.php` ile kontrol altına aldım.

---

## Jürinin sorabileceği diğer sorular

| Soru | Kısa cevabım |
|---|---|
| SQL enjeksiyonunu nasıl engelledin? | Bütün sorgular PDO hazır ifadeleriyle; sıralama gibi değişken kısımlar sabit listeden (`match`). Arama özel karakterleri kaçırılıyor (B1). |
| Parolalar nasıl saklanıyor? | `password_hash` (bcrypt), 72 bayt sınırı kontrol ediliyor; 5 hatalı denemede 15 dakika kilit. |
| İki teklif aynı anda kabul edilirse? | Kabul, rezerve etme ve diğer teklifleri kapatma tek transaction içinde; biri yarıda kalırsa hepsi geri alınır. Ama "ilan hâlâ aktif mi" kontrolü transaction'dan **önce** yapılıyor; aynı milisaniyede gelen iki kabulde ikisi de geçebilir. Bunu final kontrolünde fark ettim, bilinen sınır olarak yazdım; çözümü kontrolü transaction içinde `SELECT … FOR UPDATE` ile yapmak. Son gün büyük değişiklik yapmamak için v1.0.0'a koymadım. |
| Yapay zekâ yanlış fiyat verirse? | D1–D8 doğrulama düzeltiyor; düzeltme günlüğe yazılıyor; son karar kullanıcının. |
| API anahtarın nerede? | Render panelinde ortam değişkeni; konteynerde tarayıcıya kapalı `.env`'ye yazılıyor. Depoda yok, bütün Git geçmişi tarandı. |
| Testlerin neyi kapsamıyor? | Arayüz davranışı olan 2 kural (A1, A7) elle; gerçek dış servisler `--canli` ile isteğe bağlı. Satır kapsamı ölçülmedi, kural kapsamı ölçüldü. |
| v1.0.0'ı neden 1.0.0 yaptın? | Bütün planlanan modüller tamam ve API adresleri artık değişmeyecek kadar oturdu; anlamsal sürümlemede ilk kararlı sürüm 1.0.0. Vize 0.8.0'dı. |
| Canlıda hangi sürüm çalışıyor, nasıl bilirsin? | `/api/health` cevabında `version` ve `commit` var; alt bilgide de yazıyor. Commit, GitHub'daki `v1.0.0` etiketinin commit'iyle aynı. |

## Sık yapılan hatalardan nasıl kaçındım
- **Son gün büyük değişiklik yapmak:** Hafta 15'te yeni özellik eklemedim; sadece sürüm bilgisi, doğrulama testi ve belgeler. Her değişiklikten sonra 468 kontrol tekrar çalıştı.
- **Demoyu prova etmemek:** Demo senaryosu otomatik test olarak yazıldı (`senaryo_test.php`); ayrıca tarayıcıda arayüzden denendi. Sesli prova listesi [demo-senaryosu.md](demo-senaryosu.md) sonunda.
- **AI katkısını açıklayamamak:** Her hafta AI günlüğü tutuldu; yukarıdaki 3. cevap ve sunumdaki 6. slayt nerede, neden ve nasıl doğrulandığını anlatıyor.
