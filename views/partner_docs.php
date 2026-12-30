<?php
$u = site_url('/partner-api.php');
$name = setting('store_name', 'بن ياسين');
$js = fn($d) => e(json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
$order = ['number' => 'BY-261230-4821', 'ref' => 'A-1001', 'status' => 'new', 'status_label' => 'جديد', 'payment' => 'cod', 'payment_status' => 'unpaid', 'currency' => 'YER',
    'subtotal' => 23000, 'delivery_fee' => 1500, 'total' => 24500,
    'customer' => ['name' => 'أحمد علي', 'phone' => '777111222', 'zone' => 'صنعاء', 'address' => 'حي السنينة، قرب المسجد'],
    'items' => [['product_id' => 7, 'name' => 'مقلاة جرانيت', 'options' => 'المقاس: 28 سم', 'price' => 11500, 'qty' => 2, 'total' => 23000]],
    'created_at' => '2026-12-30 14:05:00', 'updated_at' => '2026-12-30 14:05:00'];
$req = ['ref' => 'A-1001', 'zone_id' => 1, 'expected_total' => 24500, 'items' => [['product_id' => 7, 'options' => [21], 'qty' => 2]],
    'customer' => ['name' => 'أحمد علي', 'phone' => '777111222', 'address' => 'حي السنينة، قرب المسجد'], 'notes' => 'الاتصال قبل الوصول'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>دليل الربط للمتاجر الشريكة | <?= e($name) ?></title>
<link rel="icon" href="<?= asset('assets/img/favicon.png') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/store.css') ?>">
<style>
.pd{max-width:860px;margin:auto;padding:32px 16px 72px}.pd h1{font-size:30px;line-height:1.3;margin:0 0 8px}.pd h2{font-size:21px;margin:40px 0 8px}
.pd pre{direction:ltr;text-align:left;background:var(--soft);border:1px solid var(--line);border-radius:10px;padding:14px;overflow-x:auto;font:13.5px/1.6 ui-monospace,Consolas,monospace}
.pd code{direction:ltr;unicode-bidi:isolate;font:13.5px ui-monospace,Consolas,monospace;background:var(--soft);padding:2px 5px;border-radius:5px;overflow-wrap:anywhere}.pd pre code{background:none;padding:0;overflow-wrap:normal}
.pd table{width:100%;border-collapse:collapse}.pd th,.pd td{text-align:start;padding:9px 8px;border-bottom:1px solid var(--line);vertical-align:top}.pd .t{overflow-x:auto}
</style>
</head>
<body><main class="pd">
<h1>دليل الربط للمتاجر الشريكة</h1>
<p>اعرض منتجات <?= e($name) ?> في تطبيقك أو متجرك، وأرسل طلبات عملائك إلينا مباشرة. نحن نجهّز الطلب ونوصله، والدفع نقداً عند الاستلام.</p>

<h2>البداية</h2>
<p>اطلب مفتاحك من المتجر، وأرسله مع كل طلب في الترويسة <code>X-Api-Key</code> (أو <code>Authorization: Bearer</code>). استخدمه من خادمك فقط، ولا تضعه داخل تطبيق الجوال أو صفحة الويب، لأن من يحصل عليه يستطيع إرسال طلبات باسمك.</p>
<pre><code>curl -H "X-Api-Key: by_..." "<?= e($u) ?>?r=store"</code></pre>
<p>كل الردود JSON بترميز UTF-8، وكل المبالغ أعداد صحيحة بالريال اليمني. الحد 300 طلب في الدقيقة.</p>

<h2>المسارات</h2>
<div class="t"><table><thead><tr><th>المسار</th><th>الوظيفة</th></tr></thead><tbody>
<tr><td><code>GET ?r=store</code></td><td>بيانات المتجر، وسعر صرف الريال السعودي، وعمولتك</td></tr>
<tr><td><code>GET ?r=categories</code></td><td>الأقسام</td></tr>
<tr><td><code>GET ?r=products&amp;page=1&amp;per=50</code></td><td>المنتجات. حتى 100 في الصفحة، ويمكن إضافة <code>category</code> و<code>q</code> للبحث</td></tr>
<tr><td><code>GET ?r=product&amp;id=7</code></td><td>منتج واحد</td></tr>
<tr><td><code>GET ?r=zones</code></td><td>مناطق التوصيل ورسومها</td></tr>
<tr><td><code>POST ?r=quote</code></td><td>حساب الإجمالي قبل التأكيد</td></tr>
<tr><td><code>POST ?r=order</code></td><td>إرسال الطلب</td></tr>
<tr><td><code>GET ?r=order&amp;ref=A-1001</code></td><td>حالة طلب برقمك، أو برقمنا مع <code>number</code></td></tr>
<tr><td><code>GET ?r=orders&amp;page=1</code></td><td>كل طلباتك، الأحدث أولاً</td></tr>
<tr><td><code>POST ?r=cancel</code></td><td>إلغاء طلب ما زالت حالته <code>new</code>، بإرسال <code>ref</code> أو <code>number</code></td></tr>
</tbody></table></div>

<h2>المنتج</h2>
<pre><code><?= $js(['id' => 7, 'sku' => 'PAN-28', 'barcode' => null, 'name' => 'مقلاة جرانيت', 'description' => '...', 'category_id' => 1, 'category' => 'أدوات المطبخ', 'price' => 11000, 'old_price' => 13000, 'currency' => 'YER', 'available' => 25,
    'images' => [site_url('/uploads/products/example.jpg')], 'options' => [['name' => 'المقاس', 'values' => [['id' => 21, 'value' => '28 سم', 'price_diff' => 500, 'available' => 10]]]], 'url' => site_url('/index.php?p=product&id=7')]) ?></code></pre>
<p>السعر النهائي هو <code>price</code> مضافاً إليه <code>price_diff</code> لكل خيار. إذا كان للمنتج خيارات فأرسل قيمة واحدة من كل خيار. حدّث نسختك من المنتجات كل ساعة تقريباً، والمنتج الذي يختفي من القائمة لم يعد متاحاً.</p>

<h2>إرسال الطلب</h2>
<p>أرسل <code>items</code> و<code>zone_id</code> إلى <code>quote</code> أولاً، واعرض الإجمالي على العميل، ثم أرسله في <code>expected_total</code>:</p>
<pre><code>POST <?= e($u) ?>?r=order
<?= $js($req) ?></code></pre>
<p>الرد <code>201</code>:</p>
<pre><code><?= $js(['ok' => true, 'order' => $order]) ?></code></pre>
<p><code>ref</code> رقم الطلب عندك، ولا يتكرر. إذا انقطع الاتصال فأعد الإرسال بالرقم نفسه، وسيرجع الطلب الأول ومعه <code>"duplicate": true</code> دون إنشاء طلب ثانٍ.</p>

<h2>حالات الطلب</h2>
<div class="t"><table><tbody><?php foreach (ORDER_STATUSES as $k => $l): ?><tr><td><code><?= e($k) ?></code></td><td><?= e($l) ?></td></tr><?php endforeach; ?></tbody></table></div>

<h2>إشعارات تغيّر الحالة (اختياري)</h2>
<p>أعطِ المتجر رابط <code>https</code> من خادمك، ونرسل إليه <code>POST</code> عند كل تغيّر:</p>
<pre><code><?= $js(['event' => 'order.status', 'event_id' => 58, 'sent_at' => 1798637100, 'order' => ['number' => 'BY-261230-4821', 'ref' => 'A-1001', 'status' => 'shipping', '...' => '...']]) ?></code></pre>
<p>تحقق من الترويسة <code>X-Signature</code> قبل اعتماد الإشعار، بالسر الذي يعطيك إياه المتجر:</p>
<pre><code>$body = file_get_contents('php://input');
$good = 'sha256=' . hash_hmac('sha256', $body, $secret);
if (!hash_equals($good, $_SERVER['HTTP_X_SIGNATURE'] ?? '')) { http_response_code(401); exit; }</code></pre>
<p>رد برمز <code>2xx</code> خلال 10 ثوانٍ، وإلا نعيد المحاولة حتى خمس مرات. قد يصل الإشعار نفسه مرتين، فاعتمد على <code>event_id</code>.</p>

<h2>الأخطاء</h2>
<pre><code><?= $js(['ok' => false, 'error' => 'out_of_stock', 'message' => 'المتاح من «مقلاة جرانيت» 3 فقط.', 'item' => 0, 'available' => 3]) ?></code></pre>
<p>اعتمد في برنامجك على <code>error</code>، و<code>message</code> نص عربي للعرض. <code>item</code> هو ترتيب الصنف في <code>items</code> بدءاً من 0.</p>
<div class="t"><table><thead><tr><th>الرمز</th><th>error</th><th>المعنى</th></tr></thead><tbody>
<?php foreach ([[401, 'bad_key', 'المفتاح غير صحيح أو تم تبديله'], [403, 'disabled', 'أوقف المتجر الربط'], [403, 'orders_disabled', 'الربط للعرض فقط، أو الدفع عند الاستلام متوقف'], [404, 'not_found', 'المنتج أو الطلب غير موجود'],
    [409, 'out_of_stock', 'الكمية غير كافية'], [409, 'total_changed', 'تغيّر السعر، والرد فيه quote بالسعر الجديد'], [409, 'not_saved', 'نفدت الكمية أثناء الحفظ'], [409, 'in_progress', 'الطلب نفسه قيد الحفظ، أعد المحاولة بعد دقيقة'], [409, 'cannot_cancel', 'بدأ تجهيز الطلب'],
    [422, 'bad_items · bad_qty · bad_options · bad_zone · bad_customer · bad_ref', 'بيانات ناقصة أو غير صحيحة'], [422, 'product_unavailable', 'المنتج لم يعد متاحاً'], [429, 'rate_limited', 'طلبات كثيرة، انتظر ثم أعد المحاولة']] as [$c, $k, $l]): ?>
<tr><td class="num"><?= $c ?></td><td><code><?= e($k) ?></code></td><td><?= e($l) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</main></body></html>
