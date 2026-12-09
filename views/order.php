<?php require __DIR__ . '/_head.php'; $flow = ['new', 'confirmed', 'preparing', 'shipping', 'delivered']; $idx = array_search($o['status'], $flow, true); $m = fn($v) => money((int)$v, $o['currency'], (float)$o['rate']); ?>
<div class="wrap" style="padding-block:24px 50px">
  <?php if ($new): ?>
  <div class="done"><div class="ok" aria-hidden="true">✓</div><h1>شكراً، تم استلام طلبك!</h1>
    <p>رقم طلبك <b class="num"><?= e($o['number']) ?></b>. احتفظ به لتتبع الطلب.</p>
    <?php if ($o['payment'] === 'whatsapp'): ?><p>اضغط الزر لإرسال تفاصيل الطلب على الواتساب وتأكيده:</p><a class="btn btn-wa" id="waSend" target="_blank" rel="noopener" href="<?= e(wa_link(order_wa_text($o))) ?>">أرسل الطلب على الواتساب</a>
    <?php elseif ($o['payment'] === 'transfer'): ?><p>استلمنا إيصال التحويل، وسنؤكد طلبك بعد مراجعته.</p>
    <?php else: ?><p>سنتواصل معك على <span class="num"><?= e($o['phone']) ?></span> لتأكيد موعد التوصيل.</p><?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="two" style="padding:0">
    <div class="panel">
      <h2>الطلب <span class="num"><?= e($o['number']) ?></span> <span class="pill <?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></h2>
      <div class="steps"><?php if ($o['status'] === 'cancelled'): ?><span class="x">تم إلغاء الطلب</span><?php else: foreach ($flow as $i => $st): ?><span class="<?= $idx !== false && $i <= $idx ? 'on' : '' ?>"><?= e(status_label($st)) ?></span><?php endforeach; endif; ?></div>
      <table class="t"><thead><tr><th>المنتج</th><th>الكمية</th><th>الإجمالي</th></tr></thead><tbody>
        <?php foreach ($items as $i): ?><tr><td><?= e($i['name']) ?><?php if ($i['options']): ?><div class="hint" style="margin:0"><?= e($i['options']) ?></div><?php endif; ?></td><td><?= (int)$i['qty'] ?></td><td><?= $m($i['line_total']) ?></td></tr><?php endforeach; ?>
      </tbody></table>
    </div>
    <aside class="panel">
      <h2>التفاصيل</h2>
      <div class="sum"><span>المجموع</span><b><?= $m($o['subtotal']) ?></b></div>
      <?php if ($o['discount']): ?><div class="sum"><span>الخصم</span><b class="d">− <?= $m($o['discount']) ?></b></div><?php endif; ?>
      <div class="sum"><span>التوصيل</span><b><?= $o['delivery_fee'] ? $m($o['delivery_fee']) : 'مجاني' ?></b></div>
      <div class="sum t"><span>الإجمالي</span><span><?= $m($o['total']) ?></span></div>
      <p style="font-size:14.5px;line-height:1.9;margin-top:14px">
        <b>الدفع:</b> <?= e(PAYMENT_METHODS[$o['payment']] ?? $o['payment']) ?> (<?= e(PAYMENT_STATUSES[$o['payment_status']] ?? '') ?>)<br>
        <b>الاسم:</b> <?= e($o['name']) ?><br><b>الجوال:</b> <span class="num"><?= e($o['phone']) ?></span><br>
        <b>العنوان:</b> <?= e($o['zone_name']) ?>، <?= e($o['address']) ?><br>
        <b>التاريخ:</b> <span class="num"><?= e(substr($o['created_at'], 0, 16)) ?></span></p>
      <a class="btn btn-ghost btn-block" target="_blank" rel="noopener" href="<?= e(wa_link('استفسار عن الطلب ' . $o['number'])) ?>">استفسار عن الطلب</a>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/_foot.php'; ?>
