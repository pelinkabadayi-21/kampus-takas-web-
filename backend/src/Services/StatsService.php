<?php
/**
 * İŞ KATMANI - İLAN/İŞLEM İSTATİSTİKLERİ (Hafta 12)
 *
 * Toplulaştırma (sayma) StatsRepository'deki SQL sorgularında yapılır. Bu sınıf:
 *  - tarih aralığını doğrular, günlük/haftalık gruplara ayırır ve boş günleri 0 ile doldurur,
 *  - oranları, medyanları ve "en çok takas edilen kategori"yi hesaplar,
 *  - veri kalitesi uyarılarını ve özet metnini üretir,
 *  - CSV dışa aktarma ve haftalık özet bildirimini hazırlar.
 *
 * METRİK KURALLARI
 *  I1  "İşlem" = kabul edilmiş VE tamamlanmış teklif (tamamlanma tarihi olan). Bekleyen, reddedilen,
 *      iptal edilen veya kabulden sonra vazgeçilen teklif işlem sayılmaz. İşlem, tamamlandığı güne yazılır.
 *  I2  Yönetici hesaplarının ilanları ve teklifleri sayılmaz (deneme kayıtları istatistiği bozmasın).
 *  I3  Tarih aralığı: varsayılan son 90 gün, en fazla 366 gün, bitiş bugünü geçemez. Kayıt olmayan günler
 *      ve haftalar 0 ile doldurulur (grafikte boşluk "veri yok" değil "0" olarak görünür). 31 günden uzun
 *      aralıklar haftalık gruplanır; yarım kalan ilk/son hafta "kısmi" diye işaretlenir.
 *  I4  Fiyat ve süre için ORTALAMA değil MEDYAN kullanılır: tek bir 1800 ₺'lik buzdolabı ortalamayı
 *      bozar, medyanı bozmaz. Fiyat medyanına sadece satış ilanları girer (takas/bağışta fiyat yok).
 *  I5  Oranlarda payda 0 ise oran YOKTUR (null, ekranda "—"), %0 yazılmaz. Payda 5'ten küçükse oran
 *      "az veri" diye işaretlenir.
 *  I6  Sadece toplu sayılar gösterilir; kişi adı, e-posta yoktur. Kişisel istatistik sadece kendi verisidir.
 *  I7  Dışa aktarma CSV: UTF-8 (BOM'lu, Excel Türkçe harfleri doğru açsın), ";" ayırıcı, ondalıkta virgül;
 *      "=", "+", "-", "@" ile başlayan metinlerin başına ' eklenir (Excel formül enjeksiyonu engeli).
 *  I8  ÖĞRENCİ BÖLÜMÜ – EN ÇOK TAKAS EDİLEN KATEGORİ:
 *      1) aralıkta tamamlanan işlem sayısı en yüksek olan,
 *      2) eşitse ilgi oranı (teklif alan ilan / açılan ilan) yüksek olan,
 *      3) o da eşitse medyan tamamlanma süresi kısa olan.
 *      En az 3 işlem yoksa "en çok" denmez: "henüz yeterli veri yok" yazılır (1–2 işlemlik tesadüf lider olmasın).
 */
class StatsService
{
    public const DEFAULT_DAYS = 90;
    public const MAX_DAYS     = 366;
    public const LOW_DATA     = 5;    // I5
    public const TOP_MIN      = 3;    // I8
    public const PRESETS      = [7, 30, 90, 365];
    public const TYPE_LABELS  = ['satis' => 'Satış', 'takas' => 'Takas', 'bagis' => 'Bağış'];

    public function __construct(
        private StatsRepository $repo,
        private ?NotificationRepository $notifications = null,
        private ?Mailer $mailer = null
    ) {}

    /** Bugünün zamanı; testte sabit tarih verilebilsin diye ayrı */
    protected function now(): int { return time(); }

