/* «ست البيت»: محادثة وبحث بالكتابة والصوت والصورة والكاميرا */
(() => {
  const $ = id => document.getElementById(id);
  const box = $('sitt'), fab = $('sittFab'), log = $('sittLog'), q = $('sittQ'), mic = $('sittMic');
  if (!box || !fab) return;
  const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };
  const KEY = 'sitt-chat';
  let chat = [], busy = false, turn = 0;
  try { chat = JSON.parse(sessionStorage.getItem(KEY)) || []; } catch (e) {}
  const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify(chat.slice(-20))); } catch (e) {} };

  /* ---------- عرض الرسائل ---------- */
  const product = p => {
    const c = el('div', 'sitt-p'), a = el('a');
    a.href = p.url;
    const img = el('img'); img.src = p.img; img.alt = ''; img.loading = 'lazy';
    const price = el('span', '', p.price);
    if (p.old) price.append(el('s', '', p.old));
    a.append(img, el('b', '', p.name), price);
    c.append(a);
    if (p.out) c.append(el('span', 'sitt-out', 'نفدت الكمية'));
    else if (p.opts) { const go = el('a', 'sitt-go', 'اختر الخيارات'); go.href = p.url; c.append(go); }
    else {
      const b = el('button', '', 'أضف للسلة'); b.type = 'button';
      b.setAttribute('aria-label', 'أضف للسلة: ' + p.name);
      b.addEventListener('click', () => add(p, b));
      c.append(b);
    }
    return c;
  };
  const add = async (p, b) => {
    b.disabled = true; b.textContent = '…';
    try {
      const body = new URLSearchParams({ _csrf: box.dataset.csrf, act: 'add', product_id: p.id, qty: 1 });
      const r = await fetch(box.dataset.cart, { method: 'POST', body, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch', Accept: 'application/json' } });
      const j = await r.json();
      b.textContent = j.ok ? 'أُضيف ✓' : (j.msg.length <= 24 ? j.msg : 'تعذّرت الإضافة');
      if (j.ok) document.querySelectorAll('[data-cart-count]').forEach(x => { x.textContent = j.count; x.hidden = !j.count; });
    } catch (e) { b.textContent = 'تعذّرت الإضافة'; }
    setTimeout(() => { b.disabled = false; b.textContent = 'أضف للسلة'; }, 1800);
  };
  const show = (m, photo) => {
    const n = el('div', 'sitt-m ' + (m.r === 'me' ? 'me' : 'her'));
    if (photo) { const i = el('img'); i.src = photo; i.alt = 'الصورة التي أرسلتها'; n.append(i); }
    n.append(el('span', '', m.t));
    log.append(n);
    if (m.items && m.items.length) { const g = el('div', 'sitt-items'); m.items.forEach(p => g.append(product(p))); log.append(g); }
    return n;
  };
  const down = () => { log.scrollTop = log.scrollHeight; };
  const draw = () => { log.textContent = ''; show({ r: 'her', t: box.dataset.hi }); chat.forEach(m => show(m)); down(); };

  /* ---------- الإرسال ---------- */
  const send = async (text, blob) => {
    text = (text || '').trim();
    if (busy || (!text && !blob)) return;
    busy = true; const my = turn;
    const h = JSON.stringify(chat.slice(-6).map(m => ({ r: m.r, t: m.t })));
    const mine = { r: 'me', t: text || (blob ? 'أبغى مثل اللي في الصورة' : '') };
    show(mine, blob && URL.createObjectURL(blob));
    const wait = el('div', 'sitt-m her sitt-wait'); wait.setAttribute('aria-label', 'ست البيت تبحث لك'); wait.append(el('i'), el('i'), el('i'));
    log.append(wait); down();
    const body = new FormData();
    body.append('_csrf', box.dataset.csrf); body.append('q', text); body.append('h', h);
    if (blob) body.append('photo', blob, 'photo.jpg');
    let m;
    try {
      const r = await fetch(box.dataset.url, { method: 'POST', body, credentials: 'same-origin' });
      const j = await r.json();
      m = { r: 'her', t: j.reply, items: j.items };
    } catch (e) { m = { r: 'her', t: 'انقطع الاتصال. تأكد من الإنترنت وأعد المحاولة.' }; }
    wait.remove(); busy = false;
    if (my !== turn) return; // مُسحت المحادثة أثناء الانتظار
    chat.push(mine, m); save();
    const n = show(m);
    log.scrollTop = n.offsetTop - log.offsetTop - 60; // أول الرد ظاهر حتى لو كانت البطاقات كثيرة
  };
  $('sittForm').addEventListener('submit', e => { e.preventDefault(); if (busy) return; const t = q.value; q.value = ''; send(t); });
  $('sittChips').addEventListener('click', e => { const b = e.target.closest('button'); if (b) send(b.textContent); });
  $('sittClear').addEventListener('click', () => { turn++; chat = []; save(); draw(); q.focus(); });

  /* ---------- الفتح والإغلاق ---------- */
  const phone = matchMedia('(max-width:720px)');
  let pushed = false;
  const open = () => {
    draw(); box.hidden = false; fab.setAttribute('aria-expanded', 'true');
    document.documentElement.classList.add('sitt-open'); down();
    if (phone.matches) { history.pushState({ sitt: 1 }, ''); pushed = true; $('sittX').focus(); } else q.focus();
  };
  const close = back => {
    if (box.hidden) return;
    stopCam(); if (rec) rec.abort();
    box.hidden = true; fab.setAttribute('aria-expanded', 'false');
    document.documentElement.classList.remove('sitt-open'); fab.focus({ preventScroll: true });
    if (pushed) { pushed = false; if (!back) history.back(); }
  };
  fab.addEventListener('click', open);
  $('sittX').addEventListener('click', () => close());
  addEventListener('popstate', () => close(true)); // زر الرجوع في الجوال يغلق المحادثة ولا يخرج من الصفحة
  document.addEventListener('keydown', e => {
    if (box.hidden) return;
    if (e.key === 'Escape') { close(); return; }
    if (e.key !== 'Tab') return;
    const f = [...box.querySelectorAll('button,a[href],input:not([type=file]),[tabindex="0"]')].filter(x => x.offsetParent && !x.disabled);
    if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
    else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
  });

  /* ---------- الصوت: يحوّله المتصفح إلى نص ثم نبحث به ---------- */
  const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  let rec = null;
  if (SR) {
    const lbl = mic.querySelector('span');
    const apple = /iP(hone|ad|od)|Macintosh.*Version\/.*Safari/.test(navigator.userAgent);
    const say = t => { show({ r: 'her', t }); down(); };
    mic.hidden = false;
    const listen = lang => {
      let said = '', retry = false;
      const r = rec = new SR();
      r.lang = lang; r.interimResults = true; r.maxAlternatives = 1;
      r.onresult = e => { said = [...e.results].map(x => x[0].transcript).join(' '); q.value = said; };
      r.onerror = e => {
        if (e.error === 'language-not-supported' && lang !== 'ar-SA') retry = true;
        else if (e.error === 'not-allowed' || e.error === 'service-not-allowed') say('ما قدرت أسمعك. اسمح للمتجر باستخدام الميكروفون من إعدادات المتصفح.');
        else if (e.error === 'no-speech') say('ما سمعت شيء. اضغط «تكلم» وقل اسم المنتج.');
        else if (e.error !== 'aborted') { said = ''; say('الصوت ما اشتغل الآن. اكتب لي طلبك.'); }
      };
      r.onend = () => {
        if (rec !== r) return;
        rec = null;
        if (retry) { listen('ar-SA'); return; }
        mic.classList.remove('on'); lbl.textContent = 'تكلم';
        if (said.trim() && !box.hidden && !busy) { q.value = ''; send(said); }
      };
      mic.classList.add('on'); lbl.textContent = 'أسمعك…';
      try { r.start(); } catch (e) { rec = null; mic.classList.remove('on'); lbl.textContent = 'تكلم'; }
    };
    mic.addEventListener('click', () => { if (rec) rec.stop(); else if (!busy) listen(apple ? 'ar-SA' : 'ar-YE'); });
  }

  /* ---------- الصورة والكاميرا ---------- */
  let stream = null;
  const stopCam = () => { if (stream) { stream.getTracks().forEach(t => t.stop()); $('sittCam').focus(); } stream = null; if ($('sittCamBox')) $('sittCamBox').hidden = true; };
  if (!$('sittCam')) return;
  // نصغّر الصورة قبل الإرسال: أسرع على الإنترنت البطيء، ويُحذف منها الموقع وبيانات الجوال
  const shrink = (src, w, h) => new Promise(done => {
    const k = Math.min(1, 900 / Math.max(w, h)), c = el('canvas');
    c.width = Math.max(1, Math.round(w * k)); c.height = Math.max(1, Math.round(h * k));
    const g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.drawImage(src, 0, 0, c.width, c.height);
    c.toBlob(done, 'image/jpeg', 0.82);
  });
  const picked = e => {
    const f = e.target.files[0]; e.target.value = '';
    if (!f) return;
    const url = URL.createObjectURL(f), img = new Image();
    img.onload = async () => { const b = await shrink(img, img.naturalWidth, img.naturalHeight); URL.revokeObjectURL(url); const t = q.value; q.value = ''; send(t, b); };
    img.onerror = () => { URL.revokeObjectURL(url); show({ r: 'her', t: 'ما قدرت أفتح الصورة. جرّب صورة ثانية.' }); down(); };
    img.src = url;
  };
  $('sittFile').addEventListener('change', picked);
  $('sittShot').addEventListener('change', picked);
  $('sittPic').addEventListener('click', () => { if (!busy) $('sittFile').click(); });
  $('sittCam').addEventListener('click', async () => {
    if (busy) return;
    // الجوال يفتح تطبيق الكاميرا مباشرة، والكمبيوتر يعرض الكاميرا داخل النافذة
    if (matchMedia('(pointer:coarse)').matches || !navigator.mediaDevices) { $('sittShot').click(); return; }
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
      if (box.hidden) { stopCam(); return; }
      $('sittCamBox').hidden = false; $('sittVid').srcObject = stream; await $('sittVid').play(); $('sittSnap').focus();
    } catch (e) { stopCam(); show({ r: 'her', t: 'ما قدرت أفتح الكاميرا. اسمح بها من إعدادات المتصفح، أو اختر صورة من المعرض.' }); down(); }
  });
  $('sittSnap').addEventListener('click', async () => {
    const v = $('sittVid'); if (!v.videoWidth) return;
    const b = await shrink(v, v.videoWidth, v.videoHeight); stopCam();
    const t = q.value; q.value = ''; send(t, b);
  });
  $('sittCamX').addEventListener('click', stopCam);
})();
