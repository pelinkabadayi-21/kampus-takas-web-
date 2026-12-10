<?php
/**
 * VERİ KATMANI - İlan/İşlem istatistikleri için TOPLULAŞTIRMA sorguları (Hafta 12).
 *
 * Sayma işini veritabanı yapar (COUNT, SUM, GROUP BY). Medyan gibi SQL'de standart olmayan hesaplar
 * için sadece gereken sütunlar çekilir ve hesap StatsService'te yapılır.
 *
 * Ortak kurallar (StatsService başındaki I1–I8 ile aynı):
 *  - Yönetici hesaplarının ilanları ve teklifleri sayılmaz (I2): "u.role <> 'yonetici'"
 *  - "İşlem" = kabul edilmiş ve tamamlanmış teklif (I1): "t.status = 'kabul' AND t.completed_at IS NOT NULL"
 *  - Tarihler parametre olarak verilir: "BETWEEN ? AND ?" (başlangıç 00:00:00, bitiş 23:59:59)
 * Sorgular hem MySQL'de hem testteki SQLite'ta çalışacak biçimde yazıldı (DATE(), CASE WHEN).
 */
class StatsRepository extends BaseRepository
{
    /** Kategori filtresi varsa sorguya eklenecek koşul ve parametre */
    private function cat(?int $categoryId, string $alias = 'l'): array
    {
        return $categoryId ? [" AND $alias.category_id = ?", [$categoryId]] : ['', []];
    }

