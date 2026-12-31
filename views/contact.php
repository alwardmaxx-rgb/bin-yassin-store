<?php require __DIR__ . '/_head.php'; $nums = ['phone_main' => ['الرقم العام', '785566940'], 'phone_orders' => ['الطلبات والمتجر الإلكتروني', '785566941'], 'phone_service' => ['خدمة العملاء', '785566942'], 'phone_complaints' => ['الشكاوى والملاحظات', '785566943'], 'phone_payments' => ['الدفع والفواتير', '785566944'], 'phone_returns' => ['المرتجعات والاستبدال', '785566945']]; ?>
<div class="wrap" style="padding-block:24px 50px">
  <div class="bar"><h1>تواصل معنا</h1></div>
  <div class="grid">
    <?php foreach ($nums as $k => [$lbl, $def]): $n = setting($k, $def); ?>
    <div class="panel"><div class="hint" style="margin:0"><?= e($lbl) ?></div><div class="num" style="font-size:24px;font-weight:900;color:var(--head)"><?= e($n) ?></div></div>
    <?php endforeach; ?>
  </div>
  <?php $ct = array_filter(['العنوان' => store_address_line(), 'أوقات الدوام' => setting('store_hours', '')]); if ($ct): ?>
  <div class="panel" style="margin-top:18px"><?php foreach ($ct as $ck => $cv): ?><div><b><?= e($ck) ?>:</b> <?= e($cv) ?></div><?php endforeach; ?></div>
  <?php endif; ?>
  <div class="flash flash-warn" style="margin-top:18px"><?= e(setting('security_note', 'لا نطلب أبداً بيانات البطاقة أو رمز التحقق عبر الهاتف أو الواتساب.')) ?></div>
</div>
<?php require __DIR__ . '/_foot.php'; ?>
