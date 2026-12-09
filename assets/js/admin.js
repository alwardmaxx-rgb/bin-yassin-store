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
