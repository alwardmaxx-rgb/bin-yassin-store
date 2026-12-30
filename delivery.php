<?php
/* صفحة طلبات شركة التوصيل: تُفتح برابط سري من الجوال بدون تطبيق ولا حساب. المفتاح في الرابط هو الصلاحية، ويُغيَّر من لوحة التحكم */
define('NO_SESSION', true);
require __DIR__ . '/inc/bootstrap.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

$key = (string)input('k');
$app = delivery_app_by_key($key);
$valid = $app && $app['mode'] === 'page';
$self = base() . '/delivery.php?k=' . rawurlencode($key);
if ($valid && is_post()) {
    $st = (string)input('state');
    $m = 'err';
    if (isset(DELIVERY_ALIASES[$st])) {
        $x = ['reason' => (string)input('reason')];
        if (input('collected') !== '') $x['collected'] = input('collected');
        $m = delivery_report($app, int_in('id'), $st, $x)[0] ? 'ok' : 'err';
    }
    redirect($self . '&m=' . $m);
}
if (!$valid) http_response_code(404);
$list = $valid ? delivery_orders($app, 24) : [];
$open = array_filter($list, fn($o) => in_array($o['state'], ['sent', 'accepted', 'picked_up'], true));
$done = array_reverse(array_filter($list, fn($o) => !in_array($o['state'], ['sent', 'accepted', 'picked_up'], true)));
$store = setting('store_name', 'بن ياسين');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= $open ? '(' . count($open) . ') ' : '' ?>طلبات التوصيل | <?= e($store) ?></title>
<link rel="icon" href="<?= asset('assets/img/favicon.png') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body>
<main class="dv">
<?php if (!$valid): ?>
  <div class="card empty"><h2 style="justify-content:center">الرابط غير صحيح أو أُوقف</h2>اطلب الرابط الجديد من <?= e($store) ?>.</div>
<?php else: ?>
  <header class="dv-head"><img src="<?= asset('assets/img/logo-dark.png') ?>" alt=""><div><b>طلبات <?= e($store) ?></b><small><?= e($app['name']) ?></small></div><a class="btn btn-g btn-s" href="<?= e($self) ?>">تحديث</a></header>
  <?php if (input('m') === 'ok'): ?><div class="flash flash-ok" role="status">تم الحفظ.</div><?php elseif (input('m') === 'err'): ?><div class="flash flash-err" role="alert">لم يُحفظ. ربما تغيّرت حالة الطلب، راجع القائمة.</div><?php endif; ?>
  <?php foreach ($open as $o): $due = delivery_due($o); $tel = intl_phone((string)$o['phone']);
    $items = rows('SELECT name, options, qty FROM order_items WHERE order_id = ?', [$o['id']]); ?>
  <section class="card dl">
    <h2><span class="num"><?= e($o['number']) ?></span><span class="pill <?= $o['state'] === 'picked_up' ? 'shipping' : ($o['state'] === 'accepted' ? 'confirmed' : 'new') ?>"><?= $o['state'] === 'sent' ? 'جديد' : e(DELIVERY_STATES[$o['state']]) ?></span></h2>
    <div class="dv-due"><?= $due ? 'حصّل من العميل: <b>' . money($due, 'YER') . '</b>' : '<b>مدفوع، لا تحصّل شيئاً</b>' ?></div>
    <div style="font-size:16px"><b><?= e($o['name']) ?></b> | <span class="num"><?= e($o['phone']) ?></span></div>
    <div><?= e($o['zone_name']) ?>، <?= e($o['address']) ?></div>
    <?php if ($o['notes']): ?><div class="hint">ملاحظة: <?= e($o['notes']) ?></div><?php endif; ?>
    <details style="margin-top:6px"><summary class="hint" style="cursor:pointer">المحتويات (<?= array_sum(array_column($items, 'qty')) ?>)</summary><ul><?php foreach ($items as $i): ?><li><?= e($i['name']) ?><?= $i['options'] ? ' (' . e($i['options']) . ')' : '' ?> × <?= (int)$i['qty'] ?></li><?php endforeach; ?></ul></details>
    <div class="dl-acts">
      <a class="btn btn-g" href="tel:+<?= e($tel) ?>">اتصال</a>
      <a class="btn btn-g" target="_blank" rel="noopener noreferrer" href="https://wa.me/<?= e($tel) ?>">واتساب</a>
      <a class="btn btn-g" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($o['zone_name'] . ' ' . $o['address'])) ?>">الخريطة</a>
    </div>
    <form method="post" action="<?= e($self) ?>" class="dl-form"><input type="hidden" name="id" value="<?= (int)$o['delivery_id'] ?>">
      <?php if ($o['state'] === 'sent'): ?><button class="btn btn-o" name="state" value="accepted">قبول الطلب</button>
      <?php elseif ($o['state'] === 'accepted'): ?><button class="btn btn-o" name="state" value="picked_up">استلمته من المتجر</button>
      <?php else: ?><?php if ($due): ?><label>المبلغ المحصّل<input type="number" name="collected" value="<?= $due ?>" min="0" max="<?= $due ?>" inputmode="numeric" required></label><?php endif; ?><button class="btn btn-o" name="state" value="delivered">تم التسليم</button><?php endif; ?>
    </form>
    <details style="margin-top:8px"><summary class="hint" style="cursor:pointer"><?= $o['state'] === 'sent' ? 'لا أستطيع توصيله؟' : 'تعذر التسليم؟' ?></summary>
      <form method="post" action="<?= e($self) ?>" style="display:flex;gap:6px;margin-top:6px"><input type="hidden" name="id" value="<?= (int)$o['delivery_id'] ?>"><input type="text" name="reason" aria-label="السبب" placeholder="السبب: لا يرد، العنوان خطأ…" required maxlength="300"><button class="btn btn-d btn-s" name="state" value="failed">تسجيل</button></form>
    </details>
  </section>
  <?php endforeach; ?>
  <?php if (!$open): ?><div class="card empty">لا توجد طلبات الآن. تتحدث الصفحة وحدها كل دقيقة.</div><?php endif; ?>
  <?php if ($done): ?><div class="card"><h2>آخر 24 ساعة</h2><table><tbody><?php foreach ($done as $o): ?><tr><td class="num"><?= e($o['number']) ?></td><td><span class="pill <?= $o['state'] === 'delivered' ? 'delivered' : 'cancelled' ?>"><?= $o['state'] === 'cancelled' ? 'سُحب الطلب' : e(DELIVERY_STATES[$o['state']]) ?></span></td><td class="n"><?= $o['state'] === 'delivered' && $o['collected'] ? money((int)$o['collected'], 'YER') : '' ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  <script>
  // تحديث تلقائي، إلا إن كان المندوب يكتب
  setInterval(() => { if (!document.querySelector('details[open]') && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) location.replace(<?= json_encode($self, JSON_HEX_TAG | JSON_HEX_AMP) ?>); }, 60000);
  </script>
<?php endif; ?>
</main>
</body>
</html>
