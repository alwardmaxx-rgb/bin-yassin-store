<?php
/*
 * واجهة الربط البرمجي (API) لمزامنة المخزون مع نظام المبيعات في المحل.
 * المصادقة: الترويسة  Authorization: Bearer <الرمز>  (يُنشأ من لوحة التحكم ← الربط والرسائل)
 *
 *  GET  api.php?r=ping                      فحص الاتصال
 *  GET  api.php?r=products                  كل المنتجات مع الرمز والباركود والسعر والمخزون
 *  POST api.php?r=stock                     تحديث المخزون
 *       {"items":[{"sku":"POT-24","stock":15},{"barcode":"628...","delta":-2}]}
 *  GET  api.php?r=orders&since_id=0         طلبات المتجر الإلكتروني (لإدخالها في نظام المحل)
 */
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(array $d, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$token = (string)setting('api_token', '');
$hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
$given = preg_match('/^Bearer\s+(\S+)$/i', $hdr, $m) ? $m[1] : (string)($_GET['token'] ?? '');
if ($token === '' || setting('api_enabled', '0') !== '1') out(['ok' => false, 'error' => 'الواجهة غير مفعّلة.'], 403);
if ($given === '' || !hash_equals($token, $given)) out(['ok' => false, 'error' => 'رمز غير صحيح.'], 401);

$r = (string)($_GET['r'] ?? '');
switch ($r) {
    case 'ping':
        out(['ok' => true, 'store' => setting('store_name', 'بن ياسين'), 'time' => now()]);

    case 'products':
        $items = rows('SELECT id, sku, barcode, name, price, sale_price, cost, stock, active FROM products ORDER BY id');
        foreach ($items as &$i) foreach (['id', 'price', 'cost', 'stock', 'active'] as $k) $i[$k] = (int)$i[$k];
        out(['ok' => true, 'count' => count($items), 'items' => $items]);

    case 'stock':
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(['ok' => false, 'error' => 'استخدم POST.'], 405);
        $body = json_decode((string)file_get_contents('php://input'), true);
        $list = $body['items'] ?? null;
        if (!is_array($list) || count($list) > 5000) out(['ok' => false, 'error' => 'أرسل items كمصفوفة (حتى 5000 عنصر).'], 422);
        $done = 0; $missing = [];
        foreach ($list as $it) {
            $code = (string)($it['sku'] ?? $it['barcode'] ?? $it['id'] ?? '');
            $p = find_product_by_code($code);
            if (!$p) { $missing[] = $code; continue; }
            if (isset($it['stock'])) set_stock((int)$p['id'], (int)$it['stock']);
            elseif (isset($it['delta'])) set_stock((int)$p['id'], (int)$p['stock'] + (int)$it['delta']);
            else { $missing[] = $code; continue; }
            if (isset($it['price']) && (int)$it['price'] > 0) q('UPDATE products SET price = ? WHERE id = ?', [(int)$it['price'], $p['id']]);
            $done++;
        }
        out(['ok' => true, 'updated' => $done, 'not_found' => $missing]);

    case 'orders':
        $since = max(0, (int)($_GET['since_id'] ?? 0));
        $orders = rows("SELECT id, number, source, name, phone, zone_name, address, payment, payment_status, status, subtotal, discount, delivery_fee, total, created_at
                        FROM orders WHERE id > ? ORDER BY id LIMIT 200", [$since]);
        foreach ($orders as &$o) {
            $o['items'] = rows('SELECT oi.name, oi.options, oi.price, oi.qty, oi.line_total, p.sku, p.barcode FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?', [$o['id']]);
        }
        out(['ok' => true, 'count' => count($orders), 'orders' => $orders]);

    default:
        out(['ok' => false, 'error' => 'مسار غير معروف. المسارات: ping, products, stock, orders'], 404);
}
