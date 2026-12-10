<?php
$id = (int)($p['id'] ?? 0);
$actions = $id ? '<a class="btn btn-g" href="' . url('product', ['id' => $id]) . '" target="_blank">عرض في المتجر ↗</a>' : '';
require __DIR__ . '/_top.php';
$v = fn($k, $d = '') => e($p[$k] ?? $d);
?>
<?php if ($errors): ?><div class="flash flash-err"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form-cols">
  <?= csrf_field() ?>
  <div>
    <div class="card"><h2>بيانات المنتج</h2>
      <div class="f"><label for="name">اسم المنتج</label><input id="name" type="text" name="name" value="<?= $v('name') ?>" required></div>
      <div class="f"><label for="description">الوصف</label><textarea id="description" name="description" rows="6" placeholder="المواصفات، المقاسات، الخامة، طريقة الاستخدام والعناية…"><?= $v('description') ?></textarea></div>
      <div class="g3">
        <div class="f"><label for="price">السعر (ر.ي)</label><input id="price" type="number" name="price" min="0" value="<?= $v('price') ?>" required></div>
        <div class="f"><label for="sale_price">سعر العرض (اختياري)</label><input id="sale_price" type="number" name="sale_price" min="0" value="<?= $v('sale_price') ?>"></div>
        <div class="f"><label for="sale_ends">ينتهي العرض في</label><input id="sale_ends" type="date" name="sale_ends" value="<?= e(substr((string)($p['sale_ends'] ?? ''), 0, 10)) ?>"><div class="hint">اتركه فارغاً لعرض دائم</div></div>
      </div>
      <div class="g4">
        <div class="f"><label for="sku">رمز المنتج (SKU)</label><input id="sku" type="text" name="sku" value="<?= $v('sku') ?>" dir="ltr" placeholder="مثل: POT-24"></div>
        <div class="f"><label for="barcode">الباركود</label><input id="barcode" type="text" name="barcode" value="<?= $v('barcode') ?>" dir="ltr" inputmode="numeric"></div>
        <div class="f"><label for="cost">تكلفة الشراء (ر.ي)</label><input id="cost" type="number" name="cost" min="0" value="<?= $v('cost', '0') ?>"><div class="hint">لحساب الأرباح، لا تظهر للعملاء</div></div>
        <div class="f"><label for="stock">الكمية في المخزون</label><input id="stock" type="number" name="stock" min="0" value="<?= $v('stock', '0') ?>"></div>
      </div>
      <div class="g2">
        <div class="f"><label for="slug">رابط المنتج (اختياري)</label><input id="slug" type="text" name="slug" value="<?= $v('slug') ?>" placeholder="يُنشأ تلقائياً من الاسم"></div>
      </div>
    </div>

    <div class="card"><h2>الصور</h2>
      <?php if ($images): ?><div class="imgs">
        <?php foreach ($images as $i => $im): ?><div class="im"><img src="<?= e(upload_url($im['path'])) ?>" alt=""><div>
          <label class="chk" style="font-size:12.5px;margin:0"><input type="radio" name="main_img" value="<?= (int)$im['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>> رئيسية</label>
          <label class="chk" style="font-size:12.5px;margin:0;color:var(--err)"><input type="checkbox" name="del_img[]" value="<?= (int)$im['id'] ?>"> حذف</label>
        </div></div><?php endforeach; ?>
      </div><?php endif; ?>
      <label for="images">إضافة صور</label><input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
      <div class="hint">يمكنك اختيار عدة صور معاً. يُفضّل صور مربعة بمقاس 1000×1000 بخلفية فاتحة.</div>
    </div>

    <div class="card"><h2>خيارات المنتج <button type="button" class="btn btn-g btn-s" id="addOpt">+ خيار</button></h2>
      <p class="hint" style="margin-top:-6px">مثل: المقاس (24 سم، 28 سم) أو اللون. «فرق السعر» يُضاف إلى سعر المنتج، و«المخزون» لكل قيمة اختياري.</p>
      <div id="opts">
        <?php foreach ($options as $oi => $o): ?>
        <div class="opt-group" data-i="<?= $oi ?>">
          <div style="display:flex;gap:8px;margin-bottom:8px"><input type="text" name="opt[<?= $oi ?>][name]" value="<?= e($o['name']) ?>" placeholder="اسم الخيار، مثل: المقاس"><button type="button" class="x" data-rm=".opt-group" aria-label="حذف الخيار">×</button></div>
          <div class="vals">
            <?php foreach ($o['values'] as $vi => $val): ?>
            <div class="opt-row"><input type="text" name="opt[<?= $oi ?>][values][<?= $vi ?>][value]" value="<?= e($val['value']) ?>" placeholder="القيمة"><input type="number" name="opt[<?= $oi ?>][values][<?= $vi ?>][diff]" value="<?= (int)$val['price_diff'] ?>" placeholder="فرق السعر"><input type="number" min="0" name="opt[<?= $oi ?>][values][<?= $vi ?>][stock]" value="<?= $val['stock'] === null ? '' : (int)$val['stock'] ?>" placeholder="المخزون"><button type="button" class="x" data-rm=".opt-row" aria-label="حذف">×</button></div>
            <?php endforeach; ?>
          </div>
          <button type="button" class="btn btn-g btn-s add-val">+ قيمة</button>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card" id="bundleCard" <?= (int)($p['is_bundle'] ?? 0) ? '' : 'hidden' ?>><h2>محتويات الباقة <button type="button" class="btn btn-g btn-s" id="addB">+ منتج</button></h2>
      <p class="hint" style="margin-top:-6px">عند بيع الباقة يُخصم مخزون كل منتج داخلها تلقائياً.</p>
      <div id="bitems">
        <?php foreach ($bundle as $bi => $b): ?>
        <div class="opt-row" style="grid-template-columns:minmax(0,2fr) 100px auto"><select name="bundle[<?= $bi ?>][product_id]"><?php foreach ($allProducts as $ap): ?><option value="<?= (int)$ap['id'] ?>" <?= (int)$ap['id'] === (int)$b['product_id'] ? 'selected' : '' ?>><?= e($ap['name']) ?></option><?php endforeach; ?></select><input type="number" min="1" name="bundle[<?= $bi ?>][qty]" value="<?= (int)$b['qty'] ?>"><button type="button" class="x" data-rm=".opt-row">×</button></div>
        <?php endforeach; ?>
      </div>
      <template id="bTpl"><div class="opt-row" style="grid-template-columns:minmax(0,2fr) 100px auto"><select name="bundle[__I__][product_id]"><?php foreach ($allProducts as $ap): ?><option value="<?= (int)$ap['id'] ?>"><?= e($ap['name']) ?></option><?php endforeach; ?></select><input type="number" min="1" name="bundle[__I__][qty]" value="1"><button type="button" class="x" data-rm=".opt-row">×</button></div></template>
    </div>
  </div>

  <aside>
    <div class="card"><h2>النشر</h2>
      <label class="chk"><input type="checkbox" name="active" value="1" <?= (int)($p['active'] ?? 1) ? 'checked' : '' ?>> ظاهر في المتجر</label>
      <label class="chk"><input type="checkbox" name="featured" value="1" <?= (int)($p['featured'] ?? 0) ? 'checked' : '' ?>> منتج مميز (في الرئيسية)</label>
      <label class="chk"><input type="checkbox" name="is_bundle" value="1" id="isBundle" <?= (int)($p['is_bundle'] ?? 0) ? 'checked' : '' ?>> هذا المنتج باقة</label>
      <div class="f" style="margin-top:12px"><label for="category_id">القسم</label><select id="category_id" name="category_id"><option value="">بدون قسم</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($p['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <button class="btn btn-o" style="width:100%">حفظ المنتج</button>
    </div>
    <?php if ($id): ?>
    <div class="card"><h2>حذف المنتج</h2><p class="hint">إذا كان المنتج في طلبات سابقة سيُخفى بدل حذفه.</p>
      <button class="btn btn-d" style="width:100%" form="delForm" data-confirm="حذف هذا المنتج نهائياً؟">حذف المنتج</button></div>
    <?php endif; ?>
  </aside>
</form>
<?php if ($id): ?><form id="delForm" method="post" action="<?= aurl('product_delete', ['id' => $id]) ?>"><?= csrf_field() ?></form><?php endif; ?>
<?php require __DIR__ . '/_bot.php'; ?>
