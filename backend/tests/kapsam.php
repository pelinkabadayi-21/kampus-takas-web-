<?php
/**
 * KURAL KAPSAM MATRİSİ (Hafta 13)
 *
 * Projedeki her iş kuralı → hangi test dosyasında → hangi kontrol satırıyla test ediliyor.
 * calistir.php testleri çalıştırdıktan sonra her kuralın kontrol satırını çıktıda arar:
 *   ✔ ile bulunursa "test ediliyor ve geçiyor", ✘ ile bulunursa "test ediliyor ama kırık",
 *   hiç bulunamazsa "testi yok" sayılır. Böylece kapsam her çalıştırmada gerçek sonuçtan hesaplanır.
 *
 * 'elle' => tarayıcıda/sözlü demoda elle test edilen kurallar (otomatik testi yok, nedeni yazılı).
 */
return [
    // ---------------------------------------------------------------- İlan (Hafta 6)
    'K1' => ['İlan',  'Başlık 3–120, açıklama ≤ 2000 karakter', 'sinir_test', '3 karakter → kabul (alt sınır)'],
    'K2' => ['İlan',  'Satışta fiyat zorunlu, 0–100.000 ₺, bağışta fiyat yok', 'sinir_test', '100.000,01 ₺ → red'],
    'K3' => ['İlan',  'Aktif ilan sınırı', 'listing_test', 'Doğrulanmamış öğrenci 4. ilanı açamadı'],
    'K4' => ['İlan',  'Sadece sahibi/yönetici değiştirir ve siler', 'sinir_test', 'K4: Başkasının ilanını silemez'],
    'K5' => ['İlan',  'Durum geçişleri; tamamlanan ilan tekrar açılmaz', 'sinir_test', 'K5: Tamamlanan ilan tekrar yayına alınamaz'],
    'K6' => ['İlan',  'Aynı başlıkta iki aktif ilan olmaz', 'listing_test', 'Aynı başlıkta ikinci aktif ilan engellendi'],
    'K7' => ['İlan',  'Yapay zekâ fiyatını kullanıcı yazamaz', 'listing_test', 'Kullanıcı yapay zekâ fiyatını yazamadı'],
    'K8' => ['İlan',  'ÖĞRENCİ: başlık tamamen büyük harf olamaz', 'sinir_test', '"ABCDEF" (6 harf) → red (tam sınır)'],
    // ---------------------------------------------------------------- Mesaj (Hafta 7)
    'M1' => ['Mesaj', 'Mesaj 1–2000 karakter, boşluk kırpılır', 'sinir_test', 'Sadece boşluk/satır sonu → red'],
    'M2' => ['Mesaj', 'Kendine mesaj gönderilemez', 'sinir_test', 'M2: Kişi kendine mesaj gönderemez'],
    'M3' => ['Mesaj', 'Konuşma ilana bağlı, taraflardan biri ilan sahibi', 'offer_message_test', 'Mesaj ilan sahibine gitti'],
    'M4' => ['Mesaj', 'İlan sahibi konuşma başlatamaz', 'offer_message_test', 'İlan sahibi konuşma başlatamaz'],
    'M5' => ['Mesaj', 'Kapalı ilanda yeni konuşma başlamaz', 'sinir_test', 'M5: Kaldırılmış ilanda yeni konuşma başlatılamaz'],
    'M6' => ['Mesaj', 'Dakikada en fazla 10 mesaj', 'sinir_test', 'M6: Dakikada 11. mesaj engellenir'],
    'M7' => ['Mesaj', 'Konuşmayı sadece iki taraf okur; okundu işareti', 'offer_message_test', 'Konuşmayı üçüncü kişi okuyamaz'],
    // ---------------------------------------------------------------- Teklif (Hafta 7)
    'T1' => ['Teklif', 'Sadece aktif ilana, kendi ilanı dışına teklif', 'sinir_test', 'T1: Kaldırılmış ilana teklif verilemez'],
    'T2' => ['Teklif', 'Aynı ilana tek bekleyen teklif', 'offer_message_test', 'Aynı ilana ikinci bekleyen teklif engellendi'],
    'T3' => ['Teklif', 'Türe göre teklif (satış/takas/bağış)', 'sinir_test', 'T3: Takas ilanına ne ilan ne tutar önerilirse red'],
    'T4' => ['Teklif', 'Karşılık ilan teklif verenin olmalı', 'sinir_test', 'T4: Başkasının ilanı karşılık olarak önerilemez'],
    'T5' => ['Teklif', 'Tutar 0–100.000 ₺, not ≤ 255', 'sinir_test', 'Not 256 karakter → red'],
    'T6' => ['Teklif', 'Kim neyi yapabilir (kabul/geri çekme)', 'sinir_test', 'T6: Teklifi sadece teklif veren geri çekebilir'],
    'T7' => ['Teklif', 'Kabul tek toplu işlemde, diğer teklifler kapanır', 'offer_message_test', 'Kabul: diğer bekleyen teklif otomatik "red"'],
    'T8' => ['Teklif', 'ÖĞRENCİ: satışta fiyatın yarısından az teklif olmaz', 'sinir_test', '49,50 ₺ → kabul (tam sınır)'],
    // ---------------------------------------------------------------- Değerlendirme (Hafta 8)
    'R1' => ['Değerlendirme', 'Sadece tamamlanan takas', 'offer_message_test', 'R1: Tamamlanmamış takas değerlendirilemez'],
    'R2' => ['Değerlendirme', 'Sadece takasın tarafları', 'offer_message_test', 'R2: Takasın tarafı olmayan değerlendiremez'],
    'R3' => ['Değerlendirme', 'Puan 1–5 tam sayı', 'sinir_test', '4.5 → reddedilir'],
    'R4' => ['Değerlendirme', 'Bir takas bir kez değerlendirilir', 'offer_message_test', 'R4: Aynı takas ikinci kez değerlendirilemez'],
    // ---------------------------------------------------------------- E-posta (Hafta 9)
    'E1' => ['E-posta', 'Önemli olaylarda e-posta', 'api_integration_test', 'E1: offer.accepted'],
    'E2' => ['E-posta', 'Kullanıcı e-postayı kapatabilir', 'api_integration_test', 'E2: E-posta bildirimini kapatan'],
    'E3' => ['E-posta', 'E-posta hatası işlemi bozmaz', 'api_integration_test', 'E3: Brevo zaman aşımına uğradı'],
    'E4' => ['E-posta', 'Kullanıcı metni HTML olarak çalışmaz', 'api_integration_test', 'E4: Kullanıcının yazdığı başlık'],
    'E5' => ['E-posta', 'ÖĞRENCİ: kullanıcıya saatte en fazla 5 e-posta', 'api_integration_test', 'İlk 5 e-posta gönderildi, 6. ve 7. engellendi'],
    // ---------------------------------------------------------------- Yapay zekâ (Hafta 10)
    'A1' => ['Yapay zekâ', 'Öneri sadece öneri, kullanıcı değiştirebilir', 'elle', 'İlan Ver formunda öneri uygulandıktan sonra alanlar elle değiştirilebiliyor (arayüz davranışı)'],
    'A2' => ['Yapay zekâ', 'Önerilen fiyatı sunucu yazar', 'ai_test', 'A2: ilana yazılacak önerilen fiyatı sunucu verdi'],
    'A3' => ['Yapay zekâ', 'Kişisel veri modele gitmez', 'ai_test', 'A3: telefon, e-posta ve bağlantı maskelendi'],
    'A4' => ['Yapay zekâ', 'İlan metnindeki talimata uyulmaz', 'ai_test', 'A4: İlana gizlenmiş talimata'],
    'A5' => ['Yapay zekâ', 'Çıktı doğrulanır (D1–D8)', 'ai_test', 'D1: kategori/fiyat alanı olmayan cevap'],
    'A6' => ['Yapay zekâ', 'Saatte en fazla 20 öneri', 'ai_test', '21. istek reddedildi (429)'],
    'A7' => ['Yapay zekâ', 'Kaynak, gerekçe ve güven gösterilir', 'elle', 'İlan Ver öneri kartında kaynak/gerekçe/güven görünüyor (arayüz davranışı)'],
    'D5' => ['Yapay zekâ', 'ÖĞRENCİ: fiyat kategori medyanının ¼–4 katı', 'ai_test', '25.000 ₺ önerisi 800 ₺ sınırına çekildi'],
    // ---------------------------------------------------------------- Öğrenci doğrulama (Hafta 11)
    'V1' => ['Doğrulama', 'Sadece okul e-postası', 'dogrulama_test', 'Gmail reddedildi'],
    'V2' => ['Doğrulama', 'Kod özetli, 15 dk, tek kullanımlık', 'dogrulama_test', 'Veritabanında kodun kendisi YOK'],
    'V3' => ['Doğrulama', '5 yanlış denemede iptal', 'dogrulama_test', '5. yanlışta kod iptal'],
    'V4' => ['Doğrulama', 'Bekleme ve günlük/saatlik sınır', 'dogrulama_test', '60 sn dolmadan yeni kod istenemez'],
    'V5' => ['Doğrulama', 'Bir okul e-postası tek hesap', 'dogrulama_test', 'Ayşe\'nin doğruladığı adresle Zeynep doğrulayamaz'],
    'V6' => ['Doğrulama', 'Doğrulanmamış hesap ilan/teklif/mesaj başlatamaz', 'e2e_test', 'Doğrulanmamış hesap ilan veremez → 403'],
    'V7' => ['Doğrulama', 'Okul e-postasıyla kayıt otomatik doğrulama değil', 'dogrulama_test', '@bingol.edu.tr ile kayıt → is_verified = 0'],
    'V8' => ['Doğrulama', 'ÖĞRENCİ: doğrulama 365 gün geçerli', 'dogrulama_test', 'Süresi dolmuş doğrulama: oturum açıkken bile'],
    // ---------------------------------------------------------------- İstatistik (Hafta 12)
    'I1' => ['İstatistik', 'İşlem = kabul + tamamlanmış teklif', 'istatistik_test', 'Tamamlanan işlem = 6'],
    'I2' => ['İstatistik', 'Yönetici kayıtları sayılmaz', 'istatistik_test', 'Yeni ilan = 9 (yönetici ilanı'],
    'I3' => ['İstatistik', 'Boş günler 0, kısmi hafta işaretli', 'istatistik_test', '10.12: hiçbir kayıt yok → 0'],
    'I4' => ['İstatistik', 'Ortalama yerine medyan', 'istatistik_test', 'Medyan fiyat = 120'],
    'I5' => ['İstatistik', 'Payda 0 → oran yok, az veri işareti', 'istatistik_test', 'Oran: payda 0 → değer yok'],
    'I6' => ['İstatistik', 'Kişisel istatistik sadece kendi verisi', 'istatistik_test', 'Ayşe: 7 tamamlanmış işlem'],
    'I7' => ['İstatistik', 'CSV: BOM, ayırıcı, formül enjeksiyonu', 'istatistik_test', 'Formül enjeksiyonu engellendi'],
    'I8' => ['İstatistik', 'ÖĞRENCİ: en çok takas edilen kategori', 'istatistik_test', 'En çok takas edilen: Ders Kitabı'],
    // ---------------------------------------------------------------- Kimlik doğrulama (Hafta 5)
    'G1' => ['Giriş', 'Parola bcrypt özeti olarak saklanır', 'auth_test', 'Parola düz metin değil'],
    'G2' => ['Giriş', 'Parola 8–72 bayt, harf + rakam', 'sinir_test', '73 bayt → red'],
    'G3' => ['Giriş', 'Hatalı denemede hesap kilidi', 'auth_test', 'hesap kilitlendi -> 429'],
    'G4' => ['Giriş', 'Kayıtta rol seçilemez', 'auth_test', 'Kayıtta rol gönderilse bile "ogrenci" oldu'],
    'G5' => ['Giriş', 'Çıkışta oturum geçersiz olur', 'e2e_test', 'Çıkıştan sonra /auth/me → 401'],
];
