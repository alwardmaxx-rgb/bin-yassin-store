<?php
$qs = array_filter(['status' => input('status'), 'payment' => input('payment'), 'q' => input('q'), 'from' => input('from'), 'to' => input('to'), 'review' => input('review'), 'dlv' => input('dlv')]);
$actions = '<a class="btn btn-g" href="' . aurl('orders', $qs + ['export' => 'csv']) . '">تصدير Excel (CSV)</a>';
require __DIR__ . '/_top.php'; $st = (string)input('status');
?>
<div class="tabs">
  <a href="<?= aurl('orders') ?>" class="<?= $st === '' && !input('review') ? 'on' : '' ?>">الكل (<?= array_sum($counts) ?>)</a>
  <?php foreach (ORDER_STATUSES as $k => $l): ?><a href="<?= aurl('orders', ['status' => $k]) ?>" class="<?= $st === $k ? 'on' : '' ?>"><?= e($l) ?> (<?= $counts[$k] ?? 0 ?>)</a><?php endforeach; ?>
  <a href="<?= aurl('orders', ['review' => 1]) ?>" class="<?= input('review') ? 'on' : '' ?>">إيصالات للمراجعة</a>
</div>
<form class="filters"><input type="hidden" name="p" value="orders"><?php if ($st): ?><input type="hidden" name="status" value="<?= e($st) ?>"><?php endif; ?>
  <div><label for="q">بحث</label><input id="q" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="رقم الطلب، الاسم، الجوال"></div>
  <div><label for="payment">الدفع</label><select id="payment" name="payment"><option value="">الكل</option><?php foreach (PAYMENT_METHODS as $k => $l): ?><option value="<?= $k ?>" <?= input('payment') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div><label for="from">من</label><input id="from" type="date" name="from" value="<?= e(input('from')) ?>"></div>
  <div><label for="to">إلى</label><input id="to" type="date" name="to" value="<?= e(input('to')) ?>"></div>
  <button class="btn btn-g">تصفية</button>
</form>
<div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>الطلب</th><th>العميل</th><th>المنطقة</th><th>الدفع</th><th>الحالة</th><th class="n">الإجمالي</th></tr></thead><tbody>
<?php foreach ($items as $o): ?>
<tr>
  <td><a class="num" style="font-weight:800;color:var(--o)" href="<?= aurl('order', ['id' => $o['id']]) ?>"><?= e($o['number']) ?></a><div class="hint num"><?= e(substr($o['created_at'], 0, 16)) ?></div></td>
  <td><b><?= e($o['name']) ?></b><div class="hint num"><?= e($o['phone']) ?></div></td>
  <td><?= e($o['zone_name']) ?></td>
  <td><?= e(PAYMENT_METHODS[$o['payment']] ?? '') ?><br><span class="pill <?= e($o['payment_status']) ?>"><?= e(PAYMENT_STATUSES[$o['payment_status']] ?? '') ?></span></td>
  <td><span class="pill <?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span><?php if ($dlv = delivery_of((int)$o['id'])): ?><div class="hint" <?= in_array($dlv['state'], ['error', 'failed'], true) ? 'style="color:var(--err)"' : '' ?>><?= e($dlv['app']) ?>: <?= e(DELIVERY_STATES[$dlv['state']]) ?></div><?php endif; ?></td>
  <td class="n"><b><?= money((int)$o['total'], 'YER') ?></b><?php if ($o['currency'] === 'SAR'): ?><div class="hint"><?= money((int)$o['total'], 'SAR', (float)$o['rate']) ?></div><?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="6" class="empty">لا توجد طلبات.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?= pager_html($pg, fn($i) => aurl('orders', $qs + ['page' => $i])) ?>
<?php require __DIR__ . '/_bot.php'; ?>