    // =================================================================== TARİH ARALIĞI (I3)
    /**
     * Sorgu parametrelerinden tarih aralığını çıkarır.
     * ?range=30  veya  ?from=2026-11-01&to=2026-11-30
     */
    public function range(array $q): array
    {
        $today = date('Y-m-d', $this->now());
        if (!empty($q['from']) || !empty($q['to'])) {
            $from = (string) ($q['from'] ?? ''); $to = (string) ($q['to'] ?? $today);
            foreach (['from' => $from, 'to' => $to] as $k => $v) {
                $d = DateTime::createFromFormat('!Y-m-d', $v);
                if (!$d || $d->format('Y-m-d') !== $v) throw new ValidationException('Tarih YYYY-AA-GG biçiminde olmalı', [$k => 'Geçersiz tarih']);
            }
            if ($to > $today) $to = $today;                       // gelecek gün sayılmaz
            if ($from > $to) throw new ValidationException('Başlangıç tarihi bitişten sonra olamaz', ['from' => 'Başlangıç bitişten sonra']);
            $preset = null;
        } else {
            $days = (int) ($q['range'] ?? self::DEFAULT_DAYS);
            if (!in_array($days, self::PRESETS, true)) $days = self::DEFAULT_DAYS;
            $to = $today;
            $from = date('Y-m-d', strtotime("$today -" . ($days - 1) . ' days'));
            $preset = $days;
        }
        $days = (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;
        if ($days > self::MAX_DAYS) throw new ValidationException('En fazla 366 günlük aralık seçilebilir', ['from' => 'Aralık çok uzun']);
        $cat = isset($q['category']) && $q['category'] !== '' ? (int) $q['category'] : null;
        return ['from' => $from, 'to' => $to, 'days' => $days, 'preset' => $preset,
                'bucket' => $days > 31 ? 'hafta' : 'gun', 'category' => $cat ?: null];
    }

    /** Aralığın SQL'de kullanılacak başlangıç ve bitiş anları */
    private static function sqlRange(array $r): array { return [$r['from'] . ' 00:00:00', $r['to'] . ' 23:59:59']; }

    // =================================================================== ANA PANO
    public function overview(array $q): array
    {
        $r = $this->range($q);
        [$from, $to] = self::sqlRange($r);
        $cat = $r['category'];

        // --- Günlük seriler (SQL GROUP BY) → boşlukları doldur → gün/hafta grupları
        $series = $this->buckets($r, [
            'new_listings' => $this->repo->newListingsByDay($from, $to, $cat),
            'offers'       => $this->repo->offersByDay($from, $to, $cat),
            'completed'    => $this->repo->completedByDay($from, $to, $cat),
        ]);
        $totals = ['new_listings' => 0, 'offers' => 0, 'completed' => 0];
        foreach ($series as $b) foreach ($totals as $k => $_) $totals[$k] += $b[$k];

        // --- Önceki eşit uzunluktaki dönem (değişimi göstermek için)
        $pFrom = date('Y-m-d', strtotime($r['from'] . ' -' . $r['days'] . ' days'));
        $pTo   = date('Y-m-d', strtotime($r['from'] . ' -1 day'));
        $sum = fn(array $rows) => array_sum(array_map(fn($x) => (int) $x['n'], $rows));
        $prev = [
            'from' => $pFrom, 'to' => $pTo,
            'new_listings' => $sum($this->repo->newListingsByDay("$pFrom 00:00:00", "$pTo 23:59:59", $cat)),
            'completed'    => $sum($this->repo->completedByDay("$pFrom 00:00:00", "$pTo 23:59:59", $cat)),
        ];
        // Site önceki dönemde henüz yoksa karşılaştırma yapılmaz ("+46" gibi yanıltıcı bir artış yazılmasın)
        $first = $this->repo->firstListingDate();
        $prev['available'] = $first !== null && substr($first, 0, 10) <= $pTo;

        // --- Teklif hunisi ve oranlar
        $funnel = $this->repo->offerFunnel($from, $to, $cat);
        $durations = $this->repo->completedDurations($from, $to, $cat);
        $days = array_map(fn($d) => self::daysBetween($d['listed_at'], $d['completed_at']), $durations);
        $prices = array_map(fn($p) => (float) $p['price'], $this->repo->salePrices($from, $to, $cat));
        $status = $this->repo->listingStatusNow($cat);

        $kpis = [
            'new_listings'    => $totals['new_listings'],
            'offers'          => $totals['offers'],
            'completed'       => $totals['completed'],
            // Teklif kabul oranı: ilan sahibinin karar verdiği teklifler içinde kabul edilenler (bekleyen ve
            // teklif verenin geri çektiği teklifler kararsız sayılır, paydaya girmez)
            'acceptance_rate' => self::rate($funnel['accepted'], $funnel['accepted'] + $funnel['rejected']),
            // Tamamlama oranı: kabul edilen tekliflerden gerçekten tamamlananlar
            'completion_rate' => self::rate($funnel['completed'], $funnel['accepted']),
            'median_days'     => self::median($days),
            'median_price'    => self::median($prices),
            'active_now'      => (int) ($status['aktif'] ?? 0),
            'reserved_now'    => (int) ($status['rezerve'] ?? 0),
        ];

        $categories = $cat ? [] : $this->categories($from, $to);
        $result = [
            'range'      => $r,
            'previous'   => $prev,
            'kpis'       => $kpis,
            'series'     => $series,
            'categories' => $categories,
            'top_category' => $cat ? null : self::topCategory($categories),
            'types'      => $this->types($from, $to, $cat),
            'funnel'     => $funnel,
            'quality'    => $this->quality($r, $totals, $durations, $series),
        ];
        $result['summary_text'] = self::summaryText($result);
        return $result;
    }

    /** Kategori tablosu: açılan ilan, ilgi oranı, tamamlanan işlem, pay, medyan süre ve fiyat */
    private function categories(string $from, string $to): array
    {
        $completed = array_column($this->repo->completedByCategory($from, $to), 'completed', 'id');
        $daysByCat = []; $priceByCat = [];
        foreach ($this->repo->completedDurations($from, $to) as $d) $daysByCat[$d['category_id']][] = self::daysBetween($d['listed_at'], $d['completed_at']);
        foreach ($this->repo->salePrices($from, $to) as $p) $priceByCat[$p['category_id']][] = (float) $p['price'];
        $total = array_sum($completed);

        $rows = [];
        foreach ($this->repo->listingsByCategory($from, $to) as $c) {
            $done = (int) ($completed[$c['id']] ?? 0);
            $rows[] = [
                'id' => (int) $c['id'], 'name' => $c['name'], 'slug' => $c['slug'],
                'new_listings'  => (int) $c['new_listings'],
                'with_offer'    => (int) $c['with_offer'],
                // İlgi oranı: aralıkta açılan ilanlardan en az bir teklif alanların payı (aynı ilan grubu)
                'interest_rate' => self::rate((int) $c['with_offer'], (int) $c['new_listings']),
                'completed'     => $done,
                'share'         => self::rate($done, $total),        // tüm işlemler içindeki payı
                'median_days'   => self::median($daysByCat[$c['id']] ?? []),
                'median_price'  => self::median($priceByCat[$c['id']] ?? []),
            ];
        }
        // I8 sırası: işlem sayısı ↓, ilgi oranı ↓, medyan süre ↑, sonra ada göre (kararlı sıra)
        usort($rows, fn($a, $b) =>
            [$b['completed'], $b['interest_rate']['value'] ?? -1, $a['median_days'] ?? PHP_INT_MAX, $a['name']]
            <=> [$a['completed'], $a['interest_rate']['value'] ?? -1, $b['median_days'] ?? PHP_INT_MAX, $b['name']]);
        return $rows;
    }

    /** I8: En çok takas edilen kategori (sıralı listenin ilki) ve neden seçildiği */
    public static function topCategory(array $sorted): array
    {
        $first = $sorted[0] ?? null;
        if (!$first || $first['completed'] < self::TOP_MIN) {
            return ['category' => null, 'reason' => 'Henüz yeterli veri yok: "en çok" demek için bir kategoride en az '
                . self::TOP_MIN . ' tamamlanmış işlem olmalı' . ($first && $first['completed'] ? " (en yüksek: {$first['name']}, {$first['completed']} işlem)." : '.')];
        }
        $second = $sorted[1] ?? null;
        $reason = "{$first['completed']} tamamlanmış işlemle ilk sırada.";
        if ($second && $second['completed'] === $first['completed']) {
            $reason = "{$second['name']} ile işlem sayısı eşit ({$first['completed']}); "
                . (($first['interest_rate']['value'] ?? -1) !== ($second['interest_rate']['value'] ?? -1)
                    ? 'ilgi oranı daha yüksek olduğu için seçildi.' : 'işlemler daha kısa sürede tamamlandığı için seçildi.');
        }
        return ['category' => ['id' => $first['id'], 'name' => $first['name'], 'completed' => $first['completed'], 'share' => $first['share']],
                'reason' => $reason];
    }

    /** İlan türüne göre dağılım */
    private function types(string $from, string $to, ?int $cat): array
    {
        $t = $this->repo->byType($from, $to, $cat);
        $out = [];
        foreach (self::TYPE_LABELS as $k => $label) {
            $out[] = ['type' => $k, 'label' => $label, 'new_listings' => (int) ($t['new'][$k] ?? 0), 'completed' => (int) ($t['completed'][$k] ?? 0)];
        }
        return $out;
    }

    // =================================================================== GRUPLAMA (I3)
    /**
     * Günlük satırları (sadece kayıt olan günler) aralığın her gününe yayar, boş günleri 0 yapar,
     * aralık 31 günden uzunsa pazartesi başlayan haftalara toplar.
     */
    public function buckets(array $r, array $daily): array
    {
        $maps = [];
        foreach ($daily as $key => $rows) $maps[$key] = array_map('intval', array_column($rows, 'n', 'd'));
        $out = [];
        for ($t = strtotime($r['from']); $t <= strtotime($r['to']); $t = strtotime('+1 day', $t)) {
            $d = date('Y-m-d', $t);
            // Gün gruplamasında anahtar gün, hafta gruplamasında o haftanın pazartesisi
            $key = $r['bucket'] === 'hafta' ? date('Y-m-d', strtotime('monday this week', $t)) : $d;
            if (!isset($out[$key])) {
                $out[$key] = ['start' => $d, 'end' => $d, 'label' => '', 'partial' => false];
                foreach ($maps as $k => $_) $out[$key][$k] = 0;
            }
            $out[$key]['end'] = $d;
            foreach ($maps as $k => $m) $out[$key][$k] += $m[$d] ?? 0;
        }
        foreach ($out as &$b) {
            $b['label'] = $r['bucket'] === 'hafta' ? date('d.m', strtotime($b['start'])) : date('d.m', strtotime($b['start']));
            // Haftalık grupta 7 günden kısa kalan ilk/son hafta kısmi
            $b['partial'] = $r['bucket'] === 'hafta' && (strtotime($b['end']) - strtotime($b['start'])) / 86400 < 6;
        }
        return array_values($out);
    }

    // =================================================================== VERİ KALİTESİ
    /** Yanlış/eksik verinin sonucu nasıl etkilediğini kullanıcıya açıkça yazar */
    private function quality(array $r, array $totals, array $durations, array $series): array
    {
        $notes = [];
        $est = count(array_filter($durations, fn($d) => (int) $d['estimated'] === 1));
        if ($est) $notes[] = "$est işlemin tamamlanma tarihi Hafta 12'den önceki kayıtlardan geliyor; kabul tarihi tamamlanma tarihi sayıldı (tahmini).";
        if ($missing = $this->repo->completedWithoutDate()) $notes[] = "$missing tamamlanmış işlemin tarihi yok; tarih aralığına giremediği için sayılmadı.";
        if ($totals['completed'] < self::LOW_DATA) $notes[] = 'Bu aralıkta ' . $totals['completed'] . ' işlem var; oranlar ve sıralama az veriye dayanıyor, dikkatli yorumlayın.';
        if (array_filter($series, fn($b) => $b['partial'])) $notes[] = 'İlk veya son hafta tam değil (kısmi); bu haftaların değeri diğerlerinden düşük görünebilir.';
        $first = $this->repo->firstListingDate();
        if ($first && substr($first, 0, 10) > $r['from']) $notes[] = 'Sitedeki ilk ilan ' . date('d.m.Y', strtotime($first)) . ' tarihli; ondan önceki günler 0 görünür.';
        $notes[] = 'Yönetici hesaplarının ilanları ve teklifleri sayılmadı.';
        return ['estimated_completions' => $est, 'notes' => $notes];
    }

    // =================================================================== ÖZET METNİ
    /** Sadece hesaplanan sayılardan, kurala bağlı özet cümleleri (uydurma sayı olamaz) */
    public static function summaryText(array $o): string
    {
        $k = $o['kpis']; $r = $o['range']; $p = $o['previous'];
        $period = $r['preset'] ? "Son {$r['preset']} günde" : date('d.m.Y', strtotime($r['from'])) . ' – ' . date('d.m.Y', strtotime($r['to'])) . ' arasında';
        $diff = $k['completed'] - $p['completed'];
        $s = "$period {$k['new_listings']} ilan açıldı, {$k['offers']} teklif verildi ve {$k['completed']} işlem tamamlandı";
        if (empty($p['available'])) $s .= '.';
        else $s .= $diff === 0 ? ' (önceki dönemle aynı).' : ' (önceki döneme göre ' . ($diff > 0 ? "+$diff" : $diff) . ').';
        if (!empty($o['top_category']['category'])) $s .= ' En çok takas edilen kategori ' . $o['top_category']['category']['name'] . ' (' . $o['top_category']['category']['completed'] . ' işlem).';
        if ($k['acceptance_rate']['value'] !== null) $s .= ' Teklif kabul oranı %' . self::pct($k['acceptance_rate']['value']) . ($k['acceptance_rate']['low_data'] ? ' (az veri)' : '') . '.';
        if ($k['median_days'] !== null) $s .= ' İşlemler ilan açıldıktan sonra medyan ' . self::num($k['median_days']) . ' günde tamamlandı.';
        return $s;
    }

    // =================================================================== KİŞİSEL
    public function mine(array $user): array
    {
        $p = $this->repo->personal((int) $user['id']);
        $to = date('Y-m-d', $this->now()); $from = date('Y-m-d', strtotime("$to -83 days"));    // son 12 hafta
        $r = ['from' => $from, 'to' => $to, 'bucket' => 'hafta'];
        $p['series'] = $this->buckets($r, ['completed' => $this->repo->personalCompletedByDay((int) $user['id'], "$from 00:00:00", "$to 23:59:59")]);
        return $p;
    }

    // =================================================================== CSV (I7)
    public const DATASETS = ['seri' => 'zaman serisi', 'kategori' => 'kategoriler', 'tur' => 'ilan türleri', 'ozet' => 'özet'];

    /** CSV dosyasının adı ve içeriği */
    public function csv(array $q, string $dataset): array
    {
        if (!isset(self::DATASETS[$dataset])) throw new ValidationException('Bilinmeyen veri seti', ['dataset' => 'seri, kategori, tur veya ozet olmalı']);
        $o = $this->overview($q);
        $pct = fn($rate) => $rate['value'] === null ? '' : self::num($rate['value'] * 100);
        $rows = match ($dataset) {
            'seri' => array_merge([[$o['range']['bucket'] === 'hafta' ? 'Hafta başı' : 'Gün', 'Bitiş', 'Yeni ilan', 'Teklif', 'Tamamlanan işlem', 'Kısmi']],
                array_map(fn($b) => [$b['start'], $b['end'], $b['new_listings'], $b['offers'], $b['completed'], $b['partial'] ? 'evet' : ''], $o['series'])),
            'kategori' => array_merge([['Sıra', 'Kategori', 'Yeni ilan', 'Teklif alan ilan', 'İlgi oranı (%)', 'Tamamlanan işlem', 'İşlem payı (%)', 'Medyan süre (gün)', 'Medyan fiyat (TL)']],
                array_map(fn($c, $i) => [$i + 1, $c['name'], $c['new_listings'], $c['with_offer'], $pct($c['interest_rate']), $c['completed'], $pct($c['share']),
                    $c['median_days'] === null ? '' : self::num($c['median_days']), $c['median_price'] === null ? '' : self::num($c['median_price'])], $o['categories'], array_keys($o['categories']))),
            'tur' => array_merge([['Tür', 'Yeni ilan', 'Tamamlanan işlem']], array_map(fn($t) => [$t['label'], $t['new_listings'], $t['completed']], $o['types'])),
            'ozet' => [['Metrik', 'Değer'],
                ['Başlangıç', $o['range']['from']], ['Bitiş', $o['range']['to']],
                ['Yeni ilan', $o['kpis']['new_listings']], ['Teklif', $o['kpis']['offers']], ['Tamamlanan işlem', $o['kpis']['completed']],
                ['Teklif kabul oranı (%)', $pct($o['kpis']['acceptance_rate'])], ['Tamamlama oranı (%)', $pct($o['kpis']['completion_rate'])],
                ['Medyan tamamlanma süresi (gün)', $o['kpis']['median_days'] === null ? '' : self::num($o['kpis']['median_days'])],
                ['Medyan satış fiyatı (TL)', $o['kpis']['median_price'] === null ? '' : self::num($o['kpis']['median_price'])],
                ['En çok takas edilen kategori', $o['top_category']['category']['name'] ?? 'yeterli veri yok'],
                ['Özet', $o['summary_text']]],
        };
        $name = 'kampus-takas-' . $dataset . '-' . $o['range']['from'] . '_' . $o['range']['to'] . '.csv';
        return ['filename' => $name, 'content' => self::toCsv($rows)];
    }

    /** Satırları Excel'in Türkçe ayarında doğru açılan CSV metnine çevirir */
    public static function toCsv(array $rows): string
    {
        $out = "\xEF\xBB\xBF";    // UTF-8 BOM: Excel ç, ğ, ş harflerini doğru göstersin
        foreach ($rows as $row) {
            $cells = array_map(function ($v) {
                $v = (string) $v;
                // Formül enjeksiyonu: =, +, -, @ ile başlayan METİN hücreleri formül sanılmasın (sayılar hariç)
                if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false && !is_numeric(str_replace(',', '.', $v))) $v = "'" . $v;
                // ; " veya satır sonu içeren hücre tırnak içine alınır, içindeki " ikilenir
                return preg_match('/[;"\r\n]/', $v) ? '"' . str_replace('"', '""', $v) . '"' : $v;
            }, $row);
            $out .= implode(';', $cells) . "\r\n";
        }
        return $out;
    }

