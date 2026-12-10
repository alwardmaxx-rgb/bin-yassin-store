<?php require __DIR__ . '/_top.php'; ?>
<div class="cols">
  <div>
    <form class="card" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
      <h2>استيراد من Excel</h2>
      <p class="hint" style="margin-top:-6px">من Excel اختر «حفظ باسم» ثم صيغة <b>CSV UTF-8</b>، وارفع الملف هنا. يتعرف النظام على المنتج بالرمز (SKU) أو الباركود أو رقمه في المتجر، ثم يحدّثه.</p>
      <div class="f"><label for="file">ملف CSV</label><input id="file" type="file" name="file" accept=".csv,text/csv" required></div>
      <div class="f"><label>نوع الاستيراد</label>
        <label class="chk"><input type="radio" name="mode" value="stock" checked> تحديث المخزون فقط (الأنسب للمزامنة اليومية مع نظام المحل)</label>
        <label class="chk"><input type="radio" name="mode" value="full"> تحديث كل البيانات: الاسم والأسعار والتكلفة والمخزون والقسم</label>
      </div>
      <label class="chk"><input type="checkbox" name="create" value="1"> أضف المنتجات غير الموجودة كمنتجات جديدة</label>
      <button class="btn btn-o" style="margin-top:10px">استيراد</button>
    </form>
    <?php if ($result): ?>
    <div class="card"><h2>نتيجة الاستيراد</h2>
      <div class="kpis"><div class="kpi"><span>تم تحديثها</span><b><?= (int)$result['updated'] ?></b></div><div class="kpi o"><span>أضيفت</span><b><?= (int)$result['created'] ?></b></div><div class="kpi"><span>تم تخطيها</span><b><?= (int)$result['skipped'] ?></b></div></div>
      <?php if ($result['errors']): ?><ul style="padding-right:18px;color:var(--err)"><?php foreach ($result['errors'] as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <div>
    <div class="card"><h2>التصدير</h2>
      <p class="hint">ملف بكل المنتجات يُفتح في Excel، عدّله ثم أعد استيراده.</p>
      <a class="btn btn-g" href="<?= aurl('export_products') ?>" style="margin-top:6px">تصدير كل المنتجات</a>
      <a class="btn btn-g" href="<?= aurl('export_products', ['template' => 1]) ?>" style="margin-top:6px">تحميل نموذج فارغ</a>
    </div>
    <div class="card"><h2>الأعمدة المعروفة</h2>
      <table><tbody>
        <tr><td><b>رقم</b> أو id</td><td>رقم المنتج في المتجر، موجود في ملف التصدير</td></tr>
        <tr><td><b>الرمز</b> أو sku</td><td>للمطابقة مع نظام المحل (أو الباركود)</td></tr>
        <tr><td><b>الباركود</b> أو barcode</td><td>للمطابقة والكاشير</td></tr>
        <tr><td><b>المخزون</b> أو stock</td><td>الكمية الحالية</td></tr>
        <tr><td><b>السعر</b> و<b>سعر العرض</b></td><td>بالريال اليمني</td></tr>
        <tr><td><b>التكلفة</b></td><td>لحساب الأرباح</td></tr>
        <tr><td><b>الاسم</b> و<b>القسم</b> و<b>ظاهر</b></td><td>القسم الجديد يُنشأ تلقائياً</td></tr>
      </tbody></table>
    </div>
    <div class="card"><h2>الربط التلقائي مع نظام المحل</h2><p class="hint">إذا كان نظام المبيعات يدعم الربط البرمجي، فاستخدم واجهة API من صفحة «الربط والرسائل» لتتزامن الكميات تلقائياً بدون ملفات.</p></div>
  </div>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
