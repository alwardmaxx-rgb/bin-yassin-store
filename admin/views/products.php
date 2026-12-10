<?php $actions = '<a class="btn btn-o" href="' . aurl('product') . '">+ منتج جديد</a>'; require __DIR__ . '/_top.php'; $f = (string)input('f'); ?>
<div class="tabs">
  <a href="<?= aurl('products') ?>" class="<?= $f === '' ? 'on' : '' ?>">الكل</a>
  <a href="<?= aurl('products', ['f' => 'low']) ?>" class="<?= $f === 'low' ? 'on' : '' ?>">مخزون منخفض</a>
  <a href="<?= aurl('products', ['f' => 'bundle']) ?>" class="<?= $f === 'bundle' ? 'on' : '' ?>">الباقات</a>
  <a href="<?= aurl('products', ['f' => 'hidden']) ?>" class="<?= $f === 'hidden' ? 'on' : '' ?>">مخفية</a>
</div>
<form class="filters"><input type="hidden" name="p" value="products"><?php if ($f): ?><input type="hidden" name="f" value="<?= e($f) ?>"><?php endif; ?>
  <div><label for="q">بحث</label><input id="q" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="الاسم أو الرمز أو الباركود"></div>
  <div><label for="c">القسم</label><select id="c" name="c"><option value="">كل الأقسام</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= int_in('c') === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-g">تصفية</button>
</form>
<div class="card" style="padding:0">
<form method="post" action="<?= aurl('stock') ?>"><?= csrf_field() ?>
<div class="tbl"><table><thead><tr><th></th><th>المنتج</th><th>القسم</th><th>السعر</th><th>المخزون</th><th>الحالة</th><th></th></tr></thead><tbody>
<?php foreach ($items as $p): ?>
<tr>
  <td><img class="thumb" src="<?= e(upload_url($p['image'])) ?>" alt=""></td>
  <td><a href="<?= aurl('product', ['id' => $p['id']]) ?>" style="font-weight:800"><?= e($p['name']) ?></a><?= (int)$p['is_bundle'] ? ' <span class="pill">باقة</span>' : '' ?><?= (int)$p['featured'] ? ' <span class="pill new">مميز</span>' : '' ?><?php if ($p['sku'] || $p['barcode']): ?><div class="hint num"><?= e(trim(($p['sku'] ?? '') . '  ' . ($p['barcode'] ?? ''))) ?></div><?php endif; ?></td>
  <td><?= e($p['cat'] ?? '—') ?></td>
  <td><?php if (on_sale($p)): ?><b><?= money((int)$p['sale_price'], 'YER') ?></b><div class="hint"><s><?= money((int)$p['price'], 'YER') ?></s></div><?php else: ?><b><?= money((int)$p['price'], 'YER') ?></b><?php endif; ?></td>
  <td><input class="stock-in" type="number" min="0" name="stock[<?= (int)$p['id'] ?>]" value="<?= (int)$p['stock'] ?>" aria-label="المخزون" style="<?= (int)$p['stock'] <= (int)setting('low_stock', '5') ? 'border-color:var(--o)' : '' ?>"></td>
  <td><span class="pill <?= (int)$p['active'] ? 'delivered' : 'off' ?>"><?= (int)$p['active'] ? 'ظاهر' : 'مخفي' ?></span></td>
  <td class="n"><a class="btn btn-g btn-s" href="<?= aurl('product', ['id' => $p['id']]) ?>">تعديل</a></td>
</tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="7" class="empty">لا توجد منتجات. <a href="<?= aurl('product') ?>" style="color:var(--o);font-weight:800">أضف أول منتج</a></td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($items): ?><div style="padding:12px"><button class="btn btn-s">حفظ تعديلات المخزون</button></div><?php endif; ?>
</form>
</div>
<?= pager_html($pg, fn($i) => aurl('products', array_filter(['f' => $f, 'q' => input('q'), 'c' => input('c'), 'page' => $i]))) ?>
<?php require __DIR__ . '/_bot.php'; ?>
