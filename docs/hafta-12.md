# Hafta 12 – Raporlama/Bildirim: İlan/İşlem İstatistikleri

## Haftanın amacı
İlan ve takas istatistiklerini gösteren bir modül geliştirmek. PDF'teki teknik çalışmalar şöyle karşılandı:

- **İşlem toplulaştırma:** Veritabanında `COUNT`, `SUM(CASE …)` ve `GROUP BY` sorguları var. Gün, kategori, ilan türü ve teklif durumuna göre sayıyorlar.
- **Grafikler:** Kendi yazdığımız SVG grafikler kullanılıyor (dış kütüphane yok). Çizgi grafik zaman serisini, yatay çubuk grafik kategorileri, gruplu sütun grafik ilan türlerini, huni de teklif aşamalarını gösteriyor.
- **Dışa aktarma:** Her veri seti CSV olarak indirilebiliyor ve Excel'de Türkçe karakterler doğru açılıyor. Sayfa yazdırılabiliyor veya PDF olarak kaydedilebiliyor.
- **Bildirim/zamanlama:** Geçen haftanın özeti yöneticilere site içi bildirim ve e-posta olarak gidiyor. Zamanlanmış görev olarak çalışabiliyor, aynı hafta için iki kez gönderilmiyor.

## Bu hafta eklenen / değişen dosyalar

| Katman | Dosya | Ne yapar |
|---|---|---|
| **Veri** | `migrations/017_istatistikler.sql` | `trade_offers.completed_at` (işlemin tamamlandığı an), eski kayıtlar için tahmini tarih, tarih indeksleri, `stat_reports` tablosu (haftalık özetler, UNIQUE hafta) |
| | `Repositories/StatsRepository.php` | Toplulaştırma sorguları: günlük yeni ilan/teklif/işlem, kategoriye göre ilan, ilgi ve işlem, türe göre, teklif hunisi, anlık durum, kişisel istatistik, rapor kayıtları |
| **İş** | `Services/StatsService.php` | Tarih aralığı, gün/hafta gruplama ve boşları 0 ile doldurma, oranlar, medyan, en çok takas edilen kategori, veri kalitesi notları, özet metni, CSV, haftalık özet (I1–I8) |
| | `Services/TradeOfferService.php` + `TradeOfferRepository::markCompleted()` | Takas tamamlanınca `completed_at` yazılıyor |
| **API** | `Controllers/StatsController.php` | `GET /api/stats`, `/api/stats/me`, `/api/stats/export`, `POST /api/admin/stats/weekly-summary`, `GET /api/admin/stats/reports` |
| **Zamanlama** | `scripts/haftalik_ozet.php` | Komut satırından / Görev Zamanlayıcı'dan çalışan haftalık özet |
| **Örnek veri** | `seeds/seed.php` | İlan ve teklif tarihleri son 12 haftaya dağıtıldı; 46 geçmiş işlem eklendi (tamamlanan, reddedilen, devam eden) |
| **Test** | `tests/istatistik_test.php` (yeni, 67 test) · `tests/offer_message_test.php` | Elle hesaplanmış küçük veriyle her sayı; tamamlanma zamanının kaydı |
| **Frontend** | `pages/istatistikler.html`, `js/istatistikler.js` | Pano: filtreler, özet, KPI kutuları, grafikler, kategori tablosu, veri notları, CSV, yazdır; "Benim istatistiklerim"; yönetici haftalık özet kartı |
| | `js/grafik.js` | Kendi SVG grafik fonksiyonlarımız: `lineChart`, `barChart`, `groupedColumns`, `legend`, `dataTable` |
| | `js/auth.js`, `css/style.css` | Menüye 📊 bağlantısı; pano, KPI ve yazdırma stilleri |

## Metrikler: ne ölçülüyor, neden?

