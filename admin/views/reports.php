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
<?php $pr = $profit; $gross = $pr['revenue'] - $pr['cogs']; $net = $gross - $pr['expenses']; ?>
<div class="card"><h2>الأرباح</h2>
  <div class="kpis" style="margin:0">
    <div class="kpi"><span>المبيعات بعد الخصومات</span><b><?= money($pr['revenue'], 'YER') ?></b></div>
    <div class="kpi"><span>تكلفة البضاعة المباعة</span><b><?= money($pr['cogs'], 'YER') ?></b></div>
    <div class="kpi"><span>إجمالي الربح</span><b><?= money($gross, 'YER') ?></b><a><?= $pr['revenue'] ? round($gross * 100 / $pr['revenue']) : 0 ?>% هامش</a></div>
    <div class="kpi"><span>المصروفات</span><b><?= money($pr['expenses'], 'YER') ?></b><a href="<?= aurl('expenses') ?>">إدارة ←</a></div>
    <div class="kpi o"><span>صافي الربح</span><b style="color:<?= $net < 0 ? 'var(--err)' : 'var(--ok)' ?>"><?= money($net, 'YER') ?></b></div>
  </div>
  <?php if ($pr['nocost']): ?><p class="hint" style="margin-top:8px;color:var(--warn)">تنبيه: <?= (int)$pr['nocost'] ?> منتج مباع بدون «تكلفة شراء»، فالربح يظهر أعلى من الحقيقي. أضف التكلفة في صفحة المنتج أو بالاستيراد.</p><?php endif; ?>
  <p class="hint">رسوم التوصيل لا تدخل في الربح لأنها تُدفع لشركة التوصيل.</p>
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
    <div class="card"><h2>الكوبونات والمؤثرون</h2><table><thead><tr><th>الكود</th><th>الطلبات</th><th>الخصم</th><th class="n">عمولة المؤثر</th></tr></thead><tbody>
      <?php foreach ($coupons as $b): ?><tr><td><b class="num"><?= e($b['coupon_code']) ?></b><?php if ($b['influencer']): ?><div class="hint"><?= e($b['influencer']) ?></div><?php endif; ?></td><td><?= (int)$b['n'] ?></td><td><?= money((int)$b['d'], 'YER') ?></td><td class="n"><?= $b['commission'] ? '<b>' . money(intdiv((int)$b['net'] * (int)$b['commission'], 100), 'YER') . '</b><div class="hint">' . (int)$b['commission'] . '% من ' . money((int)$b['net'], 'YER') . '</div>' : '—' ?></td></tr><?php endforeach; ?>
      <?php if (!$coupons): ?><tr><td colspan="4" class="empty">—</td></tr><?php endif; ?></tbody></table></div>
    <div class="card"><h2>المتجر الإلكتروني ونقطة البيع</h2><table><tbody>
      <?php foreach ($bySource as $b): ?><tr><td><?= ['pos' => 'نقطة البيع (المحل)', 'app' => 'تطبيق الجوال', 'partner' => 'المتاجر الشريكة'][$b['source']] ?? 'المتجر الإلكتروني' ?></td><td><?= (int)$b['n'] ?> طلب</td><td class="n"><?= money((int)$b['s'], 'YER') ?></td></tr><?php endforeach; ?>
      <?php foreach ($byBranch as $b): ?><tr><td>فرع: <?= e($b['name']) ?></td><td><?= (int)$b['n'] ?> طلب</td><td class="n"><?= money((int)$b['s'], 'YER') ?></td></tr><?php endforeach; ?>
      <?php if (!$bySource): ?><tr><td class="empty">—</td></tr><?php endif; ?></tbody></table></div>
  </div>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
