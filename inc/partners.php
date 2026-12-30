<?php
/*
 * المتاجر الشريكة: تطبيقات ومتاجر أخرى تعرض منتجاتنا وترسل الطلبات عبر partner-api.php.
 * لكل شريك مفتاح خاص به، نحفظ بصمته فقط ولا يمكن عرضه مرة ثانية.
 */

const HOOK_DELAYS = [300, 1800, 7200, 21600, 86400]; // ثواني الانتظار بعد كل محاولة فاشلة

/** ينشئ مفتاحاً جديداً. يرجع [المفتاح، الحقول التي تُحفظ] */
function partner_key_new(): array
{
    $key = 'by_' . bin2hex(random_bytes(24));
    return [$key, ['key_hash' => hash('sha256', $key), 'key_hint' => substr($key, -4)]];
}

function partner_by_key(string $key): ?array
{
    return $key === '' ? null : row('SELECT * FROM partners WHERE key_hash = ?', [hash('sha256', $key)]);
}

/** الشريك صاحب الطلب مع رقم الطلب عنده وعمولته */
function order_partner(int $oid): ?array
{
    return row('SELECT p.id, p.name, l.ref, l.commission FROM partner_orders l JOIN partners p ON p.id = l.partner_id WHERE l.order_id = ?', [$oid]);
}

/** بيانات الطلب كما يراها الشريك، في الرد وفي الإشعارات */
function partner_order_out(array $o, string $ref): array
{
    return [
        'number' => $o['number'], 'ref' => $ref, 'status' => $o['status'], 'status_label' => status_label($o['status']),
        'payment' => $o['payment'], 'payment_status' => $o['payment_status'], 'currency' => 'YER',
        'subtotal' => (int)$o['subtotal'], 'delivery_fee' => (int)$o['delivery_fee'], 'total' => (int)$o['total'],
        'customer' => ['name' => $o['name'], 'phone' => $o['phone'], 'zone' => (string)$o['zone_name'], 'address' => (string)$o['address']],
        'items' => array_map(fn($i) => ['product_id' => (int)$i['product_id'], 'name' => $i['name'], 'options' => (string)$i['options'],
            'price' => (int)$i['price'], 'qty' => (int)$i['qty'], 'total' => (int)$i['line_total']],
            rows('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$o['id']])),
        'created_at' => $o['created_at'], 'updated_at' => $o['updated_at'],
    ];
}

/* ---------- إشعار الشريك بتغير حالة الطلب ---------- */

/** يسجل الإشعار ثم يرسله بعد انتهاء الصفحة، فلا ينتظر الموظف خادم الشريك */
function partner_order_changed(int $oid, string $status): void
{
    $l = row("SELECT l.partner_id FROM partner_orders l JOIN partners p ON p.id = l.partner_id WHERE l.order_id = ? AND p.active = 1 AND p.webhook_url <> ''", [$oid]);
    if (!$l) return;
    insert('partner_hooks', ['partner_id' => $l['partner_id'], 'order_id' => $oid, 'status' => $status, 'tries' => 0, 'next_at' => time(), 'state' => 'pending', 'created_at' => now()]);
    static $registered = false;
    if ($registered) return;
    $registered = true;
    register_shutdown_function(function () {
        ignore_user_abort(true);
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
        try { partner_hooks_send(5); } catch (Throwable $e) { error_log('partner hooks: ' . $e->getMessage()); }
    });
}

/** يرسل الإشعارات المستحقة ويعيد الفاشل منها لاحقاً. يرجع عدد ما وصل */
function partner_hooks_send(int $limit = 30): int
{
    $sent = 0;
    $due = rows("SELECT h.*, p.webhook_url, p.webhook_secret, l.ref FROM partner_hooks h JOIN partners p ON p.id = h.partner_id JOIN partner_orders l ON l.order_id = h.order_id
        WHERE h.state = 'pending' AND h.next_at <= ? AND p.active = 1 AND p.webhook_url <> '' ORDER BY h.id LIMIT " . $limit, [time()]);
    foreach ($due as $h) {
        $try = (int)$h['tries'];
        // نحجز الإشعار أولاً حتى لا ترسله عمليتان معاً
        $claim = q("UPDATE partner_hooks SET tries = tries + 1, next_at = ? WHERE id = ? AND tries = ? AND state = 'pending'", [time() + (HOOK_DELAYS[$try] ?? 86400), $h['id'], $try]);
        if ($claim->rowCount() !== 1) continue;
        $o = row('SELECT * FROM orders WHERE id = ?', [$h['order_id']]);
        if (!$o) continue;
        $o['status'] = $h['status'];
        $body = json_encode(['event' => 'order.status', 'event_id' => (int)$h['id'], 'sent_at' => time(), 'order' => partner_order_out($o, $h['ref'])],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        [$code, $res] = http_request('POST', $h['webhook_url'], $body, ['Content-Type: application/json', 'X-Signature: sha256=' . hash_hmac('sha256', $body, $h['webhook_secret'])]);
        $ok = $code >= 200 && $code < 300;
        if ($ok) $sent++;
        update('partner_hooks', ['state' => $ok ? 'sent' : ($try >= count(HOOK_DELAYS) ? 'failed' : 'pending'), 'response' => $ok ? "HTTP $code" : mb_substr("HTTP $code: " . mb_scrub($res), 0, 300)], (int)$h['id']);
    }
    return $sent;
}