| Metrik | Nasıl hesaplanıyor | Neden seçildi |
|---|---|---|
| **Tamamlanan işlem** | Kabul edilmiş ve tamamlanma tarihi olan teklif; tamamlandığı güne yazılır | Sitenin asıl amacı eşyanın el değiştirmesi. Ana metrik bu |
| **Yeni ilan** | Aralıkta açılan ilan | Arz: sitede ne kadar ürün var |
| **Verilen teklif** | Aralıkta verilen teklif | Talep: ilanlara ne kadar ilgi var |
| **Teklif kabul oranı** | kabul / (kabul + red). Bekleyen ve teklif verenin geri çektiği teklifler paydaya girmez | Tekliflerin ne kadar uygun verildiğini gösterir (ör. T8 kuralı işe yarıyor mu) |
| **Tamamlama oranı** | tamamlanan / kabul edilen | Kabulden sonra vazgeçilen takasları yakalar |
| **Medyan tamamlanma süresi** | İlanın açılışından işlemin tamamlanmasına kadar geçen günlerin medyanı | Ürünler ne kadar hızlı el değiştiriyor |
| **Medyan satış fiyatı** | Satış ilanlarının fiyat medyanı | Fiyat düzeyi; tek bir pahalı ürün sonucu bozmasın diye medyan |
| **İlgi oranı (kategori)** | Aralıkta açılan ilanlardan en az bir teklif alanların oranı | Kategoriye talep var mı; aynı ilan grubu içinde ölçülür |
| **İşlem payı (kategori)** | Kategorinin işlemi / tüm işlemler | Kategoriler arası karşılaştırma |
| **Önceki dönem** | Aynı uzunluktaki bir önceki dönemin yeni ilan ve işlem sayısı | Artış mı düşüş mü |

## Kurallar (I1–I8)

| Kod | Kural | Neden |
|---|---|---|
| **I1** | "İşlem" = kabul edilmiş **ve** tamamlanmış teklif. Bekleyen, reddedilen, iptal edilen veya kabulden sonra vazgeçilen sayılmaz | Yanlış toplulaştırma olmasın: teklif sayısı ile işlem sayısı karışmasın |
| **I2** | Yönetici hesaplarının ilanları ve teklifleri sayılmaz | Deneme kayıtları istatistiği bozmasın |
| **I3** | Varsayılan son 90 gün, en fazla 366 gün; bitiş bugünü geçemez. Boş günler/haftalar **0** ile doldurulur. 31 günden uzun aralık haftalık gruplanır, yarım hafta "kısmi" diye işaretlenir | Grafikte boşluk "veri yok" gibi görünmesin; yarım hafta "düşüş" sanılmasın |
| **I4** | Fiyat ve süre için **medyan**. Fiyat medyanına sadece satış ilanları girer | 1800 ₺'lik bir buzdolabı ortalamayı bozar, medyanı bozmaz (testte: ortalama 378,6, medyan 120) |
| **I5** | Oranda payda 0 ise oran yok ("—"), "%0" yazılmaz. Payda 5'ten küçükse "az veri" rozeti | 1 teklifin 1'i kabul = "%100" yanıltıcı olur |
| **I6** | Sadece toplu sayılar; kişi adı yok. "Benim istatistiklerim" sadece kendi verisi | KVKK |
| **I7** | CSV: UTF-8 BOM, `;` ayırıcı, ondalıkta virgül; `= + - @` ile başlayan metnin başına `'` | Excel Türkçe ayarında doğru açılsın; formül enjeksiyonu olmasın |
| **I8** | **ÖĞRENCİ BÖLÜMÜ – En çok takas edilen kategori:** (1) tamamlanan işlem sayısı, (2) eşitse ilgi oranı, (3) o da eşitse medyan süre kısa olan. En az **3** işlem yoksa "henüz yeterli veri yok" | 1–2 işlemlik tesadüf "lider" ilan edilmesin; eşitlik adil bozulsun |

