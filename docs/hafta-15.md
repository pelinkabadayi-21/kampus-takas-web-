# Hafta 15 – Final Entegrasyon ve Savunma Hazırlığı

## Haftanın amacı
Bütün sistemi son sürümde birleştirmek, uçtan uca doğrulamak ve final savunmasına hazırlanmak. PDF'teki teknik çalışmalar şöyle karşılandı:

- **Tüm modüllerin son entegrasyonu:** 11 modül tek akışta, hem API'den (`senaryo_test.php`) hem tarayıcıdan (arayüz) birlikte denendi. 14 sayfa × 4 rol (giriş yok, doğrulanmış öğrenci, doğrulanmamış öğrenci, yönetici) × 2 ekran (masaüstü, telefon) = 112 sayfa açılışında JavaScript hatası ve yatay taşma yok.
- **Uçtan uca senaryo doğrulama:** Final demo senaryosu (S1–S9) **otomatik test** olarak yazıldı: `senaryo_test.php`, **44 kontrol**, canlı sitede de çalışır. Bütün testler: **468 kontrol geçti, 0 kırık**.
- **Son sürüm etiketleme:** Sürümün tek kaynağı `VERSION` (1.0.0); `/api/health` ve her sayfanın alt bilgisi sürümü gösteriyor; [CHANGELOG.md](../CHANGELOG.md); etiketlemeden önce `scripts/surum.php`; GitHub'da **`v1.0.0`** etiketi. Vize sürümünün eksik kalmış **`v0.8.0`** etiketi de atıldı.
- **Savunma demosu ve sunum hazırlığı:** Final [demo senaryosu](demo-senaryosu.md) (8 dk, yedek planlı), [sunum planı](sunum.md) (slayt akışı, süreler, konuşma notları), [savunma hazırlığı](savunma-hazirlik.md) (5 sözlü soru + jürinin sorabileceği diğer sorular), Hakkında / sistem haritası sayfası.

**Teslim edilenler:** Final sürüm (`v1.0.0` etiketli) · final teknik dokümantasyon (README, CHANGELOG, mimari, modüller, API, dağıtım, test raporu, hata listesi) · sunum ve demo.

## Bu hafta eklenen / değişen dosyalar

| Katman | Dosya | Ne yapar |
|---|---|---|
| **Sürüm** | `VERSION` (yeni) | Sürümün tek kaynağı: `1.0.0` |
| | `CHANGELOG.md` (yeni) | v0.8.0 ve v1.0.0 sürüm notları (eklenen, düzeltilen, güvenlik, bilinen sınırlar) |
| **Backend** | `src/Core/Config.php` | `Config::version()`: VERSION'ı okur, biçim bozuksa "geliştirme"; `GIT_COMMIT` → kısa commit |
| | `Controllers/HealthController.php` | `/api/health` cevabına `version` ve `commit` |
| | `scripts/surum.php` (yeni) | Son sürüm kontrolü: VERSION = CHANGELOG = README, Git temiz mi, etiket var mı / nereyi gösteriyor, `kontrol.php`, bütün testler → "etiketlemeye hazır" ve etiket komutları |
| | `tests/senaryo_test.php` (yeni, 44 kontrol) | Final demo senaryosu S1–S9 HTTP üzerinden: sürüm, 14 sayfa, katalog, kayıt, kodla doğrulama, yapay zekâ önerisi, fotoğraf, mesaj, teklif, bildirim, tamamlama, değerlendirme, istatistik, yönetim, güvenlik sınırları. Arkasında veri bırakmaz |
| | `tests/calistir.php` | `senaryo_test` eklendi, `--site=` seçeneği |
| | `tests/config_test.php` (+7 kontrol → 29) | Sürüm okuma, bozuk/eksik VERSION, ön sürüm eki, commit kısaltma, geçersiz commit |
| **Dağıtım** | `docker/start.sh` | Render'ın `RENDER_GIT_COMMIT` değeri `.env`'e (canlıda hangi commit çalışıyor), açılış mesajında sürüm |
| **Arayüz** | `pages/hakkinda.html`, `js/hakkinda.js` (yeni) | Sistem haritası: sürüm ve canlı durum, 11 modül (hafta, ne yapar, nerede denenir), mimari akış, kalite, teknolojiler |
| | `js/auth.js` | Her sayfada ortak alt bilgi (Hakkında, GitHub, `v1.0.0`); `/api/health` cevabı sekmede 5 dk hatırlanır |
| | `index.html`, `js/app.js` | Sistem Durumu'nda sürüm rozeti ve "Sistem hakkında →" |
| | `css/style.css` | Alt bilgi ve Hakkında sayfası (telefonda tablo kart düzenine geçer) |
| **Belge** | `docs/demo-senaryosu.md` | Final demo (v1.0.0): hazırlık listesi, S1–S9, sorun çıkarsa, prova kaydı |
| | `docs/sunum.md` (yeni) | Sunum kuralları, 11 slaytlık akış ve süreler, konuşma notları, prova listesi |
| | `docs/savunma-hazirlik.md` (yeni) | Sistem tek bakışta, 5 sözlü soru, mimari kararlar artı/eksi tablosu, ek jüri soruları |
| | `docs/hata-listesi.md` | Final kontrolünde bulunan açık konular (A8–A10) |
| | `README.md`, `docs/api.md`, `docs/test-sonuc-raporu.md` | v1.0.0, Hafta 15 satırları, sürüm bilgisi, güncel test raporu |