    // ------------------------------------------------------------------ GÜNLÜK SERİLER
    /** Günlere göre yeni ilan sayısı: [{d: '2026-12-01', n: 3}, ...] (ilan olmayan günler gelmez, serviste 0 ile doldurulur) */
    public function newListingsByDay(string $from, string $to, ?int $categoryId = null): array
    {
        [$c, $p] = $this->cat($categoryId);
        return $this->fetchAll("SELECT DATE(l.created_at) AS d, COUNT(*) AS n
              FROM listings l JOIN users u ON u.id = l.user_id
             WHERE u.role <> 'yonetici' AND l.created_at BETWEEN ? AND ?$c
             GROUP BY DATE(l.created_at) ORDER BY d", array_merge([$from, $to], $p));
    }

    /** Günlere göre tamamlanan işlem sayısı (tamamlanma tarihine göre) */
    public function completedByDay(string $from, string $to, ?int $categoryId = null): array
    {
        [$c, $p] = $this->cat($categoryId);
        return $this->fetchAll("SELECT DATE(t.completed_at) AS d, COUNT(*) AS n
              FROM trade_offers t JOIN listings l ON l.id = t.listing_id JOIN users u ON u.id = l.user_id
             WHERE u.role <> 'yonetici' AND t.status = 'kabul' AND t.completed_at BETWEEN ? AND ?$c
             GROUP BY DATE(t.completed_at) ORDER BY d", array_merge([$from, $to], $p));
    }

    /** Günlere göre verilen teklif sayısı */
    public function offersByDay(string $from, string $to, ?int $categoryId = null): array
    {
        [$c, $p] = $this->cat($categoryId);
        return $this->fetchAll("SELECT DATE(t.created_at) AS d, COUNT(*) AS n
              FROM trade_offers t JOIN listings l ON l.id = t.listing_id JOIN users u ON u.id = l.user_id
             WHERE u.role <> 'yonetici' AND t.created_at BETWEEN ? AND ?$c
             GROUP BY DATE(t.created_at) ORDER BY d", array_merge([$from, $to], $p));
    }

    // ------------------------------------------------------------------ KATEGORİLER
    /** Her kategori için aralıkta açılan ilan sayısı ve bunlardan en az bir teklif alanların sayısı (ilgi) */
    public function listingsByCategory(string $from, string $to): array
    {
        return $this->fetchAll("SELECT c.id, c.name, c.slug,
                   COUNT(l.id) AS new_listings,
                   SUM(CASE WHEN EXISTS (SELECT 1 FROM trade_offers t WHERE t.listing_id = l.id) THEN 1 ELSE 0 END) AS with_offer
              FROM categories c
              LEFT JOIN listings l ON l.category_id = c.id AND l.created_at BETWEEN ? AND ?
                   AND l.user_id IN (SELECT id FROM users WHERE role <> 'yonetici')
             GROUP BY c.id, c.name, c.slug
             ORDER BY c.id", [$from, $to]);
    }

    /** Her kategori için aralıkta tamamlanan işlem sayısı */
    public function completedByCategory(string $from, string $to): array
    {
        return $this->fetchAll("SELECT l.category_id AS id, COUNT(*) AS completed
              FROM trade_offers t JOIN listings l ON l.id = t.listing_id JOIN users u ON u.id = l.user_id
             WHERE u.role <> 'yonetici' AND t.status = 'kabul' AND t.completed_at BETWEEN ? AND ?
             GROUP BY l.category_id", [$from, $to]);
    }

    /**
     * Aralıkta tamamlanan işlemlerin tek tek tarihleri: ilanın açıldığı an ve tamamlandığı an.
     * Medyan "kaç günde tamamlandı" hesabı için (medyan SQL'de standart olmadığından serviste hesaplanır).
     * estimated = 1: tamamlanma tarihi Hafta 12 öncesinden kalma, kabul tarihinden tahmin edilmiş kayıt.
     */
    public function completedDurations(string $from, string $to, ?int $categoryId = null): array
    {
        [$c, $p] = $this->cat($categoryId);
        return $this->fetchAll("SELECT l.category_id, l.listing_type, l.created_at AS listed_at, t.completed_at,
                   CASE WHEN t.completed_at = COALESCE(t.responded_at, t.created_at) THEN 1 ELSE 0 END AS estimated
              FROM trade_offers t JOIN listings l ON l.id = t.listing_id JOIN users u ON u.id = l.user_id
             WHERE u.role <> 'yonetici' AND t.status = 'kabul' AND t.completed_at BETWEEN ? AND ?$c", array_merge([$from, $to], $p));
    }

    /** Aralıkta açılan satış ilanlarının fiyatları ve kategorileri (medyan fiyat için) */
    public function salePrices(string $from, string $to, ?int $categoryId = null): array
    {
        [$c, $p] = $this->cat($categoryId);
        return $this->fetchAll("SELECT l.category_id, l.price
              FROM listings l JOIN users u ON u.id = l.user_id
             WHERE u.role <> 'yonetici' AND l.listing_type = 'satis' AND l.price IS NOT NULL
               AND l.created_at BETWEEN ? AND ?$c", array_merge([$from, $to], $p));
    }

    // ------------------------------------------------------------------ TÜR VE DURUM
    /** İlan türüne göre (satış/takas/bağış): açılan ilan ve tamamlanan işlem */
    public function byType(string $from, string $to, ?int $categoryId = null): array
    {
        [$c, $p] = $this->cat($categoryId);
        $new = $this->fetchAll("SELECT l.listing_type AS type, COUNT(*) AS n
              FROM listings l JOIN users u ON u.id = l.user_id
             WHERE u.role <> 'yonetici' AND l.created_at BETWEEN ? AND ?$c
             GROUP BY l.listing_type", array_merge([$from, $to], $p));
        $done = $this->fetchAll("SELECT l.listing_type AS type, COUNT(*) AS n
              FROM trade_offers t JOIN listings l ON l.id = t.listing_id JOIN users u ON u.id = l.user_id
             WHERE u.role <> 'yonetici' AND t.status = 'kabul' AND t.completed_at BETWEEN ? AND ?$c
             GROUP BY l.listing_type", array_merge([$from, $to], $p));
        return ['new' => array_column($new, 'n', 'type'), 'completed' => array_column($done, 'n', 'type')];
    }

    /** Şu anki durum (anlık görüntü, tarih aralığından bağımsız): kaç ilan aktif, rezerve... */
    public function listingStatusNow(?int $categoryId = null): array
    {
        [$c, $p] = $this->cat($categoryId);
        $rows = $this->fetchAll("SELECT l.status, COUNT(*) AS n FROM listings l JOIN users u ON u.id = l.user_id
             WHERE u.role <> 'yonetici'$c GROUP BY l.status", $p);
        return array_map('intval', array_column($rows, 'n', 'status'));
    }

    // ------------------------------------------------------------------ TEKLİF HUNİSİ
    /** Aralıkta verilen tekliflerin bugünkü durumları: kaçı kabul edildi, kaçı tamamlandı, reddedildi... */
    public function offerFunnel(string $from, string $to, ?int $categoryId = null): array
    {
        [$c, $p] = $this->cat($categoryId);
        $r = $this->fetchOne("SELECT COUNT(*) AS offers,
                   SUM(CASE WHEN t.status = 'kabul' THEN 1 ELSE 0 END) AS accepted,
                   SUM(CASE WHEN t.status = 'kabul' AND t.completed_at IS NOT NULL THEN 1 ELSE 0 END) AS completed,
                   SUM(CASE WHEN t.status = 'red' THEN 1 ELSE 0 END) AS rejected,
                   SUM(CASE WHEN t.status = 'iptal' THEN 1 ELSE 0 END) AS cancelled,
                   SUM(CASE WHEN t.status = 'beklemede' THEN 1 ELSE 0 END) AS pending
              FROM trade_offers t JOIN listings l ON l.id = t.listing_id JOIN users u ON u.id = l.user_id
             WHERE u.role <> 'yonetici' AND t.created_at BETWEEN ? AND ?$c", array_merge([$from, $to], $p));
        return array_map(fn($v) => (int) $v, $r);   // SUM boş kümede NULL döner → 0
    }

    /** Veri kalitesi: kabul edilmiş ama tamamlanma tarihi olmayan, ilanı tamamlanmış teklifler (olmaması gerekir) */
    public function completedWithoutDate(): int
    {
        return (int) $this->fetchOne("SELECT COUNT(*) AS n FROM trade_offers t JOIN listings l ON l.id = t.listing_id
             WHERE t.status = 'kabul' AND t.completed_at IS NULL AND l.status = 'tamamlandi'")['n'];
    }

    /** İstatistiklerde hiç kayıt var mı ve en eski kayıt ne zaman (tarih seçiciye alt sınır) */
    public function firstListingDate(): ?string
    {
        return $this->fetchOne('SELECT MIN(created_at) AS d FROM listings')['d'] ?? null;
    }

    // ------------------------------------------------------------------ KİŞİSEL
    /** Kullanıcının kendi istatistikleri (sadece kendi verisi, I6) */
    public function personal(int $userId): array
    {
        $listings = $this->fetchAll('SELECT status, COUNT(*) AS n FROM listings WHERE user_id = ? GROUP BY status', [$userId]);
        $one = fn(string $sql, array $p) => (int) ($this->fetchOne($sql, $p)['n'] ?? 0);
        $rating = $this->fetchOne('SELECT ROUND(AVG(rating), 1) AS avg, COUNT(*) AS n FROM reviews WHERE reviewed_id = ?', [$userId]);
        return [
            'listings'          => array_map('intval', array_column($listings, 'n', 'status')),
            'offers_received'   => $one('SELECT COUNT(*) AS n FROM trade_offers t JOIN listings l ON l.id = t.listing_id WHERE l.user_id = ?', [$userId]),
            'offers_sent'       => $one('SELECT COUNT(*) AS n FROM trade_offers WHERE offerer_id = ?', [$userId]),
            // İki tarafı da sayılır: ilan sahibi olarak veya teklif veren olarak tamamlanan işlemler
            'completed_trades'  => $one("SELECT COUNT(*) AS n FROM trade_offers t JOIN listings l ON l.id = t.listing_id
                                         WHERE t.status = 'kabul' AND t.completed_at IS NOT NULL AND (l.user_id = ? OR t.offerer_id = ?)", [$userId, $userId]),
            'rating_avg'        => $rating['avg'] !== null ? (float) $rating['avg'] : null,
            'rating_count'      => (int) $rating['n'],
        ];
    }

    /** Kullanıcının son 12 haftada tamamlanan işlemleri (kişisel grafik için) */
    public function personalCompletedByDay(int $userId, string $from, string $to): array
    {
        return $this->fetchAll("SELECT DATE(t.completed_at) AS d, COUNT(*) AS n
              FROM trade_offers t JOIN listings l ON l.id = t.listing_id
             WHERE t.status = 'kabul' AND t.completed_at BETWEEN ? AND ? AND (l.user_id = ? OR t.offerer_id = ?)
             GROUP BY DATE(t.completed_at)", [$from, $to, $userId, $userId]);
    }

    // ------------------------------------------------------------------ HAFTALIK ÖZET KAYITLARI
    public function reportExists(string $kind, string $periodStart): bool
    {
        return (bool) $this->fetchOne('SELECT 1 AS x FROM stat_reports WHERE kind = ? AND period_start = ?', [$kind, $periodStart]);
    }

    public function saveReport(string $kind, string $start, string $end, array $summary, int $recipients, string $now): int
    {
        return $this->insert('stat_reports', ['kind' => $kind, 'period_start' => $start, 'period_end' => $end,
            'summary' => json_encode($summary, JSON_UNESCAPED_UNICODE), 'recipients' => $recipients, 'created_at' => $now]);
    }

    public function deleteReport(string $kind, string $periodStart): void
    {
        $this->execute('DELETE FROM stat_reports WHERE kind = ? AND period_start = ?', [$kind, $periodStart]);
    }

    public function recentReports(int $limit = 10): array
    {
        $rows = $this->fetchAll('SELECT * FROM stat_reports ORDER BY period_start DESC LIMIT ' . max(1, min(52, $limit)));
        foreach ($rows as &$r) $r['summary'] = json_decode($r['summary'], true);
        return $rows;
    }

    /** Haftalık özetin gideceği yöneticiler */
    public function admins(): array
    {
        return $this->fetchAll("SELECT id, full_name, email, email_notifications FROM users WHERE role = 'yonetici'");
    }
}