## Yanlış / eksik veri nasıl ele alındı
- **Tamamlanma tarihi yoktu:** Hafta 12'den önce işlemin ne zaman tamamlandığı tutulmuyordu. Migration 017 bu tarihi ekledi. Eski kayıtlara kabul tarihi yazıldı ve rapor bunları "tahmini" diye ayrıca belirtiyor.
- **Tarihi hâlâ eksik kayıt:** Böyle bir kayıt tarih aralığına giremez. Sayılmıyor ve kaç tane olduğu uyarı olarak yazılıyor (testte denendi).
- **Boş günler:** 0 ile dolduruluyor. Sitenin ilk ilanından önceki günler için "ondan önceki günler 0 görünür" notu çıkıyor.
- **Önceki dönemde site yoksa:** "+46" gibi yanıltıcı bir artış yazılmıyor, "önceki dönemde veri yok" yazılıyor.
- **Az veri:** 5'ten az kayda dayanan oranlar işaretleniyor. 5'ten az işlem varsa "dikkatli yorumlayın" notu çıkıyor.
- **Uç değer:** Ortalama yerine medyan kullanılıyor (I4).
- **Kısmi hafta:** Grafikte gri zeminle gösteriliyor, CSV'de "kısmi" sütunu var.

Bütün bu notlar panodaki **"ℹ️ Bu sayılar hakkında"** kutusunda görünüyor.

## API uçları

| Yöntem | Adres | Erişim | Açıklama |
|---|---|---|---|
| GET | `/api/stats?range=90` · `?from=2026-11-01&to=2026-11-30&category=3` | 🔑 | Özet metni, KPI'lar, seri, kategoriler, en çok takas edilen kategori, türler, huni, veri kalitesi notları |
| GET | `/api/stats/me` | 🔑 | Kendi ilanlarım, aldığım/verdiğim teklif, tamamladığım işlem, puanım, son 12 hafta |
| GET | `/api/stats/export?dataset=ozet\|seri\|kategori\|tur` (+ aynı filtreler) | 🔑 | CSV dosyası |
| POST | `/api/admin/stats/weekly-summary` `{week_start?, force?}` | 🛡️ | Geçen haftanın özetini yöneticilere gönderir |
| GET | `/api/admin/stats/reports` | 🛡️ | Gönderilen son özetler |

Hata durumları: bozuk tarih, başlangıç > bitiş ve 366 günden uzun aralık **422** veriyor. Bitmemiş haftanın özeti istenirse yine **422**. Aynı haftanın özeti ikinci kez istenirse cevap `sent: false` oluyor ve gönderilmiyor.

## Haftalık özet (bildirim / zamanlama)
- **Ne gönderiliyor:** Geçen haftanın (pazartesi–pazar) özeti. Site içi bildirimde kısa hâli var, örneğin "📊 Haftalık özet (30.11–06.12.2026): 6 yeni ilan, 6 tamamlanan işlem, en çok Ders Kitabı." Bildirim o haftanın panosuna bağlanıyor. E-postada özet metni, sayı tablosu ve veri notları var.
- **Kime gidiyor:** Yöneticilere. E-posta bildirimini kapatan yöneticiye (Hafta 9 tercihi) sadece site içi bildirim gidiyor. E-posta hatası olsa bile bildirim gidiyor.
- **Bir kez gönderme:** `stat_reports` tablosunda (tür, hafta başı) UNIQUE. Zamanlayıcı her gün çalışsa bile aynı hafta iki kez gönderilmiyor. "Zorla" seçeneği yeniden gönderiyor ama kayıt tek kalıyor.
- **XAMPP (Windows):** Görev Zamanlayıcı → yeni görev → her pazartesi 09:00 → program `C:\xampp\php\php.exe`, bağımsız değişken `C:\xampp\htdocs\kampus-takas-web-\backend\scripts\haftalik_ozet.php`.
- **Linux:** `0 9 * * 1 php /yol/backend/scripts/haftalik_ozet.php`
- **Render (ücretsiz plan):** Zamanlanmış görev yok. Yönetici, İstatistikler sayfasındaki **"Geçen haftanın özetini gönder"** butonunu kullanıyor.

## Pano (frontend)
- **Filtreler:** 7 gün / 30 gün / 90 gün / 1 yıl, başlangıç–bitiş tarihi, kategori. Filtreler adres çubuğuna yazılıyor; bağlantı paylaşılınca aynı görünüm açılıyor (bildirimdeki bağlantı da böyle çalışıyor).
- **Özet metni:** Sunucu sadece hesaplanan sayılardan üretiyor. Uydurma sayı olamaz.
- **KPI kutuları:** Önceki döneme göre ▲/▼, "az veri" rozeti, oranın payı ve paydası (ör. "47 kabul / 53 karar").
- **Grafikler:**
  - Zaman içinde: yeni ilan, teklif ve tamamlanan işlem çizgileri. Kısmi hafta gri zeminli, nokta içi boş.
  - Kategoriye göre tamamlanan işlem: sıralı çubuklar, en çok takas edilen kategori 🏆 ile vurgulu ve seçilme nedeni yazılı.
  - İlan türüne göre: açılan ilan ve tamamlanan işlem.
  - Teklif hunisi: teklif → kabul → tamamlandı, her aşamanın bir öncekine oranı.
