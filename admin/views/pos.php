<?php require __DIR__ . '/_top.php'; ?>
<div class="pos" id="pos" data-search="<?= e(aurl('pos_search')) ?>" data-checkout="<?= e(aurl('pos_checkout')) ?>" data-csrf="<?= e(csrf_token()) ?>">
  <section class="card pos-left">
    <div class="pos-scan">
      <label for="scan" class="sr">ابحث أو امسح الباركود</label>
      <input id="scan" type="search" placeholder="امسح الباركود أو اكتب اسم المنتج أو رمزه، ثم Enter" autocomplete="off" autofocus>
    </div>
    <div class="pos-grid" id="results"></div>
  </section>
  <section class="card pos-right">
    <h2>الفاتورة الحالية <button type="button" class="btn btn-g btn-s" id="clearCart">مسح</button></h2>
    <div id="lines" class="pos-lines"><div class="empty">امسح منتجاً لإضافته</div></div>
    <div class="pos-sum">
      <div><span>المجموع</span><b id="sub">0</b></div>
      <div><span>خصم (ر.ي)</span><input type="number" id="disc" min="0" value="0" class="stock-in" style="width:110px!important"></div>
      <div class="t"><span>الإجمالي</span><b id="tot">0</b></div>
      <div><span>المبلغ المستلم</span><input type="number" id="paid" min="0" class="stock-in" style="width:110px!important"></div>
      <div><span>الباقي للعميل</span><b id="change">0</b></div>
    </div>
    <div class="g2">
      <div class="f"><label for="pay">الدفع</label><select id="pay"><option value="cash">نقداً</option><option value="transfer">تحويل / محفظة</option></select></div>
      <div class="f"><label for="branch">الفرع</label><select id="branch"><option value="">—</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="g2">
      <div class="f"><label for="cname">اسم العميل (اختياري)</label><input id="cname" type="text"></div>
      <div class="f"><label for="cphone">جوال العميل (اختياري)</label><input id="cphone" type="text" dir="ltr"></div>
    </div>
    <button class="btn btn-o" id="checkout" style="width:100%;min-height:54px;font-size:17px" disabled>إتمام البيع</button>
    <div id="done" class="flash flash-ok" hidden></div>
  </section>
</div>
<dialog id="optDlg" class="dlg"><form method="dialog"><h3 id="optTitle"></h3><div id="optBody"></div><div style="display:flex;gap:8px;margin-top:12px"><button class="btn btn-o" value="ok">إضافة</button><button class="btn btn-g" value="cancel">إلغاء</button></div></form></dialog>
<?php require __DIR__ . '/_bot.php'; ?>
