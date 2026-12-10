<?php
function new_order_number(): string
{
    do {
        $n = 'BY-' . date('ymd') . '-' . random_int(1000, 9999);
    } while (row('SELECT id FROM orders WHERE number = ?', [$n]));
    return $n;
}

/**
 * إنشاء الطلب داخل معاملة واحدة: يعيد التحقق من المخزون ويخصمه.
 * يرجع [order_id, null] أو [null, رسالة خطأ]
 */
function place_order(array $d, array $sum): array
{
    if (!$sum['lines']) return [null, 'السلة فارغة.'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($sum['lines'] as $l) {
            $pid = (int)$l['product']['id'];
            $qty = (int)$l['qty'];
            $st = q('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', [$qty, $pid, $qty]);
            if ($st->rowCount() !== 1) throw new RuntimeException('نفدت الكمية من «' . $l['product']['name'] . '».');
            foreach ($l['values'] as $v) {
                if ($v['stock'] === null) continue;
                $st = q('UPDATE product_option_values SET stock = stock - ? WHERE id = ? AND stock >= ?', [$qty, $v['id'], $qty]);
                if ($st->rowCount() !== 1) throw new RuntimeException('نفدت الكمية من «' . $l['product']['name'] . ' - ' . $v['value'] . '».');
            }
            if ((int)$l['product']['is_bundle']) {
                foreach (bundle_items($pid) as $b) {
                    $need = $qty * (int)$b['qty'];
                    $st = q('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', [$need, $b['id'], $need]);
                    if ($st->rowCount() !== 1) throw new RuntimeException('نفدت الكمية من «' . $b['name'] . '» داخل الباقة.');
                }
            }
        }
        $pu = (int)($sum['points_used'] ?? 0);
        if ($pu > 0) {
            $st = q('UPDATE customers SET points = points - ? WHERE id = ? AND points >= ?', [$pu, $d['customer_id'], $pu]);
            if ($st->rowCount() !== 1) throw new RuntimeException('رصيد النقاط غير كافٍ.');
        }
        if ($sum['coupon']) {
            $c = $sum['coupon'];
            $st = q('UPDATE coupons SET used = used + 1 WHERE id = ? AND (max_uses IS NULL OR used < max_uses)', [$c['id']]);
            if ($st->rowCount() !== 1) throw new RuntimeException('انتهى عدد استخدامات الكوبون.');
        }
        $cur = $d['currency'] ?? currency();
        $oid = insert('orders', [
            'number'         => new_order_number(),
            'customer_id'    => $d['customer_id'],
            'name'           => $d['name'],
            'phone'          => $d['phone'],
            'zone_id'        => $sum['zone']['id'] ?? null,
            'zone_name'      => $sum['zone']['name'] ?? '',
            'address'        => $d['address'],
            'notes'          => $d['notes'],
            'payment'        => $d['payment'],
            'payment_status' => $d['payment_status'] ?? ($d['payment'] === 'transfer' ? 'review' : 'unpaid'),
            'receipt_path'   => $d['receipt'] ?? null,
            'status'         => $d['status'] ?? 'new',
            'subtotal'       => $sum['subtotal'],
            'discount'       => $sum['discount'],
            'delivery_fee'   => $sum['fee'],
            'total'          => $sum['total'],
            'coupon_code'    => $sum['coupon']['code'] ?? null,
            'currency'       => $cur,
            'rate'           => $cur === 'SAR' ? sar_rate() : 1,
            'created_at'     => now(),
            'updated_at'     => now(),
            'source'         => $d['source'] ?? 'web',
            'branch_id'      => $d['branch_id'] ?? null,
            'delivery_type'  => $d['delivery_type'] ?? 'delivery',
            'points_used'    => $pu,
            'points_discount' => (int)($sum['points_discount'] ?? 0),
            'phone_verified' => (int)($d['phone_verified'] ?? 0),
            'session_key'    => $d['session_key'] ?? null,
            'collected'      => $d['collected'] ?? null,
            'collected_at'   => isset($d['collected']) ? now() : null,
            'settled'        => (int)($d['settled'] ?? 0),
        ]);
        if ($pu > 0) insert('points_log', ['customer_id' => $d['customer_id'], 'order_id' => $oid, 'points' => -$pu, 'note' => 'استخدام نقاط في الطلب', 'created_at' => now()]);
        foreach ($sum['lines'] as $l) {
            insert('order_items', [
                'order_id'   => $oid,
                'product_id' => $l['product']['id'],
                'name'       => $l['product']['name'],
                'options'    => $l['options'],
                'option_ids' => implode(',', array_map(fn($v) => (int)$v['id'], $l['values'])),
                'price'      => $l['unit'],
                'cost'       => (int)($l['product']['cost'] ?? 0),
                'qty'        => $l['qty'],
                'line_total' => $l['total'],
            ]);
        }
        insert('order_log', ['order_id' => $oid, 'status' => $d['status'] ?? 'new', 'note' => $d['log_note'] ?? 'تم إنشاء الطلب من المتجر', 'admin_id' => $d['admin_id'] ?? null, 'created_at' => now()]);
        $pdo->commit();
        return [$oid, null];
    } catch (Throwable $ex) {
        $pdo->rollBack();
        return [null, $ex instanceof RuntimeException ? $ex->getMessage() : 'حدث خطأ أثناء حفظ الطلب، حاول مرة أخرى.'];
    }
}

/** إرجاع المخزون عند إلغاء الطلب */
function restock_order(int $oid): void
{
    foreach (rows('SELECT * FROM order_items WHERE order_id = ?', [$oid]) as $it) {
        if (!$it['product_id']) continue;
        $was = (int)val('SELECT stock FROM products WHERE id = ?', [$it['product_id']]);
        q('UPDATE products SET stock = stock + ? WHERE id = ?', [$it['qty'], $it['product_id']]);
        if ($was < 1) after_restock((int)$it['product_id']);
        foreach (array_filter(explode(',', (string)$it['option_ids'])) as $vid) {
            q('UPDATE product_option_values SET stock = stock + ? WHERE id = ? AND stock IS NOT NULL', [$it['qty'], (int)$vid]);
        }
        $p = row('SELECT is_bundle FROM products WHERE id = ?', [$it['product_id']]);
        if ($p && (int)$p['is_bundle']) {
            foreach (bundle_items((int)$it['product_id']) as $b) {
                q('UPDATE products SET stock = stock + ? WHERE id = ?', [$it['qty'] * (int)$b['qty'], $b['id']]);
            }
        }
    }
}

/** نص رسالة الواتساب للطلب */
function order_wa_text(array $o): string
{
    $items = rows('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]);
    $t = "طلب جديد من متجر " . setting('store_name', 'بن ياسين') . "\n";
    $t .= "رقم الطلب: {$o['number']}\n\n";
    foreach ($items as $i) {
        $t .= "• {$i['name']}" . ($i['options'] ? " ({$i['options']})" : '') . " × {$i['qty']} = " . money((int)$i['line_total'], $o['currency'], (float)$o['rate']) . "\n";
    }
    if ($o['discount']) $t .= "\nالخصم: " . money((int)$o['discount'], $o['currency'], (float)$o['rate']);
    $t .= "\nالتوصيل ({$o['zone_name']}): " . money((int)$o['delivery_fee'], $o['currency'], (float)$o['rate']);
    $t .= "\nالإجمالي: " . money((int)$o['total'], $o['currency'], (float)$o['rate']);
    $t .= "\n\nالاسم: {$o['name']}\nالجوال: {$o['phone']}\nالعنوان: {$o['address']}";
    return $t;
}