- **Okunaklılık:**
  - Y ekseni 0'dan başlıyor ve "güzel" aralıklarla (0, 5, 10, 15) bölünüyor.
  - Değerler grafiğin üstünde yazılı; üzerine gelince tam değer görünüyor.
  - Renge ek olarak lejantta adlar yazıyor.
  - Her grafiğin altında "Tablo olarak göster" var.
  - Ekran okuyucu için `aria-label` var.
  - Grafikler kutunun genişliğine göre çiziliyor; telefonda (390 px) yatay taşma yok.
- **Benim istatistiklerim:** Kendi ilanlarım, aldığım ve verdiğim teklif, tamamladığım işlem, puanım ve son 12 haftalık grafik.
- **Dışa aktarma:** Özet, zaman serisi, kategoriler ve ilan türleri CSV olarak indiriliyor. **Yazdır / PDF**'te menü ve butonlar gizleniyor.

## Kurulum
1. **XAMPP:** `php backend/database/migrate.php` (migration 017) ya da baştan kurmak için `--fresh --seed`. Grafiklerin dolu görünmesi için örnek veri gerekli.
2. `php backend/tests/istatistik_test.php` → 67 testin hepsi geçmeli.
3. **Render:** Ek ayar yok; açılışta migration ve örnek veri yükleniyor.

## Gösterilecek ilerleme (örnek veriyle)
1. Herhangi bir hesapla giriş yap → menüde **📊** → İstatistikler.
2. Varsayılan **90 gün**: özet metni, 8 KPI, haftalık çizgi grafik (ilk ve son hafta gri = kısmi).
3. **🏆 En çok takas edilen kategori** kutusu ve çubuk grafik. Altındaki tabloda ilgi oranı, pay ve medyan süre var; az kayıtlı kategorilerde "az veri" rozeti çıkıyor.
4. **30 gün**'e bas → günlük gruplama. Kategori olarak **Elektronik** seç → sayılar sadece o kategori için.
5. **Tablo olarak göster** → grafiğin verisi tablo olarak açılıyor.
6. **⬇️ Kategoriler** → CSV iner, Excel'de Türkçe karakterlerle açılır.
7. **🖨️ Yazdır / PDF.**
8. **Benim istatistiklerim** sekmesi.
9. **Yönetici** → sayfanın altında **Geçen haftanın özetini gönder** → 🔔 bildirim gelir. Tekrar basınca "zaten gönderilmiş" çıkar.

## Test sonucu
- **`istatistik_test.php`: 67/67 geçti.** Küçük bir veri seti hazırlandı (11 ilan, 12 teklif, yönetici ilanı, önceki dönem kaydı, devam eden takas, tahmini tarihli kayıt). Beklenen her sayı testin içinde elle hesaplandı:
  - Toplamlar (9 ilan, 10 teklif, 6 işlem), kabul oranı 7/8, tamamlama oranı 6/7, medyan süre 2,5 gün, medyan fiyat 120 ₺.
  - Seri: 10 günün hepsi var, boş gün 0, toplamlar KPI ile aynı.
  - Kategoriler: ilgi oranı, pay, medyan süre, sıralama. I8'de eşitliğin ilgi oranıyla ve süreyle bozulması, "en az 3 işlem" kuralı.
  - Tür dağılımı, huni, önceki dönem, özet metnindeki her sayı.
  - Veri kalitesi: tahmini tarih ve tarihi eksik kayıt uyarıları.
  - Kategori filtresi, tarih aralığı kuralları, haftalık gruplama ve kısmi hafta.
  - CSV: BOM, ayırıcı, ondalık virgül, formül enjeksiyonu, veri setleri.
  - Kişisel istatistik; haftalık özet (doğru hafta, sadece yöneticiye, e-posta tercihi, bir kez gönderme, zorla gönderme, bitmemiş hafta).
