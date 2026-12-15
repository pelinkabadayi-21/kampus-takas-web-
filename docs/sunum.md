# Final Sunumu – Plan ve Konuşma Notları

> **Toplam:** ~15 dakika = 6 dk sunum + 8 dk canlı demo ([demo-senaryosu.md](demo-senaryosu.md)) + soru-cevap.
> **Taslak:** Slayt sırası ve notlar bir başlangıçtır. Konuşmayı kendi cümlelerimle prova edip "Benim notum" satırlarını kendim dolduracağım.

## Etkili teknik sunum için kurallarım
1. **Problemden başla, teknolojiden değil.** Jüri önce "neden?" sorusunun cevabını duymalı.
2. **Bir slayt = bir fikir.** Slaytta en fazla 3–4 madde; ayrıntı konuşmada.
3. **Göster, anlatma.** Özellik listesi yerine canlı demo; sayı varsa grafik.
4. **Kararı gerekçesiyle söyle.** "X'i seçtim çünkü …, bedeli şu oldu …" (artı/eksi).
5. **Sayılarla konuş.** 11 modül, 468 test kontrolü, 102 → 0 erişilebilirlik sorunu.
6. **Yedek planın olsun.** Canlı site açılmazsa XAMPP, o da olmazsa ekran görüntüleri.
7. **Süreye uy.** Her slayt için süre aşağıda; prova ederken kronometre tut.

## Slayt akışı

| # | Slayt | Süre | Ne söylenecek (özet) | Gösterilecek |
|---|---|---|---|---|
| 1 | **Kampüs Takas** – başlık | 15 sn | Ad, ders, proje kodu P20 | Logo, canlı link, `v1.0.0` |
| 2 | **Problem** | 40 sn | Ders kitapları dönem sonunda değerini kaybediyor, çöpe gidiyor; öğrenciler arası güvenli bir takas yeri yok | 1 cümle + 1 görsel |
| 3 | **Çözüm** | 40 sn | İlan aç → teklif al (satış/takas/bağış) → mesajlaş → tamamla → değerlendir. Sadece doğrulanmış öğrenciler | Akış oku (5 kutu) |
| 4 | **Mimari** | 60 sn | Katmanlı yapı: Arayüz → `index.php` → Controller → Service → Repository → MySQL. Olay tabanlı bildirim. Neden çerçevesiz PHP? | Katman şeması ([mimari.md](mimari.md)) |
| 5 | **Modüller** | 40 sn | 11 modül, hangi haftada eklendi | Hakkında sayfasındaki tablo |
| 6 | **Yapay zekâ nerede?** | 50 sn | Üründe: kategori/fiyat önerisi, çıktı doğrulama, yedek yol. Geliştirmede: taslak, kod incelemesi; her çıktıyı test ve kodla doğruladım | Öneri kutusu ekran görüntüsü |
| 7 | **Kalite** | 40 sn | Test piramidi, 468 kontrol, kural kapsamı %97, 5 hata bulundu ve düzeltildi, final senaryosu otomatik | `calistir.php` çıktısı |
| 8 | **Güvenlik ve dağıtım** | 30 sn | bcrypt, HttpOnly çerez, hazır ifadeler, ortam değişkenleri; Docker + Render; `kontrol.php` | Kontrol çıktısı |
| 9 | **Canlı demo** | 8 dk | [demo-senaryosu.md](demo-senaryosu.md) S1–S9 | Tarayıcı |
| 10 | **Öğrendiklerim ve sonraki adım** | 40 sn | Neyi farklı yapardım; ölçeklendirme fikri | 3 madde |
| 11 | **Teşekkürler / sorular** | – | GitHub ve canlı link | QR veya link |

## Konuşma notları

**Slayt 2 – Problem.** "Her dönem sonunda yüzlerce ders kitabı ya rafta kalıyor ya da çöpe gidiyor. Satmak isteyen öğrenci kime satacağını bilmiyor; almak isteyen de güvenilir birini bulamıyor."
*Benim notum:* …

**Slayt 4 – Mimari.** "Her isteğin tek bir giriş noktası var. Denetleyici sadece isteği alıp cevap veriyor; iş kuralları serviste, SQL depoda. Böylece aynı kuralı hem API hem test kullanıyor ve SQL'e dokunmadan kural değiştirebiliyorum. Bedeli: daha fazla dosya ve küçük işlerde bile üç katmandan geçmek."
*Benim notum:* …

**Slayt 6 – Yapay zekâ.** "Yapay zekâyı iki yerde kullandım. Ürünün içinde: ilan başlığından kategori ve fiyat önerisi. Modelin cevabına körü körüne güvenmiyorum; kategori listede yoksa veya fiyat sitedeki medyandan çok uzaksa düzeltiyorum, model çökerse kural tabanlı öneri veriyorum. Geliştirmede: Claude ile taslak kod ve belge hazırladım; her haftanın AI günlüğünde hangi çıktıyı nasıl doğruladığımı yazdım."
*Benim notum:* …

**Slayt 10 – Öğrendiklerim.** Aşağıdaki [savunma-hazirlik.md](savunma-hazirlik.md) 5. soruyla aynı cevap; 3 maddeye indir.
*Benim notum:* …

## Prova kontrol listesi
- [ ] Sunumu süre tutarak en az **2 kez** sesli prova et (biri canlı sitede).
- [ ] Demodan önce `senaryo_test.php` geçti mi?
- [ ] Slaytlarda yazım hatası, okunmayan küçük yazı yok.
- [ ] Yedek: ekran görüntüleri (her demo adımı için bir tane) slaytların sonunda.
- [ ] [savunma-hazirlik.md](savunma-hazirlik.md) sorularını yüksek sesle cevapla.