    // =================================================================== HAFTALIK ÖZET (bildirim/zamanlama)
    /**
     * Geçen haftanın (pazartesi–pazar) özetini yöneticilere bildirim ve e-posta olarak gönderir.
     * Aynı hafta için bir kez gönderilir (stat_reports UNIQUE). Zamanlayıcı her gün çalıştırsa bile tekrar etmez.
     * @param string|null $weekStart Raporlanacak haftanın pazartesisi; boşsa geçen hafta
     */
    public function weeklySummary(?string $weekStart = null, bool $force = false): array
    {
        $now = $this->now();
        $start = $weekStart ? date('Y-m-d', strtotime('monday this week', strtotime($weekStart)))
                            : date('Y-m-d', strtotime('monday last week', $now));
        $end = date('Y-m-d', strtotime("$start +6 days"));
        if ($end >= date('Y-m-d', $now)) throw new ValidationException('Sadece bitmiş haftaların özeti gönderilebilir', [], 422);
        if (!$force && $this->repo->reportExists('haftalik', $start)) {
            return ['sent' => false, 'reason' => 'Bu haftanın özeti zaten gönderilmiş', 'period_start' => $start, 'period_end' => $end];
        }

        $o = $this->overview(['from' => $start, 'to' => $end]);
        $k = $o['kpis'];
        $label = date('d.m', strtotime($start)) . '–' . date('d.m.Y', strtotime($end));
        $short = "📊 Haftalık özet ($label): {$k['new_listings']} yeni ilan, {$k['completed']} tamamlanan işlem"
            . (!empty($o['top_category']['category']) ? ', en çok ' . $o['top_category']['category']['name'] : '') . '.';
        $link = "istatistikler.html?from=$start&to=$end";

        $admins = $this->repo->admins();
        $emails = 0;
        foreach ($admins as $a) {
            $this->notifications?->create((int) $a['id'], 'sistem', $short, $link);
            // E-posta: servis açıksa ve yönetici e-posta bildirimini kapatmadıysa. Hata olursa bildirim yine gider.
            if ($this->mailer && (int) $a['email_notifications'] === 1) {
                try {
                    $this->mailer->send($a['email'], $a['full_name'], "Kampüs Takas haftalık özet ($label)", self::emailHtml($o, $label), (int) $a['id']);
                    $emails++;
                } catch (Throwable $e) { error_log('Haftalık özet e-postası gönderilemedi: ' . $e->getMessage()); }
            }
        }
        $summary = ['text' => $o['summary_text'], 'short' => $short, 'kpis' => $k,
                    'top_category' => $o['top_category']['category']['name'] ?? null, 'emails' => $emails];
        if ($force && $this->repo->reportExists('haftalik', $start)) {
            // Elle yeniden gönderimde eski kaydın yerine yenisi yazılır
            $this->repo->deleteReport('haftalik', $start);
        }
        $this->repo->saveReport('haftalik', $start, $end, $summary, count($admins), date('Y-m-d H:i:s', $now));
        return ['sent' => true, 'period_start' => $start, 'period_end' => $end, 'recipients' => count($admins), 'emails' => $emails, 'text' => $o['summary_text']];
    }

