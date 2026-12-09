<?php $actions = '<a class="btn btn-g" href="' . aurl('reports', ['from' => $from, 'to' => $to, 'export' => 'csv']) . '">تصدير Excel (CSV)</a>'; require __DIR__ . '/_top.php'; $mx = max(1, ...array_map(fn($r) => (int)$r['s'], $daily ?: [['s' => 1]])); ?>
<form class="filters"><input type="hidden" name="p" value="reports">
  <div><label for="from">من</label><input id="from" type="date" name="from" value="<?= e($from) ?>"></div>
  <div><label for="to">إلى</label><input id="to" type="date" name="to" value="<?= e($to) ?>"></div>
  <button class="btn btn-g">عرض</button>
  <a class="btn btn-g" href="<?= aurl('reports', ['from' => date('Y-m-d'), 'to' => date('Y-m-d')]) ?>">اليوم</a>
  <a class="btn btn-g" href="<?= aurl('reports', ['from' => date('Y-m-d', strtotime('-6 day')), 'to' => date('Y-m-d')]) ?>">آخر 7 أيام</a>
  <a class="btn btn-g" href="<?= aurl('reports', ['from' => date('Y-m-01'), 'to' => date('Y-m-d')]) ?>">هذا الشهر</a>
</form>
<div class="kpis">
  <div class="kpi o"><span>صافي المبيعات</span><b><?= money((int)$tot['s'], 'YER') ?></b></div>
  <div class="kpi"><span>عدد الطلبات</span><b><?= (int)$tot['n'] ?></b></div>
  <div class="kpi"><span>متوسط الطلب</span><b><?= money($tot['n'] ? intdiv((int)$tot['s'], (int)$tot['n']) : 0, 'YER') ?></b></div>
  <div class="kpi"><span>الخصومات</span><b><?= money((int)$tot['d'], 'YER') ?></b></div>
  <div class="kpi"><span>رسوم التوصيل</span><b><?= money((int)$tot['f'], 'YER') ?></b></div>
  <div class="kpi"><span>طلبات ملغاة</span><b><?= $cancelled ?></b></div>
</div>
<div class="card"><h2>المبيعات اليومية</h2>
  <?php if ($daily): ?><div class="chart"><?php foreach (array_slice($daily, -31) as $r): ?><div title="<?= e($r['d']) ?>: <?= money((int)$r['s'], 'YER') ?> (<?= (int)$r['n'] ?> طلب)"><i style="height:<?= max(1, round($r['s'] * 100 / $mx)) ?>%"></i><small><?= e(substr($r['d'], 8, 2)) ?>/<?= e(substr($r['d'], 5, 2)) ?></small></div><?php endforeach; ?></div>
  <?php else: ?><div class="empty">لا توجد مبيعات في هذه الفترة.</div><?php endif; ?>
</div>
<div class="cols">
  <div class="card"><h2>أكثر المنتجات مبيعاً</h2><div class="tbl"><table><thead><tr><th>المنتج</th><th>الكمية</th><th class="n">المبيعات</th></tr></thead><tbody>
    <?php foreach ($top as $t): ?><tr><td><?= e($t['name']) ?></td><td><?= (int)$t['q'] ?></td><td class="n"><?= money((int)$t['s'], 'YER') ?></td></tr><?php endforeach; ?>
    <?php if (!$top): ?><tr><td colspan="3" class="empty">—</td></tr><?php endif; ?></tbody></table></div></div>
  <div>
    <div class="card"><h2>حسب طريقة الدفع</h2><table><tbody>
      <?php foreach ($byPay as $b): ?><tr><td><?= e(PAYMENT_METHODS[$b['payment']] ?? $b['payment']) ?></td><td><?= (int)$b['n'] ?> طلب</td><td class="n"><?= money((int)$b['s'], 'YER') ?></td></tr><?php endforeach; ?>
      <?php if (!$byPay): ?><tr><td class="empty">—</td></tr><?php endif; ?></tbody></table></div>
    <div class="card"><h2>حسب المنطقة</h2><table><tbody>
      <?php foreach ($byZone as $b): ?><tr><td><?= e($b['zone_name']) ?></td><td><?= (int)$b['n'] ?> طلب</td><td class="n"><?= money((int)$b['s'], 'YER') ?></td></tr><?php endforeach; ?>
      <?php if (!$byZone): ?><tr><td class="empty">—</td></tr><?php endif; ?></tbody></table></div>
    <div class="card"><h2>استخدام الكوبونات</h2><table><tbody>
      <?php foreach ($coupons as $b): ?><tr><td class="num"><?= e($b['coupon_code']) ?></td><td><?= (int)$b['n'] ?> مرة</td><td class="n">خصم <?= money((int)$b['d'], 'YER') ?></td></tr><?php endforeach; ?>
      <?php if (!$coupons): ?><tr><td class="empty">—</td></tr><?php endif; ?></tbody></table></div>
  </div>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
