<?php
/*
 * واجهة المتاجر الشريكة: تعرض منتجاتنا في تطبيقات ومتاجر أخرى وتستقبل الطلبات منها.
 * المفتاح في الترويسة X-Api-Key (أو Authorization: Bearer)، ويُنشأ من لوحة التحكم ← المتاجر الشريكة.
 * فتح الرابط بلا r يعرض دليل المبرمج.
 *
 *  GET  ?r=store | categories | zones | products | product&id=
 *  POST ?r=quote | order | cancel
 *  GET  ?r=order&number= (أو &ref=) | orders
 */
define('NO_SESSION', true);
require __DIR__ . '/inc/bootstrap.php';
$_SESSION = [];

if (!is_post() && !isset($_GET['r'])) {
    header('Content-Type: text/html; charset=utf-8');
    render('partner_docs');
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(array $d, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** $error رمز ثابت يعتمد عليه برنامج الشريك، و$msg للعرض */
function fail(string $error, string $msg, int $code = 422, array $extra = []): never
{
    out(['ok' => false, 'error' => $error, 'message' => $msg] + $extra, $code);
}

set_exception_handler(function (Throwable $e) {
    error_log('partner-api: ' . $e);
    fail('server_error', 'حدث خطأ في المتجر، حاول بعد قليل.', 500);
});

/* ---------- المصادقة ---------- */
$key = trim((string)($_SERVER['HTTP_X_API_KEY'] ?? ''));
if ($key === '' && preg_match('/^Bearer\s+(\S+)$/i', (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''), $m)) $key = $m[1];
$P = partner_by_key($key) ?? fail('bad_key', 'المفتاح غير صحيح.', 401);
if (!(int)$P['active']) fail('disabled', 'أوقف المتجر هذا الربط.', 403);
$PID = (int)$P['id'];
if (hit_limit("partner:$PID", 300, 60)) {
    header('Retry-After: 60');
    fail('rate_limited', 'طلبات كثيرة، الحد 300 في الدقيقة.', 429);
}
if ((string)$P['last_seen'] < date('Y-m-d H:i:s', time() - 300)) update('partners', ['last_seen' => now()], $PID);

$BODY = [];
if (is_post()) {
    $BODY = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($BODY)) fail('bad_json', 'أرسل البيانات بصيغة JSON.', 400);
}

function body(string $k, int $max = 500): string
{
    $v = $GLOBALS['BODY'][$k] ?? '';
    return is_scalar($v) ? mb_substr(trim((string)$v), 0, $max) : '';
}

function need_post(): void
{
    if (!is_post()) fail('use_post', 'استخدم POST.', 405);
}

/* ---------- تحويل البيانات ---------- */
const SELLABLE = 'p.active = 1 AND p.price > 0'; // المنتج بلا سعر لا يُعرض عند الشركاء

function product_out(array $p): array
{
    $id = (int)$p['id'];
    return [
        'id' => $id, 'sku' => $p['sku'], 'barcode' => $p['barcode'], 'name' => $p['name'], 'description' => trim((string)$p['description']),
        'category_id' => $p['category_id'] ? (int)$p['category_id'] : null, 'category' => $p['cat'],
        'price' => effective_price($p), 'old_price' => on_sale($p) ? (int)$p['price'] : null, 'currency' => 'YER', 'available' => available_qty($p, []),
        'images' => array_map(fn($i) => site_url('/' . $i['path']), product_images($id)),
        'options' => array_map(fn($o) => ['name' => $o['name'], 'values' => array_map(fn($v) => ['id' => (int)$v['id'], 'value' => $v['value'],
            'price_diff' => (int)$v['price_diff'], 'available' => available_qty($p, [$v])], $o['values'])], product_options($id)),
        'url' => site_url('/index.php?p=product&id=' . $id),
    ];
}

/** يسعّر الأصناف والتوصيل من قاعدة البيانات. أي صنف غير متاح يوقف الطلب كله مع بيان السبب */
function partner_summary(): array
{
    $items = $GLOBALS['BODY']['items'] ?? null;
    if (!is_array($items) || !$items || count($items) > 100) fail('bad_items', 'أرسل items وفيها من صنف إلى 100 صنف.');
    $want = [];
    foreach (array_values($items) as $n => $it) {
        $bad = fn(string $e, string $m, array $x = []) => fail($e, $m, 422, ['item' => $n] + $x);
        if (!is_array($it)) $bad('bad_items', 'صيغة الصنف غير صحيحة.');
        $qty = filter_var($it['qty'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999]]);
        if ($qty === false) $bad('bad_qty', 'الكمية غير صحيحة.');
        $pid = filter_var($it['product_id'] ?? null, FILTER_VALIDATE_INT);
        $p = $pid ? row('SELECT p.* FROM products p WHERE p.id = ? AND ' . SELLABLE, [$pid]) : null;
        if (!$p) $bad('product_unavailable', 'المنتج غير متاح.');
        $vals = array_values(array_unique(array_map('intval', array_filter((array)($it['options'] ?? []), 'is_numeric'))));
        $k = cart_key((int)$p['id'], $vals);
        $want[$k] = ['pid' => (int)$p['id'], 'vals' => $vals, 'qty' => ($want[$k]['qty'] ?? 0) + $qty, 'n' => $n];
    }
    $lines = [];
    foreach ($want as $w) {
        [$l, $err] = build_lines([$w]);
        // قيمة واحدة لكل خيار، لا قيمتان من الخيار نفسه
        if (!$err && count(array_unique(array_column($l[0]['values'], 'option_id'))) !== count($l[0]['values'])) $err = 'اختر قيمة واحدة لكل خيار.';
        if ($err) fail('bad_options', $err, 422, ['item' => $w['n']]);
        if ($l[0]['qty'] > $l[0]['avail']) fail('out_of_stock', 'المتاح من «' . $l[0]['product']['name'] . '» ' . $l[0]['avail'] . ' فقط.', 409, ['item' => $w['n'], 'available' => $l[0]['avail']]);
        $lines[] = $l[0];
    }
    $zone = row('SELECT * FROM zones WHERE id = ? AND active = 1', [(int)body('zone_id')]) ?? fail('bad_zone', 'اختر منطقة توصيل من r=zones.');
    $sub = array_sum(array_column($lines, 'total'));
    $free = (int)setting('free_shipping_over', '0');
    $fee = $free > 0 && $sub >= $free ? 0 : (int)$zone['fee'];
    return ['lines' => $lines, 'subtotal' => $sub, 'coupon' => null, 'discount' => 0, 'zone' => $zone, 'fee' => $fee, 'total' => $sub + $fee];
}

