-- 016: Öğrenci Doğrulama Modülü (Hafta 11)
--
-- Amaç: Sadece kampüs öğrencileri ilan verebilsin, teklif verebilsin ve mesaj başlatabilsin.
-- Doğrulama yöntemi: okul e-postasına gönderilen 6 haneli tek kullanımlık kod.

-- Kullanıcının doğrulama bilgileri
--   school_email   : doğrulamada kullanılan okul e-postası. UNIQUE, yani bir okul e-postası yalnızca BİR hesabı doğrulayabilir (V5)
--   verified_at    : doğrulamanın yapıldığı zaman
--   verified_until : doğrulamanın geçerlilik sonu. Süresi dolunca hesap yeniden doğrulanmamış sayılır (V8)
--   verify_method  : eposta (kodla) veya yonetici (yönetim panelinden elle)
ALTER TABLE users ADD COLUMN school_email   VARCHAR(150) NULL AFTER email;
ALTER TABLE users ADD COLUMN verified_at    DATETIME     NULL AFTER is_verified;
ALTER TABLE users ADD COLUMN verified_until DATETIME     NULL AFTER verified_at;
ALTER TABLE users ADD COLUMN verify_method  VARCHAR(20)  NULL AFTER verified_until;
ALTER TABLE users ADD CONSTRAINT uq_users_school_email UNIQUE (school_email);

-- Gönderilen doğrulama kodları.
-- Kodun KENDİSİ değil SHA-256 özeti saklanır (V2). Veritabanını gören biri bile kodu okuyamaz.
CREATE TABLE IF NOT EXISTS student_verifications (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED     NOT NULL,
  school_email VARCHAR(150)     NOT NULL,
  code_hash    CHAR(64)         NOT NULL,
  attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,       -- yanlış deneme sayısı (en fazla 5, V3)
  status       VARCHAR(20)      NOT NULL DEFAULT 'bekliyor', -- bekliyor, dogrulandi, iptal
  expires_at   DATETIME         NOT NULL,                 -- kod 15 dakika geçerli (V2)
  used_at      DATETIME         NULL,
  created_at   DATETIME         NOT NULL,
  CONSTRAINT fk_verif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Kullanıcının son kodu ve "son 24 saatte kaç kod" sayacı (V4) için
CREATE INDEX idx_verif_user_time  ON student_verifications (user_id, created_at);
-- Aynı okul e-postasına saatte kaç kod gitti sayacı (V4) için
CREATE INDEX idx_verif_email_time ON student_verifications (school_email, created_at);

-- Daha önce doğrulanmış hesaplar (okul alan adıyla kayıt olanlar ve yöneticinin işaretledikleri)
-- yönetici doğrulaması sayılır ve bugünden itibaren 1 yıl geçerli olur.
UPDATE users
   SET verified_at = NOW(), verified_until = DATE_ADD(NOW(), INTERVAL 365 DAY), verify_method = 'yonetici'
 WHERE is_verified = 1;
