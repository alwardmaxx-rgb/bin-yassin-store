<?php $actions = '<a class="btn btn-o" href="' . aurl('product') . '">+ منتج جديد</a>'; require __DIR__ . '/_top.php'; $mx = max(1, max($days)); ?>
<div class="kpis">
  <div class="kpi o"><span>طلبات جديدة</span><b><?= $newOrders ?></b><a href="<?= aurl('orders', ['status' => 'new']) ?>">عرض ←</a></div>
  <div class="kpi"><span>طلبات اليوم</span><b><?= $todayOrders ?></b></div>
  <div class="kpi"><span>مبيعات اليوم</span><b><?= money($todaySales, 'YER') ?></b></div>
  <div class="kpi"><span>مبيعات الشهر</span><b><?= money($monthSales, 'YER') ?></b></div>
  <div class="kpi o"><span>إيصالات بانتظار المراجعة</span><b><?= $review ?></b><a href="<?= aurl('orders', ['review' => 1]) ?>">مراجعة ←</a></div>
  <?php if ($dlv): ?><div class="kpi<?= $dlv['bad'] ? ' o' : '' ?>"><span>مع تطبيقات التوصيل</span><b><?= $dlv['open'] ?></b><a href="<?= aurl('orders', ['dlv' => $dlv['bad'] ? 'bad' : 'open']) ?>"><?= $dlv['bad'] ? $dlv['bad'] . ' تحتاج تدخلك ←' : 'عرض ←' ?></a></div><?php endif; ?>
  <div class="kpi"><span>العملاء المسجلون</span><b><?= $customers ?></b></div>
</div>
<div class="cols">
  <div>
    <div class="card"><h2>المبيعات آخر 14 يوماً</h2>
      <div class="chart" role="img" aria-label="مخطط المبيعات اليومية">
        <?php foreach ($days as $d => $v): ?><div title="<?= e($d) ?>: <?= money($v, 'YER') ?>"><i style="height:<?= max(1, round($v * 100 / $mx)) ?>%"></i><small><?= e(substr($d, 8, 2)) ?>/<?= e(substr($d, 5, 2)) ?></small></div><?php endforeach; ?>
      </div>
    </div>
    <div class="card"><h2>أحدث الطلبات <a class="btn btn-g btn-s" href="<?= aurl('orders') ?>">كل الطلبات</a></h2>
      <div class="tbl"><table><thead><tr><th>الطلب</th><th>العميل</th><th>الحالة</th><th>الدفع</th><th class="n">الإجمالي</th></tr></thead><tbody>
      <?php foreach ($recent as $o): ?><tr><td><a class="num" style="font-weight:800;color:var(--o)" href="<?= aurl('order', ['id' => $o['id']]) ?>"><?= e($o['number']) ?></a><div class="hint num"><?= e(substr($o['created_at'], 0, 16)) ?></div></td><td><?= e($o['name']) ?></td><td><span class="pill <?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td><td><span class="pill <?= e($o['payment_status']) ?>"><?= e(PAYMENT_STATUSES[$o['payment_status']] ?? '') ?></span></td><td class="n"><b><?= money((int)$o['total'], 'YER') ?></b></td></tr><?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="5" class="empty">لا توجد طلبات بعد.</td></tr><?php endif; ?>
      </tbody></table></div>
    </div>
  </div>
  <div>
    <div class="card"><h2>الأكثر مبيعاً هذا الشهر</h2>
      <?php if ($top): $tm = max(array_column($top, 'q')); foreach ($top as $t): ?>
      <div style="margin-bottom:10px"><div style="display:flex;justify-content:space-between;font-size:14px"><span><?= e($t['name']) ?></span><b><?= (int)$t['q'] ?> قطعة</b></div><div class="bar"><i style="width:<?= round($t['q'] * 100 / $tm) ?>%"></i></div></div>
      <?php endforeach; else: ?><div class="empty">لا مبيعات هذا الشهر بعد.</div><?php endif; ?>
    </div>
    <div class="card"><h2>مخزون منخفض <a class="btn btn-g btn-s" href="<?= aurl('products', ['f' => 'low']) ?>">الكل</a></h2>
      <?php if ($lowStock): ?><form method="post" action="<?= aurl('stock') ?>"><?= csrf_field() ?><table><tbody>
      <?php foreach ($lowStock as $l): ?><tr><td><a href="<?= aurl('product', ['id' => $l['id']]) ?>"><?= e($l['name']) ?></a></td><td class="n"><input class="stock-in" type="number" min="0" name="stock[<?= (int)$l['id'] ?>]" value="<?= (int)$l['stock'] ?>" aria-label="المخزون"></td></tr><?php endforeach; ?>
      </tbody></table><button class="btn btn-s" style="margin-top:8px">حفظ المخزون</button></form>
      <?php else: ?><div class="empty">المخزون جيد ✓</div><?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