function quote_out(array $s): array
{
    return ['currency' => 'YER', 'subtotal' => $s['subtotal'], 'delivery_fee' => $s['fee'], 'total' => $s['total'],
        'items' => array_map(fn($l) => ['product_id' => (int)$l['product']['id'], 'name' => $l['product']['name'], 'options' => $l['options'],
            'price' => $l['unit'], 'qty' => $l['qty'], 'total' => $l['total']], $s['lines'])];
}

/** طلب يخص هذا الشريك وحده، برقمنا أو برقمه */
function partner_order(string $number, string $ref): ?array
{
    global $PID;
    $sql = 'SELECT o.*, l.ref AS partner_ref FROM partner_orders l JOIN orders o ON o.id = l.order_id WHERE l.partner_id = ? AND ';
    if ($number !== '') return row($sql . 'o.number = ?', [$PID, mb_strtoupper($number)]);
    return $ref !== '' ? row($sql . 'l.ref_hash = ?', [$PID, ref_hash($ref)]) : null;
}

function ref_hash(string $ref): string
{
    return hash('sha256', 'partner|' . $GLOBALS['PID'] . '|' . $ref);
}

switch ((string)($_GET['r'] ?? '')) {

    case 'store':
        out(['ok' => true, 'store' => setting('store_name', 'بن ياسين'), 'site' => site_url('/'), 'logo' => site_url('/assets/img/icon-512.png'), 'partner' => $P['name'],
            'currency' => 'YER', 'sar_rate' => sar_rate(), 'commission_pct' => (int)$P['commission'], 'can_order' => (bool)(int)$P['can_order'],
            'free_delivery_over' => (int)setting('free_shipping_over', '0') ?: null, 'phone' => setting('phone_service', '785566942')]);

    case 'categories':
        out(['ok' => true, 'items' => array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name'], 'products' => (int)$c['n']],
            rows('SELECT c.id, c.name, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND ' . SELLABLE . ') n FROM categories c WHERE c.active = 1 ORDER BY c.sort, c.name'))]);

    case 'zones':
        out(['ok' => true, 'items' => array_map(fn($z) => ['id' => (int)$z['id'], 'name' => $z['name'], 'fee' => (int)$z['fee']], zones())]);

    case 'products':
        $w = SELLABLE; $a = [];
        if ($c = int_in('category')) { $w .= ' AND p.category_id = ?'; $a[] = $c; }
        if (($s = mb_substr((string)input('q'), 0, 80)) !== '') { $w .= ' AND (p.name LIKE ? OR p.sku = ? OR p.barcode = ?)'; array_push($a, "%$s%", $s, $s); }
        $per = min(100, max(1, int_in('per', 50)));
        $total = (int)val("SELECT COUNT(*) FROM products p WHERE $w", $a);
        $page = max(1, int_in('page', 1));
        $list = rows("SELECT p.*, c.name AS cat FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $w ORDER BY p.id LIMIT $per OFFSET " . ($page - 1) * $per, $a);
        out(['ok' => true, 'page' => $page, 'pages' => (int)ceil($total / $per), 'total' => $total, 'items' => array_map('product_out', $list)]);

    case 'product':
        $p = row('SELECT p.*, c.name AS cat FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND ' . SELLABLE, [int_in('id')]);
        $p ? out(['ok' => true, 'product' => product_out($p)]) : fail('not_found', 'المنتج غير متاح.', 404);

    case 'quote':
        need_post();
        out(['ok' => true, 'quote' => quote_out(partner_summary())]);

    case 'order':
        if (!is_post()) {
            $o = partner_order((string)input('number'), (string)input('ref'));
            $o ? out(['ok' => true, 'order' => partner_order_out($o, $o['partner_ref'])]) : fail('not_found', 'الطلب غير موجود.', 404);
        }
        if (!(int)$P['can_order']) fail('orders_disabled', 'هذا الربط للعرض فقط، ولا يقبل الطلبات.', 403);
        $ref = body('ref', 100);
        if (!preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $ref)) fail('bad_ref', 'أرسل ref: رقم الطلب عندك، حتى 64 من الحروف الإنجليزية والأرقام و _ . -');

        // الطلب نفسه إذا أُعيد إرساله بعد انقطاع الاتصال يرجع كما هو ولا يتكرر
        $h = ref_hash($ref);
        $again = function () use ($h, $ref, $P): void {
            $l = row('SELECT * FROM partner_orders WHERE ref_hash = ?', [$h]);
            if (!$l) return;
            $o = $l['order_id'] ? row('SELECT * FROM orders WHERE id = ?', [$l['order_id']]) : null;
            if (!$o && ($o = row('SELECT * FROM orders WHERE session_key = ?', [$h]))) {
                q('UPDATE partner_orders SET order_id = ?, commission = ? WHERE id = ?', [$o['id'], intdiv((int)$o['subtotal'] * (int)$P['commission'], 100), $l['id']]);
            }
            if ($o) out(['ok' => true, 'duplicate' => true, 'order' => partner_order_out($o, $ref)]);
            if ($l['created_at'] > date('Y-m-d H:i:s', time() - 60)) fail('in_progress', 'الطلب نفسه قيد الحفظ، أعد المحاولة بعد دقيقة.', 409);
            q('DELETE FROM partner_orders WHERE id = ? AND order_id IS NULL', [$l['id']]);
        };
        $again();

        if (hit_limit("partner-order:$PID", 300, 3600)) fail('rate_limited', 'طلبات شراء كثيرة، الحد 300 في الساعة.', 429);
        if (setting('pay_cod', '1') !== '1') fail('orders_disabled', 'الدفع عند الاستلام متوقف في المتجر حالياً.', 403);
        $cu = is_array($BODY['customer'] ?? null) ? $BODY['customer'] : [];
        $cf = fn(string $k, int $max) => is_scalar($cu[$k] ?? null) ? mb_substr(trim((string)$cu[$k]), 0, $max) : '';
        $d = ['name' => $cf('name', 120), 'phone' => normalize_phone($cf('phone', 30)), 'address' => $cf('address', 500), 'notes' => body('notes')];
        if (mb_strlen($d['name']) < 2) fail('bad_customer', 'اكتب اسم العميل.', 422, ['field' => 'name']);
        if (!valid_phone($d['phone'])) fail('bad_customer', 'رقم جوال العميل غير صحيح.', 422, ['field' => 'phone']);
        if (mb_strlen($d['address']) < 5) fail('bad_customer', 'اكتب عنوان العميل بالتفصيل.', 422, ['field' => 'address']);
        $s = partner_summary();
        if (!isset($BODY['expected_total']) || (int)body('expected_total') !== $s['total']) fail('total_changed', 'الإجمالي لا يطابق السعر الحالي. اعرض السعر الجديد على العميل ثم أعد الإرسال.', 409, ['quote' => quote_out($s)]);

        try {
            $lid = insert('partner_orders', ['partner_id' => $PID, 'ref' => $ref, 'ref_hash' => $h, 'commission' => intdiv($s['subtotal'] * (int)$P['commission'], 100), 'created_at' => now()]);
        } catch (PDOException $e) {
            $again();
            throw $e;
        }
        [$oid, $err] = place_order($d + ['customer_id' => null, 'payment' => 'cod', 'currency' => 'YER', 'source' => 'partner', 'session_key' => $h,
            'log_note' => 'طلب من المتجر الشريك «' . $P['name'] . '»، رقمه عنده: ' . $ref], $s);
        if ($err) {
            q('DELETE FROM partner_orders WHERE id = ?', [$lid]);
            fail('not_saved', $err, 409);
        }
        update('partner_orders', ['order_id' => $oid], $lid);
        notify_new_order($oid);
        order_status_notify($oid, 'new');
        if (function_exists('delivery_auto')) delivery_auto($oid, true); // الربط مع تطبيقات التوصيل
        out(['ok' => true, 'order' => partner_order_out(row('SELECT * FROM orders WHERE id = ?', [$oid]), $ref)], 201);

    case 'orders':
        $per = 50;
        $page = max(1, int_in('page', 1));
        $total = (int)val('SELECT COUNT(*) FROM partner_orders WHERE partner_id = ? AND order_id IS NOT NULL', [$PID]);
        out(['ok' => true, 'page' => $page, 'pages' => (int)ceil($total / $per), 'total' => $total, 'items' => array_map(fn($o) => partner_order_out($o, $o['partner_ref']),
            rows("SELECT o.*, l.ref AS partner_ref FROM partner_orders l JOIN orders o ON o.id = l.order_id WHERE l.partner_id = ? ORDER BY o.id DESC LIMIT $per OFFSET " . ($page - 1) * $per, [$PID]))]);

    case 'cancel':
        need_post();
        $o = partner_order(body('number', 30), body('ref', 100)) ?? fail('not_found', 'الطلب غير موجود.', 404);
        $oid = (int)$o['id'];
        if (q("UPDATE orders SET status = 'cancelled', updated_at = ? WHERE id = ? AND status = 'new'", [now(), $oid])->rowCount() !== 1) {
            fail('cannot_cancel', 'بدأ المتجر تجهيز الطلب أو أُغلق، فلا يُلغى من هنا. تواصل مع المتجر.', 409, ['status' => $o['status']]);
        }
        restock_order($oid);
        insert('order_log', ['order_id' => $oid, 'status' => 'cancelled', 'note' => 'ألغاه المتجر الشريك «' . $P['name'] . '»', 'admin_id' => null, 'created_at' => now()]);
        on_status_change($oid, 'cancelled');
        out(['ok' => true, 'order' => partner_order_out(row('SELECT * FROM orders WHERE id = ?', [$oid]), $o['partner_ref'])]);

    default:
        fail('unknown_route', 'مسار غير معروف. الدليل: ' . site_url('/partner-api.php'), 404);
}
