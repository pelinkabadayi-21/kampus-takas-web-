-- 017: İlan/İşlem İstatistikleri (Hafta 12)
--
-- 1) İşlemin TAMAMLANDIĞI an. Önceden sadece ilanın durumu "tamamlandi" oluyordu, ne zaman olduğu tutulmuyordu.
--    "Bu hafta kaç takas tamamlandı" sorusunun cevabı için bu tarih gerekli.
ALTER TABLE trade_offers ADD COLUMN completed_at DATETIME NULL;

-- Eski kayıtlar: tamamlanmış işlemlerin tamamlanma tarihi bilinmiyor.
-- En yakın bilgi olan kabul tarihi (yoksa teklif tarihi) yazılır. Rapor bu tahmini kayıtları ayrıca belirtir.
UPDATE trade_offers
   SET completed_at = COALESCE(responded_at, created_at)
 WHERE status = 'kabul'
   AND listing_id IN (SELECT id FROM listings WHERE status = 'tamamlandi');

-- Toplulaştırma sorguları tarih aralığına göre filtrelediği için indeksler
CREATE INDEX idx_offers_status_completed ON trade_offers (status, completed_at);
CREATE INDEX idx_offers_created          ON trade_offers (created_at);
CREATE INDEX idx_listings_created        ON listings (created_at);

-- 2) Haftalık özet raporları (zamanlanmış bildirim).
-- Aynı hafta için ikinci kez özet gönderilmesin diye (kind, period_start) UNIQUE.
CREATE TABLE IF NOT EXISTS stat_reports (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind         VARCHAR(20)  NOT NULL DEFAULT 'haftalik',
  period_start DATE         NOT NULL,             -- raporlanan haftanın pazartesisi
  period_end   DATE         NOT NULL,             -- raporlanan haftanın pazarı
  summary      TEXT         NOT NULL,             -- özetin metni ve sayıları (JSON)
  recipients   INT UNSIGNED NOT NULL DEFAULT 0,   -- bildirim giden yönetici sayısı
  created_at   DATETIME     NOT NULL,
  CONSTRAINT uq_stat_report_period UNIQUE (kind, period_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
