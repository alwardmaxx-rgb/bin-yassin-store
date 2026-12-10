<?php
/** إرسال رسالة إلى تيليجرام. يرجع [نجاح، رسالة خطأ] */
function tg_send(string $text): array
{
    $token = trim((string)setting('tg_token', ''));
    $chat = trim((string)setting('tg_chat_id', ''));
    if ($token === '' || $chat === '') return [false, 'لم تُضف بيانات تيليجرام.'];
    if (!preg_match('/^\d+:[\w-]{20,}$/', $token)) return [false, 'رمز البوت غير صحيح.'];
    $url = "https://api.telegram.org/bot$token/sendMessage";
    $body = http_build_query(['chat_id' => $chat, 'text' => $text, 'disable_web_page_preview' => 'true']);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4]);
        $res = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
    } else {
        $res = @file_get_contents($url, false, stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $body, 'timeout' => 6]]));
        $err = $res === false ? 'تعذر الاتصال بتيليجرام.' : '';
    }
    $j = is_string($res) ? json_decode($res, true) : null;
    if (!empty($j['ok'])) return [true, null];
    return [false, $j['description'] ?? ($err ?: 'تعذر الإرسال.')];
}

/** تنبيه بطلب جديد (لا يوقف الطلب إذا فشل الإرسال) */
function notify_new_order(int $oid): void
{
    if (setting('tg_notify', '1') !== '1') return;
    $o = row('SELECT * FROM orders WHERE id = ?', [$oid]);
    if (!$o) return;
    $n = (int)val('SELECT SUM(qty) FROM order_items WHERE order_id = ?', [$oid]);
    $t = "🛒 طلب جديد في " . setting('store_name', 'بن ياسين') . "\n"
       . "رقم الطلب: {$o['number']}\n"
       . "العميل: {$o['name']} ({$o['phone']})\n"
       . "المنطقة: {$o['zone_name']}\n"
       . "عدد القطع: $n\n"
       . "الإجمالي: " . money((int)$o['total'], 'YER') . "\n"
       . "الدفع: " . (PAYMENT_METHODS[$o['payment']] ?? $o['payment']) . ($o['payment'] === 'transfer' ? ' (راجع الإيصال)' : '') . "\n"
       . site_url('/admin/index.php?p=order&id=' . $oid);
    try { tg_send($t); } catch (Throwable $e) { /* تجاهل */ }
}
