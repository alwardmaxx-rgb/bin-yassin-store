<?php
/*
 * الرسائل للعملاء: SMS أو واتساب.
 *  - off  : متوقف
 *  - log  : تجريبي، تُحفظ الرسائل في السجل فقط بدون إرسال (للتجربة قبل التعاقد مع مزود)
 *  - http : أي مزود SMS أو واتساب يقبل طلب HTTP (يُضبط الرابط والمتغيرات من الإعدادات)
 *  - wa_cloud : واتساب الأعمال الرسمي (WhatsApp Cloud API من Meta)
 */

const MSG_DEFAULTS = [
    'new'       => 'مرحباً {name}، استلمنا طلبك {number} بقيمة {total} من {store}. سنتواصل معك لتأكيده.',
    'confirmed' => 'تم تأكيد طلبك {number} من {store}، ونجهزه الآن.',
    'shipping'  => 'طلبك {number} مع المندوب في الطريق إليك. للاستفسار: {phone}',
    'delivered' => 'تم تسليم طلبك {number}. شكراً لتسوقك من {store}! قيّم مشترياتك: {link}',
    'cancelled' => 'تم إلغاء طلبك {number}. للاستفسار تواصل معنا على {phone}.',
    'otp'       => 'رمز التحقق لطلبك من {store}: {code}',
    'abandoned' => 'مرحباً {name}، تركت منتجات في سلتك في {store}. أكمل طلبك الآن: {link}',
    'restock'   => 'رجع «{product}» متوفراً في {store}. اطلبه قبل نفاد الكمية: {link}',
];

function msg_template(string $key): string
{
    return (string)setting('msg_' . $key, MSG_DEFAULTS[$key] ?? '');
}

function fill_template(string $tpl, array $vars): string
{
    $vars += ['store' => setting('store_name', 'بن ياسين'), 'phone' => setting('phone_service', setting('phone_main', '785566940'))];
    return strtr($tpl, array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($vars)), array_map('strval', array_values($vars))));
}

/** الرقم بالصيغة الدولية (اليمن افتراضياً) */
function intl_phone(string $p): string
{
    $p = preg_replace('/\D/', '', normalize_phone($p));
    if (str_starts_with($p, '00')) $p = substr($p, 2);
    if (strlen($p) === 9 && $p[0] === '7') $p = '967' . $p;
    if (strlen($p) === 10 && str_starts_with($p, '07')) $p = '967' . substr($p, 1);
    return $p;
}

function messaging_on(): bool
{
    return in_array(setting('sms_mode', 'off'), ['log', 'http', 'wa_cloud'], true);
}

/** إرسال رسالة. يرجع [نجاح، رد المزود أو الخطأ]. $otp: رمز التحقق إن كانت الرسالة رمزاً */
function send_message(string $phone, string $text, string $kind = 'general', string $otp = ''): array
{
    $mode = setting('sms_mode', 'off');
    $to = intl_phone($phone);
    if ($mode === 'off') return [false, 'الرسائل متوقفة.'];
    if (strlen($to) < 8) return [false, 'رقم غير صحيح.'];
    $ok = false; $resp = '';
    try {
        if ($mode === 'log') {
            $ok = true; $resp = 'وضع تجريبي: لم تُرسل فعلياً';
        } elseif ($mode === 'http') {
            [$ok, $resp] = sms_http($to, $text);
        } elseif ($mode === 'wa_cloud') {
            [$ok, $resp] = wa_cloud_send($to, $text, $otp);
        }
    } catch (Throwable $e) {
        $resp = 'خطأ: ' . $e->getMessage();
    }
    insert('messages', ['phone' => $to, 'body' => $text, 'kind' => $kind, 'status' => $mode === 'log' ? 'test' : ($ok ? 'sent' : 'failed'),
        'response' => mb_substr((string)$resp, 0, 500), 'created_at' => now()]);
    return [$ok, $resp];
}

function http_request(string $method, string $url, ?string $body, array $headers, int $timeout = 10): array
{
    if (!preg_match('#^https?://#i', $url)) return [0, 'رابط المزود غير صحيح.'];
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return [$code, $res === false ? $err : (string)$res];
    }
    $ctx = stream_context_create(['http' => ['method' => $method, 'header' => implode("\r\n", $headers), 'content' => $body ?? '', 'timeout' => $timeout, 'ignore_errors' => true]]);
    $res = @file_get_contents($url, false, $ctx);
    $code = isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int)$m[1] : 0;
    return [$code, $res === false ? 'تعذر الاتصال بالمزود.' : (string)$res];
}

/** مزود عام: الرابط والجسم قوالب فيها {to} {to_local} {message} */
function sms_http(string $to, string $text): array
{
    $local = str_starts_with($to, '967') ? substr($to, 3) : $to;
    $json = setting('sms_content_type', 'form') === 'json';
    $enc = fn($v) => rawurlencode($v);
    $jenc = fn($v) => substr(json_encode($v, JSON_UNESCAPED_UNICODE), 1, -1);
    $url = strtr((string)setting('sms_url', ''), ['{to}' => $enc($to), '{to_local}' => $enc($local), '{message}' => $enc($text)]);
    $method = setting('sms_method', 'GET') === 'POST' ? 'POST' : 'GET';
    $body = null;
    $headers = [];
    foreach (preg_split('/\R/', (string)setting('sms_headers', '')) as $hl) if (str_contains($hl, ':')) $headers[] = trim($hl);
    if ($method === 'POST') {
        $f = $json ? $jenc : $enc;
        $body = strtr((string)setting('sms_body', ''), ['{to}' => $f($to), '{to_local}' => $f($local), '{message}' => $f($text)]);
        $headers[] = 'Content-Type: ' . ($json ? 'application/json' : 'application/x-www-form-urlencoded');
    }
    [$code, $res] = http_request($method, $url, $body, $headers);
    $need = trim((string)setting('sms_success', ''));
    $ok = $code >= 200 && $code < 300 && ($need === '' || str_contains($res, $need));
    return [$ok, "HTTP $code: $res"];
}

