// Oturum yardımcıları ve giriş durumuna göre değişen menü.
// NOT: Oturum anahtarı JavaScript'te tutulmaz; tarayıcı HttpOnly çerezi kendisi gönderir.
// Buradaki rol kontrolleri sadece GÖRÜNÜM içindir; asıl kontrol sunucuda yapılır.

const ROOT = location.pathname.includes('/pages/') ? '../' : '';
const PAGES = ROOT ? '' : 'pages/';
let _me; // undefined = henüz sorulmadı, null = giriş yok

// Giriş yapmış kullanıcıyı sunucudan sorar; sonucu hatırlar, tekrar sormaz.
async function currentUser() {
  // Daha önce sorulduysa tekrar sunucuya gitme
  if (_me !== undefined) return _me;
  // Sunucuya "ben kimim" diye sor; hata gelirse giriş yok demektir
  try { _me = (await apiGet('/auth/me')).user; }
  catch (e) { _me = null; }
  return _me;
}

/** Giriş yoksa giriş sayfasına yönlendirir, varsa kullanıcıyı döndürür. */
async function requireLogin() {
  const u = await currentUser();
  // Giriş yoksa giriş sayfasına yönlendir, sonra bu sayfaya geri dönülsün
  if (!u) {
    location.href = `${ROOT}pages/giris.html?next=${encodeURIComponent(location.pathname + location.search)}`;
    throw new Error('redirect');
  }
  return u;
}

// Çıkış yapar ve ana sayfaya döner.
async function logout() {
  // Sunucuda oturumu kapat, ana sayfaya dön
  try { await apiPost('/auth/logout'); } catch (e) {}
  _me = null;
  location.href = ROOT + 'index.html';
}

// Üst menüyü çizer: giriş yapılmışsa İlan Ver/Mesajlar/Teklifler, yöneticiyse Yönetim bağlantısını gösterir.
async function renderNav() {
  // Menü yoksa (bazı sayfalarda) hiçbir şey yapma
  const nav = document.getElementById('main-nav');
  if (!nav) return;
  const u = await currentUser();
  // Herkesin gördüğü bağlantılar
  const links = [
    [`${ROOT}index.html`, 'Ana Sayfa'],
    [`${PAGES}ilanlar.html`, 'İlanlar'],
  ];
  if (u) {
    // Giriş yapan kullanıcıya özel bağlantılar (sayaçlı olanlar dahil)
    links.push([`${PAGES}ilan-ver.html`, '＋ İlan Ver']);
    links.push([`${PAGES}mesajlar.html`, '💬 Mesajlar', 'messages']);
    links.push([`${PAGES}teklifler.html`, '🔄 Teklifler', 'pending_offers']);
    links.push([`${PAGES}istatistikler.html`, '📊', null, 'İstatistikler']);   // Hafta 12
    links.push([`${PAGES}bildirimler.html`, '🔔', 'notifications', 'Bildirimler']);
    links.push([`${PAGES}hesabim.html`, '👤 ' + u.full_name.split(' ')[0]]);
    // Yönetim bağlantısı sadece yöneticiye görünür
    if (u.role === 'yonetici') links.push([`${PAGES}yonetim.html`, '🛡️ Yönetim']);
  // Giriş yoksa Giriş ve Kayıt Ol göster
  } else {
    links.push([`${PAGES}giris.html`, 'Giriş'], [`${PAGES}kayit.html`, 'Kayıt Ol']);
  }
  // Bağlantıları HTML olarak menüye yaz
  // Hafta 14: bulunulan sayfa aria-current ile işaretlenir (ekran okuyucu "geçerli sayfa" der, görsel olarak da altı çizili)
  // İlan detayı menüde ayrı yer almadığı için "İlanlar" işaretlenir
  const here = ({ 'ilan.html': 'ilanlar.html' })[location.pathname.split('/').pop()] || location.pathname.split('/').pop() || 'index.html';
  nav.setAttribute('aria-label', 'Ana menü');
  nav.innerHTML = links.map(([href, text, counter, title]) =>
      `<a href="${href}"${href.split('/').pop() === here ? ' aria-current="page"' : ''}${title ? ` title="${title}" aria-label="${title}"` : ''}>${esc(text)}${counter ? `<span class="nav-count" data-count="${counter}" hidden></span>` : ''}</a>`).join('')
    // Hafta 14: Çıkış bir işlem olduğu için bağlantı (<a href="#">) değil buton; klavyeyle Enter/Boşluk ile çalışır
    + (u ? '<button type="button" class="nav-btn" id="logout-link">Çıkış</button>' : '');
  document.getElementById('logout-link')?.addEventListener('click', logout);
  // Sayaçları hemen ve sonra her 30 saniyede bir güncelle
  if (u) { refreshCounts(); setInterval(refreshCounts, 30000); }
}

/** Menüdeki okunmamış mesaj / bekleyen teklif / bildirim sayaçları (30 sn'de bir) */
async function refreshCounts() {
  // Sekme arka plandaysa boşuna istek atma
  if (document.hidden) return;
  try {
    const { data } = await apiGet('/notifications/counts');
    // Her sayacın değerini yaz; 0 ise gizle
    document.querySelectorAll('.nav-count').forEach(el => {
      const n = data[el.dataset.count] || 0;
      el.textContent = n > 99 ? '99+' : n;
      el.hidden = n === 0;
    });
  } catch (e) { /* oturum düşmüş olabilir; sessiz geç */ }
}

