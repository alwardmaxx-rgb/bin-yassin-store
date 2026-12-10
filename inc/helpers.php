<?php
/* ============ أساسيات ============ */
function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/** مسار المتجر الأساسي (يعمل في جذر الموقع أو داخل مجلد فرعي) */
function base(): string
{
    static $b = null;
    if ($b !== null) return $b;
    $s = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (basename($s) === 'admin') $s = dirname($s);
    $b = rtrim($s, '/');
    return $b;
}

function url(string $page = 'home', array $params = []): string
{
    $q = $page === 'home' ? $params : ['p' => $page] + $params;
    return base() . '/' . ($q ? 'index.php?' . http_build_query($q) : '');
}

function aurl(string $page = 'dashboard', array $params = []): string
{
    return base() . '/admin/index.php?' . http_build_query(['p' => $page] + $params);
}

function asset(string $path): string
{
    $f = ROOT . '/' . $path;
    $v = is_file($f) ? filemtime($f) : 1;
    return base() . '/' . $path . '?v=' . $v;
}

function upload_url(?string $path): string
{
    return $path ? base() . '/' . $path : base() . '/assets/img/placeholder.svg';
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function input(string $k, $def = '')
{
    $v = $_POST[$k] ?? $_GET[$k] ?? $def;
    return is_string($v) ? trim($v) : $v;
}

function int_in(string $k, int $def = 0): int
{
    $v = input($k, '');
    return is_numeric($v) ? (int)$v : $def;
}

/* ============ الإعدادات ============ */
function setting(string $k, $def = '')
{
    if (!isset($GLOBALS['__settings'])) {
        $GLOBALS['__settings'] = [];
        foreach (rows('SELECT k, v FROM settings') as $r) $GLOBALS['__settings'][$r['k']] = $r['v'];
    }
    return $GLOBALS['__settings'][$k] ?? $def;
}

function set_setting(string $k, string $v): void
{
    if (row('SELECT k FROM settings WHERE k = ?', [$k])) {
        q('UPDATE settings SET v = ? WHERE k = ?', [$v, $k]);
    } else {
        q('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
    }
    if (isset($GLOBALS['__settings'])) $GLOBALS['__settings'][$k] = $v;
}

/* ============ الحماية من CSRF ============ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('انتهت صلاحية الصفحة. ارجع وأعد المحاولة.');
    }
}

/* ============ رسائل مؤقتة ============ */
function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function flashes(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        $out .= '<div class="flash flash-' . e($t) . '" role="status">' . e($m) . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ============ العملة ============ */
function currency(): string
{
    $c = $_SESSION['currency'] ?? setting('default_currency', 'YER');
    return in_array($c, ['YER', 'SAR'], true) ? $c : 'YER';
}

function sar_rate(): float
{
    $r = (float)setting('sar_rate', '140');
    return $r > 0 ? $r : 140.0;
}

/** تنسيق مبلغ مخزّن بالريال اليمني حسب العملة المختارة */
function money(int $yer, ?string $cur = null, ?float $rate = null): string
{
    $cur = $cur ?? currency();
    if ($cur === 'SAR') {
        $v = $yer / ($rate ?? sar_rate());
        return number_format($v, 2) . ' ر.س';
    }
    return number_format($yer) . ' ر.ي';
}

/* ============ أدوات مساعدة ============ */
function slugify(string $s, string $table, int $ignoreId = 0): string
{
    $s = mb_strtolower(trim($s));
    $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', $s);
    $s = trim($s, '-') ?: 'item';
    $base = mb_substr($s, 0, 80);
    $slug = $base;
    $i = 2;
    while (row("SELECT id FROM $table WHERE slug = ? AND id <> ?", [$slug, $ignoreId])) {
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

/** رفع صورة بأمان. يرجع المسار النسبي أو null */
function upload_image(array $f, string $dir, int $maxMB = 6): ?string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    if ($f['size'] > $maxMB * 1024 * 1024) return null;
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($types[$info[2]])) return null;
    $rel = "uploads/$dir/" . date('Ym');
    $abs = ROOT . '/' . $rel;
    if (!is_dir($abs)) mkdir($abs, 0775, true);
    $name = bin2hex(random_bytes(12)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], "$abs/$name")) return null;
    return "$rel/$name";
}

/** تحويل مصفوفة الملفات المتعددة إلى قائمة */
function files_list(string $key): array
{
    $f = $_FILES[$key] ?? null;
    if (!$f || !is_array($f['name'])) return $f ? [$f] : [];
    $out = [];
    foreach ($f['name'] as $i => $n) {
        $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

function normalize_phone(string $p): string
{
    $p = strtr($p, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    return preg_replace('/[^\d+]/', '', $p);
}

function valid_phone(string $p): bool
{
    return (bool)preg_match('/^\+?\d{7,15}$/', $p);
}

/** رابط واتساب بالرقم الدولي */
function wa_link(string $text = ''): string
{
    $n = preg_replace('/\D/', '', setting('whatsapp', '967785566941'));
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

/** ترقيم الصفحات */
function paginate(int $total, int $per = 20): array
{
    $pages = max(1, (int)ceil($total / $per));
    $page = min($pages, max(1, int_in('page', 1)));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total];
}

function pager_html(array $pg, callable $link): string
{
    if ($pg['pages'] < 2) return '';
    $h = '<nav class="pager" aria-label="الصفحات">';
    for ($i = 1; $i <= $pg['pages']; $i++) {
        $h .= $i === $pg['page'] ? '<span aria-current="page">' . $i . '</span>' : '<a href="' . e($link($i)) . '">' . $i . '</a>';
    }
    return $h . '</nav>';
}

/* ============ حالات الطلب ============ */
const ORDER_STATUSES = [
    'new'       => 'جديد',
    'confirmed' => 'مؤكد',
    'preparing' => 'قيد التجهيز',
    'shipping'  => 'مع المندوب',
    'delivered' => 'تم التسليم',
    'cancelled' => 'ملغي',
];
const PAYMENT_METHODS = [
    'cod'      => 'الدفع عند الاستلام',
    'transfer' => 'تحويل عبر محفظة أو بنك',
    'whatsapp' => 'الطلب عبر الواتساب',
    'cash'     => 'نقداً في المحل',
];
const PAYMENT_STATUSES = [
    'unpaid'   => 'غير مدفوع',
    'review'   => 'بانتظار مراجعة الإيصال',
    'paid'     => 'مدفوع',
    'refunded' => 'مسترجع',
];

function status_label(string $s): string
{
    return ORDER_STATUSES[$s] ?? $s;
}

/* ============ العملاء ============ */
function customer(): ?array
{
    static $c = false;
    if ($c !== false) return $c;
    $id = $_SESSION['customer_id'] ?? 0;
    $c = $id ? row('SELECT * FROM customers WHERE id = ?', [$id]) : null;
    return $c;
}

/* ============ المشرفون ============ */
function admin(): ?array
{
    static $a = false;
    if ($a !== false) return $a;
    $id = $_SESSION['admin_id'] ?? 0;
    $a = $id ? row('SELECT id, name, username, role, phone FROM admins WHERE id = ? AND COALESCE(active, 1) = 1', [$id]) : null;
    return $a;
}

/** حد بسيط لمحاولات الدخول لكل جلسة */
function too_many_attempts(string $key, int $max = 5, int $window = 600): bool
{
    $a = array_filter($_SESSION['attempts'][$key] ?? [], fn($t) => $t > time() - $window);
    $_SESSION['attempts'][$key] = $a;
    return count($a) >= $max;
}

function note_attempt(string $key): void
{
    $_SESSION['attempts'][$key][] = time();
}

function render(string $view, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require ROOT . '/views/' . $view . '.php';
}

/* ============ الأدوار والصلاحيات ============ */
const ROLES = [
    'admin'   => 'مدير عام',
    'manager' => 'مشرف',
    'orders'  => 'موظف طلبات',
    'stock'   => 'موظف مخزن',
    'cashier' => 'كاشير',
    'courier' => 'مندوب توصيل',
];

/** الصفحات المسموحة لكل دور (المدير العام يرى كل شيء) */
function role_pages(string $role): array
{
    $orders = ['dashboard', 'orders', 'order', 'invoice', 'receipt', 'poll', 'customers'];
    $stock  = ['products', 'product', 'categories', 'stock', 'import', 'export_products', 'stock_alerts'];
    $pos    = ['pos', 'pos_search', 'pos_checkout', 'invoice', 'poll'];
    $mgr    = ['product_delete', 'coupons', 'zones', 'branches', 'pages', 'page_edit', 'reviews', 'abandoned', 'messages', 'couriers', 'reports', 'expenses', 'my_deliveries', 'deliver'];
    return match ($role) {
        'manager' => array_merge($orders, $stock, $pos, $mgr),
        'orders'  => $orders,
        'stock'   => array_merge($stock, ['poll']),
        'cashier' => $pos,
        'courier' => ['my_deliveries', 'deliver'],
        default   => [],
    };
}

function can(string $page, ?array $a = null): bool
{
    $a = $a ?? admin();
    if (!$a) return false;
    if (($a['role'] ?? 'admin') === 'admin') return true;
    return in_array($page, role_pages($a['role']), true);
}

function home_page_for(array $a): string
{
    return match ($a['role'] ?? 'admin') {
        'courier' => 'my_deliveries',
        'cashier' => 'pos',
        'stock'   => 'products',
        default   => 'dashboard',
    };
}
