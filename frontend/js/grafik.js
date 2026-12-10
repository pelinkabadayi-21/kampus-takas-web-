// Hafta 12 – Kendi yazdığımız küçük SVG grafik kütüphanesi (dış kütüphane yok, XAMPP'te internetsiz de çalışır).
// Her grafik:
//  - <svg role="img" aria-label="..."> ile ekran okuyucuya ne gösterdiğini söyler,
//  - her çubuk/noktada <title> vardır: üzerine gelince tam değer görünür,
//  - altında "Tablo olarak göster" ile aynı verinin tablosu bulunur (renk görmeyen de okuyabilsin),
//  - bulunduğu kutunun genişliğine göre çizilir, pencere boyutu değişince yeniden çizilir.

const CHART_COLORS = { ilan: '#5b3fa0', teklif: '#e08a1e', islem: '#1f8a70', gri: '#b9b5c6', grid: '#e6e3ee', yazi: '#6b6878' };

/** SVG etiketi üretir: svgEl('rect', {x: 1}) → '<rect x="1"></rect>' */
function svgEl(tag, attrs = {}, inner = '') {
  const a = Object.entries(attrs).map(([k, v]) => `${k}="${esc(String(v))}"`).join(' ');
  return `<${tag} ${a}>${inner}</${tag}>`;
}

/** Eksen için "güzel" üst sınır ve aralık: 0, 5, 10, 15 gibi (en büyük değerin biraz üstü) */
function niceScale(max, ticks = 4) {
  if (max <= 0) return { max: ticks, step: 1 };
  const raw = max / ticks;
  const mag = Math.pow(10, Math.floor(Math.log10(raw)));
  const step = [1, 2, 2.5, 5, 10].map(m => m * mag).find(s => s >= raw);
  return { max: Math.ceil(max / step) * step, step };
}

/** Türkçe sayı biçimi: 1.250 ve 12,5 */
const fmtNum = v => v === null || v === undefined ? '—' : Number(v).toLocaleString('tr-TR', { maximumFractionDigits: 1 });

/** Grafiğin altına aynı verinin tablosunu ekler */
function dataTable(headers, rows) {
  return `<details class="chart-table"><summary>Tablo olarak göster</summary><div class="table-wrap"><table class="data-table">
    <thead><tr>${headers.map(h => `<th>${esc(h)}</th>`).join('')}</tr></thead>
    <tbody>${rows.map(r => `<tr>${r.map(c => `<td>${esc(c)}</td>`).join('')}</tr>`).join('')}</tbody></table></div></details>`;
}

/** Kutunun genişliğine göre çizer; pencere boyutu değişince yeniden çizer */
function responsive(box, draw) {
  const render = () => { box.innerHTML = draw(Math.max(280, Math.min(box.clientWidth || 640, 900))); };
  render();
  clearTimeout(box._rt);
  window.removeEventListener('resize', box._onResize || (() => {}));
  box._onResize = () => { clearTimeout(box._rt); box._rt = setTimeout(render, 150); };
  window.addEventListener('resize', box._onResize);
}

/**
 * ÇİZGİ GRAFİK – zaman serisi (ör. haftalık yeni ilan / teklif / tamamlanan işlem).
 * opts.labels: x ekseni etiketleri, opts.series: [{name, color, values}], opts.partial: [bool] (kısmi dönem)
 */
function lineChart(box, opts) {
  const { labels, series, partial = [], title } = opts;
  responsive(box, W => {
    const H = 260, L = 36, R = 12, T = 14, B = 34;
    const max = Math.max(0, ...series.flatMap(s => s.values));
    const { max: yMax, step } = niceScale(max);
    const n = labels.length;
    const x = i => L + (n === 1 ? (W - L - R) / 2 : i * (W - L - R) / (n - 1));
    const y = v => T + (H - T - B) * (1 - v / yMax);
    let g = '';
    // Yatay kılavuz çizgileri ve y ekseni değerleri
    for (let v = 0; v <= yMax + 1e-9; v += step) {
      g += svgEl('line', { x1: L, x2: W - R, y1: y(v), y2: y(v), stroke: CHART_COLORS.grid });
      g += svgEl('text', { x: L - 6, y: y(v) + 4, 'text-anchor': 'end', 'font-size': 11, fill: CHART_COLORS.yazi }, fmtNum(v));
    }
    // x ekseni etiketleri: sığmayacak kadar çoksa aralıklı yaz
    const every = Math.ceil(n / Math.max(2, Math.floor((W - L - R) / 46)));
    labels.forEach((lab, i) => {
      // Son etiket, bir önceki yazılan etikete çok yakınsa yazılmaz (üst üste binmesin)
      const lastOk = i === n - 1 && (n - 1) % every >= Math.ceil(every / 2);
      if (i % every === 0 || lastOk) g += svgEl('text', { x: x(i), y: H - B + 18, 'text-anchor': 'middle', 'font-size': 11, fill: CHART_COLORS.yazi }, lab);
    });
    // Kısmi dönemler (ilk/son yarım hafta) gri zeminle işaretlenir
    partial.forEach((p, i) => {
      if (!p) return;
      const half = n > 1 ? (W - L - R) / (n - 1) / 2 : 20;
      g += svgEl('rect', { x: Math.max(L, x(i) - half), y: T, width: Math.min(half * 2, W - R - Math.max(L, x(i) - half)), height: H - T - B, fill: '#f1eff6' },
        svgEl('title', {}, 'Kısmi dönem: 7 günden kısa'));
    });
    // Her seri: çizgi + noktalar (noktanın üstüne gelince değer görünür)
    series.forEach(s => {
      const pts = s.values.map((v, i) => `${x(i).toFixed(1)},${y(v).toFixed(1)}`).join(' ');
      g += svgEl('polyline', { points: pts, fill: 'none', stroke: s.color, 'stroke-width': 2.5, 'stroke-linejoin': 'round' });
      s.values.forEach((v, i) => {
        g += svgEl('circle', { cx: x(i), cy: y(v), r: n > 40 ? 2 : 3.5, fill: partial[i] ? '#fff' : s.color, stroke: s.color, 'stroke-width': 2 },
          svgEl('title', {}, `${labels[i]} · ${s.name}: ${fmtNum(v)}${partial[i] ? ' (kısmi dönem)' : ''}`));
      });
    });
    return `<svg viewBox="0 0 ${W} ${H}" width="100%" role="img" aria-label="${esc(title)}">${g}</svg>`;
  });
}