## Son entegrasyon – nasıl doğrulandı?

| Katman | Ne denendi | Sonuç |
|---|---|---|
| Birim + entegrasyon | 11 test dosyası (kurallar, veritabanı, sınırlar) | 394 ✔ |
| Uçtan uca (Hafta 13) | `e2e_test`: kayıt → değerlendirme → çıkış | 30 ✔ |
| **Final senaryosu** | `senaryo_test`: demo S1–S9, 11 modül birlikte | **44 ✔** |
| **Arayüz (tarayıcı)** | Giriş formu → İlan Ver → ✨ Öneri al (3 uygula butonu) → fotoğraf → yayınla → ilan sayfası → istatistik (4 SVG grafik) → yönetim paneli | ✔, JS hatası yok |
| **Sayfa taraması** | 14 sayfa × 4 rol × 2 ekran = 112 açılış: JS hatası, 5xx cevap, yatay taşma | ✔ 0 sorun (sadece beklenen 401/403) |
| Dağıtım kontrolü | `kontrol.php --url=…` | Hata yok ✔ |
| **Son sürüm kontrolü** | `surum.php` | `v1.0.0` etiketlemeye hazır ✔ |

**Toplam: 13 test dosyası, 468 kontrol geçti, 0 kırık · kural kapsamı 59 / 61 (%97).** Ayrıntı: [test-sonuc-raporu.md](test-sonuc-raporu.md)

Ortam: Bulut, Ubuntu, Apache 2.4 + PHP 8.3 + MariaDB 10.11, 16.12.2026. XAMPP'te: `php backend/scripts/surum.php`.

### Final kontrolünde fark edilenler
- **v0.8.0 etiketi GitHub'da yoktu.** README ve vize demosu "GitHub → Tags" diyordu ama etiket depoya gönderilmemişti. Hafta 8'in son commit'ine (`bbbbb59`, 12.11.2026) etiket atıldı. Tekrar olmaması için `surum.php` etiketin varlığını ve hangi commit'i gösterdiğini kontrol ediyor.
- **Eşzamanlı kabul (A8):** Kodu savunmaya hazırlanırken okurken, teklif kabulünde "ilan aktif mi" kontrolünün transaction'dan önce yapıldığını gördüm. Çok düşük ihtimalli; son gün büyük değişiklik yapmamak için düzeltmeyi sürüm sonrasına bıraktım ve [hata listesine](hata-listesi.md) yazdım.
- Anonim sayfalarda konsoldaki 401 mesajı ve XAMPP'te 404 sayfasının stilsiz görünmesi zararsız; bilinen sınır olarak yazıldı (A9, A10).

