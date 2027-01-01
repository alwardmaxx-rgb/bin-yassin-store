<?php
/*
 * واجهة تطبيق الجوال (Flutter). عامة بدون مفتاح، وبدون جلسات أو كوكيز:
 * التطبيق يرسل السلة مع كل طلب، والأسعار والمخزون تُحسب هنا دائماً.
 * رمز دخول العميل في الترويسة X-App-Token، ورقم الجهاز العشوائي في X-Device.
 *
 *  GET  ?r=config | home | products | product&id= | page&s=
 *  POST ?r=quote | order | otp | track | notify_me | assistant
 *  POST ?r=register | login | logout | profile | password | delete_account
 *  GET  ?r=me | orders | order_view&n=
 */
define('NO_SESSION', true);
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(array $d, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function fail(string $msg, int $code = 422, array $extra = []): never
{
    out(['ok' => false, 'error' => $msg] + $extra, $code);
}

set_exception_handler(function (Throwable $e) {
    error_log('app-api: ' . $e);
    fail('حدث خطأ في المتجر، حاول بعد قليل.', 500);
});

$BODY = [];
if (is_post()) {
    // الطلب مع إيصال يصل multipart والبيانات في الحقل data
    $raw = isset($_POST['data']) ? (string)$_POST['data'] : (string)file_get_contents('php://input');
    $BODY = json_decode($raw, true);
    if (!is_array($BODY)) fail('بيانات غير صحيحة.', 400);
}

function body(string $k, int $max = 500): string
{
    $v = $GLOBALS['BODY'][$k] ?? '';
    return is_scalar($v) ? mb_substr(trim((string)$v), 0, $max) : '';
}

function need_post(): void
{
    if (!is_post()) fail('استخدم POST.', 405);
}

/** يضع هوية العميل في مكانها المعتاد حتى تعمل customer() وبقية دوال المتجر */
$TOKEN = (string)($_SERVER['HTTP_X_APP_TOKEN'] ?? '');
$_SESSION = ['customer_id' => app_token_customer($TOKEN)];

function need_customer(): array
{
    return customer() ?? fail('سجّل الدخول من جديد.', 401);
}

/* ---------- تحويل البيانات ---------- */
function img_url(?string $path): ?string
{
    return $path ? site_url('/' . $path) : null;
}

/** المنتج بلا سعر لا يُباع من التطبيق، ويُعرض للاستفسار */
function sellable(array $p, array $vals = []): int
{
    return effective_price($p) > 0 ? available_qty($p, $vals) : 0;
}

function product_cards(array $list): array
{
    $withOpts = [];
    if ($list) {
        $ids = array_map(fn($p) => (int)$p['id'], $list);
        $withOpts = array_flip(array_column(rows('SELECT DISTINCT product_id FROM product_options WHERE product_id IN (' . implode(',', $ids) . ')'), 'product_id'));
    }
    return array_map(fn($p) => [
        'id' => (int)$p['id'], 'name' => $p['name'], 'price' => effective_price($p),
        'old_price' => on_sale($p) ? (int)$p['price'] : null, 'off' => discount_pct($p),
        'image' => img_url($p['image'] ?? null), 'avail' => sellable($p),
        'bundle' => (bool)(int)$p['is_bundle'], 'has_options' => isset($withOpts[$p['id']]),
    ], $list);
}

function customer_out(array $c): array
{
    return ['name' => $c['name'], 'phone' => $c['phone'], 'address' => (string)$c['address'],
        'zone_id' => $c['zone_id'] ? (int)$c['zone_id'] : null, 'points' => points_on() ? (int)$c['points'] : null];
}

/** أصناف الطلب مع ما يلزم لإعادة طلبها أو تقييمها */
function order_items_out(array $o): array
{
    $done = $o['status'] === 'delivered' ? array_map('intval', array_column(rows('SELECT product_id FROM reviews WHERE order_id = ?', [$o['id']]), 'product_id')) : [];
    return array_map(fn($i) => [
        'name' => $i['name'], 'options' => (string)$i['options'], 'qty' => (int)$i['qty'], 'total' => (int)$i['line_total'],
        'pid' => $i['product_id'] ? (int)$i['product_id'] : null, 'vals' => array_map('intval', array_values(array_filter(explode(',', (string)$i['option_ids'])))),
        'can_review' => $o['status'] === 'delivered' && $i['product_id'] && !in_array((int)$i['product_id'], $done, true),
    ], rows('SELECT name, options, option_ids, product_id, qty, line_total FROM order_items WHERE order_id = ? ORDER BY id', [$o['id']]));
}

/** مختارات لها صور ومتوفرة من كل قسم، حتى تبدأ الرئيسية بمنتجات يراها الزبون */
function home_picks(array $categories): array
{
    $by = [];
    foreach (rows('SELECT p.*, i.path AS image FROM product_images i JOIN products p ON p.id = i.product_id WHERE p.active = 1 ORDER BY p.id DESC, i.sort, i.id') as $p) {
        $by[(int)$p['category_id']][(int)$p['id']] ??= $p;
    }
    $out = [];
    foreach ($categories as $c) {
        $list = array_filter($by[(int)$c['id']] ?? [], fn($p) => sellable($p) > 0);
        if (count($list) >= 3) $out[] = ['id' => (int)$c['id'], 'name' => $c['name'], 'items' => product_cards(array_slice(array_values($list), 0, 8))];
        if (count($out) === 5) break;
    }
    return $out;
}

function order_out(array $o): array
{
    return [
        'number' => $o['number'], 'status' => $o['status'], 'status_label' => status_label($o['status']), 'created_at' => substr((string)$o['created_at'], 0, 16),
        'subtotal' => (int)$o['subtotal'], 'discount' => (int)$o['discount'], 'points_discount' => (int)$o['points_discount'],
        'delivery_fee' => (int)$o['delivery_fee'], 'total' => (int)$o['total'], 'currency' => $o['currency'], 'rate' => (float)$o['rate'],
        'payment' => $o['payment'], 'payment_label' => PAYMENT_METHODS[$o['payment']] ?? $o['payment'],
        'payment_status_label' => PAYMENT_STATUSES[$o['payment_status']] ?? '',
        'name' => $o['name'], 'phone' => $o['phone'], 'zone' => (string)$o['zone_name'], 'address' => (string)$o['address'],
        'items' => order_items_out($o),
        'whatsapp_url' => $o['payment'] === 'whatsapp' ? wa_link(order_wa_text($o)) : null,
    ];
}

/** طرق الدفع المتاحة. التحويل يُخفى حتى تُكتب حسابات التحويل الحقيقية في الإعدادات */
function app_payments(): array
{
    $desc = ['cod' => 'ادفع نقداً عند استلام الطلب.', 'transfer' => 'حوّل المبلغ ثم أرفق صورة الإيصال.', 'whatsapp' => 'يُحفظ طلبك ثم ترسل تفاصيله إلى واتساب المتجر لتأكيده.'];
    $w = trim((string)setting('wallets', ''));
    $out = [];
    foreach ($desc as $k => $d) {
        if (setting('pay_' . $k, '1') !== '1') continue;
        if ($k === 'transfer' && ($w === '' || str_contains($w, '...'))) continue;
        $out[$k] = ['key' => $k, 'label' => PAYMENT_METHODS[$k], 'desc' => $d];
    }
    return $out;
}

/** يبني السلة من طلب التطبيق ويرجع [الملخص، تنبيهات، خطأ الكوبون] */
function app_cart(): array
{
    $items = $GLOBALS['BODY']['items'] ?? [];
    if (!is_array($items) || count($items) > 100) fail('السلة غير صحيحة.');
    $cart = [];
    foreach ($items as $it) {
        if (!is_array($it)) continue;
        $pid = (int)($it['pid'] ?? 0);
        $vals = array_values(array_unique(array_map('intval', array_filter((array)($it['vals'] ?? []), 'is_numeric'))));
        $qty = min(9999, (int)($it['qty'] ?? 0));
        if ($pid < 1 || $qty < 1) continue;
        $k = cart_key($pid, $vals);
        $cart[$k] = ['pid' => $pid, 'vals' => $vals, 'qty' => ($cart[$k]['qty'] ?? 0) + $qty];
    }
    $warn = [];
    foreach ($cart as $k => $c) {
        $p = row('SELECT * FROM products WHERE id = ?', [$c['pid']]);
        if (!$p || !(int)$p['active'] || effective_price($p) < 1) {
            $warn[] = $p ? 'أزلنا «' . $p['name'] . '» من السلة لأنه لم يعد متاحاً.' : 'أزلنا منتجاً لم يعد متاحاً.';
            unset($cart[$k]);
        }
    }
    $asked = $cart;
    $_SESSION['cart'] = $cart;
    $lines = cart_lines();
    foreach ($_SESSION['flash'] ?? [] as $f) $warn[] = $f[1];
    foreach ($lines as $l) if ($l['qty'] < $asked[$l['key']]['qty']) $warn[] = 'المتاح من «' . $l['product']['name'] . '» ' . $l['qty'] . ' فقط.';
    $sold = count($asked) - count($lines) - count($_SESSION['flash'] ?? []);
    if ($sold > 0) $warn[] = 'تغيّرت خيارات بعض المنتجات فأزلناها من السلة، أضفها من جديد.';

    $cErr = null;
    $code = mb_strtoupper(body('coupon', 50));
    if ($code !== '') {
        [$c, , $cErr] = coupon_check($code, array_sum(array_column($lines, 'total')));
        if ($c) $_SESSION['coupon'] = $c['code'];
    }
    $pickup = body('delivery_type') === 'pickup';
    $s = cart_summary($pickup ? null : ((int)body('zone_id') ?: null), !empty($GLOBALS['BODY']['use_points']));
    return [$s, array_values(array_unique($warn)), $cErr];
}

function quote_out(array $s, array $warn, ?string $cErr): array
{
    return [
        'lines' => array_map(fn($l) => ['pid' => (int)$l['product']['id'], 'vals' => array_map(fn($v) => (int)$v['id'], $l['values']), 'name' => $l['product']['name'],
            'options' => $l['options'], 'unit' => $l['unit'], 'qty' => $l['qty'], 'avail' => $l['avail'], 'total' => $l['total'], 'image' => img_url($l['image'])], $s['lines']),
        'subtotal' => $s['subtotal'], 'discount' => $s['discount'], 'coupon' => $s['coupon']['code'] ?? null, 'coupon_error' => $cErr,
        'fee' => $s['fee'], 'zone' => $s['zone']['name'] ?? null, 'free_over' => $s['free_over'],
        'points_avail' => $s['points_avail'], 'points_value' => $s['points_avail'] * point_value(), 'points_discount' => $s['points_discount'],
        'total' => $s['total'], 'warnings' => $warn,
    ];
}

/* ---------- رمز التحقق: حالته في قاعدة البيانات بدل الجلسة ---------- */
function otp_key(string $phone): string
{
    return hash('sha256', $phone . '|' . (string)($_SERVER['HTTP_X_DEVICE'] ?? ''));
}

function otp_load(string $phone): void
{
    $v = val('SELECT v FROM app_otp WHERE k = ? AND t > ?', [otp_key($phone), time() - 7200]);
    foreach ((array)json_decode((string)$v, true) as $k => $x) $_SESSION[$k] = $x;
}

function otp_save(string $phone): void
{
    q('DELETE FROM app_otp WHERE k = ? OR t < ?', [otp_key($phone), time() - 7200]);
    insert('app_otp', ['k' => otp_key($phone), 'v' => json_encode(array_intersect_key($_SESSION, ['otp' => 1, 'otp_hist' => 1, 'otp_ok' => 1])), 't' => time()]);
}

switch ((string)($_GET['r'] ?? '')) {

    /* ---------- التصفح ---------- */
    case 'config':
        $phones = [];
        foreach (['phone_orders' => ['الطلبات', '785566941'], 'phone_service' => ['خدمة العملاء', '785566942'], 'phone_main' => ['الرقم العام', '785566940'],
            'phone_returns' => ['المرتجعات والاستبدال', '785566945'], 'phone_complaints' => ['الشكاوى والملاحظات', '785566943']] as $k => [$lbl, $def]) {
            if (($n = trim((string)setting($k, $def))) !== '') $phones[] = ['label' => $lbl, 'number' => $n];
        }
        $pay = app_payments();
        out(['ok' => true,
            'store' => setting('store_name', 'بن ياسين'), 'site' => site_url('/'), 'whatsapp' => preg_replace('/\D/', '', (string)setting('whatsapp', '967785566941')),
            'phones' => $phones, 'currency' => setting('default_currency', 'YER') === 'SAR' ? 'SAR' : 'YER', 'sar_rate' => sar_rate(),
            'payments' => array_values($pay), 'wallets' => isset($pay['transfer']) ? trim((string)setting('wallets', '')) : '',
            'zones' => array_map(fn($z) => ['id' => (int)$z['id'], 'name' => $z['name'], 'fee' => (int)$z['fee']], zones()),
            'branches' => array_map(fn($b) => ['id' => (int)$b['id'], 'name' => $b['name'], 'address' => (string)$b['address']], rows('SELECT * FROM branches WHERE active = 1 AND pickup = 1 ORDER BY sort, name')),
            'free_over' => (int)setting('free_shipping_over', '0'), 'otp_required' => otp_required(),
            'points' => points_on() ? ['value' => point_value(), 'per_1000' => (int)setting('points_per_1000', '10')] : null,
            'assistant' => sitt_on() ? ['ai' => sitt_ai_on()] : null, // «ست البيت»
            'pages' => footer_pages(), 'security_note' => setting('security_note', 'لا نطلب أبداً بيانات البطاقة أو رمز التحقق عبر الهاتف أو الواتساب.'),
        ]);

    case 'home':
        $promo = setting('promo_code', '') !== '' ? ['code' => setting('promo_code'), 'title' => setting('promo_title', 'خصم على أول طلب'), 'text' => setting('promo_text', 'استخدم الكود عند إتمام الطلب')] : null;
        out(['ok' => true,
            'hero' => ['title' => setting('hero_title', 'بيتك أسهل'), 'title2' => setting('hero_title2', 'مع بن ياسين'),
                'text' => setting('hero_text', 'أدوات المطبخ والتنظيف والتخزين والتقديم، بجودة تدوم وأسعار تناسبك، وتوصل لباب بيتك.')],
            'promo' => $promo,
            'categories' => array_values(array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name'], 'count' => (int)$c['n']], array_filter(categories(), fn($c) => (int)$c['n'] > 0))),
            'sale' => product_cards(list_products(['sale' => 1], 10)), 'bundles' => product_cards(list_products(['bundle' => 1], 10)),
            'featured' => product_cards(list_products(['featured' => 1], 10)), 'latest' => product_cards(list_products([], 12)),
            'picks' => home_picks(categories()),
        ]);

    case 'products':
        if (isset($_GET['ids'])) {
            $ids = array_slice(array_values(array_filter(array_map('intval', explode(',', (string)$_GET['ids'])), fn($i) => $i > 0)), 0, 200);
            $list = $ids ? rows('SELECT p.*, (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY i.sort, i.id LIMIT 1) AS image
                FROM products p WHERE p.active = 1 AND p.id IN (' . implode(',', $ids) . ')') : [];
            out(['ok' => true, 'items' => product_cards($list), 'page' => 1, 'pages' => 1, 'total' => count($list)]);
        }
        $f = ['category' => int_in('c'), 'q' => mb_substr((string)input('q'), 0, 80), 'sort' => (string)input('sort'), 'sale' => input('sale') === '1', 'bundle' => input('bundle') === '1'];
        $pg = paginate(list_products($f, 0, 0, true), 24);
        out(['ok' => true, 'items' => product_cards(list_products($f, $pg['per'], $pg['offset'])), 'page' => $pg['page'], 'pages' => $pg['pages'], 'total' => $pg['total']]);

    case 'product':
        $p = row('SELECT * FROM products WHERE id = ? AND active = 1', [int_in('id')]);
        if (!$p) fail('المنتج غير متاح.', 404);
        $id = (int)$p['id'];
        $imgs = array_map(fn($i) => img_url($i['path']), product_images($id));
        out(['ok' => true] + product_cards([$p + ['image' => null]])[0] + [
            'images' => $imgs, 'description' => trim((string)$p['description']), 'sale_ends' => on_sale($p) && $p['sale_ends'] ? substr($p['sale_ends'], 0, 10) : null,
            'url' => site_url('/index.php?p=product&id=' . $id),
            'options' => array_map(fn($o) => ['name' => $o['name'], 'values' => array_map(fn($v) => ['id' => (int)$v['id'], 'value' => $v['value'], 'diff' => (int)$v['price_diff'],
                'stock' => $v['stock'] === null ? null : (int)$v['stock']], $o['values'])], product_options($id)),
            'bundle_items' => (int)$p['is_bundle'] ? array_map(fn($b) => ['id' => (int)$b['id'], 'name' => $b['name'], 'qty' => (int)$b['qty']], bundle_items($id)) : [],
            'rating' => product_rating($id),
            'reviews' => array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'], 'rating' => (int)$r['rating'], 'body' => (string)$r['body'], 'photo' => img_url($r['photo']), 'date' => substr((string)$r['created_at'], 0, 10)],
                rows('SELECT * FROM reviews WHERE product_id = ? AND approved = 1 ORDER BY id DESC LIMIT 20', [$id])),
            'related' => $p['category_id'] ? product_cards(array_slice(array_values(array_filter(list_products(['category' => $p['category_id']], 9), fn($r) => (int)$r['id'] !== $id)), 0, 8)) : [],
        ]);

    case 'page':
        $pg = row('SELECT * FROM pages WHERE slug = ? AND active = 1', [(string)input('s')]);
        if (!$pg) fail('الصفحة غير موجودة.', 404);
        out(['ok' => true, 'title' => $pg['title'], 'body' => page_body($pg), 'updated_at' => substr((string)$pg['updated_at'], 0, 10)]);

    case 'notify_me':
        need_post();
        $ph = normalize_phone(body('phone', 30));
        $pid = (int)body('product_id');
        if (!valid_phone($ph) || !row('SELECT id FROM products WHERE id = ? AND active = 1', [$pid])) fail('اكتب رقم جوال صحيح.');
        if (hit_limit('notify:' . client_ip(), 30, 3600)) fail('محاولات كثيرة، حاول بعد قليل.', 429);
        if (!row('SELECT id FROM stock_alerts WHERE product_id = ? AND phone = ? AND notified_at IS NULL', [$pid, $ph])) insert('stock_alerts', ['product_id' => $pid, 'phone' => $ph, 'created_at' => now()]);
        out(['ok' => true]);

    /* ---------- السلة والطلب ---------- */
    case 'quote':
        need_post();
        [$s, $warn, $cErr] = app_cart();
        out(['ok' => true] + quote_out($s, $warn, $cErr));

    case 'otp':
        need_post();
        if (!otp_required()) fail('رمز التحقق غير مطلوب.');
        $ph = normalize_phone(body('phone', 30));
        if (hit_limit('otp:' . client_ip(), 15, 3600) || hit_limit('otp:' . $ph, 5, 3600)) fail('طلبت رموزاً كثيرة، حاول بعد ساعة.', 429);
        otp_load($ph);
        [$good, $er] = otp_send($ph);
        otp_save($ph);
        $good ? out(['ok' => true, 'msg' => 'أرسلنا رمزاً من 4 أرقام إلى جوالك.']) : fail($er);

    case 'order':
        need_post();
        // التطبيق يعيد الطلب بنفس المعرّف إذا انقطع الاتصال، فلا يتكرر الطلب
        $rid = body('request_id', 40);
        if (!preg_match('/^[a-f0-9]{32}$/', $rid)) fail('بيانات غير صحيحة.', 400);
        $rid = 'app:' . $rid;
        $dup = row('SELECT * FROM orders WHERE session_key = ?', [$rid]);
        if ($dup) out(['ok' => true, 'order' => order_out($dup)]);
        if (hit_limit('order:' . client_ip(), 40, 3600)) fail('محاولات كثيرة، حاول بعد قليل.', 429);

        [$s, $warn, $cErr] = app_cart();
        if ($cErr) fail($cErr, 422, ['quote' => quote_out($s, $warn, $cErr)]);
        if (!$s['lines']) fail('سلتك فارغة.', 409, ['quote' => quote_out($s, $warn, null)]);
        // لا نؤكد طلباً يختلف عمّا رآه العميل
        if ($warn || (int)body('expected_total') !== $s['total']) fail('تغيّرت الأسعار أو الكميات. راجع السلة ثم أكّد الطلب.', 409, ['quote' => quote_out($s, $warn, null)]);

        $c = customer();
        $pickup = body('delivery_type') === 'pickup';
        $d = ['name' => body('name', 120), 'phone' => normalize_phone(body('phone', 30)), 'address' => body('address'), 'notes' => body('notes'), 'payment' => body('payment')];
        if (mb_strlen($d['name']) < 2) fail('اكتب الاسم.');
        if (!valid_phone($d['phone'])) fail('رقم الجوال غير صحيح.');
        $branch = $pickup ? row('SELECT * FROM branches WHERE id = ? AND active = 1 AND pickup = 1', [(int)body('branch_id')]) : null;
        if ($pickup && !$branch) fail('اختر الفرع الذي ستستلم منه.');
        if (!$pickup && !$s['zone']) fail('اختر منطقة التوصيل.');
        if (!$pickup && mb_strlen($d['address']) < 5) fail('اكتب العنوان بالتفصيل.');
        if (!isset(app_payments()[$d['payment']])) fail('اختر طريقة الدفع.');

        $verified = 0;
        if (otp_required()) {
            otp_load($d['phone']);
            if (($_SESSION['otp_ok'] ?? '') !== $d['phone']) {
                [$good, $er] = otp_verify($d['phone'], body('otp_code', 10));
                otp_save($d['phone']);
                if (!$good) fail($er, 422, ['field' => 'otp']);
            }
            $verified = 1;
        }
        $receipt = null;
        if ($d['payment'] === 'transfer') {
            $receipt = upload_image($_FILES['receipt'] ?? [], 'receipts');
            if (!$receipt) fail('أرفق صورة إيصال التحويل (JPG أو PNG، حتى 6 ميجابايت).');
        }
        if ($pickup) {
            $s['zone'] = ['id' => null, 'name' => 'استلام من الفرع: ' . $branch['name']];
            $d['address'] = $d['address'] ?: 'استلام من ' . $branch['name'];
        }
        [$oid, $err] = place_order($d + ['customer_id' => $c['id'] ?? null, 'receipt' => $receipt, 'phone_verified' => $verified, 'session_key' => $rid, 'source' => 'app',
            'currency' => body('currency') === 'SAR' ? 'SAR' : 'YER', 'delivery_type' => $pickup ? 'pickup' : 'delivery', 'branch_id' => $branch['id'] ?? null,
            'log_note' => 'تم إنشاء الطلب من تطبيق الجوال'], $s);
        if ($err) {
            if ($receipt) @unlink(ROOT . '/' . $receipt);
            fail($err, 409);
        }
        if ($verified) { unset($_SESSION['otp_ok']); otp_save($d['phone']); }
        if ($c && !$pickup && (!$c['address'] || !$c['zone_id'])) update('customers', ['address' => $d['address'], 'zone_id' => $s['zone']['id']], (int)$c['id']);
        notify_new_order($oid);
        order_status_notify($oid, 'new');
        delivery_auto($oid, true);
        out(['ok' => true, 'order' => order_out(row('SELECT * FROM orders WHERE id = ?', [$oid]))]);

    case 'track':
        need_post();
        if (hit_limit('track:' . client_ip(), 60)) fail('محاولات كثيرة، حاول بعد قليل.', 429);
        $ph = normalize_phone(body('phone', 30));
        $o = $ph !== '' ? row('SELECT * FROM orders WHERE number = ? AND phone = ?', [mb_strtoupper(body('number', 30)), $ph]) : null;
        $o ? out(['ok' => true, 'order' => order_out($o)]) : fail('لم نجد طلباً بهذه البيانات.', 404);

    case 'assistant':
        need_post();
        if (!sitt_on()) fail('المساعد غير متاح الآن.', 404);
        // ai = false لمن لم يوافق في التطبيق على إرسال كلامه إلى خدمة الذكاء
        [$code, $reply, $items] = sitt_answer(body('q', 400), $_FILES['photo'] ?? null, is_array($BODY['h'] ?? null) ? $BODY['h'] : [],
            'app:' . mb_substr((string)($_SERVER['HTTP_X_DEVICE'] ?? ''), 0, 64) . '|' . client_ip(), ($BODY['ai'] ?? false) === true);
        $code === 200 ? out(['ok' => true, 'reply' => $reply, 'items' => product_cards($items)]) : fail($reply, $code);

    case 'review':
        need_post();
        if (hit_limit('review:' . client_ip(), 30, 3600)) fail('محاولات كثيرة، حاول بعد قليل.', 429);
        // صاحب الحساب برمز دخوله، والزائر برقم الجوال المكتوب في الطلب
        $c = customer();
        $ph = normalize_phone(body('phone', 30));
        $o = row('SELECT * FROM orders WHERE number = ?', [mb_strtoupper(body('number', 30))]);
        if (!$o || !(($c && (int)$o['customer_id'] === (int)$c['id']) || ($ph !== '' && $ph === $o['phone']))) fail('لم نجد طلباً بهذه البيانات.', 404);
        $pid = (int)body('product_id');
        $rating = (int)body('rating');
        if ($o['status'] !== 'delivered' || !row('SELECT id FROM order_items WHERE order_id = ? AND product_id = ?', [$o['id'], $pid])) fail('يمكنك التقييم بعد استلام المنتج.');
        if ($rating < 1 || $rating > 5) fail('اختر عدد النجوم.');
        if (row('SELECT id FROM reviews WHERE order_id = ? AND product_id = ?', [$o['id'], $pid])) fail('قيّمت هذا المنتج مسبقاً، شكراً لك.');
        insert('reviews', ['product_id' => $pid, 'order_id' => $o['id'], 'customer_id' => $o['customer_id'], 'name' => mb_substr($o['name'], 0, 60),
            'rating' => $rating, 'body' => body('body', 1000), 'photo' => null, 'approved' => setting('reviews_auto', '0') === '1' ? 1 : 0, 'created_at' => now()]);
        out(['ok' => true, 'order' => order_out($o)]);

    /* ---------- الحساب ---------- */
    case 'register':
        need_post();
        if (hit_limit('register:' . client_ip(), 20, 3600)) fail('محاولات كثيرة، حاول بعد قليل.', 429);
        $name = body('name', 120);
        $phone = normalize_phone(body('phone', 30));
        $pass = (string)($BODY['password'] ?? '');
        if (mb_strlen($name) < 2) fail('اكتب الاسم.');
        if (!valid_phone($phone)) fail('رقم الجوال غير صحيح.');
        if (mb_strlen($pass) < 6) fail('كلمة المرور 6 أحرف على الأقل.');
        if (row('SELECT id FROM customers WHERE phone = ?', [$phone])) fail('هذا الرقم مسجل مسبقاً، سجّل الدخول.');
        $id = insert('customers', ['name' => $name, 'phone' => $phone, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'created_at' => now()]);
        out(['ok' => true, 'token' => app_token_create($id), 'customer' => customer_out(row('SELECT * FROM customers WHERE id = ?', [$id]))]);

    case 'login':
        need_post();
        $phone = normalize_phone(body('phone', 30));
        if (hit_limit('login:' . $phone, 8) || hit_limit('login:' . client_ip(), 60)) fail('محاولات كثيرة، حاول بعد 10 دقائق.', 429);
        $u = row('SELECT * FROM customers WHERE phone = ?', [$phone]);
        if (!$u || !password_verify((string)($BODY['password'] ?? ''), $u['password_hash'])) fail('رقم الجوال أو كلمة المرور غير صحيحة.');
        out(['ok' => true, 'token' => app_token_create((int)$u['id']), 'customer' => customer_out($u)]);

    case 'logout':
        need_post();
        q('DELETE FROM app_tokens WHERE token_hash = ?', [hash('sha256', $TOKEN)]);
        out(['ok' => true]);

    case 'me':
        out(['ok' => true, 'customer' => customer_out(need_customer())]);

    case 'profile':
        need_post();
        $c = need_customer();
        $z = (int)body('zone_id');
        update('customers', ['name' => body('name', 120) ?: $c['name'], 'address' => body('address'), 'zone_id' => $z && row('SELECT id FROM zones WHERE id = ?', [$z]) ? $z : null], (int)$c['id']);
        out(['ok' => true, 'customer' => customer_out(row('SELECT * FROM customers WHERE id = ?', [$c['id']]))]);

    case 'password':
        need_post();
        $c = need_customer();
        if (hit_limit('pw:' . $c['id'], 8)) fail('محاولات كثيرة، حاول بعد 10 دقائق.', 429);
        if (!password_verify((string)($BODY['password'] ?? ''), $c['password_hash'])) fail('كلمة المرور الحالية غير صحيحة.');
        $np = (string)($BODY['new_password'] ?? '');
        if (mb_strlen($np) < 6) fail('كلمة المرور الجديدة 6 أحرف على الأقل.');
        update('customers', ['password_hash' => password_hash($np, PASSWORD_DEFAULT)], (int)$c['id']);
        q('DELETE FROM app_tokens WHERE customer_id = ? AND token_hash <> ?', [$c['id'], hash('sha256', $TOKEN)]);
        out(['ok' => true]);

    case 'delete_account':
        need_post();
        $c = need_customer();
        if (hit_limit('pw:' . $c['id'], 8)) fail('محاولات كثيرة، حاول بعد 10 دقائق.', 429);
        if (!password_verify((string)($BODY['password'] ?? ''), $c['password_hash'])) fail('كلمة المرور غير صحيحة.');
        delete_customer($c);
        out(['ok' => true]);

    case 'orders':
        $c = need_customer();
        out(['ok' => true, 'orders' => array_map(fn($o) => ['number' => $o['number'], 'status' => $o['status'], 'status_label' => status_label($o['status']),
            'created_at' => substr((string)$o['created_at'], 0, 16), 'total' => (int)$o['total'], 'currency' => $o['currency'], 'rate' => (float)$o['rate']],
            rows('SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC LIMIT 200', [$c['id']]))]);

    case 'order_view':
        $c = need_customer();
        $o = row('SELECT * FROM orders WHERE number = ? AND customer_id = ?', [(string)input('n'), $c['id']]);
        $o ? out(['ok' => true, 'order' => order_out($o)]) : fail('الطلب غير موجود.', 404);

    default:
        fail('مسار غير معروف.', 404);
}
