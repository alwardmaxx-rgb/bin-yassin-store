(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const fmt = (yer, cur, rate) => cur === 'SAR'
    ? (yer / rate).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س'
    : Math.round(yer).toLocaleString('en-US') + ' ر.ي';

  const reduce = matchMedia('(prefers-reduced-motion: reduce)');

  // معرض الصور: تلاشٍ قصير مع تغبيش خفيف بدل القفز المفاجئ
  const main = $('#mainImg');
  $$('.thumbs button').forEach(b => b.addEventListener('click', () => {
    $$('.thumbs button').forEach(x => x.classList.toggle('on', x === b));
    if (!main || main.getAttribute('src') === b.dataset.src) return;
    main.classList.add('swap');
    setTimeout(() => {
      const show = () => main.classList.remove('swap');
      main.addEventListener('load', show, { once: true });
      main.addEventListener('error', show, { once: true });
      main.src = b.dataset.src;
      if (main.complete) show();
    }, reduce.matches ? 0 : 120);
  }));

  // تبديل الوضع الفاتح والداكن
  const root = document.documentElement;
  const darkMq = matchMedia('(prefers-color-scheme: dark)');
  const isDark = () => (root.dataset.theme || (darkMq.matches ? 'dark' : 'light')) === 'dark';
  const syncTheme = () => {
    const d = isDark();
    const m = $('meta[name=theme-color]');
    if (m) m.content = d ? '#050c22' : '#001745';
    const tb = $('#themeT');
    if (tb) tb.setAttribute('aria-pressed', String(d));
    window.dispatchEvent(new CustomEvent('by:theme', { detail: { dark: d } }));
  };
  $('#themeT')?.addEventListener('click', () => {
    const next = isDark() ? 'light' : 'dark';
    root.setAttribute('data-theme-switching', '');
    root.dataset.theme = next;
    try { localStorage.setItem('by-theme', next); } catch (e) {}
    void document.body.offsetHeight;
    requestAnimationFrame(() => root.removeAttribute('data-theme-switching'));
    syncTheme();
  });
  darkMq.addEventListener?.('change', () => { if (!root.dataset.theme) syncTheme(); });
  syncTheme();

  // الإضافة للسلة بدون إعادة تحميل: التأكيد يظهر على الزر نفسه
  const live = document.createElement('div');
  live.className = 'sr'; live.setAttribute('role', 'status'); live.setAttribute('aria-live', 'polite');
  document.body.appendChild(live);
  const badge = $('.cartbtn .badge');
  const bump = n => {
    if (!badge) return;
    badge.textContent = n;
    badge.classList.remove('bump'); void badge.offsetWidth; badge.classList.add('bump');
  };
  $$('form[action*="p=cart"]').forEach(f => {
    if (!f.querySelector('input[name=act][value=add]')) return;
    const btn = f.querySelector('button:not([name=buy])');
    if (!btn) return;
    btn.classList.add('swap');
    btn.innerHTML = '<span class="lbl-a">' + btn.innerHTML + '</span><span class="lbl-b" aria-hidden="true"></span>';
    const lb = btn.querySelector('.lbl-b');
    let timer;
    f.addEventListener('submit', async e => {
      if (e.submitter && e.submitter.name === 'buy') return;
      if (f.dataset.fallback) return;
      e.preventDefault();
      clearTimeout(timer);
      btn.dataset.state = 'busy'; lb.textContent = '…';
      try {
        const r = await fetch(f.action, { method: 'POST', body: new FormData(f), credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' } });
        const j = await r.json();
        if (j.ok) {
          btn.dataset.state = 'done'; lb.textContent = 'أُضيف ✓';
          bump(j.count);
          live.textContent = j.msg + '. عدد القطع في السلة: ' + j.count;
        } else {
          btn.dataset.state = 'err'; lb.textContent = j.msg.length <= 22 ? j.msg : 'تعذّرت الإضافة';
          live.textContent = j.msg;
        }
        timer = setTimeout(() => { delete btn.dataset.state; }, j.ok ? 1400 : 2200);
      } catch (err) {
        delete btn.dataset.state;
        f.dataset.fallback = '1';
        f.requestSubmit ? f.requestSubmit(btn) : f.submit();
      }
    });
  });

  // أزرار الكمية
  $$('.qty').forEach(q => {
    const inp = $('input', q);
    $$('button[data-step]', q).forEach(b => b.addEventListener('click', () => {
      const min = +inp.min || 0, max = +inp.max || 999;
      inp.value = Math.min(max, Math.max(min, (+inp.value || 0) + +b.dataset.step));
      inp.dispatchEvent(new Event('change', { bubbles: true }));
    }));
  });

  // تحديث السلة تلقائياً عند تغيير الكمية
  let t;
  $$('input[data-autosubmit]').forEach(i => i.addEventListener('change', () => {
    clearTimeout(t);
    t = setTimeout(() => i.form.submit(), 600);
  }));

  // سعر المنتج حسب الخيارات
  const pr = $('.pdp .price[data-base]');
  if (pr) {
    const upd = () => {
      let v = +pr.dataset.base;
      $$('#addForm input[type=radio]:checked').forEach(r => v += +r.dataset.diff || 0);
      $('#price').textContent = fmt(v, pr.dataset.cur, +pr.dataset.rate);
    };
    $$('#addForm input[type=radio]').forEach(r => r.addEventListener('change', upd));
  }

  // صفحة الدفع: رسوم التوصيل والإجمالي، وإظهار خانة الإيصال
  const tot = $('#totals');
  if (tot) {
    const zs = $('#zone_id');
    const up = $('#usePoints');
    const pickupOn = () => $('input[name=delivery_type]:checked')?.value === 'pickup';
    const upd = () => {
      const o = zs.selectedOptions[0];
      const net = +tot.dataset.net, free = +tot.dataset.free, cur = tot.dataset.cur, rate = +tot.dataset.rate;
      const pts = up && up.checked ? Math.min(net, +up.dataset.disc) : 0;
      if (pickupOn()) { $('#zoneName').textContent = '(استلام من الفرع)'; $('#feeVal').textContent = 'مجاني'; $('#totalVal').textContent = fmt(net - pts, cur, rate); return; }
      if (!o || !o.value) { $('#feeVal').textContent = 'اختر المنطقة'; $('#zoneName').textContent = ''; $('#totalVal').textContent = fmt(net - pts, cur, rate); return; }
      let fee = +o.dataset.fee;
      if (free > 0 && net >= free) fee = 0;
      $('#zoneName').textContent = '(' + o.dataset.name + ')';
      $('#feeVal').textContent = fee ? fmt(fee, cur, rate) : 'مجاني';
      $('#totalVal').textContent = fmt(net - pts + fee, cur, rate);
    };
    zs.addEventListener('change', upd);
    if (up) up.addEventListener('change', upd);
    $$('input[name=delivery_type]').forEach(r => r.addEventListener('change', () => {
      const p = pickupOn();
      ['#branchBox'].forEach(s => { const el = $(s); if (el) el.hidden = !p; });
      $('#zoneBox').hidden = p; zs.required = !p; $('#address').required = !p;
      upd();
    }));
    if ($('input[name=delivery_type]:checked')) { zs.required = !pickupOn(); }
    upd();
    // حفظ السلة لتذكير العميل إن لم يكمل الطلب
    const ph = $('#phone');
    const cap = () => {
      if (!/^\+?\d{7,15}$/.test(ph.value.replace(/[^\d+]/g, ''))) return;
      const body = new URLSearchParams({ name: $('#name').value, phone: ph.value, _csrf: $('#checkout input[name=_csrf]').value });
      fetch(tot.closest('form').dataset.capture, { method: 'POST', body, credentials: 'same-origin', keepalive: true }).catch(() => {});
    };
    ph.addEventListener('change', cap);
    const box = $('#transferBox'), rc = $('#receipt');
    const pay = () => {
      const on = $('input[name=payment]:checked')?.value === 'transfer';
      box.hidden = !on;
      rc.required = on;
    };
    $$('input[name=payment]').forEach(r => r.addEventListener('change', pay));
    pay();
    // منع الإرسال المزدوج
    $('#checkout').addEventListener('submit', e => {
      const b = $('button.btn-o', e.target);
      if (b.dataset.busy) { e.preventDefault(); return; }
      b.dataset.busy = 1; b.textContent = 'جارٍ إرسال الطلب…';
    });
  }
})();

// رمز التحقق في صفحة الطلب
(() => {
  const box = document.getElementById('otpBox');
  if (!box) return;
  const btn = document.getElementById('otpSend'), msg = document.getElementById('otpMsg');
  btn.addEventListener('click', async () => {
    const phone = document.getElementById('phone').value.trim();
    if (!phone) { msg.textContent = 'اكتب رقم الجوال أولاً.'; return; }
    btn.disabled = true;
    try {
      const body = new URLSearchParams({ phone, _csrf: document.querySelector('#checkout input[name=_csrf]').value });
      const r = await fetch(box.dataset.url, { method: 'POST', body, credentials: 'same-origin' });
      const d = await r.json();
      msg.textContent = d.msg;
      if (d.ok) { document.getElementById('otp_code').focus(); let s = 60; const t = setInterval(() => { btn.textContent = 'إعادة الإرسال بعد ' + s--; if (s < 0) { clearInterval(t); btn.textContent = 'أعد إرسال الرمز'; btn.disabled = false; } }, 1000); }
      else btn.disabled = false;
    } catch (e) { msg.textContent = 'تعذر الإرسال، حاول مرة أخرى.'; btn.disabled = false; }
  });
})();

// قياس الإعلانات (Google Analytics و Meta Pixel إن كانا مفعّلين)
(() => {
  const fb = { view_item: 'ViewContent', add_to_cart: 'AddToCart', begin_checkout: 'InitiateCheckout', purchase: 'Purchase' };
  const track = (ev, p = {}) => {
    try { if (window.gtag) gtag('event', ev, { currency: 'YER', value: p.value || 0, transaction_id: p.id, items: p.name ? [{ item_id: String(p.id), item_name: p.name }] : undefined }); } catch (e) {}
    try { if (window.fbq && fb[ev]) fbq('track', fb[ev], { currency: 'YER', value: p.value || 0, content_ids: p.id ? [String(p.id)] : undefined }); } catch (e) {}
  };
  if (window.BY_TRACK) track(window.BY_TRACK[0], window.BY_TRACK[1] || {});
  const f = document.getElementById('addForm');
  if (f) f.addEventListener('submit', () => track('add_to_cart', (window.BY_TRACK || [])[1] || {}));
})();

// تطبيق على الجوال (PWA)
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
  window.addEventListener('load', () => navigator.serviceWorker && navigator.serviceWorker.register((document.querySelector('link[rel=manifest]')?.getAttribute('href') || '/manifest.webmanifest').replace('manifest.webmanifest', 'sw.js')).catch(() => {}));
}
