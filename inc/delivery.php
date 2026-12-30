<?php
/*
 * تطبيقات وشركات التوصيل الخارجية. لكل تطبيق طريقة ربط واحدة:
 *  - page : صفحة طلبات جاهزة برابط سري (delivery.php)، للشركات التي ليس لديها ربط برمجي
 *  - api  : تطبيق الشركة يقرأ طلباته من delivery-api.php
 *  - push : المتجر يرسل كل طلب فوراً إلى رابط التطبيق
 * في كل الطرق يرى التطبيق الطلبات المسندة إليه فقط، ويحدّث حالتها عبر delivery_report().
 */

const DELIVERY_MODES = [
    'page' => 'صفحة طلبات جاهزة برابط خاص (بدون مبرمج)',
    'api'  => 'التطبيق يقرأ الطلبات من المتجر (API)',
    'push' => 'المتجر يرسل الطلب إلى التطبيق فوراً (Webhook)',
];
const DELIVERY_AUTO = [
    'manual'    => 'يدوياً: أختار الطلب بنفسي',
    'confirmed' => 'تلقائياً عند تأكيد الطلب',
    'preparing' => 'تلقائياً عند بدء التجهيز',
    'new'       => 'تلقائياً فور وصول الطلب',
];
const DELIVERY_STATES = [
    'queued'    => 'بانتظار الإرسال',
    'sending'   => 'جارٍ الإرسال',
    'error'     => 'فشل الإرسال',
    'sent'      => 'ظهر للشركة',
    'accepted'  => 'قبلته الشركة',
    'picked_up' => 'استلمه المندوب',
    'delivered' => 'تم التسليم',
    'failed'    => 'تعذر التسليم',
    'cancelled' => 'أُلغي الإسناد',
];
/** الحالات التي يرسلها التطبيق، وما يقابلها من أسماء شائعة */
const DELIVERY_ALIASES = [
    'accepted'  => ['accepted', 'accept', 'assigned', 'driver_assigned', 'confirmed'],
    'picked_up' => ['picked_up', 'pickedup', 'picked', 'collected', 'in_transit', 'on_the_way', 'out_for_delivery', 'shipped', 'shipping'],
    'delivered' => ['delivered', 'completed', 'complete', 'done'],
    'failed'    => ['failed', 'undelivered', 'delivery_failed', 'returned', 'rejected', 'refused', 'canceled', 'cancelled'],
];
const DELIVERY_MAX_TRIES = 8;

function delivery_new_key(): string
{
    return bin2hex(random_bytes(24));
}

function delivery_apps(bool $onlyActive = true): array
{
    return rows('SELECT * FROM delivery_apps ' . ($onlyActive ? 'WHERE active = 1 ' : '') . 'ORDER BY active DESC, id');
}

function delivery_app_by_key(string $key): ?array
{
    if (!preg_match('/^[a-f0-9]{48}$/', $key)) return null;
    return row('SELECT * FROM delivery_apps WHERE access_key = ? AND active = 1', [$key]);
}

