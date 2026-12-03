// Hafta 11 – Öğrenci doğrulama kartı (Hesabım sayfası).
// Akış: okul e-postasını yaz → "Kod gönder" → e-postadaki 6 haneli kodu yaz → "Doğrula".
// Bütün kurallar (okul alan adı, 15 dk süre, 5 deneme, 60 sn bekleme...) sunucuda kontrol edilir;
// buradaki kontroller sadece kullanıcıya kolaylık içindir.

/** Tarihi "03.12.2027" biçiminde yazar */
const trDate = s => s ? new Date(String(s).replace(' ', 'T')).toLocaleDateString('tr-TR') : '';

/**
 * Doğrulama kartını çizer.
 * @param {HTMLElement} box   Kartın içine çizileceği eleman
 * @param {object} me         Giriş yapan kullanıcı
 * @param {Function} onVerified Doğrulama tamamlanınca çağrılır (ör. sayfayı yenilemek için)
 */
async function initVerification(box, me, onVerified) {
  let timer;                // "tekrar gönder" geri sayımı
  let devCode = null;       // sadece geliştirme modunda (e-posta servisi yokken) sunucunun gösterdiği kod

  async function load(message) {
    clearInterval(timer);
    let s;
    try { s = (await apiGet('/verification')).data; }
    catch (e) { box.innerHTML = `<p class="error-box">${esc(e.message)}</p>`; return; }
    draw(s, message);
  }

  function draw(s, message = '') {
    const domains = s.domains.map(d => '@' + d).join(', ');
    let html = '<h2>🎓 Öğrenci doğrulaması</h2>' + message;

    // Yönetici: doğrulama gerekmez
    if (me.role === 'yonetici' && !s.is_verified) {
      box.innerHTML = html + '<p class="muted">Yönetici hesapları için doğrulama gerekmez.</p>';
      return;
    }

    if (s.is_verified) {
      // Doğrulanmış: yöntem, okul e-postası ve geçerlilik sonu (V8)
      html += `<p class="success-box">✅ Doğrulanmış öğrenci
          ${s.school_email ? ` · okul e-postası <b>${esc(s.school_email)}</b>` : ''}
          ${s.method === 'yonetici' ? ' · yönetici tarafından doğrulandı' : ''}</p>`;
      if (s.verified_until) {
        html += `<p class="muted">Geçerlilik: <b>${trDate(s.verified_until)}</b> tarihine kadar (${s.days_left} gün).
          Doğrulama her yıl yenilenir; böylece mezun olan hesaplar süresiz öğrenci kalmaz.</p>`;
      }
      // Bitmesine 30 gün kala yenileme formu açılır
      if (!s.renew_soon) { box.innerHTML = html; return; }
      html += `<p class="error-box">⏳ Doğrulamanızın bitmesine ${s.days_left} gün kaldı. Okul e-postanızla yenileyin.</p>`;
    } else {
      if (s.expired) html += '<p class="error-box">⏳ Öğrenci doğrulamanızın süresi doldu veya kaldırıldı. Lütfen yeniden doğrulayın.</p>';
      html += `<p>Kampüs Takas'ta <b>ilan vermek, teklif vermek ve mesaj başlatmak</b> sadece doğrulanmış öğrencilere açık.
        Siteyi gezebilir, ilanlara bakabilirsiniz.</p>
        <p class="muted">Okul e-postanıza (${esc(domains)}) 6 haneli bir kod göndereceğiz. Kodu buraya yazınca hesabınız doğrulanır.
        Bir okul e-postası yalnızca bir hesabı doğrulayabilir.</p>`;
    }

    // 1. adım: okul e-postası
    html += `<form id="verify-request" class="verify-form" novalidate>
        <div class="field">
          <label for="school_email">Okul e-postanız</label>
          <div class="inline-field">
            <input type="email" id="school_email" name="school_email" placeholder="ad.soyad${esc(s.domains[0] ? '@' + s.domains[0] : '')}"
                   value="${esc(s.suggested_email || '')}" autocomplete="email" required>
            <button class="btn" type="submit" id="send-btn">Kod gönder</button>
          </div>
          <small class="field-error"></small>
        </div>
      </form>`;

    // 2. adım: kod (bekleyen kod varsa)
    if (s.pending) {
      html += `<form id="verify-confirm" class="verify-form" novalidate>
          <p>📧 <b>${esc(s.pending.school_email)}</b> adresine kod gönderildi.
            <span class="muted">${trTime(s.pending.expires_at)}'e kadar geçerli · kalan deneme: ${s.pending.attempts_left}</span></p>
          ${devCode ? `<p class="dev-box">🧪 Geliştirme modu (e-posta servisi kapalı): kod <b>${esc(devCode)}</b></p>` : ''}
          <div class="field">
            <label for="code">Doğrulama kodu</label>
            <div class="inline-field">
              <input id="code" name="code" class="code-input" inputmode="numeric" autocomplete="one-time-code"
                     maxlength="6" pattern="\\d{6}" placeholder="______" required>
              <button class="btn" type="submit">Doğrula</button>
            </div>
            <small class="field-error"></small>
          </div>
        </form>`;
    }
    box.innerHTML = html;

    // Kod gönder
    const req = document.getElementById('verify-request');
    const sendBtn = document.getElementById('send-btn');
    req.addEventListener('submit', async e => {
      e.preventDefault();
      showFieldErrors(req, {});
      sendBtn.disabled = true;
      try {
        const r = await apiPost('/verification/request', { school_email: req.elements.school_email.value.trim() });
        devCode = r.data.dev_code || null;
        await load(`<p class="success-box">✔ ${esc(r.message)}. Gelen kutunuzu (ve gereksiz klasörünü) kontrol edin.</p>`);
        document.getElementById('code')?.focus();
      } catch (err) {
        showFieldErrors(req, err.errors);
        if (!Object.keys(err.errors || {}).length) req.querySelector('.field-error').textContent = err.message;
        sendBtn.disabled = false;
      }
    });
    // V4: 60 saniye dolmadan buton kilitli, geri sayım gösterilir
    countdown(sendBtn, s.resend_in, s.pending ? 'Tekrar gönder' : 'Kod gönder');

    // Kodu doğrula
    const conf = document.getElementById('verify-confirm');
    conf?.elements.code.addEventListener('input', ev => { ev.target.value = ev.target.value.replace(/\D/g, '').slice(0, 6); });
    conf?.addEventListener('submit', async e => {
      e.preventDefault();
      const code = conf.elements.code.value;
      if (!/^\d{6}$/.test(code)) { showFieldErrors(conf, { code: 'Kod 6 rakamdan oluşur' }); return; }
      const btn = conf.querySelector('button'); btn.disabled = true;
      try {
        const r = await apiPost('/verification/confirm', { code });
        devCode = null;
        onVerified?.(r.data);
        await load(`<p class="success-box">🎉 ${esc(r.message)}! Artık ilan ve teklif verebilirsiniz.</p>`);
      } catch (err) {
        // Kod iptal edildiyse (5 yanlış veya süre doldu) kartı yeniden çiz; değilse hatayı alanın altına yaz
        if (err.status === 410 || err.status === 429) { await load(`<p class="error-box">${esc(err.message)}</p>`); return; }
        showFieldErrors(conf, err.errors);
        if (!Object.keys(err.errors || {}).length) conf.querySelector('.field-error').textContent = err.message;
        btn.disabled = false;
        conf.elements.code.select();
      }
    });
  }

  /** Butonu verilen saniye kadar kilitler ve kalan süreyi üzerinde gösterir */
  function countdown(btn, seconds, label) {
    btn.textContent = label;
    if (!seconds) return;
    let left = seconds;
    btn.disabled = true;
    const tick = () => {
      if (left <= 0) { clearInterval(timer); btn.disabled = false; btn.textContent = label; return; }
      btn.textContent = `${label} (${left--} sn)`;
    };
    tick();
    timer = setInterval(tick, 1000);
  }

  await load();
}

/** "14:35" biçiminde saat */
const trTime = s => new Date(String(s).replace(' ', 'T')).toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' });

/**
 * Doğrulama gerektiren sayfalar/butonlar için kısa uyarı kutusu (V6).
 * @param {string} action  "İlan vermek", "Teklif vermek" gibi
 */
function verificationNotice(action) {
  return `<div class="verify-notice"><span class="verify-text">🎓 <b>${esc(action)} için öğrenci doğrulaması gerekli.</b>
    Okul e-postanıza gelecek kodla bir dakikada doğrulayabilirsiniz.</span>
    <a class="btn btn-sm" href="${PAGES_PREFIX()}hesabim.html#dogrulama">Şimdi doğrula →</a></div>`;
}