/** Form alanlarının altına sunucudan gelen hata mesajlarını yazar. */
function showFieldErrors(form, errors = {}) {
  // Önce eski hataları temizle
  form.querySelectorAll('.field-error').forEach(el => el.textContent = '');
  form.querySelectorAll('.invalid').forEach(el => { el.classList.remove('invalid'); el.removeAttribute('aria-invalid'); });
  // Her hata mesajını ilgili alanın altına yaz, alanı kırmızı yap
  for (const [name, msg] of Object.entries(errors)) {
    const input = form.elements[name];
    if (!input) continue;
    input.classList.add('invalid');
    input.setAttribute('aria-invalid', 'true');        // Hafta 14: ekran okuyucu alanın hatalı olduğunu söyler
    const box = input.closest('.field')?.querySelector('.field-error');
    if (box) {
      box.textContent = msg;
      if (!box.id) box.id = 'err-' + name;
      input.setAttribute('aria-describedby', box.id);   // ve hata metnini okur
    }
  }
  // İlk hatalı alana odaklan: kullanıcı uzun formda hatayı aramak zorunda kalmasın
  form.querySelector('.invalid')?.focus();
}

// Girişten sonra dönülecek adresi alır; sadece site içi adreslere izin verir (açık yönlendirme saldırısına karşı).
function safeNext(fallback) {
  const n = new URLSearchParams(location.search).get('next');
  // Sadece site içi adrese yönlendir (açık yönlendirme saldırısını önler)
  // Sadece kendi sitemize yönlendir (başka siteye yönlendirme saldırısını önler)
  return n && n.startsWith('/') && !n.startsWith('//') ? n : fallback;
}

/**
 * Hafta 14 – Erişilebilirlik: her sayfada ortak düzenlemeler (12 sayfaya ayrı ayrı yazmak yerine tek yerde).
 *  - "İçeriğe atla" bağlantısı: klavye kullanıcısı Tab'a ilk bastığında menüyü atlayıp içeriğe geçebilir.
 *  - Mesaj kutuları (id'si "msg"/"error" ile bitenler) role="status": içerik değişince ekran okuyucu okur.
 */
function a11yInit() {
  const main = document.querySelector('main');
  if (main && !document.querySelector('.skip-link')) {
    if (!main.id) main.id = 'icerik';
    main.tabIndex = -1;
    const a = document.createElement('a');
    a.href = '#' + main.id; a.className = 'skip-link'; a.textContent = 'İçeriğe atla';
    document.body.prepend(a);
  }
  document.querySelectorAll('div[id$="msg"],p[id$="msg"],small[id$="msg"],[id$="-error"]').forEach(el => {
    if (!el.closest('[aria-live],[role=status],[role=alert]')) el.setAttribute('role', 'status');
  });
}

/**
 * Hafta 15: /api/health cevabı (sürüm, commit, servis durumu). Aynı sekmede 5 dakika hatırlanır;
 * her sayfa açılışında sunucuya tekrar sorulmaz. Tarayıcı depolaması kapalıysa her seferinde sorulur.
 */
async function siteHealth() {
  const KEY = 'kt_health', TTL = 5 * 60 * 1000;
  try {
    const c = JSON.parse(sessionStorage.getItem(KEY) || 'null');
    if (c && Date.now() - c.t < TTL) return c.h;
  } catch (e) {}
  const h = await apiGet('/health');
  try { sessionStorage.setItem(KEY, JSON.stringify({ t: Date.now(), h })); } catch (e) {}
  return h;
}

/**
 * Hafta 15: Her sayfada ortak alt bilgi: proje, sürüm (v1.0.0), Hakkında ve GitHub bağlantıları.
 * Sayfada <footer> varsa doldurulur, yoksa eklenir. Sürüm gelmezse sadece proje bilgisi kalır.
 */
async function siteFooter() {
  let f = document.querySelector('body > footer');
  if (!f) { f = document.createElement('footer'); document.body.appendChild(f); }
  f.classList.add('site-footer', 'no-print');
  const repo = 'https://github.com/pelinkabadayi-21/kampus-takas-web-';
  f.innerHTML = `<span>Bingöl Üniversitesi · Bilgisayar Programcılığı · Bilgisayar Uygulamaları I — P20</span>
    <span><a href="${PAGES}hakkinda.html">Hakkında</a> · <a href="${repo}" rel="noopener">GitHub</a><span id="site-version"></span></span>`;
  try {
    const h = await siteHealth();
    if (h.version) document.getElementById('site-version').textContent = ` · v${h.version}`;
  } catch (e) {}
}

// Sayfa yüklenince menüyü ve alt bilgiyi çiz
document.addEventListener('DOMContentLoaded', () => { a11yInit(); renderNav(); siteFooter(); });

// Kullanıcı hatalı alanı düzeltmeye başlayınca o alanın hata mesajını temizle
// Kullanıcı hatalı alana yazmaya başlayınca kırmızılığı kaldır
document.addEventListener('input', e => {
  const el = e.target;
  if (!el.classList?.contains('invalid')) return;
  el.classList.remove('invalid');
  const box = el.closest('.field')?.querySelector('.field-error');
  if (box) box.textContent = '';
});