    public function reports(): array { return $this->repo->recentReports(); }

    private static function emailHtml(array $o, string $label): string
    {
        $h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $k = $o['kpis'];
        $rows = '';
        foreach ([['Yeni ilan', $k['new_listings']], ['Teklif', $k['offers']], ['Tamamlanan işlem', $k['completed']],
                  ['Teklif kabul oranı', $k['acceptance_rate']['value'] === null ? '—' : '%' . self::pct($k['acceptance_rate']['value'])],
                  ['Medyan tamamlanma süresi', $k['median_days'] === null ? '—' : self::num($k['median_days']) . ' gün']] as [$a, $b]) {
            $rows .= '<tr><td style="padding:4px 12px 4px 0;color:#555">' . $h($a) . '</td><td style="padding:4px 0"><b>' . $h($b) . '</b></td></tr>';
        }
        return '<div style="font-family:Arial,sans-serif;max-width:560px;color:#222"><h2 style="color:#5b3fd1">📊 Kampüs Takas – haftalık özet</h2>'
            . '<p style="color:#666">' . $h($label) . '</p><p>' . $h($o['summary_text']) . '</p><table>' . $rows . '</table>'
            . '<p style="color:#888;font-size:12px">' . $h(implode(' ', $o['quality']['notes'])) . '</p></div>';
    }

