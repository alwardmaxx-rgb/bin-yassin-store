<!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>فاتورة <?= e($o['number']) ?></title><link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
<style>body{background:#fff}.inv{max-width:800px;margin:20px auto;padding:30px}.hd{display:flex;justify-content:space-between;align-items:center;border-bottom:4px solid var(--o);padding-bottom:14px;margin-bottom:18px}.hd img{height:70px}.meta{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:18px;font-size:14px}.tot td{font-weight:800}</style></head>
<body><div class="inv">
  <div class="hd"><div><h1 style="margin:0">فاتورة</h1><div class="num">#<?= e($o['number']) ?></div><div class="num hint"><?= e(substr($o['created_at'], 0, 16)) ?></div></div><img src="<?= asset('assets/img/logo-light.png') ?>" alt=""></div>
  <div class="meta"><div><b>العميل:</b> <?= e($o['name']) ?><br><b>الجوال:</b> <span class="num"><?= e($o['phone']) ?></span><br><b>العنوان:</b> <?= e($o['zone_name']) ?>، <?= e($o['address']) ?></div>
    <div><b>طريقة الدفع:</b> <?= e(PAYMENT_METHODS[$o['payment']] ?? '') ?><br><b>حالة الدفع:</b> <?= e(PAYMENT_STATUSES[$o['payment_status']] ?? '') ?><br><b><?= e(setting('store_name', 'بن ياسين')) ?></b> | <span class="num"><?= e(setting('phone_main', '785566940')) ?></span></div></div>
  <table><thead><tr><th>#</th><th>المنتج</th><th>السعر</th><th>الكمية</th><th class="n">الإجمالي</th></tr></thead><tbody>
  <?php foreach ($items as $k => $i): ?><tr><td><?= $k + 1 ?></td><td><?= e($i['name']) ?><?= $i['options'] ? '<div class="hint">' . e($i['options']) . '</div>' : '' ?></td><td><?= money((int)$i['price'], 'YER') ?></td><td><?= (int)$i['qty'] ?></td><td class="n"><?= money((int)$i['line_total'], 'YER') ?></td></tr><?php endforeach; ?>
  </tbody><tfoot class="tot">
    <tr><td colspan="4">المجموع</td><td class="n"><?= money((int)$o['subtotal'], 'YER') ?></td></tr>
    <?php if ($o['discount']): ?><tr><td colspan="4">الخصم</td><td class="n">− <?= money((int)$o['discount'], 'YER') ?></td></tr><?php endif; ?>
    <tr><td colspan="4">التوصيل</td><td class="n"><?= money((int)$o['delivery_fee'], 'YER') ?></td></tr>
    <tr><td colspan="4" style="font-size:18px">الإجمالي</td><td class="n" style="font-size:18px"><?= money((int)$o['total'], 'YER') ?></td></tr>
  </tfoot></table>
  <p class="hint" style="text-align:center;margin-top:24px">شكراً لتسوقك من <?= e(setting('store_name', 'بن ياسين')) ?>. <?= e(setting('tagline', 'بيتك أسهل')) ?>.</p>
  <p class="noprint" style="text-align:center"><button class="btn" onclick="print()">طباعة</button></p>
</div></body></html>