## Sürüm yönetimi
- **Anlamsal sürüm:** `ANA.ARA.YAMA`. Vize `0.8.0` (çekirdek modüller), final `1.0.0` (bütün modüller, ilk kararlı sürüm). Bundan sonra hata düzeltmesi `1.0.1`, yeni özellik `1.1.0`.
- **Tek kaynak:** `VERSION`. Kod, `/api/health`, alt bilgi ve `surum.php` hepsi buradan okur; sürüm iki yerde elle yazılmaz.
- **Etiket:** Açıklamalı Git etiketi (`git tag -a v1.0.0 -m …`) → `git push origin v1.0.0`. Etiket bir commit'e sabitlenir; aynı etiket ikinci kez kullanılmaz (`surum.php` bunu yakalar).
- **Canlıda hangi sürüm?** `/api/health` → `"version": "1.0.0", "commit": "…"`. Render her yayında commit'i verir; GitHub'daki etiketin commit'iyle karşılaştırılır.

## Kurulum
1. `git pull` → bu hafta migration yok.
2. `php backend/tests/calistir.php` → 468 kontrol geçmeli (Apache açık değilse iki uçtan uca test "atlandı" der).
3. `php backend/scripts/surum.php` → `v1.0.0 etiketlemeye hazır` (etiket zaten atıldıysa "etiket zaten bu commit'te").
4. Render: ek ayar yok. Logs'ta `Kampüs Takas v1.0.0 yayında`.

## Gösterilecek ilerleme
Sistemin tamamı uçtan uca, çalışır hâlde: [demo-senaryosu.md](demo-senaryosu.md) S1–S9. Ardından terminalde `senaryo_test` (44/44) ve GitHub'da `v1.0.0` etiketi + CHANGELOG.

## Yapay zekâ kullanımı
Claude şu işlerde kullanıldı:
- Sürüm bilgisinin tasarımı (`VERSION`, `Config::version`, `/api/health`), `surum.php` ve `senaryo_test.php` taslakları.
- Arayüzün tarayıcıda otomatik taranması (112 sayfa açılışı) ve demo akışının arayüzden denenmesi.
- Olası jüri soruları, demo senaryosu, sunum akışı ve CHANGELOG taslakları.

**Doğrulama:** Senaryo testinin ilk çalıştırmasında 3 kontrol kırıktı: testte sıralama parametresi (`ucuz`), cevap alanı (`items`) ve hata alanı (`error`) yanlış yazılmıştı; kodla karşılaştırılıp test düzeltildi, uygulamada hata yoktu. Senaryo testinin arkasında veri bırakmadığı veritabanında sayılarak kontrol edildi (16 kullanıcı önce/sonra). Savunma belgesindeki her teknik iddia kodda arandı; "ilan satırı kilitleniyor" taslak cümlesi kodda karşılığı olmadığı için düzeltildi ve bilinen sınır olarak yazıldı (A8). Sunum ve savunma cevapları **taslaktır**; anlatımı kendi cümlelerimle prova edeceğim.

---

## Öğrencinin kendi geliştirdiği bölümler

### 1. Tüm sistemi uçtan uca kendisi anlatmak
[savunma-hazirlik.md](savunma-hazirlik.md) 1. soru ve [Hakkında sayfası](../frontend/pages/hakkinda.html): bir kullanıcının kayıttan değerlendirmeye kadar yolculuğu ve bir isteğin hangi katmanlardan geçtiği. Sözlüde ekrandaki Hakkında sayfasından modül modül anlatacağım.

### 2. Sunum ve demoyu kendisi hazırlamak
[sunum.md](sunum.md) ve [demo-senaryosu.md](demo-senaryosu.md): slayt akışı, süreler, yedek plan. "Benim notum" satırlarını ve prova kaydını kendim dolduracağım; slaytları bu plana göre kendim hazırlayacağım.

---

## Sözlü sınav hazırlık notları
Ayrıntılı cevaplar ve kanıtlar: **[savunma-hazirlik.md](savunma-hazirlik.md)**. Kısa hâlleri:

