<?php
/** SUNUM KATMANI - İlan/İşlem istatistikleri uçları (Hafta 12). Hesaplar StatsService içinde. */
class StatsController
{
    public function __construct(private StatsService $service) {}

    // GET /api/stats?range=90  veya  ?from=2026-11-01&to=2026-11-30&category=3   (giriş gerekli)
    public function overview(): void
    {
        Auth::requireUser();
        Response::json(['success' => true, 'data' => $this->service->overview(Request::query())]);
    }

    // GET /api/stats/me — giriş yapan kullanıcının kendi istatistikleri
    public function mine(): void
    {
        Response::json(['success' => true, 'data' => $this->service->mine(Auth::requireUser())]);
    }

    // GET /api/stats/export?dataset=kategori&range=90 — CSV dosyası indirir
    public function export(): void
    {
        Auth::requireUser();
        $q = Request::query();
        $f = $this->service->csv($q, (string) ($q['dataset'] ?? 'seri'));
        header('Content-Type: text/csv; charset=utf-8');
        // Tarayıcı dosyayı göstermesin, verilen adla indirsin
        header('Content-Disposition: attachment; filename="' . $f['filename'] . '"');
        header('Cache-Control: no-store');
        echo $f['content'];
        exit;
    }

    // POST /api/admin/stats/weekly-summary {"week_start": "2026-11-30", "force": false}   (yönetici)
    public function weeklySummary(): void
    {
        Auth::requireRole('yonetici');
        $d = Request::json();
        Response::json(['success' => true, 'data' => $this->service->weeklySummary($d['week_start'] ?? null, !empty($d['force']))]);
    }

    // GET /api/admin/stats/reports — gönderilen son haftalık özetler (yönetici)
    public function reports(): void
    {
        Auth::requireRole('yonetici');
        Response::json(['success' => true, 'data' => $this->service->reports()]);
    }
}
