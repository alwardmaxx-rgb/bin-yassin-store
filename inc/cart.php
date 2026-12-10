<?php
/* السلة محفوظة في الجلسة: [key => ['pid' => int, 'vals' => int[], 'qty' => int]] */

function cart_raw(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_key(int $pid, array $vals): string
{
    sort($vals);
    return $pid . ':' . implode('-', $vals);
}

/** يرجع رسالة خطأ أو null */
function cart_add(int $pid, array $vals, int $qty): ?string
{
    $p = row('SELECT * FROM products WHERE id = ? AND active = 1', [$pid]);
    if (!$p) return 'المنتج غير متاح.';
    $opts = product_options($pid);
    $chosen = [];
    foreach ($opts as $o) {
        $vid = (int)($vals[$o['id']] ?? 0);
        $match = array_values(array_filter($o['values'], fn($v) => (int)$v['id'] === $vid));
        if (!$match) return 'اختر ' . $o['name'] . '.';
        $chosen[] = $match[0];
    }
    $ids = array_map(fn($v) => (int)$v['id'], $chosen);
    $key = cart_key($pid, $ids);
    $cart = cart_raw();
    $newQty = ($cart[$key]['qty'] ?? 0) + max(1, $qty);
    $avail = available_qty($p, $chosen);
    if ($avail < 1) return 'نفدت الكمية من هذا المنتج.';
    if ($newQty > $avail) {
        $newQty = $avail;
        flash("المتاح من هذا المنتج $avail فقط، فأضفنا الكمية المتاحة.", 'warn');
    }
    $cart[$key] = ['pid' => $pid, 'vals' => $ids, 'qty' => $newQty];
    $_SESSION['cart'] = $cart;
    return null;
}

function cart_set(string $key, int $qty): void
{
    $cart = cart_raw();
    if (!isset($cart[$key])) return;
    if ($qty < 1) unset($cart[$key]);
    else $cart[$key]['qty'] = $qty;
    $_SESSION['cart'] = $cart;
}

function cart_clear(): void
{
    unset($_SESSION['cart'], $_SESSION['coupon']);
}

function cart_count(): int
{
    return array_sum(array_column(cart_raw(), 'qty'));
}

/** بناء أسطر طلب من قائمة [pid, vals[], qty] (لنقطة البيع). يرجع [lines, error] */
function build_lines(array $items): array
{
    $lines = [];
    foreach ($items as $it) {
        $p = row('SELECT * FROM products WHERE id = ?', [(int)($it['pid'] ?? 0)]);
        $qty = (int)($it['qty'] ?? 0);
        if (!$p || $qty < 1) return [[], 'منتج غير صحيح في القائمة.'];
        $vals = [];
        foreach ((array)($it['vals'] ?? []) as $vid) {
            $v = row('SELECT v.*, o.name AS opt_name FROM product_option_values v JOIN product_options o ON o.id = v.option_id WHERE v.id = ? AND o.product_id = ?', [(int)$vid, $p['id']]);
            if (!$v) return [[], 'خيار غير صحيح للمنتج «' . $p['name'] . '».'];
            $vals[] = $v;
        }
        if (count($vals) !== (int)val('SELECT COUNT(*) FROM product_options WHERE product_id = ?', [$p['id']])) return [[], 'اختر خيارات «' . $p['name'] . '».'];
        $unit = effective_price($p) + array_sum(array_map(fn($v) => (int)$v['price_diff'], $vals));
        $lines[] = ['key' => cart_key((int)$p['id'], array_map(fn($v) => (int)$v['id'], $vals)), 'product' => $p, 'values' => $vals,
            'options' => implode('، ', array_map(fn($v) => $v['opt_name'] . ': ' . $v['value'], $vals)), 'unit' => $unit, 'qty' => $qty,
            'avail' => available_qty($p, $vals), 'total' => $unit * $qty, 'image' => null];
    }
    return [$lines, $lines ? null : 'القائمة فارغة.'];
}

/** أسطر السلة مع الأسعار المحسوبة من قاعدة البيانات (لا نثق بأي سعر من المتصفح) */
function cart_lines(): array
{
    $lines = [];
    $changed = false;
    $cart = cart_raw();
    foreach ($cart as $key => $c) {
        $p = row('SELECT * FROM products WHERE id = ? AND active = 1', [$c['pid']]);
        if (!$p) { unset($cart[$key]); $changed = true; continue; }
        $vals = [];
        $ok = true;
        foreach ($c['vals'] as $vid) {
            $v = row('SELECT v.*, o.name AS opt_name FROM product_option_values v JOIN product_options o ON o.id = v.option_id WHERE v.id = ? AND o.product_id = ?', [$vid, $p['id']]);
            if (!$v) { $ok = false; break; }
            $vals[] = $v;
        }
        $optCount = (int)val('SELECT COUNT(*) FROM product_options WHERE product_id = ?', [$p['id']]);
        if (!$ok || count($vals) !== $optCount) { unset($cart[$key]); $changed = true; continue; }
        $unit = effective_price($p) + array_sum(array_map(fn($v) => (int)$v['price_diff'], $vals));
        $avail = available_qty($p, $vals);
        $qty = min((int)$c['qty'], $avail);
        if ($qty < 1) { unset($cart[$key]); $changed = true; flash('أزلنا «' . $p['name'] . '» من السلة لأن الكمية نفدت.', 'warn'); continue; }
        if ($qty !== (int)$c['qty']) { $cart[$key]['qty'] = $qty; $changed = true; }
        $lines[] = [
            'key'     => $key,
            'product' => $p,
            'values'  => $vals,
            'options' => implode('، ', array_map(fn($v) => $v['opt_name'] . ': ' . $v['value'], $vals)),
            'unit'    => $unit,
            'qty'     => $qty,
            'avail'   => $avail,
            'total'   => $unit * $qty,
            'image'   => product_image((int)$p['id']),
        ];
    }
    if ($changed) $_SESSION['cart'] = $cart;
    return $lines;
}

/** التحقق من الكوبون. يرجع [coupon|null, discount, error|null] */
function coupon_check(string $code, int $subtotal): array
{
    $code = mb_strtoupper(trim($code));
    if ($code === '') return [null, 0, null];
    $c = row('SELECT * FROM coupons WHERE UPPER(code) = ? AND active = 1', [$code]);
    if (!$c) return [null, 0, 'الكوبون غير صحيح.'];
    if (!empty($c['expires']) && $c['expires'] < now()) return [null, 0, 'انتهت صلاحية الكوبون.'];
    if ($c['max_uses'] !== null && (int)$c['used'] >= (int)$c['max_uses']) return [null, 0, 'انتهى عدد استخدامات الكوبون.'];
    if ($subtotal < (int)$c['min_total']) return [null, 0, 'الكوبون يتطلب طلباً بقيمة ' . money((int)$c['min_total']) . ' على الأقل.'];
    $d = $c['type'] === 'fixed' ? (int)$c['value'] : (int)floor($subtotal * (int)$c['value'] / 100);
    return [$c, min($d, $subtotal), null];
}

/** ملخص السلة الكامل */
function cart_summary(?int $zoneId = null, bool $usePoints = false): array
{
    $lines = cart_lines();
    $subtotal = array_sum(array_column($lines, 'total'));
    [$coupon, $discount, $cErr] = coupon_check($_SESSION['coupon'] ?? '', $subtotal);
    if ($cErr && !empty($_SESSION['coupon'])) {
        unset($_SESSION['coupon']);
    }
    $zone = $zoneId ? row('SELECT * FROM zones WHERE id = ? AND active = 1', [$zoneId]) : null;
    $fee = $zone ? (int)$zone['fee'] : 0;
    $freeOver = (int)setting('free_shipping_over', '0');
    if ($zone && $freeOver > 0 && $subtotal - $discount >= $freeOver) $fee = 0;
    $net = max(0, $subtotal - $discount);
    $pAvail = redeemable_points(customer(), $net);
    $pUsed = $usePoints ? $pAvail : 0;
    $pDisc = min($net, $pUsed * point_value());
    return [
        'points_avail' => $pAvail,
        'points_used'  => $pUsed,
        'points_discount' => $pDisc,
        'lines'    => $lines,
        'subtotal' => $subtotal,
        'coupon'   => $coupon,
        'discount' => $discount,
        'zone'     => $zone,
        'fee'      => $fee,
        'total'    => max(0, $subtotal - $discount - $pDisc) + $fee,
        'free_over' => $freeOver,
    ];
}