/**
 * محتوى رسالة Cloud API. رمز التحقق له قالب مستقل من فئة Authentication: نصه ثابت من Meta،
 * ويُرسل الرمز مرتين (في النص وفي زر النسخ).
 */
function wa_cloud_payload(string $to, string $text, string $otp = ''): array
{
    $base = ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $to];
    if ($otp !== '') {
        $param = [['type' => 'text', 'text' => $otp]];
        return $base + ['type' => 'template', 'template' => ['name' => trim((string)setting('wa_otp_template', '')), 'language' => ['code' => trim((string)setting('wa_otp_lang', '')) ?: 'ar'],
            'components' => [['type' => 'body', 'parameters' => $param], ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => $param]]]];
    }
    $tpl = trim((string)setting('wa_template', ''));
    return $base + ($tpl !== ''
        ? ['type' => 'template', 'template' => ['name' => $tpl, 'language' => ['code' => setting('wa_lang', 'ar')],
            'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $text]]]]]]
        : ['type' => 'text', 'text' => ['body' => $text]]);
}

/** واتساب الأعمال الرسمي (Cloud API) */
function wa_cloud_send(string $to, string $text, string $otp = ''): array
{
    $token = trim((string)setting('wa_token', ''));
    $pid = trim((string)setting('wa_phone_id', ''));
    if ($token === '' || $pid === '') return [false, 'أكمل بيانات واتساب الأعمال.'];
    if ($otp !== '' && trim((string)setting('wa_otp_template', '')) === '') return [false, 'اكتب اسم قالب رمز التحقق أولاً.'];
    $payload = wa_cloud_payload($to, $text, $otp);
    [$code, $res] = http_request('POST', "https://graph.facebook.com/v20.0/$pid/messages", json_encode($payload, JSON_UNESCAPED_UNICODE),
        ['Authorization: Bearer ' . $token, 'Content-Type: application/json']);
    return [$code >= 200 && $code < 300, "HTTP $code: $res"];
}

/** رسالة للعميل عند تغير حالة الطلب */
function order_status_notify(int $oid, string $status): void
{
    if (!messaging_on() || setting('msg_on_' . $status, in_array($status, ['new', 'shipping', 'delivered', 'cancelled'], true) ? '1' : '0') !== '1') return;
    $o = row('SELECT * FROM orders WHERE id = ?', [$oid]);
    if (!$o || $o['phone'] === '' || $o['source'] === 'pos') return;
    $text = fill_template(msg_template($status), [
        'name' => $o['name'], 'number' => $o['number'], 'total' => money((int)$o['total'], $o['currency'], (float)$o['rate']),
        'link' => site_url('/index.php?p=track'),
    ]);
    send_message($o['phone'], $text, 'status_' . $status);
}

/* ---------- رمز التحقق OTP ---------- */
function otp_ready(): bool
{
    // واتساب الرسمي لا يرسل الرمز إلا بقالبه الخاص، وبدونه لا نطلب رمزاً حتى لا يتوقف إتمام الطلبات
    return messaging_on() && (setting('sms_mode', 'off') !== 'wa_cloud' || trim((string)setting('wa_otp_template', '')) !== '');
}

function otp_required(): bool
{
    return setting('otp_enabled', '0') === '1' && otp_ready();
}

function otp_send(string $phone): array
{
    if (!valid_phone($phone)) return [false, 'رقم الجوال غير صحيح.'];
    $o = $_SESSION['otp'] ?? [];
    if (($o['sent_at'] ?? 0) > time() - 60) return [false, 'انتظر دقيقة قبل طلب رمز جديد.'];
    $hist = array_filter($_SESSION['otp_hist'] ?? [], fn($t) => $t > time() - 3600);
    if (count($hist) >= 5) return [false, 'طلبت رموزاً كثيرة، حاول بعد ساعة.'];
    $code = (string)random_int(1000, 9999);
    [$ok, $err] = send_message($phone, fill_template(msg_template('otp'), ['code' => $code]), 'otp', $code);
    if (!$ok) return [false, 'تعذر إرسال الرمز، تأكد من الرقم أو اطلب بدون تحقق عبر الواتساب.'];
    $hist[] = time();
    $_SESSION['otp_hist'] = $hist;
    $_SESSION['otp'] = ['phone' => $phone, 'hash' => password_hash($code, PASSWORD_DEFAULT), 'exp' => time() + 300, 'tries' => 0, 'sent_at' => time()];
    return [true, null];
}

function otp_verify(string $phone, string $code): array
{
    $o = $_SESSION['otp'] ?? null;
    if (!$o || $o['phone'] !== $phone) return [false, 'اطلب رمز التحقق أولاً.'];
    if ($o['exp'] < time()) return [false, 'انتهت صلاحية الرمز، اطلب رمزاً جديداً.'];
    if ($o['tries'] >= 5) return [false, 'محاولات كثيرة، اطلب رمزاً جديداً.'];
    $_SESSION['otp']['tries']++;
    if (!password_verify(trim($code), $o['hash'])) return [false, 'رمز التحقق غير صحيح.'];
    $_SESSION['otp_ok'] = $phone;
    unset($_SESSION['otp']);
    return [true, null];
}
