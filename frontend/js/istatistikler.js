// Hafta 12 – İlan/İşlem istatistikleri panosu.
// Bütün sayılar sunucuda hesaplanır (GET /api/stats); bu dosya sadece filtreleri yönetir ve grafikleri çizer.

/** Oran nesnesini yazıya çevirir: %87,5 · payda 0 ise "—" (I5) */
const fmtRate = r => r && r.value !== null ? '%' + fmtNum(r.value * 100) : '—';
/** "az veri" rozeti (payda 5'ten küçük) */
const lowBadge = r => r && r.low_data ? ' <span class="badge badge-warn" title="5\'ten az kayda dayanıyor">az veri</span>' : '';
const trDay = s => new Date(s + 'T00:00:00').toLocaleDateString('tr-TR');

(async function () {
  let me;
  try { me = await requireLogin(); } catch (e) { return; }

  const form = document.getElementById('filters');
  const params = new URLSearchParams(location.search);
  // Adresteki filtreler (bildirimden gelen bağlantı ?from=..&to=.. içerir); yoksa varsayılan 90 gün
  let query = {};
  if (params.get('from')) query = { from: params.get('from'), to: params.get('to') || '' };
  else query = { range: params.get('range') || '90' };
  if (params.get('category')) query.category = params.get('category');

  // Kategori seçim kutusu
  try {
    const cats = (await apiGet('/categories')).data;
    form.elements.category.insertAdjacentHTML('beforeend', cats.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join(''));
  } catch (e) {}

  // Hazır aralık butonları
  form.querySelectorAll('[data-range]').forEach(b => b.addEventListener('click', () => {
    query = { range: b.dataset.range };
    if (form.elements.category.value) query.category = form.elements.category.value;
    load();
  }));
  // Elle tarih + kategori
  form.addEventListener('submit', e => {
    e.preventDefault();
    const f = form.elements.from.value, t = form.elements.to.value;
    // Tarihler değiştirilmediyse hazır aralık (ör. "30 gün") korunur, sadece kategori değişir
    const same = current && f === current.from && t === current.to && current.preset;
    query = same ? { range: String(current.preset) } : f ? { from: f, to: t } : { range: query.range || '90' };
    if (form.elements.category.value) query.category = form.elements.category.value;
    load();
  });

  // Sekmeler: site geneli / benim
  let mineLoaded = false;
  let current = null;     // sunucunun döndürdüğü son tarih aralığı
  document.querySelectorAll('.tab').forEach(t => t.addEventListener('click', () => {
    document.querySelectorAll('.tab').forEach(x => x.classList.toggle('active', x === t));
    document.getElementById('tab-site').hidden = t.dataset.tab !== 'site';
    document.getElementById('tab-benim').hidden = t.dataset.tab !== 'benim';
    if (t.dataset.tab === 'benim' && !mineLoaded) { mineLoaded = true; loadMine(); }
  }));
  document.getElementById('print-btn').addEventListener('click', () => window.print());

  if (me.role === 'yonetici') initWeekly();
  load();

  // ================================================================ SİTE GENELİ
  async function load() {
    const err = document.getElementById('stats-error');
    err.innerHTML = '';
    let o;
    try { o = (await apiGet('/stats', query)).data; }
    catch (e) { err.innerHTML = `<p class="error-box">${esc(e.message)}</p>`; return; }

    // Filtreleri ve adres çubuğunu güncelle (bağlantı paylaşılınca aynı görünüm açılsın)
    const r = o.range;
    current = r;
    form.elements.from.value = r.from; form.elements.to.value = r.to;
    form.elements.category.value = r.category || '';
    form.querySelectorAll('[data-range]').forEach(b => b.classList.toggle('active', String(r.preset) === b.dataset.range));
    const qs = new URLSearchParams(Object.fromEntries(Object.entries(query).filter(([, v]) => v))).toString();
    history.replaceState(null, '', '?' + qs);
    const catName = r.category ? form.elements.category.selectedOptions[0]?.textContent : null;
    document.getElementById('range-info').textContent =
      `${trDay(r.from)} – ${trDay(r.to)} · ${r.days} gün · ${r.bucket === 'hafta' ? 'haftalık' : 'günlük'} gruplama` + (catName ? ` · ${catName}` : '');

    // Özet metni (sunucuda sayılardan üretilir)
    const sum = document.getElementById('summary');
    sum.hidden = false;
    sum.innerHTML = `<b>📝 Özet:</b> ${esc(o.summary_text)}`;

    // KPI kutuları
    const k = o.kpis, p = o.previous;
    const delta = (now, before) => !p.available ? '<small class="muted">önceki dönemde veri yok</small>'
      : `<small class="${now > before ? 'up' : now < before ? 'down' : 'muted'}">${now > before ? '▲' : now < before ? '▼' : '＝'} önceki dönem ${fmtNum(before)}</small>`;
    document.getElementById('kpis').innerHTML = [
      tile('Yeni ilan', fmtNum(k.new_listings), delta(k.new_listings, p.new_listings)),
      tile('Verilen teklif', fmtNum(k.offers), ''),
      tile('Tamamlanan işlem', fmtNum(k.completed), delta(k.completed, p.completed), true),
      tile('Teklif kabul oranı', fmtRate(k.acceptance_rate) + lowBadge(k.acceptance_rate),
        `<small class="muted">${k.acceptance_rate.num} kabul / ${k.acceptance_rate.den} karar</small>`),
      tile('Tamamlama oranı', fmtRate(k.completion_rate) + lowBadge(k.completion_rate),
        `<small class="muted">kabul edilenlerden tamamlanan</small>`),
      tile('Medyan tamamlanma', k.median_days === null ? '—' : fmtNum(k.median_days) + ' gün', '<small class="muted">ilan açılışından işleme</small>'),
      tile('Medyan satış fiyatı', k.median_price === null ? '—' : fmtNum(k.median_price) + ' ₺', '<small class="muted">sadece satış ilanları</small>'),
      tile('Şu an aktif ilan', fmtNum(k.active_now), `<small class="muted">${fmtNum(k.reserved_now)} rezerve</small>`),
    ].join('');

    // Zaman serisi
    const S = [
      { name: 'Yeni ilan', color: CHART_COLORS.ilan, values: o.series.map(b => b.new_listings) },
      { name: 'Teklif', color: CHART_COLORS.teklif, values: o.series.map(b => b.offers) },
      { name: 'Tamamlanan işlem', color: CHART_COLORS.islem, values: o.series.map(b => b.completed) },
    ];
    document.getElementById('legend-series').innerHTML = legend(S) + (o.series.some(b => b.partial) ? '<span class="muted small">Gri zemin: 7 günden kısa (kısmi) hafta</span>' : '');
    lineChart(document.getElementById('chart-series'), {
      labels: o.series.map(b => b.label), series: S, partial: o.series.map(b => b.partial),
      title: 'Zaman içinde yeni ilan, teklif ve tamamlanan işlem sayısı',
    });
    document.getElementById('table-series').innerHTML = dataTable(
      [r.bucket === 'hafta' ? 'Hafta' : 'Gün', 'Yeni ilan', 'Teklif', 'Tamamlanan işlem'],
      o.series.map(b => [(r.bucket === 'hafta' ? `${trDay(b.start)} – ${trDay(b.end)}` : trDay(b.start)) + (b.partial ? ' (kısmi)' : ''),
        b.new_listings, b.offers, b.completed]));

    // Kategoriler (kategori filtresi seçiliyse gizlenir)
    document.getElementById('cat-section').hidden = !!r.category;
    if (!r.category) {
      const top = o.top_category;
      document.getElementById('top-category').innerHTML = top.category
        ? `🏆 <b>En çok takas edilen kategori: ${esc(top.category.name)}</b> — ${esc(top.reason)}`
        : `ℹ️ ${esc(top.reason)}`;
      barChart(document.getElementById('chart-categories'), o.categories.map(c => ({
        label: c.name, value: c.completed, highlight: top.category && c.id === top.category.id,
        note: c.share.value !== null && c.completed ? '%' + fmtNum(c.share.value * 100) : '',
      })), { color: CHART_COLORS.islem, title: 'Kategoriye göre tamamlanan işlem sayısı' });
      document.getElementById('table-categories').innerHTML =
        `<thead><tr><th>#</th><th>Kategori</th><th>Yeni ilan</th><th title="Açılan ilanlardan en az bir teklif alanların oranı">İlgi oranı</th>
          <th>Tamamlanan işlem</th><th>Pay</th><th>Medyan süre</th><th>Medyan fiyat</th></tr></thead><tbody>` +
        o.categories.map((c, i) => `<tr${top.category && c.id === top.category.id ? ' class="row-top"' : ''}><td>${i + 1}</td><td>${esc(c.name)}</td>
          <td>${c.new_listings}</td><td>${fmtRate(c.interest_rate)}${lowBadge(c.interest_rate)}</td><td><b>${c.completed}</b></td>
          <td>${fmtRate(c.share)}</td><td>${c.median_days === null ? '—' : fmtNum(c.median_days) + ' gün'}</td>
          <td>${c.median_price === null ? '—' : fmtNum(c.median_price) + ' ₺'}</td></tr>`).join('') + '</tbody>';
    }

    // İlan türü
    const T = [
      { name: 'Açılan ilan', color: CHART_COLORS.ilan, values: o.types.map(t => t.new_listings) },
      { name: 'Tamamlanan işlem', color: CHART_COLORS.islem, values: o.types.map(t => t.completed) },
    ];
    document.getElementById('legend-types').innerHTML = legend(T);
    groupedColumns(document.getElementById('chart-types'), o.types.map(t => t.label), T, { title: 'İlan türüne göre açılan ilan ve tamamlanan işlem' });
    document.getElementById('table-types').innerHTML = dataTable(['Tür', 'Açılan ilan', 'Tamamlanan işlem'], o.types.map(t => [t.label, t.new_listings, t.completed]));

    // Teklif hunisi: her aşama bir öncekinin yüzde kaçı
    const f = o.funnel;
    const pctOf = (a, b) => b ? ' · %' + fmtNum(a / b * 100) : '';
    barChart(document.getElementById('chart-funnel'), [
      { label: 'Teklif verildi', value: f.offers, color: CHART_COLORS.teklif },
      { label: 'Kabul edildi', value: f.accepted, note: pctOf(f.accepted, f.offers).slice(3), color: CHART_COLORS.ilan },
      { label: 'Tamamlandı', value: f.completed, note: pctOf(f.completed, f.accepted).slice(3), color: CHART_COLORS.islem },
    ], { title: 'Teklif hunisi: verilen, kabul edilen ve tamamlanan teklifler' });
    document.getElementById('funnel-other').textContent = `Diğerleri: ${f.rejected} reddedildi · ${f.cancelled} iptal · ${f.pending} hâlâ bekliyor.`;

    // Veri kalitesi notları
    document.getElementById('quality').innerHTML = '<b>ℹ️ Bu sayılar hakkında</b><ul>' +
      o.quality.notes.map(n => `<li>${esc(n)}</li>`).join('') +
      '<li>"İşlem" = kabul edilip tamamlanan teklif. Fiyat ve süre için ortalama yerine medyan kullanıldı (tek bir pahalı ürün sonucu bozmasın).</li></ul>';

    // CSV bağlantıları aynı filtrelerle
    document.querySelectorAll('[data-dataset]').forEach(a => {
      a.href = `${API_BASE}/stats/export?` + new URLSearchParams({ ...Object.fromEntries(Object.entries(query).filter(([, v]) => v)), dataset: a.dataset.dataset });
    });
  }

  /** KPI kutusu */
  function tile(label, value, sub, main = false) {
    return `<div class="kpi${main ? ' kpi-main' : ''}"><span class="kpi-label">${esc(label)}</span><span class="kpi-value">${value}</span>${sub}</div>`;
  }

  // ================================================================ BENİM İSTATİSTİKLERİM
  async function loadMine() {
    let m;
    try { m = (await apiGet('/stats/me')).data; }
    catch (e) { document.getElementById('mine-kpis').innerHTML = `<p class="error-box">${esc(e.message)}</p>`; return; }
    const L = m.listings;
    document.getElementById('mine-kpis').innerHTML = [
      tile('İlanlarım', fmtNum(Object.values(L).reduce((a, b) => a + b, 0)),
        `<small class="muted">${L.aktif || 0} aktif · ${L.rezerve || 0} rezerve · ${L.tamamlandi || 0} tamamlandı</small>`),
      tile('Aldığım teklif', fmtNum(m.offers_received), ''),
      tile('Verdiğim teklif', fmtNum(m.offers_sent), ''),
      tile('Tamamladığım işlem', fmtNum(m.completed_trades), '<small class="muted">ilan sahibi veya alıcı olarak</small>', true),
      tile('Puanım', m.rating_avg === null ? '—' : '⭐ ' + fmtNum(m.rating_avg), `<small class="muted">${m.rating_count} değerlendirme</small>`),
    ].join('');
    // Hiç işlem yoksa boş grafik yerine açıklama göster
    if (!m.series.some(b => b.completed)) {
      document.getElementById('chart-mine').innerHTML = '<p class="muted">Son 12 haftada tamamlanmış işleminiz yok. Bir teklifiniz kabul edilip takas tamamlandığında burada görünecek.</p>';
      document.getElementById('table-mine').innerHTML = '';
      return;
    }
    lineChart(document.getElementById('chart-mine'), {
      labels: m.series.map(b => b.label), partial: m.series.map(b => b.partial),
      series: [{ name: 'Tamamlanan işlem', color: CHART_COLORS.islem, values: m.series.map(b => b.completed) }],
      title: 'Son 12 haftada tamamladığım işlemler',
    });
    document.getElementById('table-mine').innerHTML = dataTable(['Hafta', 'Tamamlanan işlem'],
      m.series.map(b => [`${trDay(b.start)} – ${trDay(b.end)}`, b.completed]));
  }

  // ================================================================ YÖNETİCİ: HAFTALIK ÖZET
  function initWeekly() {
    const box = document.getElementById('weekly');
    box.hidden = false;
    const msg = document.getElementById('weekly-msg');
    const list = async () => {
      try {
        const rows = (await apiGet('/admin/stats/reports')).data;
        document.getElementById('weekly-list').innerHTML = rows.length ? '<h3>Gönderilen özetler</h3><ul class="report-list">' +
          rows.map(r => `<li><a href="istatistikler.html?from=${r.period_start}&to=${r.period_end}">${trDay(r.period_start)} – ${trDay(r.period_end)}</a>
            · ${esc(r.summary.text)} <small class="muted">(${r.recipients} yönetici, ${r.summary.emails} e-posta)</small></li>`).join('') + '</ul>'
          : '<p class="muted">Henüz özet gönderilmedi.</p>';
      } catch (e) {}
    };
    document.getElementById('weekly-btn').addEventListener('click', async e => {
      e.target.disabled = true;
      try {
        const r = (await apiPost('/admin/stats/weekly-summary', {})).data;
        msg.innerHTML = r.sent
          ? `<span class="success-box">✔ ${trDay(r.period_start)} – ${trDay(r.period_end)} özeti ${r.recipients} yöneticiye gönderildi (${r.emails} e-posta).</span>`
          : `<span class="muted">ℹ️ ${esc(r.reason)} (${trDay(r.period_start)} – ${trDay(r.period_end)}).</span>`;
        refreshCounts?.();
        list();
      } catch (err) { msg.innerHTML = `<span class="error-box">${esc(err.message)}</span>`; }
      e.target.disabled = false;
    });
    list();
  }
})();