- **Diğer testler:** `dogrulama_test` 65/65, `ai_test` ve `api_integration_test` geçti. `crud`, `auth`, `listing`, `offer_message` (yeni `completed_at` kontrolü dahil) ve `ogrenci` testleri SQLite'a çevrilmiş şemayla çalıştırıldı ve geçti; tek istisna, sadece MySQL'de denenebilen Hafta 4 CHECK kısıtı. **XAMPP'te MySQL ile tekrar çalıştırılmalı.**
- **Tarayıcıda:** Pano yönetici ve öğrenci hesabıyla açıldı. Hazır aralıklar, kategori filtresi, haftalık özet butonu ("zaten gönderilmiş" dahil) ve Benim sekmesi denendi; CSV indirme başlıkları kontrol edildi. Masaüstünde ve telefon genişliğinde ekran görüntüsüyle kontrol edildi, yatay taşma yok.

## Yapay zekâ kullanımı
Claude şu işlerde kullanıldı:
- Hangi metriklerin izleneceğinin ve hangi grafik türünün hangi veriye uyduğunun tartışılması: zaman için çizgi, sıralı karşılaştırma için yatay çubuk, aşamalar için huni.
- Özet metni şablonunun ve veri kalitesi notlarının taslağı.
- Kod ve rapor taslağı.

Özet metni bilerek **kurala bağlı** tutuldu. Metni yapay zekâya yazdırmak sayı uydurma riski taşıyacağı için sitede metni sunucu, hesapladığı sayılardan üretiyor. Hesapların doğruluğu, elle hesaplanmış değerlerle yazılan testlerle kontrol edildi.

---

## Öğrencinin kendi geliştirdiği bölümler

### 1. Metrik / hesap mantığı (`StatsService`)
- **`buckets()`:** Veritabanı sadece kayıt olan günleri döndürüyor. Fonksiyon aralığın her gününü dolaşıyor, eksik günlere 0 yazıyor. Aralık uzunsa günleri pazartesi başlayan haftalara topluyor ve yarım haftaları işaretliyor.
- **`rate()`:** Oranı tek başına değil, pay ve paydasıyla döndürüyor. Payda 0 ise `null`, 5'ten küçükse `low_data`.
- **`median()`:** Sıralayıp ortadaki değeri alıyor; çift sayıda değerde ortadaki ikisinin ortalamasını.
- **`topCategory()` (I8):** En çok takas edilen kategoriyi seçiyor ve nedenini cümle olarak yazıyor.

### 2. Görselleştirme ve bildirim
- **`grafik.js`:** Grafik kütüphanesi kullanmadan SVG ile çizim. Eksen ölçeği (`niceScale`), kısmi dönem gölgesi, üst üste binmeyen etiketler, tablo görünümü, genişliğe göre yeniden çizim.
- **Haftalık özet:** Bir kez gönderme (UNIQUE), yöneticinin e-posta tercihine uyma, zamanlanmış görev betiği.

### 3. Kendi kuralım: I8 – en çok takas edilen kategori
**Kural:**
1. Aralıkta en çok tamamlanmış işlemi olan kategori.
2. Eşitse ilgi oranı (teklif alan ilan / açılan ilan) yüksek olan.
3. O da eşitse işlemleri daha kısa sürede (medyan) tamamlanan.

En az 3 işlem yoksa "en çok" denmiyor.

**Neden:** Sadece sayıya bakınca 1–1 eşitlikte sonuç tesadüfe kalıyor, 1 işlemlik bir kategori de "lider" ilan edilebiliyor. İlgi oranı talebi, süre de hızı gösterdiği için eşitliği anlamlı biçimde bozuyor.

**Test:** "Kategoriler ve I8" başlığı altındaki 10 test.

---

## Sözlü sınav hazırlık notları

