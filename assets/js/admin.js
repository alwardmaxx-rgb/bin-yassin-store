(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  // تأكيد قبل الحذف
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-confirm]');
    if (b && !confirm(b.dataset.confirm)) e.preventDefault();
    const rm = e.target.closest('[data-rm]');
    if (rm) rm.closest(rm.dataset.rm).remove();
  });
  // محرر الخيارات
  const opts = $('#opts');
  if (opts) {
    let gi = Date.now();
    const valRow = (g, vi) => `<div class="opt-row"><input type="text" name="opt[${g}][values][${vi}][value]" placeholder="القيمة"><input type="number" name="opt[${g}][values][${vi}][diff]" placeholder="فرق السعر" value="0"><input type="number" min="0" name="opt[${g}][values][${vi}][stock]" placeholder="المخزون"><button type="button" class="x" data-rm=".opt-row" aria-label="حذف">×</button></div>`;
    $('#addOpt').addEventListener('click', () => {
      const g = gi++;
      opts.insertAdjacentHTML('beforeend', `<div class="opt-group" data-i="${g}"><div style="display:flex;gap:8px;margin-bottom:8px"><input type="text" name="opt[${g}][name]" placeholder="اسم الخيار، مثل: المقاس"><button type="button" class="x" data-rm=".opt-group" aria-label="حذف الخيار">×</button></div><div class="vals">${valRow(g, 0)}${valRow(g, 1)}</div><button type="button" class="btn btn-g btn-s add-val">+ قيمة</button></div>`);
      $('.opt-group:last-child input', opts).focus();
    });
    opts.addEventListener('click', e => {
      const b = e.target.closest('.add-val');
      if (!b) return;
      const grp = b.closest('.opt-group');
      $('.vals', grp).insertAdjacentHTML('beforeend', valRow(grp.dataset.i, Date.now()));
    });
  }
  // الباقات
  const isB = $('#isBundle');
  if (isB) {
    isB.addEventListener('change', () => $('#bundleCard').hidden = !isB.checked);
    $('#addB').addEventListener('click', () => $('#bitems').insertAdjacentHTML('beforeend', $('#bTpl').innerHTML.replaceAll('__I__', Date.now())));
  }
})();

// تنبيه الطلبات الجديدة: صوت + إشعار + عداد في عنوان الصفحة
(() => {
  const POLL = document.body.dataset.poll;
  if (!POLL) return;
  const store = { get: k => { try { return localStorage.getItem(k); } catch (e) { return null; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} } };
  const btn = document.getElementById('bellBtn');
  const baseTitle = document.title;
  let last = +(store.get('by_last_order') || 0);
  let ctx = null;
  const soundOn = () => store.get('by_sound') === '1';
  const paint = () => { if (btn) { btn.textContent = soundOn() ? '🔔 التنبيه مفعّل' : '🔕 فعّل تنبيه الطلبات'; btn.classList.toggle('btn-o', soundOn()); btn.classList.toggle('btn-g', !soundOn()); } };
  const beep = () => {
    if (!soundOn()) return;
    try {
      ctx = ctx || new (window.AudioContext || window.webkitAudioContext)();
      [0, 0.18, 0.36].forEach((t, i) => {
        const o = ctx.createOscillator(), g = ctx.createGain();
        o.type = 'sine'; o.frequency.value = [880, 1175, 1568][i];
        g.gain.setValueAtTime(0.0001, ctx.currentTime + t);
        g.gain.exponentialRampToValueAtTime(0.35, ctx.currentTime + t + 0.02);
        g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + t + 0.16);
        o.connect(g).connect(ctx.destination); o.start(ctx.currentTime + t); o.stop(ctx.currentTime + t + 0.18);
      });
    } catch (e) {}
  };
  const toast = (msg, url) => {
    const t = document.createElement('a');
    t.className = 'toast'; t.href = url; t.textContent = '🛒 ' + msg;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 15000);
  };
  if (btn) {
    paint();
    btn.addEventListener('click', () => {
      store.set('by_sound', soundOn() ? '0' : '1');
      paint();
      if (soundOn()) {
        beep();
        if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission().catch(() => {});
      }
    });
  }
  const check = async () => {
    try {
      const r = await fetch(POLL, { credentials: 'same-origin', cache: 'no-store' });
      if (!r.ok) return;
      const d = await r.json();
      document.title = (d.new ? '(' + d.new + ') ' : '') + baseTitle;
      document.querySelectorAll('[data-new-count]').forEach(el => { el.textContent = d.new; el.hidden = !d.new; });
      if (last && d.last > last) {
        beep();
        toast(d.label, d.url);
        if ('Notification' in window && Notification.permission === 'granted' && soundOn()) {
          try { const n = new Notification('طلب جديد', { body: d.label }); n.onclick = () => { window.focus(); location.href = d.url; }; } catch (e) {}
        }
      }
      if (d.last > last) { last = d.last; store.set('by_last_order', String(last)); }
    } catch (e) {}
  };
  check();
  setInterval(check, 30000);
})();
