// Hafta 15: Hakkında sayfası – sürümü ve sistemin canlı durumunu /api/health cevabından doldurur.
document.addEventListener('DOMContentLoaded', async () => {
  const set = (id, text, ok) => {
    const el = document.getElementById(id);
    el.textContent = text;
    if (ok !== undefined) el.className = 'status ' + (ok ? 'ok' : 'fail');
  };
  try {
    const h = await siteHealth();
    const v = h.version || 'geliştirme';
    set('about-version', `v${v}` + (h.commit ? ` · commit ${h.commit}` : ''));
    // Sürüm etiketliyse "Sürüm notları" doğrudan o sürümün sayfasını açar
    if (/^\d+\.\d+\.\d+/.test(v)) document.getElementById('about-release').href += `/tag/v${v}`;
    set('about-api', 'çalışıyor', true);
    set('about-db', h.database.ok ? 'bağlı' : 'bağlı değil', h.database.ok);
    const i = h.integrations || {};
    set('about-int', [
      'Fotoğraf: ' + (i.image_storage === 'cloudinary' ? 'Cloudinary' : 'sunucu diski'),
      'E-posta: ' + (i.email && i.email !== 'kapalı' ? 'açık' : 'kapalı'),
      'Öneri: ' + (i.ai === 'gemini' ? 'yapay zekâ (Gemini)' : 'kural tabanlı'),
    ].join(' · '));
  } catch (e) {
    set('about-version', 'bilinmiyor');
    set('about-api', 'ulaşılamadı', false);
    set('about-db', 'kontrol edilemedi', false);
    set('about-int', '—');
  }
});
