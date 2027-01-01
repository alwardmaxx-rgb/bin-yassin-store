<?php
/* ما يخص تطبيق الجوال: الدخول بالرمز، والحد من المحاولات، وحذف الحساب */

const ORDER_CONTACT_DAYS = 30; // مدة الاحتفاظ ببيانات التواصل في طلبات الحسابات المحذوفة

/** يسجل محاولة ويرجع true إذا تجاوزت الحد. محفوظ في قاعدة البيانات لأن التطبيق بلا جلسة */
function hit_limit(string $key, int $max, int $window = 600): bool
{
    $k = hash('sha256', $key);
    insert('app_hits', ['k' => $k, 't' => time()]);
    if (random_int(1, 50) === 1) q('DELETE FROM app_hits WHERE t < ?', [time() - 86400]);
    return (int)val('SELECT COUNT(*) FROM app_hits WHERE k = ? AND t > ?', [$k, time() - $window]) > $max;
}

function client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '');
}

/* ---------- رموز الدخول ---------- */
function app_token_create(int $customerId): string
{
    $t = bin2hex(random_bytes(32));
    insert('app_tokens', ['customer_id' => $customerId, 'token_hash' => hash('sha256', $t), 'created_at' => now()]);
    return $t;
}

function app_token_customer(string $token): int
{
    if ($token === '') return 0;
    return (int)val('SELECT customer_id FROM app_tokens WHERE token_hash = ?', [hash('sha256', $token)]);
}

/* ---------- حذف الحساب ---------- */

/** يمحو بيانات صاحب الطلب ويبقي الأصناف والمبالغ للحسابات */
function anonymize_order(array $o): void
{
    if ($o['receipt_path']) @unlink(ROOT . '/' . $o['receipt_path']);
    update('orders', ['name' => 'عميل محذوف', 'phone' => '', 'address' => '', 'notes' => '', 'receipt_path' => null, 'session_key' => null, 'anonymize' => 0], (int)$o['id']);
}

/**
 * يحذف الحساب وكل ما يرتبط به فوراً. الطلبات الجارية أو المسلّمة حديثاً تحتفظ ببيانات
 * التواصل حتى تنتهي مدة الاستبدال (ORDER_CONTACT_DAYS) ثم تُمحى تلقائياً.
 */
function delete_customer(array $c): void
{
    $id = (int)$c['id'];
    $photos = array_column(rows('SELECT photo FROM reviews WHERE customer_id = ? AND photo IS NOT NULL', [$id]), 'photo');
    db()->beginTransaction();
    try {
        q('UPDATE orders SET customer_id = NULL, anonymize = 1 WHERE customer_id = ?', [$id]);
        foreach (['app_tokens', 'points_log', 'reviews', 'abandoned'] as $t) q("DELETE FROM $t WHERE customer_id = ?", [$id]);
        q('DELETE FROM stock_alerts WHERE phone = ?', [$c['phone']]);
        q('DELETE FROM messages WHERE phone = ?', [intl_phone($c['phone'])]);
        q('DELETE FROM customers WHERE id = ?', [$id]);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
    foreach ($photos as $p) @unlink(ROOT . '/' . $p);
    purge_deleted_orders();
}

function purge_deleted_orders(): int
{
    $old = rows("SELECT id, receipt_path FROM orders WHERE anonymize = 1 AND ((status IN ('delivered', 'cancelled') AND updated_at < ?) OR created_at < ?)",
        [date('Y-m-d H:i:s', time() - ORDER_CONTACT_DAYS * 86400), date('Y-m-d H:i:s', time() - 180 * 86400)]);
    foreach ($old as $o) anonymize_order($o);
    return count($old);
}

/** يُضاف إلى سياسة الخصوصية في الموقع والتطبيق ليبقى مطابقاً لما يفعله الكود */
function privacy_app_section(): string
{
    $days = ORDER_CONTACT_DAYS;
    $keep = max(3, (int)setting('backup_keep', '14'));
    $wa = setting('phone_service', '785566942');
    return "

## تطبيق الجوال
- يجمع التطبيق ما تقدّمه أنت فقط: الاسم ورقم الجوال والعنوان وملاحظات الطلب، وصورة إيصال التحويل إن اخترت الدفع بالتحويل، ورسائلك إلى مساعدة التسوق «ست البيت».
- يصل التطبيق إلى الصورة التي تختارها أو تلتقطها أنت فقط، ولا يطلب موقعك ولا جهات اتصالك.
- لا يحتوي التطبيق على إعلانات ولا على أدوات تتبّع.
- ينشئ التطبيق رقماً عشوائياً لنسختك منه، نستخدمه فقط لمنع إساءة استخدام رموز التحقق.
- السلة والمفضلة وأرقام طلبات الزوار تُحفظ على جهازك، وتُحذف بحذف التطبيق.
- كل البيانات تنتقل باتصال مشفّر.

## مساعدة التسوق «ست البيت»
- تبحث لك في منتجات المتجر بالكتابة أو الصوت أو الصورة، في الموقع والتطبيق.
- لفهم طلبك نرسل نص رسالتك وآخر رسائل المحادثة، والصورة التي تختارها، إلى خدمة الذكاء الاصطناعي Google Gemini. قد تستخدمها Google لتحسين خدماتها وفق شروطها، فلا ترسل بيانات شخصية ولا صوراً فيها أشخاص.
- لا نرسل إلى هذه الخدمة اسمك ولا رقمك ولا عنوانك ولا طلباتك.
- يطلب التطبيق موافقتك قبل أول استخدام، ويمكنك الرفض والبحث بدون الذكاء الاصطناعي، أو تغيير اختيارك لاحقاً من شاشة المحادثة.
- عند الكلام يحوّل نظام جهازك أو متصفحك الصوت إلى نص، وقد تعالجه Apple أو Google بحسب جهازك. لا يصل إلينا تسجيل صوتك.
- لا يحفظ متجرنا المحادثات ولا الصور على خوادمه.

## حذف الحساب والبيانات
- من التطبيق: حسابي ← حذف الحساب. ومن الموقع: " . site_url('/index.php?p=delete_account') . "
- يُحذف فوراً: الاسم ورقم الجوال والعنوان وكلمة المرور والنقاط والتقييمات والرسائل.
- نحتفظ ببيانات التواصل في الطلبات الجارية أو المسلّمة حديثاً مدة {$days} يوماً بعد انتهائها لخدمة الاستبدال والاسترجاع، ثم تُمحى تلقائياً. تبقى الأصناف والمبالغ بدون اسم للحسابات.
- النسخ الاحتياطية تُستبدل تلقائياً بعد آخر {$keep} نسخة.
- إذا طلبت كزائر بدون حساب، فتواصل معنا على {$wa} لحذف بياناتك.";
}

function page_body(array $p): string
{
    return (string)$p['body'] . ($p['slug'] === 'privacy' ? privacy_app_section() : '');
}
