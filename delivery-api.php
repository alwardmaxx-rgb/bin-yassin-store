<?php
/*
 * واجهة تطبيقات التوصيل. كل تطبيق له مفتاحه، ولا يرى إلا الطلبات المسندة إليه.
 * المصادقة: Authorization: Bearer <المفتاح>  أو  X-Api-Key  أو  ?key= (لمن لا يستطيع إرسال ترويسات)
 *
 *  GET  ?r=ping
 *  GET  ?r=orders[&done=1]
 *  POST ?r=status   {"number":"BY-...","status":"accepted|picked_up|delivered|failed", ...}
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

set_exception_handler(function (Throwable $e) {
    error_log('delivery-api: ' . $e);
    out(['ok' => false, 'error' => 'حدث خطأ في المتجر، حاول بعد قليل.'], 500);
});

$hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
$key = preg_match('/^Bearer\s+(\S+)$/i', $hdr, $m) ? $m[1] : (string)($_SERVER['HTTP_X_API_KEY'] ?? input('key'));
$app = delivery_app_by_key($key);
// مفتاح «صفحة الطلبات» رابط يُتداول بين المندوبين، فلا يفتح الواجهة البرمجية
if (!$app || $app['mode'] === 'page') out(['ok' => false, 'error' => 'مفتاح غير صحيح أو الربط متوقف.'], 401);

$r = (string)($_GET['r'] ?? (is_post() ? 'status' : ''));
switch ($r) {
    case 'ping':
        out(['ok' => true, 'store' => setting('store_name', 'بن ياسين'), 'app' => $app['name'], 'time' => now()]);

    case 'orders':
        $list = array_map(fn($o) => delivery_payload($o, $app) + ['delivery_status' => $o['state']], delivery_orders($app, input('done') === '1' ? 168 : 0));
        out(['ok' => true, 'count' => count($list), 'orders' => $list]);

    case 'status':
        if (!is_post()) out(['ok' => false, 'error' => 'استخدم POST.'], 405);
        $b = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($b)) $b = $_POST;
        // كثير من التطبيقات تضع الحقول داخل order أو data
        $src = [$b];
        foreach (['order', 'data'] as $k) if (is_array($b[$k] ?? null)) $src[] = $b[$k];
        $get = function (array $names) use ($src): string {
            foreach ($names as $n) foreach ($src as $s) if (isset($s[$n]) && is_scalar($s[$n]) && (string)$s[$n] !== '') return trim((string)$s[$n]);
            return '';
        };
        $ids = array_values(array_unique(array_filter(array_map(fn($n) => $get([$n]), ['number', 'order_number', 'reference', 'external_id', 'tracking_number', 'order_id', 'id']), 'strlen')));
        $raw = $get(['status', 'state', 'order_status', 'delivery_status']);
        if (!$ids || $raw === '') out(['ok' => false, 'error' => 'أرسل number و status.'], 422);
        $d = null;
        foreach ($ids as $id) {
            $d = row('SELECT d.* FROM deliveries d JOIN orders o ON o.id = d.order_id WHERE d.app_id = ? AND (o.number = ? OR d.ext_ref = ?) ORDER BY d.id DESC LIMIT 1', [$app['id'], $id, $id]);
            if ($d) break;
        }
        if (!$d) out(['ok' => false, 'error' => 'الطلب غير موجود.'], 404);
        $state = delivery_map_status($app, $raw);
        if (!$state) {
            // ليست خطأ: قد تكون حالة داخلية عندهم. نعرضها لصاحب المتجر ليربطها إن احتاج
            update('deliveries', ['last_error' => 'حالة غير معروفة من التطبيق: ' . mb_substr($raw, 0, 60)], (int)$d['id']);
            out(['ok' => true, 'ignored' => true, 'known_statuses' => array_keys(DELIVERY_ALIASES)]);
        }
        $x = ['reason' => $get(['reason', 'note', 'comment']), 'tracking_url' => $get(['tracking_url', 'tracking_link']), 'driver_name' => $get(['driver_name', 'courier_name']), 'driver_phone' => $get(['driver_phone', 'courier_phone'])];
        if (($c = $get(['collected', 'collected_amount', 'cod_collected'])) !== '') $x['collected'] = $c;
        [$ok, $msg, $code] = delivery_report($app, (int)$d['id'], $state, $x);
        out($ok ? ['ok' => true, 'status' => $state] : ['ok' => false, 'error' => $msg], $code);

    default:
        out(['ok' => false, 'error' => 'مسار غير معروف. المسارات: ping, orders, status'], 404);
}
