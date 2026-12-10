<?php require __DIR__ . '/_top.php'; $own = (admin()['role'] ?? 'admin') === 'courier'; ?>
<div class="kpis">
  <div class="kpi o"><span>طلبات للتوصيل</span><b><?= count($pending) ?></b></div>
  <div class="kpi"><span>سُلّمت اليوم</span><b><?= count($done) ?></b></div>
  <div class="kpi o"><span>مبالغ معي لم أسلّمها</span><b><?= money($owed, 'YER') ?></b></div>
</div>
<?php foreach ($pending as $o): $due = $o['payment_status'] === 'paid' ? 0 : (int)$o['total']; $tel = intl_phone($o['phone']); ?>
<div class="card dl">
  <h2><span class="num"><?= e($o['number']) ?></span><span class="pill shipping"><?= $due ? 'حصّل ' . money($due, 'YER') : 'مدفوع مسبقاً' ?></span></h2>
  <?php if (!$own): ?><div class="hint">المندوب: <?= e($o['courier']) ?></div><?php endif; ?>
  <div style="font-size:16px"><b><?= e($o['name']) ?></b> | <span class="num"><?= e($o['phone']) ?></span></div>
  <div><?= e($o['zone_name']) ?>، <?= e($o['address']) ?></div>
  <?php if ($o['notes']): ?><div class="hint">ملاحظة: <?= e($o['notes']) ?></div><?php endif; ?>
  <div class="dl-acts">
    <a class="btn btn-g" href="tel:+<?= e($tel) ?>">📞 اتصال</a>
    <a class="btn btn-g" target="_blank" rel="noopener" href="https://wa.me/<?= e($tel) ?>?text=<?= e(rawurlencode('مرحباً ' . $o['name'] . '، أنا مندوب ' . setting('store_name', 'بن ياسين') . ' وفي الطريق إليك بطلبك ' . $o['number'])) ?>">💬 واتساب</a>
    <a class="btn btn-g" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($o['zone_name'] . ' ' . $o['address'])) ?>">📍 الخريطة</a>
  </div>
  <form method="post" action="<?= aurl('deliver', ['id' => $o['id']]) ?>" class="dl-form"><?= csrf_field() ?>
    <?php if ($due): ?><label>المبلغ المحصّل<input type="number" name="collected" value="<?= $due ?>" min="0" inputmode="numeric"></label><?php endif; ?>
    <button class="btn btn-o">✓ تم التسليم</button>
  </form>
  <details style="margin-top:8px"><summary class="hint" style="cursor:pointer">تعذر التسليم؟</summary>
    <form method="post" action="<?= aurl('deliver', ['id' => $o['id']]) ?>" style="display:flex;gap:6px;margin-top:6px"><?= csrf_field() ?><input type="hidden" name="act" value="failed"><input type="text" name="reason" placeholder="السبب: لا يرد، العنوان خطأ…" required><button class="btn btn-d btn-s">تسجيل</button></form>
  </details>
</div>
<?php endforeach; ?>
<?php if (!$pending): ?><div class="card empty">لا توجد طلبات للتوصيل الآن ✓</div><?php endif; ?>
<?php if ($done): ?>
<div class="card"><h2>سُلّمت اليوم</h2><table><tbody><?php foreach ($done as $o): ?><tr><td class="num"><?= e($o['number']) ?></td><td><?= e($o['name']) ?></td><td class="n"><?= money((int)$o['collected'], 'YER') ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>
<?php require __DIR__ . '/_bot.php'; ?>
