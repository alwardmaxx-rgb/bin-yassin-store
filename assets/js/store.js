(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const fmt = (yer, cur, rate) => cur === 'SAR'
    ? (yer / rate).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س'
    : Math.round(yer).toLocaleString('en-US') + ' ر.ي';

  // معرض الصور
  $$('.thumbs button').forEach(b => b.addEventListener('click', () => {
    $('#mainImg').src = b.dataset.src;
    $$('.thumbs button').forEach(x => x.classList.toggle('on', x === b));
  }));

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
    const upd = () => {
      const o = zs.selectedOptions[0];
      const net = +tot.dataset.net, free = +tot.dataset.free, cur = tot.dataset.cur, rate = +tot.dataset.rate;
      if (!o || !o.value) { $('#feeVal').textContent = 'اختر المنطقة'; $('#zoneName').textContent = ''; $('#totalVal').textContent = fmt(net, cur, rate); return; }
      let fee = +o.dataset.fee;
      if (free > 0 && net >= free) fee = 0;
      $('#zoneName').textContent = '(' + o.dataset.name + ')';
      $('#feeVal').textContent = fee ? fmt(fee, cur, rate) : 'مجاني';
      $('#totalVal').textContent = fmt(net + fee, cur, rate);
    };
    zs.addEventListener('change', upd);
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