/** الإسناد الحالي للطلب (إن وجد) مع اسم التطبيق */
function delivery_of(int $oid): ?array
{
    return row("SELECT d.*, a.name app, a.mode, a.phone app_phone FROM deliveries d JOIN delivery_apps a ON a.id = d.app_id
                WHERE d.order_id = ? AND d.state <> 'cancelled' ORDER BY d.id DESC LIMIT 1", [$oid]);
}

function delivery_log(int $oid, string $note, ?int $adminId = null): void
{
    insert('order_log', ['order_id' => $oid, 'status' => (string)val('SELECT status FROM orders WHERE id = ?', [$oid]), 'note' => $note, 'admin_id' => $adminId, 'created_at' => now()]);
}

/** المبلغ الذي يحصّله المندوب من العميل */
function delivery_due(array $o): int
{
    return in_array($o['payment_status'], ['paid', 'refunded'], true) ? 0 : (int)$o['total'];
}

/** سبب عدم إمكانية إسناد الطلب، أو null إن كان جاهزاً */
function delivery_blocked(array $o): ?string
{
    if ($o['source'] === 'pos' || $o['delivery_type'] === 'pickup') return 'هذا الطلب لا يحتاج توصيلاً.';
    if (in_array($o['status'], ['delivered', 'cancelled'], true)) return 'الطلب منتهٍ.';
    if ($o['payment_status'] === 'review') return 'راجع إيصال التحويل وحدّد حالة الدفع أولاً، حتى يعرف المندوب هل يحصّل المبلغ.';
    return null;
}

/* ---------- الإسناد ---------- */

/** يسند الطلب إلى تطبيق. يرجع [نجاح، رسالة] */
function delivery_assign(int $oid, int $appId, ?int $adminId = null, bool $later = false): array
{
    $o = row('SELECT * FROM orders WHERE id = ?', [$oid]);
    $a = row('SELECT * FROM delivery_apps WHERE id = ? AND active = 1', [$appId]);
    if (!$o || !$a) return [false, 'اختر تطبيق توصيل مفعّلاً.'];
    if ($why = delivery_blocked($o)) return [false, $why];
    $cur = delivery_of($oid);
    if ($cur && (int)$cur['app_id'] === $appId && $cur['state'] !== 'failed') return [false, 'الطلب مسند إلى هذا التطبيق من قبل.'];
    if ($cur) delivery_unassign($oid, $adminId);
    $push = $a['mode'] === 'push';
    $id = insert('deliveries', ['order_id' => $oid, 'app_id' => $appId, 'state' => $push ? 'queued' : 'sent', 'tries' => 0, 'created_at' => now(), 'updated_at' => now()]);
    if ($o['courier_id'] !== null) update('orders', ['courier_id' => null], $oid);
    delivery_log($oid, 'إسناد إلى تطبيق التوصيل: ' . $a['name'], $adminId);
    if (!$push) return [true, 'ظهر الطلب الآن في ' . $a['name'] . '.'];
    if ($later) { delivery_after_response($id); return [true, 'سيُرسل الطلب إلى ' . $a['name'] . '.']; }
    [$ok, $msg] = delivery_push($id);
    return [$ok, $ok ? 'وصل الطلب إلى ' . $a['name'] . '.' : 'لم يصل الطلب إلى ' . $a['name'] . ': ' . $msg];
}

/** يلغي الإسناد الحالي ويبلغ التطبيق. لا يغيّر حالة الطلب نفسه */
function delivery_unassign(int $oid, ?int $adminId = null): void
{
    $d = delivery_of($oid);
    if (!$d || $d['state'] === 'delivered') return;
    q("UPDATE deliveries SET state = 'cancelled', updated_at = ? WHERE id = ?", [now(), $d['id']]);
    $note = 'إلغاء إسناد الطلب من ' . $d['app'];
    // الطلب الذي لم يصل إلى التطبيق أصلاً، أو أعاده التطبيق، لا يحتاج إبلاغاً
    if ($d['mode'] === 'push' && !in_array($d['state'], ['queued', 'failed'], true)) {
        $a = row('SELECT * FROM delivery_apps WHERE id = ?', [$d['app_id']]);
        $told = delivery_send_cancel($a, $d);
        $note .= $told ? ' (تم إبلاغ التطبيق)' : ' (لم يُبلَّغ التطبيق تلقائياً، فاتصل بالشركة)';
    }
    delivery_log($oid, $note, $adminId);
}

/** الإسناد التلقائي حسب إعداد التطبيق. أول تطبيق مفعّل ينطبق عليه الشرط يأخذ الطلب */
function delivery_auto(int $oid, bool $later = false): void
{
    $rank = ['new' => 0, 'confirmed' => 1, 'preparing' => 2];
    $o = row('SELECT * FROM orders WHERE id = ?', [$oid]);
    if (!$o || !isset($rank[$o['status']]) || $o['courier_id'] !== null || delivery_blocked($o)) return;
    foreach (delivery_apps() as $a) {
        if (!isset($rank[$a['auto_on']]) || $rank[$o['status']] < $rank[$a['auto_on']]) continue;
        // أُسند من قبل ولو أُلغي: القرار بعدها للموظف
        if (val('SELECT COUNT(*) FROM deliveries WHERE order_id = ?', [$oid])) return;
        delivery_assign($oid, (int)$a['id'], null, $later);
        return;
    }
}

/** يبقي الإسناد مطابقاً لحالة الطلب عندما يغيّرها الموظف */
function delivery_on_status(int $oid, string $status): void
{
    if ($status === 'cancelled') delivery_unassign($oid);
    elseif ($status === 'delivered') q("UPDATE deliveries SET state = 'delivered', updated_at = ? WHERE order_id = ? AND state NOT IN ('delivered', 'cancelled')", [now(), $oid]);
    else delivery_auto($oid);
}

/* ---------- بيانات الطلب للتطبيق ---------- */
function delivery_payload(array $o, array $app): array
{
    $items = rows('SELECT name, options, qty, price FROM order_items WHERE order_id = ?', [$o['id']]);
    return [
        'number'     => $o['number'],
        'created_at' => $o['created_at'],
        'store'      => delivery_store($app),
        'customer'   => ['name' => $o['name'], 'phone' => intl_phone((string)$o['phone'])],
        'area'       => (string)$o['zone_name'],
        'address'    => (string)$o['address'],
        'notes'      => (string)$o['notes'],
        'items'      => array_map(fn($i) => ['name' => $i['name'], 'options' => (string)$i['options'], 'qty' => (int)$i['qty'], 'price' => (int)$i['price']], $items),
        'total'      => (int)$o['total'],
        'delivery_fee' => (int)$o['delivery_fee'],
        'amount_due' => delivery_due($o),
        'currency'   => 'YER',
    ];
}

function delivery_store(array $app): array
{
    return ['name' => (string)setting('store_name', 'بن ياسين'), 'phone' => intl_phone((string)(setting('phone_orders', '') ?: setting('phone_main', '785566940'))), 'pickup_address' => (string)$app['pickup_address']];
}

/** طلبات التطبيق: الجارية، ومعها المنتهية خلال عدد من الساعات */
function delivery_orders(array $app, int $doneHours = 0): array
{
    $w = "d.state IN ('sent', 'accepted', 'picked_up')";
    $p = [$app['id']];
    if ($doneHours > 0) { $w = "($w OR (d.state IN ('delivered', 'failed', 'cancelled') AND d.updated_at > ?))"; $p[] = date('Y-m-d H:i:s', time() - $doneHours * 3600); }
    return rows("SELECT o.*, d.id delivery_id, d.state, d.updated_at state_at, d.reason FROM deliveries d JOIN orders o ON o.id = d.order_id WHERE d.app_id = ? AND $w ORDER BY d.id", $p);
}

/* ---------- الإرسال إلى التطبيق (push) ---------- */

/** الاتصال المشفّر شرط لأن الطلب فيه بيانات العميل */
function delivery_url_ok(string $u): bool
{
    return (bool)preg_match('#^https://[^\s/]+#i', $u) || (bool)preg_match('#^http://(127\.0\.0\.1|localhost)(:\d+)?/#i', $u);
}

function delivery_fill(string $tpl, array $pl, string $ctype): string
{
    $phone = $pl['customer']['phone'];
    $vars = [
        'number' => $pl['number'], 'name' => $pl['customer']['name'], 'phone' => $phone, 'phone_local' => str_starts_with($phone, '967') ? substr($phone, 3) : $phone,
        'area' => $pl['area'], 'address' => $pl['address'], 'notes' => $pl['notes'],
        'items' => implode('، ', array_map(fn($i) => $i['name'] . ($i['options'] !== '' ? ' (' . $i['options'] . ')' : '') . ' × ' . $i['qty'], $pl['items'])),
        'items_count' => array_sum(array_column($pl['items'], 'qty')), 'due' => $pl['amount_due'], 'total' => $pl['total'], 'delivery_fee' => $pl['delivery_fee'],
        'store' => $pl['store']['name'], 'store_phone' => $pl['store']['phone'], 'store_address' => $pl['store']['pickup_address'],
    ];
    $enc = $ctype === 'json' ? fn($v) => substr((string)json_encode((string)$v, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), 1, -1) : fn($v) => rawurlencode((string)$v);
    $map = [];
    foreach ($vars as $k => $v) $map['{' . $k . '}'] = $enc($v);
    return strtr($tpl, $map);
}

/** يرجع [نجاح، رقم الطلب عند التطبيق، رسالة] */
function delivery_http(array $app, string $event, array $pl, string $idem, string $url = ''): array
{
    $url = $url !== '' ? $url : trim((string)$app['push_url']);
    if (!delivery_url_ok($url)) return [false, null, 'رابط التطبيق يجب أن يبدأ بـ https://'];
    $tpl = trim((string)$app['push_body']);
    $ctype = $app['push_type'] === 'form' ? 'form' : 'json';
    if ($tpl !== '' && $event !== 'order.cancelled') $body = delivery_fill($tpl, $pl, $ctype);
    elseif ($ctype === 'form') $body = http_build_query(['event' => $event, 'order' => json_encode($pl, JSON_UNESCAPED_UNICODE)]);
    else $body = (string)json_encode(['event' => $event, 'order' => $pl], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    $headers = ['Content-Type: ' . ($ctype === 'json' ? 'application/json' : 'application/x-www-form-urlencoded'), 'Accept: application/json',
        'Idempotency-Key: ' . $idem, 'X-Signature: sha256=' . hash_hmac('sha256', $body, (string)$app['access_key'])];
    foreach (preg_split('/\R/', (string)$app['push_headers']) as $h) if (str_contains($h, ':')) $headers[] = trim($h);
    [$code, $res] = http_request('POST', $url, $body, $headers);
    if ($code === 0) return [false, null, 'تعذر الاتصال بالتطبيق. ' . mb_substr($res, 0, 150)];
    $j = json_decode($res, true);
    $j = is_array($j) ? $j : [];
    if ($code < 200 || $code >= 300 || ($j['success'] ?? null) === false || ($j['ok'] ?? null) === false) return [false, null, "رد التطبيق ($code): " . mb_substr(trim(strip_tags($res)), 0, 200)];
    $ref = null;
    foreach ([$j, $j['data'] ?? null, $j['order'] ?? null] as $src) {
        if (!is_array($src)) continue;
        foreach (['reference', 'tracking_number', 'order_id', 'id'] as $k) if (isset($src[$k]) && is_scalar($src[$k])) { $ref = mb_substr((string)$src[$k], 0, 100); break 2; }
    }
    return [true, $ref, 'OK'];
}

/** يرسل طلباً منتظراً. الحجز بـ UPDATE يمنع إرساله مرتين من عمليتين معاً. يرجع [نجاح، رسالة] */
function delivery_push(int $id): array
{
    $stuck = date('Y-m-d H:i:s', time() - 300);
    $got = q("UPDATE deliveries SET state = 'sending', tries = tries + 1, updated_at = ? WHERE id = ? AND (state IN ('queued', 'error') OR (state = 'sending' AND updated_at < ?))", [now(), $id, $stuck])->rowCount();
    if ($got !== 1) return [false, 'الطلب قيد الإرسال أو أُرسل من قبل.'];
    $d = row('SELECT * FROM deliveries WHERE id = ?', [$id]);
    $a = row('SELECT * FROM delivery_apps WHERE id = ?', [$d['app_id']]);
    $o = row('SELECT * FROM orders WHERE id = ?', [$d['order_id']]);
    try {
        [$ok, $ref, $msg] = delivery_http($a, 'order.created', delivery_payload($o, $a), $o['number'] . '-' . $id);
    } catch (Throwable $e) {
        error_log('delivery_push: ' . $e);
        [$ok, $ref, $msg] = [false, null, 'خطأ داخلي أثناء الإرسال.'];
    }
    if ($ok) {
        // قد يحدّث التطبيق الحالة قبل أن يصلنا رده، فلا نرجعها إلى الوراء
        if ($ref !== null) q('UPDATE deliveries SET ext_ref = ? WHERE id = ?', [$ref, $id]);
        q("UPDATE deliveries SET state = 'sent', last_error = NULL, next_try = NULL, updated_at = ? WHERE id = ? AND state = 'sending'", [now(), $id]);
        return [true, $msg];
    }
    $wait = 300 * (int)$d['tries'] ** 2;
    q("UPDATE deliveries SET state = 'error', last_error = ?, next_try = ?, updated_at = ? WHERE id = ? AND state = 'sending'", [mb_substr($msg, 0, 300), date('Y-m-d H:i:s', time() + $wait), now(), $id]);
    return [false, $msg];
}

/** بعد انتهاء الرد حتى لا ينتظر العميل تطبيق التوصيل وهو يؤكد طلبه */
function delivery_after_response(int $id): void
{
    register_shutdown_function(function () use ($id) {
        ignore_user_abort(true);
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
        try { delivery_push($id); } catch (Throwable $e) { error_log('delivery: ' . $e); }
    });
}

/** من المهام التلقائية: يعيد إرسال ما فشل */
function delivery_retry_due(): int
{
    $n = 0;
    $list = rows("SELECT d.id FROM deliveries d JOIN delivery_apps a ON a.id = d.app_id WHERE a.active = 1 AND a.mode = 'push' AND d.tries < ? AND
        ((d.state = 'error' AND d.next_try <= ?) OR (d.state IN ('queued', 'sending') AND d.updated_at < ?)) ORDER BY d.id LIMIT 20",
        [DELIVERY_MAX_TRIES, now(), date('Y-m-d H:i:s', time() - 300)]);
    foreach ($list as $d) if (delivery_push((int)$d['id'])[0]) $n++;
    return $n;
}

/** مع جسم مخصص لا نعرف صيغة الإلغاء عند التطبيق إلا إن أُعطي رابط إلغاء */
function delivery_send_cancel(array $app, array $d): bool
{
    $url = trim((string)$app['cancel_url']);
    if ($url === '' && trim((string)$app['push_body']) !== '') return false;
    $number = (string)val('SELECT number FROM orders WHERE id = ?', [$d['order_id']]);
    $url = strtr($url, ['{number}' => rawurlencode($number), '{ref}' => rawurlencode((string)$d['ext_ref'])]);
    try {
        return delivery_http($app, 'order.cancelled', ['number' => $number, 'reference' => (string)$d['ext_ref']], $number . '-' . $d['id'] . '-cancel', $url)[0];
    } catch (Throwable $e) {
        error_log('delivery_send_cancel: ' . $e);
        return false;
    }
}

/** طلب وهمي لتجربة الربط */
function delivery_test(array $app): array
{
    [$ok, , $msg] = delivery_http($app, 'order.test', [
        'number' => 'TEST-' . random_int(1000, 9999), 'created_at' => now(), 'store' => delivery_store($app),
        'customer' => ['name' => 'طلب تجريبي', 'phone' => '967700000000'], 'area' => 'تجربة', 'address' => 'طلب تجريبي، لا توصّله', 'notes' => 'تجربة ربط المتجر',
        'items' => [['name' => 'منتج تجريبي', 'options' => '', 'qty' => 1, 'price' => 1000]], 'total' => 1000, 'delivery_fee' => 0, 'amount_due' => 1000, 'currency' => 'YER',
    ], 'test-' . bin2hex(random_bytes(6)));
    return [$ok, $msg];
}

/* ---------- تحديث الحالة من التطبيق ---------- */

/** يحوّل حالة التطبيق إلى حالاتنا. يقرأ أولاً الجدول الذي كتبه صاحب المتجر: حالتهم = حالتنا */
function delivery_map_status(array $app, string $s): ?string
{
    $norm = fn($v) => preg_replace('/[\s\-]+/u', '_', mb_strtolower(trim($v)));
    $s = $norm($s);
    foreach (preg_split('/\R/', (string)$app['status_map']) as $l) {
        $kv = explode('=', $l, 2);
        if (count($kv) === 2 && $norm($kv[0]) === $s && isset(DELIVERY_ALIASES[$norm($kv[1])])) return $norm($kv[1]);
    }
    foreach (DELIVERY_ALIASES as $k => $al) if (in_array($s, $al, true)) return $k;
    return null;
}

/**
 * يسجل ما أبلغ به التطبيق عن طلب مسند إليه.
 * $x: collected, reason, tracking_url, driver_name, driver_phone. يرجع [نجاح، رسالة، كود HTTP]
 */
function delivery_report(array $app, int $deliveryId, string $state, array $x = []): array
{
    $d = row('SELECT * FROM deliveries WHERE id = ? AND app_id = ?', [$deliveryId, $app['id']]);
    $o = $d ? row('SELECT * FROM orders WHERE id = ?', [$d['order_id']]) : null;
    if (!$o) return [false, 'الطلب غير موجود.', 404];
    if ($d['state'] === 'cancelled' || $o['status'] === 'cancelled') return [false, 'الطلب ملغي أو سُحب منكم.', 409];
    if ($d['state'] === $state) return [true, 'مسجل من قبل.', 200];
    if ($d['state'] === 'delivered') return [false, 'الطلب مسلّم من قبل.', 409];
    if ($state === 'accepted' && $d['state'] === 'picked_up') return [true, 'مسجل من قبل.', 200];
    $oid = (int)$o['id'];
    $info = ['reason' => $state === 'failed' ? mb_substr((string)($x['reason'] ?? ''), 0, 300) : null];
    if (preg_match('#^https://[^\s"<>]+$#i', (string)($x['tracking_url'] ?? ''))) $info['tracking_url'] = mb_substr((string)$x['tracking_url'], 0, 500);
    foreach (['driver_name' => 100, 'driver_phone' => 30] as $k => $len) if (($x[$k] ?? '') !== '') $info[$k] = mb_substr((string)$x[$k], 0, $len);
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($info)));

    db()->beginTransaction();
    try {
        // الشرط على الحالة القديمة يمنع تسجيل التسليم والتحصيل مرتين إذا كرر التطبيق البلاغ
        $won = q("UPDATE deliveries SET state = ?, last_error = NULL, updated_at = ?, $set WHERE id = ? AND state = ?", [$state, now(), ...array_values($info), $d['id'], $d['state']])->rowCount() === 1;
        if (!$won) { db()->rollBack(); return [false, 'تغيرت حالة الطلب للتو، أعد المحاولة.', 409]; }
        $by = $app['name'];
        $drv = isset($info['driver_name']) ? ' (المندوب: ' . $info['driver_name'] . (isset($info['driver_phone']) ? ' ' . $info['driver_phone'] : '') . ')' : '';
        $new = null;
        if ($state === 'accepted') $note = "قبلته $by$drv";
        elseif ($state === 'picked_up') { $note = "استلمه مندوب $by$drv"; $new = 'shipping'; }
        elseif ($state === 'failed') $note = "تعذر التسليم من $by" . ($info['reason'] !== '' ? ': ' . $info['reason'] : '');
        else {
            $new = 'delivered';
            $due = delivery_due($o);
            $col = $due === 0 ? 0 : (isset($x['collected']) && is_numeric($x['collected']) ? min($due, max(0, (int)$x['collected'])) : $due);
            $note = "سلّمته $by" . ($col ? ' وحصّلت ' . money($col, 'YER') : '') . ($col < $due ? ' (المطلوب ' . money($due, 'YER') . ')' : '');
            update('orders', ['collected' => $col, 'collected_at' => now(), 'settled' => 0] + ($due > 0 && $col >= $due ? ['payment_status' => 'paid'] : []), $oid);
        }
        $changed = $new !== null && $o['status'] !== $new && $o['status'] !== 'delivered';
        if ($changed) update('orders', ['status' => $new, 'updated_at' => now()], $oid);
        delivery_log($oid, $note);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
    if ($changed) on_status_change($oid, $new);
    return [true, 'تم.', 200];
}

/* ---------- التحصيل ---------- */
function delivery_owed(int $appId): array
{
    return row("SELECT COUNT(*) n, COALESCE(SUM(o.collected), 0) s FROM orders o WHERE o.settled = 0 AND o.collected > 0 AND o.id IN (SELECT order_id FROM deliveries WHERE app_id = ? AND state = 'delivered')", [$appId]);
}

function delivery_settle(int $appId): int
{
    return q("UPDATE orders SET settled = 1, settled_at = ? WHERE settled = 0 AND collected > 0 AND id IN (SELECT order_id FROM deliveries WHERE app_id = ? AND state = 'delivered')", [now(), $appId])->rowCount();
}

/** شرح الربط لمبرمج التطبيق، جاهز للنسخ والإرسال */
function delivery_dev_doc(array $app): string
{
    $u = site_url('/delivery-api.php');
    $push = $app['mode'] === 'push' ? "
== استقبال الطلبات ==
نرسل POST إلى رابطكم عند كل طلب جديد، والجسم JSON:
{\"event\":\"order.created\",\"order\":{ ...نفس بيانات الطلب أدناه... }}
event يكون order.created أو order.cancelled (فيه number وreference فقط) أو order.test (تجربة، لا يُوصّل).
الرد المطلوب: كود 200 وفيه رقم الطلب عندكم {\"id\":\"...\"}.
قد يتكرر الإرسال عند انقطاع الاتصال، فاعتمدوا الترويسة Idempotency-Key لمنع التكرار.
التحقق من المصدر: الترويسة X-Signature = sha256= ثم HMAC-SHA256 لجسم الطلب بالمفتاح السري.
" : '';
    return 'ربط ' . setting('store_name', 'بن ياسين') . ' مع ' . $app['name'] . "

الرابط: $u
المفتاح السري: {$app['access_key']}
يُرسل في الترويسة:  Authorization: Bearer المفتاح
$push
== قراءة الطلبات ==
GET $u?r=orders            الطلبات الجارية المسندة إليكم
GET $u?r=orders&done=1     ومعها المنتهية خلال آخر 7 أيام
كل طلب فيه: number, created_at, store{name, phone, pickup_address}, customer{name, phone}, area, address, notes, items[{name, options, qty, price}], total, delivery_fee, amount_due (المبلغ المطلوب تحصيله، و0 يعني مدفوع), currency, delivery_status

== تحديث حالة الطلب ==
POST $u?r=status
{\"number\":\"BY-...\",\"status\":\"picked_up\"}
الحالات: accepted (قبول) و picked_up (استلمه المندوب من المتجر) و delivered (تم التسليم) و failed (تعذر التسليم)
حقول اختيارية: collected (المبلغ المحصّل), reason (سبب التعذر), driver_name, driver_phone, tracking_url
";
}