    // =================================================================== YARDIMCILAR
    /** Oran nesnesi (I5): değer, pay, payda ve "az veri" işareti. Payda 0 ise değer null. */
    public static function rate(int $num, int $den): array
    {
        return ['value' => $den > 0 ? round($num / $den, 4) : null, 'num' => $num, 'den' => $den, 'low_data' => $den > 0 && $den < self::LOW_DATA];
    }

    /** Medyan (I4): sıralanmış listenin ortası; çift sayıda elemanda ortadaki ikisinin ortalaması. Boşsa null. */
    public static function median(array $xs): ?float
    {
        $n = count($xs);
        if (!$n) return null;
        sort($xs, SORT_NUMERIC);
        $m = intdiv($n, 2);
        return round($n % 2 ? (float) $xs[$m] : ($xs[$m - 1] + $xs[$m]) / 2, 1);
    }

    /** İki tarih arasındaki gün (ondalıklı, 0'dan küçük olamaz) */
    public static function daysBetween(string $a, string $b): float
    {
        return max(0.0, round((strtotime($b) - strtotime($a)) / 86400, 1));
    }

    private static function pct(float $v): string { return self::num($v * 100); }
    /** Türkçe sayı: 12,5 (tam sayıysa ondalık yok) */
    public static function num(float $v): string
    {
        $v = round($v, 1);
        return floor($v) == $v ? (string) (int) $v : str_replace('.', ',', (string) $v);
    }
}
