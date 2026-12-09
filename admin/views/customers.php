<?php require __DIR__ . '/_top.php'; ?>
<form class="filters"><input type="hidden" name="p" value="customers"><div><label for="q">بحث</label><input id="q" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="الاسم أو الجوال"></div><button class="btn btn-g">بحث</button></form>
<div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>العميل</th><th>الجوال</th><th>تاريخ التسجيل</th><th>الطلبات</th><th class="n">إجمالي المشتريات</th></tr></thead><tbody>
<?php foreach ($items as $c): ?>
<tr><td><b><?= e($c['name']) ?></b></td><td class="num"><?= e($c['phone']) ?></td><td class="num"><?= e(substr((string)$c['created_at'], 0, 10)) ?></td>
  <td><a href="<?= aurl('orders', ['q' => $c['phone']]) ?>" style="color:var(--o);font-weight:800"><?= (int)$c['n'] ?></a></td><td class="n"><b><?= money((int)$c['spent'], 'YER') ?></b></td></tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="5" class="empty">لا يوجد عملاء مسجلون بعد.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?= pager_html($pg, fn($i) => aurl('customers', array_filter(['q' => input('q'), 'page' => $i]))) ?>
<?php require __DIR__ . '/_bot.php'; ?>
