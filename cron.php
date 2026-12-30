<?php
/*
 * المهام التلقائية: تُشغّل كل 30 دقيقة من Cron Jobs في cPanel:
 *   wget -q -O /dev/null "https://binyasinhome.com/cron.php?key=المفتاح"
 * المفتاح في لوحة التحكم ← الربط والرسائل.
 */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/backup.php';
header('Content-Type: text/plain; charset=utf-8');
$key = (string)setting('cron_key', '');
$given = (string)($_GET['key'] ?? ($argv[1] ?? ''));
if ($key === '' || !hash_equals($key, $given)) { http_response_code(403); exit("forbidden\n"); }

$log = [];
// 1) نسخة احتياطية يومية
$last = (string)setting('backup_last', '');
if ($last === '' || strtotime($last) < time() - 20 * 3600) {
    [$ok, $msg] = run_backup();
    $log[] = 'backup: ' . ($ok ? 'ok ' : 'failed ') . $msg;
}
// 2) تذكير السلات المتروكة
if (setting('abandoned_auto', '0') === '1' && messaging_on()) {
    $h = max(1, (int)setting('abandoned_hours', '3'));
    $list = rows('SELECT * FROM abandoned WHERE recovered_order_id IS NULL AND reminded_at IS NULL AND updated_at < ? AND updated_at > ? LIMIT 50',
        [date('Y-m-d H:i:s', time() - $h * 3600), date('Y-m-d H:i:s', time() - 72 * 3600)]);
    $n = 0;
    foreach ($list as $a) if (send_abandoned_reminder($a)) $n++;
    $log[] = "abandoned reminders: $n";
}
// 3) تنظيف رسائل أقدم من 90 يوماً
q('DELETE FROM messages WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 90 * 86400)]);
// 4) محو بيانات التواصل من طلبات الحسابات المحذوفة بعد انتهاء مدتها
purge_deleted_orders();
// 5) إعادة إرسال الطلبات التي لم تصل إلى تطبيقات التوصيل
if ($n = delivery_retry_due()) $log[] = "delivery retries: $n";
// 6) إعادة إرسال إشعارات المتاجر الشريكة التي لم تصل
if ($n = partner_hooks_send()) $log[] = "partner hooks: $n";
set_setting('cron_last', now());
echo implode("\n", $log ?: ['nothing to do']), "\n";
