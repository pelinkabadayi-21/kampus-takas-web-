// Korumalı sayfa: giriş yapmayan kullanıcı giriş sayfasına yönlendirilir.
document.addEventListener('DOMContentLoaded', async () => {
  let u;
  // Giriş yoksa giriş sayfasına yönlendirilir
  try { u = await requireLogin(); } catch (e) { return; }

  // Profil bilgilerini göster
  document.getElementById('profile').innerHTML = `
    <h2>${esc(u.full_name)} <span id="verify-badge">${u.is_verified == 1 ? '<span class="badge badge-bagis">✅ Doğrulanmış öğrenci</span>'
      : '<a class="badge badge-takas" href="#dogrulama">Doğrulanmamış · doğrula</a>'}</span></h2>
    <table class="facts">
      <tr><th>E-posta</th><td>${esc(u.email)}</td></tr>
      <tr><th>Bölüm</th><td>${esc(u.department || '—')}</td></tr>
      <tr><th>Rol</th><td>${u.role === 'yonetici' ? '🛡️ Yönetici' : '🎓 Öğrenci'}</td></tr>
      <tr><th>E-posta bildirimi</th><td>
        <label><input type="checkbox" id="email-pref" ${u.email_notifications == 0 ? '' : 'checked'}>
          Yeni teklif, teklif kabulü ve takas iptalini e-postayla da gönder</label>
        <small class="muted" id="email-pref-msg" role="status"></small></td></tr>
    </table>
    <button class="btn btn-outline" id="logout-btn">Çıkış yap</button>`;
  document.getElementById('logout-btn').addEventListener('click', logout);

  // Hafta 11: Öğrenci doğrulama kartı. Doğrulanınca rozet ve ilan sınırı bilgisi güncellenir.
  initVerification(document.getElementById('dogrulama'), u, () => {
    u.is_verified = 1;
    document.getElementById('verify-badge').innerHTML = '<span class="badge badge-bagis">✅ Doğrulanmış öğrenci</span>';
    document.getElementById('limit-info').textContent = '';
  });
  // Başka sayfadan "Şimdi doğrula" ile gelindiyse karta kaydır
  if (location.hash === '#dogrulama') document.getElementById('dogrulama').scrollIntoView({ behavior: 'smooth' });

  // Hafta 9 – E2: E-posta bildirimini aç/kapat. Tercih sunucuda saklanır; kapalıysa e-posta hiç gönderilmez.
  const pref = document.getElementById('email-pref');
  const prefMsg = document.getElementById('email-pref-msg');
  pref.addEventListener('change', async () => {
    pref.disabled = true;
    try {
      await apiPut('/me/preferences', { email_notifications: pref.checked });
      prefMsg.textContent = ' Kaydedildi ✔';
    } catch (e) {
      // Kaydedilemediyse kutuyu eski haline getir
      pref.checked = !pref.checked;
      prefMsg.textContent = ' ' + e.message;
    }
    pref.disabled = false;
    setTimeout(() => prefMsg.textContent = '', 2500);
  });

  // Aldığım değerlendirmeler
  try {
    // Aldığım değerlendirmeleri getir ve listele
    const { data } = await apiGet(`/users/${u.id}/reviews`);
    document.getElementById('reviews').innerHTML =
      `<p>${starsText(data.summary.average, data.summary.total)}</p>` +
      (data.items.map(r => `
        <div class="review-item"><span class="stars">${'★'.repeat(r.rating)}${'☆'.repeat(5 - r.rating)}</span>
          <b>${esc(r.reviewer_name)}</b> <small class="muted">${timeAgo(r.created_at)}</small>
          ${r.comment ? `<div>${esc(r.comment)}</div>` : ''}</div>`).join('') || '<p class="muted">Tamamlanan takaslardan sonra karşı taraf sizi değerlendirebilir.</p>');
  } catch (e) { document.getElementById('reviews').innerHTML = ''; }

  const grid = document.getElementById('my-listings');
  const info = document.getElementById('limit-info');
  try {
    // Kendi ilanlarımı ve ilan sınırlarını aynı anda getir
    const [r, o] = await Promise.all([apiGet('/me/listings'), apiGet('/listings/options')]);
    // Kaç aktif ilanım var, sınırım kaç (doğrulanmışsa daha fazla)
    const active = r.items.filter(i => i.status === 'aktif').length;
    // Hafta 11 – V6: Doğrulanmamış hesap yeni ilan veremez; sınır sadece doğrulanmış öğrenciye gösterilir
    info.innerHTML = u.role === 'yonetici' ? ''
      : u.is_verified == 1 ? `${active} / ${o.data.limits.verified} aktif ilan`
      : '· yeni ilan için <a href="#dogrulama">öğrenci doğrulaması</a> gerekli';
    // İlanları durumlarıyla birlikte kart olarak göster
    grid.innerHTML = r.items.map(i => listingCard(i, { showStatus: true })).join('')
      || '<p class="muted">Henüz ilanınız yok. <a href="ilan-ver.html">İlk ilanınızı verin →</a></p>';
  } catch (e) {
    grid.innerHTML = `<p class="error-box">${esc(e.message)}</p>`;
  }
});