**1) En çok takas edilen kategoriyi nasıl buldun?**
Tamamlanan işlemleri kategoriye göre `GROUP BY` ile sayıyorum ve en çok olan kategoriyi seçiyorum. Eşitlik olursa önce ilgi oranına, yani teklif alan ilan oranına bakıyorum, o da eşitse daha hızlı tamamlanana. En az 3 işlem yoksa "yeterli veri yok" yazıyor. Örnek veride Ders Kitabı çıkıyor.

**2) Hangi metriği izledin?**
Ana metriğim tamamlanan işlem sayısı, çünkü sitenin amacı eşyanın el değiştirmesi. Yanında yeni ilan, teklif, teklif kabul oranı ve medyan tamamlanma süresini izliyorum.

**3) Hangi metrikleri neden seçtin?**
- Yeni ilan arzı, teklif talebi, tamamlanan işlem sonucu gösteriyor.
- Kabul oranı tekliflerin uygun olup olmadığını gösteriyor.
- Medyan süre ürünlerin ne kadar hızlı satıldığını gösteriyor.
- Fiyat ve sürede ortalama yerine medyan kullandım; tek bir pahalı ürün sonucu bozmasın diye.

**4) Görseli hangi veriden ürettin?**
Veritabanındaki ilan ve teklif tablolarından. Sunucu günlere, kategorilere ve türlere göre sayıyor ve JSON olarak gönderiyor. Tarayıcıda kendi yazdığım fonksiyonlar bu sayılardan SVG grafik çiziyor. Her grafiğin altında aynı verinin tablosu ve CSV'si var.

**5) Yanlış veya eksik veri sonucu nasıl etkiler?**
- Eksik gün grafikte boşluk gibi görünür; ben 0 ile dolduruyorum.
- Yarım hafta "düşüş" gibi görünür; ben "kısmi" diye işaretliyorum.
- Az veriyle oran yanıltır (1'de 1 = %100); ben "az veri" diye işaretliyorum.
- Tek bir pahalı ürün ortalamayı bozar; ben medyan kullanıyorum.
- Eski kayıtlarda tamamlanma tarihi yoktu; tahmini tarih yazdım ve raporda belirttim.
- Yönetici deneme kayıtları sonucu bozmasın diye onları saymıyorum.

## Teorik kavramlar (kısa)
- **Toplulaştırma:** Çok kaydı tek sayıya indirmek (`COUNT`, `SUM`, `GROUP BY`). Sayma veritabanında yapılıyor; medyan gibi SQL'de standart olmayan hesaplar PHP'de.
- **Görselleştirme:** Verinin türüne uygun grafik: zaman için çizgi, sıralı karşılaştırma için yatay çubuk, aşamalar için huni. Eksen 0'dan başlıyor (çubukta zorunlu, yoksa fark büyük görünür).
- **Raporlama:** Aynı sayılar pano, CSV, yazdırma ve haftalık özet olarak farklı biçimlerde; hepsi tek bir servisten geliyor, yani tutarlı.

## Kaçınılan sık hatalar
- **Yanıltıcı görsel:** Eksenler 0'dan başlıyor. Kısmi hafta işaretli. "%0" yerine payda 0'da "—" yazıyor. Önceki dönem yoksa artış yazılmıyor.
- **Yanlış toplulaştırma:** "İşlem" tanımı tek yerde (I1). Teklif sayısı ile işlem sayısı ayrı. İşlem tamamlandığı güne, ilan açıldığı güne yazılıyor. Yönetici kayıtları dışarıda. Seri toplamı KPI ile aynı (testte kontrol ediliyor).
- **Eksik veriyi göz ardı etmek:** Boş günler 0, tarihsiz kayıt uyarısı, tahmini tarih notu, az veri rozeti.

## Bilinen sınırlar
- Ücretsiz Render planında zamanlanmış görev yok; haftalık özet orada butonla gönderiliyor.
- Ücretsiz planda veritabanı her açılışta sıfırlanıyor. Canlıda grafikler her zaman örnek veriyi gösteriyor ve gönderilen özetler de sıfırlanıyor.
- Hafta 12 öncesi tamamlanan işlemlerin tarihi tahmini (kabul tarihi).
- Görüntülenme sayısı tutulmadığı için "kaç kişi baktı" metriği yok; ilgi, teklif üzerinden ölçülüyor.
