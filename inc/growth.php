<?php
/* مميزات زيادة المبيعات: النقاط، والسلة المتروكة، وأعلمني عند التوفر، والتقييمات */

function session_key(): string
{
    if (empty($_SESSION['skey'])) $_SESSION['skey'] = bin2hex(random_bytes(16));
    return $_SESSION['skey'];
}

/** ما يحدث عند تغير حالة الطلب */
function on_status_change(int $oid, string $status): void
{
    order_status_notify($oid, $status);
    partner_order_changed($oid, $status);
    if ($status === 'delivered') award_points($oid);
    if ($status === 'cancelled') reverse_points($oid);
    delivery_on_status($oid, $status);
}

/* ---------- نقاط الولاء ---------- */
function points_on(): bool
{
    return setting('points_enabled', '0') === '1';
}

/** قيمة النقطة بالريال */
function point_value(): int
{
    return max(1, (int)setting('point_value', '10'));
}

function award_points(int $oid): void
{
    if (!points_on()) return;
    $o = row('SELECT * FROM orders WHERE id = ?', [$oid]);
    if (!$o || !$o['customer_id'] || (int)$o['points_earned'] > 0) return;
    $base = (int)$o['subtotal'] - (int)$o['discount'] - (int)$o['points_discount'];
    $pts = intdiv(max(0, $base), 1000) * max(0, (int)setting('points_per_1000', '10'));
    if ($pts < 1) return;
    q('UPDATE customers SET points = points + ? WHERE id = ?', [$pts, $o['customer_id']]);
    update('orders', ['points_earned' => $pts], $oid);
    insert('points_log', ['customer_id' => $o['customer_id'], 'order_id' => $oid, 'points' => $pts, 'note' => 'نقاط الطلب ' . $o['number'], 'created_at' => now()]);
}

function reverse_points(int $oid): void
{
    $o = row('SELECT * FROM orders WHERE id = ?', [$oid]);
    if (!$o || !$o['customer_id']) return;
    if ((int)$o['points_used'] > 0) {
        q('UPDATE customers SET points = points + ? WHERE id = ?', [(int)$o['points_used'], $o['customer_id']]);
        insert('points_log', ['customer_id' => $o['customer_id'], 'order_id' => $oid, 'points' => (int)$o['points_used'], 'note' => 'إرجاع نقاط طلب ملغي', 'created_at' => now()]);
        update('orders', ['points_used' => 0], $oid);
    }
    if ((int)$o['points_earned'] > 0) {
        $pe = (int)$o['points_earned'];
        q('UPDATE customers SET points = CASE WHEN points > ? THEN points - ? ELSE 0 END WHERE id = ?', [$pe, $pe, $o['customer_id']]);
        insert('points_log', ['customer_id' => $o['customer_id'], 'order_id' => $oid, 'points' => -(int)$o['points_earned'], 'note' => 'سحب نقاط طلب ملغي', 'created_at' => now()]);
        update('orders', ['points_earned' => 0], $oid);
    }
}

/** أقصى نقاط يمكن استخدامها في سلة */
function redeemable_points(?array $c, int $net): int
{
    if (!points_on() || !$c) return 0;
    $have = (int)$c['points'];
    if ($have < (int)setting('points_min', '100')) return 0;
    $maxPct = max(1, min(100, (int)setting('points_max_pct', '50')));
    $cap = intdiv($net * $maxPct, 100);
    return max(0, min($have, intdiv($cap, point_value())));
}

/* ---------- السلة المتروكة ---------- */
function capture_cart(string $name, string $phone): void
{
    $lines = cart_lines();
    if (!$lines || !valid_phone($phone)) return;
    $cart = array_map(fn($l) => ['name' => $l['product']['name'], 'options' => $l['options'], 'qty' => $l['qty'], 'total' => $l['total'], 'pid' => (int)$l['product']['id']], $lines);
    $data = ['name' => mb_substr($name, 0, 120), 'phone' => $phone, 'cart' => json_encode($cart, JSON_UNESCAPED_UNICODE),
        'total' => array_sum(array_column($lines, 'total')), 'customer_id' => customer()['id'] ?? null, 'updated_at' => now()];
    $ex = row('SELECT id, recovered_order_id FROM abandoned WHERE session_key = ?', [session_key()]);
    if ($ex && !$ex['recovered_order_id']) update('abandoned', $data, (int)$ex['id']);
    elseif (!$ex) insert('abandoned', $data + ['session_key' => session_key(), 'created_at' => now()]);
}

function mark_recovered(int $oid): void
{
    q('UPDATE abandoned SET recovered_order_id = ? WHERE session_key = ? AND recovered_order_id IS NULL', [$oid, session_key()]);
    unset($_SESSION['skey']);
}

function send_abandoned_reminder(array $a): bool
{
    $text = fill_template(msg_template('abandoned'), ['name' => $a['name'] ?: 'عميلنا', 'link' => site_url('/index.php?p=cart')]);
    [$ok] = send_message($a['phone'], $text, 'abandoned');
    if ($ok) update('abandoned', ['reminded_at' => now()], (int)$a['id']);
    return $ok;
}

/* ---------- أعلمني عند التوفر ---------- */
function notify_stock_alerts(int $pid): void
{
    $p = row('SELECT id, name, stock FROM products WHERE id = ?', [$pid]);
    if (!$p || (int)$p['stock'] < 1) return;
    $list = rows('SELECT * FROM stock_alerts WHERE product_id = ? AND notified_at IS NULL', [$pid]);
    if (!$list || !messaging_on()) return;
    $text = fill_template(msg_template('restock'), ['product' => $p['name'], 'link' => site_url('/index.php?p=product&id=' . $pid)]);
    foreach ($list as $a) {
        [$ok] = send_message($a['phone'], $text, 'restock');
        if ($ok) update('stock_alerts', ['notified_at' => now()], (int)$a['id']);
    }
}

/* ---------- التقييمات ---------- */
function product_rating(int $pid): array
{
    $r = row('SELECT COUNT(*) n, AVG(rating) a FROM reviews WHERE product_id = ? AND approved = 1', [$pid]);
    return ['count' => (int)$r['n'], 'avg' => $r['n'] ? round((float)$r['a'], 1) : 0];
}

function stars(float $v): string
{
    $full = (int)round($v);
    return '<span class="stars" aria-label="' . e($v) . ' من 5">' . str_repeat('★', $full) . '<i>' . str_repeat('★', 5 - $full) . '</i></span>';
}
