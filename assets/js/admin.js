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

// نقطة البيع
(() => {
  const root = document.getElementById('pos');
  if (!root) return;
  const $ = s => document.querySelector(s);
  const fmt = n => Math.round(n).toLocaleString('en-US') + ' ر.ي';
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  let cart = [];
  const scan = $('#scan'), res = $('#results');
  const render = () => {
    const box = $('#lines');
    if (!cart.length) box.innerHTML = '<div class="empty">امسح منتجاً لإضافته</div>';
    else box.innerHTML = cart.map((l, i) => `<div class="pl"><div><b>${esc(l.name)}</b>${l.opt ? `<small>${esc(l.opt)}</small>` : ''}<small>${fmt(l.price)}</small></div><input type="number" min="1" value="${l.qty}" data-i="${i}" aria-label="الكمية"><b>${fmt(l.price * l.qty)}</b><button type="button" class="x" data-rm="${i}" aria-label="حذف">×</button></div>`).join('');
    const sub = cart.reduce((s, l) => s + l.price * l.qty, 0);
    const disc = Math.min(sub, Math.max(0, +$('#disc').value || 0));
    const tot = sub - disc, paid = +$('#paid').value || 0;
    $('#sub').textContent = fmt(sub); $('#tot').textContent = fmt(tot);
    $('#change').textContent = paid > tot ? fmt(paid - tot) : '—';
    $('#checkout').disabled = !cart.length;
  };
  const add = (p, vals = [], opt = '', diff = 0) => {
    const key = p.id + ':' + vals.join('-');
    const ex = cart.find(l => l.key === key);
    if (ex) ex.qty++; else cart.push({ key, pid: p.id, vals, name: p.name, opt, price: p.price + diff, qty: 1 });
    render();
  };
  const choose = p => {
    if (!p.options.length) return add(p);
    const dlg = $('#optDlg');
    $('#optTitle').textContent = p.name;
    $('#optBody').innerHTML = p.options.map(o => `<div class="f"><label>${esc(o.name)}</label><select data-o="${o.id}">${o.values.map(v => `<option value="${v.id}" data-diff="${v.diff}" data-label="${esc(v.value)}" ${v.stock === 0 ? 'disabled' : ''}>${esc(v.value)}${v.diff ? ' (' + (v.diff > 0 ? '+' : '') + v.diff + ')' : ''}</option>`).join('')}</select></div>`).join('');
    dlg.returnValue = '';
    dlg.showModal();
    dlg.onclose = () => {
      if (dlg.returnValue !== 'ok') return scan.focus();
      const sels = [...dlg.querySelectorAll('select')];
      const vals = sels.map(s => +s.value), diff = sels.reduce((a, s) => a + +s.selectedOptions[0].dataset.diff, 0);
      add(p, vals, sels.map(s => s.previousElementSibling.textContent + ': ' + s.selectedOptions[0].dataset.label).join('، '), diff);
      scan.focus();
    };
  };
  let items = [];
  const search = async (q, enter) => {
    const r = await fetch(root.dataset.search + '&q=' + encodeURIComponent(q), { credentials: 'same-origin' });
    const d = await r.json();
    items = d.items;
    res.innerHTML = items.map((p, i) => `<button type="button" class="pos-item ${p.stock < 1 ? 'out' : ''}" data-i="${i}"><img src="${esc(p.image)}" alt=""><div><b>${esc(p.name)}</b>${fmt(p.price)}<small> | ${p.stock} متوفر</small></div></button>`).join('') || '<div class="empty">لا نتائج</div>';
    if (enter && d.exact && items[0]) { choose(items[0]); scan.value = ''; }
  };
  let t;
  scan.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => search(scan.value, false), 250); });
  scan.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); search(scan.value, true); } });
  res.addEventListener('click', e => { const b = e.target.closest('.pos-item'); if (b) { choose(items[+b.dataset.i]); } });
  $('#lines').addEventListener('change', e => { if (e.target.dataset.i) { cart[+e.target.dataset.i].qty = Math.max(1, +e.target.value || 1); render(); } });
  $('#lines').addEventListener('click', e => { const b = e.target.closest('[data-rm]'); if (b) { cart.splice(+b.dataset.rm, 1); render(); } });
  ['#disc', '#paid'].forEach(s => $(s).addEventListener('input', render));
  $('#clearCart').addEventListener('click', () => { cart = []; render(); scan.focus(); });
  $('#checkout').addEventListener('click', async () => {
    const btn = $('#checkout'); btn.disabled = true; btn.textContent = 'جارٍ الحفظ…';
    const body = new URLSearchParams({ _csrf: root.dataset.csrf, payload: JSON.stringify({
      items: cart.map(l => ({ pid: l.pid, vals: l.vals, qty: l.qty })), discount: +$('#disc').value || 0, payment: $('#pay').value,
      branch_id: $('#branch').value, name: $('#cname').value, phone: $('#cphone').value }) });
    try {
      const r = await fetch(root.dataset.checkout, { method: 'POST', body, credentials: 'same-origin' });
      const d = await r.json();
      const done = $('#done'); done.hidden = false;
      if (d.ok) {
        done.className = 'flash flash-ok';
        done.innerHTML = `تم البيع: ${esc(d.number)} بقيمة ${fmt(d.total)}. <a href="${esc(d.invoice)}" target="_blank" style="text-decoration:underline">طباعة الفاتورة</a>`;
        cart = []; $('#disc').value = 0; $('#paid').value = ''; $('#cname').value = ''; $('#cphone').value = '';
        search(scan.value, false);
      } else { done.className = 'flash flash-err'; done.textContent = d.error || 'تعذر الحفظ'; }
    } catch (e) { $('#done').hidden = false; $('#done').className = 'flash flash-err'; $('#done').textContent = 'تعذر الاتصال'; }
    btn.textContent = 'إتمام البيع'; render(); scan.focus();
  });
  search('', false); render();
})();

// نسخ رابط أو نص
document.addEventListener('click', async e => {
  const b = e.target.closest('[data-copy]');
  if (!b) return;
  const t = document.getElementById(b.dataset.copy), old = b.textContent;
  try { await navigator.clipboard.writeText(t.value); } catch (x) { t.closest('details')?.setAttribute('open', ''); t.select(); document.execCommand('copy'); }
  b.textContent = 'تم النسخ ✓';
  setTimeout(() => { b.textContent = old; }, 1500);
});

// إظهار الإعدادات حسب الطريقة المختارة (مزود الرسائل، وتطبيقات التوصيل)
(() => {
  const m = document.getElementById('sms_mode') || document.getElementById('dlv_mode');
  if (!m) return;
  const upd = () => document.querySelectorAll('fieldset[data-mode]').forEach(f => f.hidden = !f.dataset.mode.split(' ').includes(m.value));
  m.addEventListener('change', upd); upd();
})();