**1) Sistemin tamamını uçtan uca anlat.**
Öğrenci kayıt olur, okul e-postasıyla doğrulanır, ilan verirken yapay zekâdan kategori ve fiyat önerisi alır, fotoğraf yükler. Başka öğrenci arar, mesaj atar, teklif verir; ilan sahibi kabul edince tek transaction'da ilan rezerve olur, diğer teklifler kapanır, bildirim gider. Takas tamamlanınca değerlendirme yapılır, istatistiklere yansır. Her istek `index.php` → denetleyici → servis → depo → MySQL yolundan geçer.

**2) Mimari kararlarının artı/eksilerini değerlendir.**
Katmanlı yapı kuralları tek yerde tutuyor ve test edilebilir, bedeli daha çok dosya. Çerçevesiz PHP her satırı anlamamı sağladı ama yönlendirici ve doğrulamayı kendim yazdım. HttpOnly çerez anahtarı JavaScript'ten saklıyor ama her istekte veritabanına bakıyor. Ücretsiz tek konteyner demo için yeterli, kalıcı değil.

**3) Yapay zekâyı nerede, neden kullandın?**
Üründe ilan önerisi için: öğrenciler fiyat ve kategoride zorlanıyordu. Cevabı doğruluyorum, yanlışsa düzeltiyorum, model çökerse kural tabanlı yedek var. Geliştirmede Claude'u taslak için kullandım; her haftanın AI günlüğünde nasıl doğruladığımı yazdım.

**4) Projeni nasıl ölçeklendirirsin?**
Önce veritabanını ayrı ve kalıcı bir sunucuya alırım (`DB_HOST`, kod değişmez). Uygulama durumsuz olduğu için web sunucusunu çoğaltırım. Sık okunan veriyi önbelleğe, e-posta ve yapay zekâ çağrılarını kuyruğa alırım.

**5) Yeniden yapsan neyi farklı yapardın?**
Testleri ve ortam değişkenlerini ilk haftadan kurardım, erişilebilirliği baştan düşünürdüm, kalıcı veritabanıyla yayına alırdım ve sürüm etiketlerini zamanında atardım.

## Teorik kavramlar (kısa)
- **Sistem entegrasyonu:** Ayrı ayrı yazılmış modüllerin birlikte, doğru sırayla ve aynı verilerle çalıştığının sağlanması. Modül testleri geçse bile parçaların arayüzleri (adres, alan adı, durum değerleri) uyuşmayabilir; bu yüzden uçtan uca senaryo testi yapılır.
- **Sürüm yönetimi:** Kodun hangi hâlinin "sürüm" olduğunu işaretlemek ve izlemek. Anlamsal sürüm (`ANA.ARA.YAMA`), Git etiketi (bir commit'e sabit isim), sürüm notları (CHANGELOG). Canlıdaki sürüm etiketle eşleştirilebilmeli.
- **Teknik savunma:** Yapılan işi ve kararları gerekçeleriyle anlatmak: ne yapıldı, neden böyle yapıldı, bedeli ne oldu, nasıl doğrulandı, neyi farklı yapardın. Kanıt (çalışan sistem, test, kod) göstermek, iddia etmekten güçlüdür.

## Kaçınılan sık hatalar
- **Son gün büyük değişiklik yapmak:** Bu hafta yeni özellik yok; sadece sürüm bilgisi, doğrulama testi, Hakkında sayfası ve belgeler. Bulunan A8 bile bilerek sürüm sonrasına bırakıldı. Her adımdan sonra 468 kontrol yeniden çalıştı.
- **Demoyu prova etmemek:** Demo, kendisini deneyen bir test (`senaryo_test`) ve tarayıcıdaki arayüz denemesiyle doğrulandı; sesli prova listesi ve prova kaydı tablosu hazır.
- **AI katkısını açıklayamamak:** Her hafta AI günlüğü; savunma belgesinde 3. soru ve sunumda ayrı bir slayt.

## Bilinen sınırlar
- Ücretsiz Render planında veritabanı her açılışta sıfırlanır; canlı demoda eklenen ilan yeniden başlatmada kaybolur.
- A8 (eşzamanlı kabul) sürüm sonrasına bırakıldı.
- Sunum slaytları ve sesli prova öğrencinin kendisi tarafından yapılacak (bu hafta plan ve notlar hazırlandı).