/**
 * YATAY ÇUBUK GRAFİK – sıralı karşılaştırma (ör. kategoriye göre tamamlanan işlem).
 * rows: [{label, value, note, highlight}]  · opts.color, opts.unit
 */
function barChart(box, rows, opts = {}) {
  const color = opts.color || CHART_COLORS.ilan;
  responsive(box, W => {
    const rowH = 30, labelW = Math.min(150, W * 0.36), valueW = 70, H = rows.length * rowH + 6;
    const max = Math.max(1, ...rows.map(r => r.value));
    const bw = v => (W - labelW - valueW) * v / max;
    let g = '';
    rows.forEach((r, i) => {
      const y0 = i * rowH + 4;
      g += svgEl('text', { x: labelW - 8, y: y0 + 17, 'text-anchor': 'end', 'font-size': 12, fill: '#22202b', 'font-weight': r.highlight ? 700 : 400 },
        (r.highlight ? '🏆 ' : '') + r.label);
      // Arka plan izi (0 değeri de görünür kalsın)
      g += svgEl('rect', { x: labelW, y: y0 + 4, width: W - labelW - valueW, height: rowH - 12, rx: 4, fill: '#f3f1f8' });
      g += svgEl('rect', { x: labelW, y: y0 + 4, width: Math.max(r.value > 0 ? 3 : 0, bw(r.value)), height: rowH - 12, rx: 4,
        fill: r.color || (r.highlight ? color : color + 'b3') }, svgEl('title', {}, `${r.label}: ${fmtNum(r.value)}${opts.unit || ''}${r.note ? ' · ' + r.note : ''}`));
      g += svgEl('text', { x: labelW + bw(r.value) + 6, y: y0 + 17, 'font-size': 12, fill: '#22202b', 'font-weight': 600 },
        fmtNum(r.value) + (opts.unit || '') + (r.note ? ` · ${r.note}` : ''));
    });
    return `<svg viewBox="0 0 ${W} ${H}" width="100%" role="img" aria-label="${esc(opts.title || '')}">${g}</svg>`;
  });
}

/**
 * GRUPLU SÜTUN GRAFİK – az sayıda grubu iki ölçüyle karşılaştırır (ör. ilan türü: açılan ilan / tamamlanan işlem).
 * groups: ['Satış', ...] · series: [{name, color, values}]
 */
function groupedColumns(box, groups, series, opts = {}) {
  responsive(box, W => {
    const H = 220, L = 32, R = 8, T = 18, B = 30;
    const { max: yMax, step } = niceScale(Math.max(0, ...series.flatMap(s => s.values)));
    const gw = (W - L - R) / groups.length, bw = Math.min(46, gw * 0.7 / series.length);
    const y = v => T + (H - T - B) * (1 - v / yMax);
    let g = '';
    for (let v = 0; v <= yMax + 1e-9; v += step) {
      g += svgEl('line', { x1: L, x2: W - R, y1: y(v), y2: y(v), stroke: CHART_COLORS.grid });
      g += svgEl('text', { x: L - 6, y: y(v) + 4, 'text-anchor': 'end', 'font-size': 11, fill: CHART_COLORS.yazi }, fmtNum(v));
    }
    groups.forEach((name, gi) => {
      const cx = L + gw * gi + gw / 2, x0 = cx - bw * series.length / 2;
      series.forEach((s, si) => {
        const v = s.values[gi], x = x0 + si * bw;
        g += svgEl('rect', { x: x + 2, y: y(v), width: bw - 4, height: Math.max(0, H - B - y(v)), rx: 3, fill: s.color },
          svgEl('title', {}, `${name} · ${s.name}: ${fmtNum(v)}`));
        g += svgEl('text', { x: x + bw / 2, y: y(v) - 4, 'text-anchor': 'middle', 'font-size': 11, fill: '#22202b' }, fmtNum(v));
      });
      g += svgEl('text', { x: cx, y: H - B + 18, 'text-anchor': 'middle', 'font-size': 12, fill: '#22202b' }, name);
    });
    return `<svg viewBox="0 0 ${W} ${H}" width="100%" role="img" aria-label="${esc(opts.title || '')}">${g}</svg>`;
  });
}

/** Grafik açıklaması (lejant): renk kutusu + ad. Renge ek olarak adlar da yazılı. */
function legend(series) {
  return `<div class="legend">${series.map(s => `<span><i style="background:${s.color}"></i>${esc(s.name)}</span>`).join('')}</div>`;
}
