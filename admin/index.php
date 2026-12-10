<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');

if (!val('SELECT COUNT(*) FROM admins')) redirect(base() . '/install.php');

$page = preg_replace('/[^a-z_]/', '', (string)($_GET['p'] ?? 'dashboard'));

function view(string $v, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require __DIR__ . '/views/' . $v . '.php';
}

/* ---------- الدخول ---------- */
if ($page === 'login') {
    $err = null;
    if (is_post()) {
        csrf_check();
        if (too_many_attempts('admin', 5)) $err = 'محاولات كثيرة. حاول بعد 10 دقائق.';
        else {
            $a = row('SELECT * FROM admins WHERE username = ?', [(string)input('username')]);
            if ($a && password_verify((string)($_POST['password'] ?? ''), $a['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$a['id'];
                redirect(aurl());
            }
            note_attempt('admin');
            $err = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
        }
    }
    view('login', ['err' => $err]);
    exit;
}
if ($page === 'logout') {
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
    redirect(aurl('login'));
}
if (!admin()) redirect(aurl('login'));
if (is_post()) csrf_check();

$A = admin();

switch ($page) {

/* ================= لوحة المعلومات ================= */
case 'dashboard':
    $today = date('Y-m-d');
    $month = date('Y-m');
    $days = [];
    for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
    foreach (rows("SELECT SUBSTR(created_at,1,10) d, SUM(total) s FROM orders WHERE status <> 'cancelled' AND created_at >= ? GROUP BY SUBSTR(created_at,1,10)", [array_key_first($days)]) as $r) {
        if (isset($days[$r['d']])) $days[$r['d']] = (int)$r['s'];
    }
    view('dashboard', [
        'title'       => 'لوحة المعلومات',
        'todayOrders' => (int)val("SELECT COUNT(*) FROM orders WHERE created_at LIKE ?", [$today . '%']),
        'todaySales'  => (int)val("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled' AND created_at LIKE ?", [$today . '%']),
        'monthSales'  => (int)val("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled' AND created_at LIKE ?", [$month . '%']),
        'newOrders'   => (int)val("SELECT COUNT(*) FROM orders WHERE status = 'new'"),
        'review'      => (int)val("SELECT COUNT(*) FROM orders WHERE payment_status = 'review' AND status <> 'cancelled'"),
        'customers'   => (int)val('SELECT COUNT(*) FROM customers'),
        'days'        => $days,
        'recent'      => rows('SELECT * FROM orders ORDER BY id DESC LIMIT 8'),
        'lowStock'    => rows('SELECT id, name, stock FROM products WHERE active = 1 AND stock <= ? ORDER BY stock LIMIT 8', [(int)setting('low_stock', '5')]),
        'top'         => rows("SELECT oi.name, SUM(oi.qty) q, SUM(oi.line_total) s FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'cancelled' AND o.created_at LIKE ? GROUP BY oi.name ORDER BY q DESC LIMIT 5", [$month . '%']),
    ]);
    break;

/* ================= المنتجات ================= */
case 'products':
    $w = ['1=1']; $p = [];
    if (($s = (string)input('q')) !== '') { $w[] = 'p.name LIKE ?'; $p[] = "%$s%"; }
    if ($c = int_in('c')) { $w[] = 'p.category_id = ?'; $p[] = $c; }
    if (input('f') === 'low') { $w[] = 'p.stock <= ?'; $p[] = (int)setting('low_stock', '5'); }
    if (input('f') === 'hidden') $w[] = 'p.active = 0';
    if (input('f') === 'bundle') $w[] = 'p.is_bundle = 1';
    $where = implode(' AND ', $w);
    $pg = paginate((int)val("SELECT COUNT(*) FROM products p WHERE $where", $p), 25);
    view('products', [
        'title' => 'المنتجات', 'pg' => $pg, 'cats' => categories(false),
        'items' => rows("SELECT p.*, c.name cat, (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY i.sort, i.id LIMIT 1) image
                         FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $where ORDER BY p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p),
    ]);
    break;

case 'product':
    $id = int_in('id');
    $p = $id ? row('SELECT * FROM products WHERE id = ?', [$id]) : null;
    if ($id && !$p) redirect(aurl('products'));
    $errors = [];
    if (is_post()) {
        $d = [
            'name'        => mb_substr((string)input('name'), 0, 180),
            'category_id' => int_in('category_id') ?: null,
            'description' => (string)input('description'),
            'price'       => max(0, int_in('price')),
            'sale_price'  => input('sale_price') === '' ? null : max(0, int_in('sale_price')),
            'sale_ends'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('sale_ends')) ? input('sale_ends') . ' 23:59:59' : null,
            'stock'       => max(0, int_in('stock')),
            'is_bundle'   => input('is_bundle') ? 1 : 0,
            'featured'    => input('featured') ? 1 : 0,
            'active'      => input('active') ? 1 : 0,
        ];
        if (mb_strlen($d['name']) < 2) $errors[] = 'اكتب اسم المنتج.';
        if ($d['price'] < 1) $errors[] = 'اكتب سعر المنتج.';
        if ($d['sale_price'] !== null && $d['sale_price'] >= $d['price']) $errors[] = 'سعر العرض يجب أن يكون أقل من السعر الأصلي.';
        if (!$errors) {
            $pdo = db();
            $pdo->beginTransaction();
            $slugIn = trim((string)input('slug'));
            $d['slug'] = slugify($slugIn !== '' ? $slugIn : $d['name'], 'products', $id);
            if ($id) update('products', $d, $id);
            else { $d['created_at'] = now(); $id = insert('products', $d); }

            // الصور: حذف المحدد، الصورة الرئيسية، ثم رفع الجديد
            foreach ((array)($_POST['del_img'] ?? []) as $iid) {
                $im = row('SELECT * FROM product_images WHERE id = ? AND product_id = ?', [(int)$iid, $id]);
                if ($im) { @unlink(ROOT . '/' . $im['path']); q('DELETE FROM product_images WHERE id = ?', [$im['id']]); }
            }
            if ($main = int_in('main_img')) {
                q('UPDATE product_images SET sort = 1 WHERE product_id = ?', [$id]);
                q('UPDATE product_images SET sort = 0 WHERE id = ? AND product_id = ?', [$main, $id]);
            }
            $bad = 0;
            foreach (files_list('images') as $f) {
                if (($f['error'] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
                $path = upload_image($f, 'products');
                if ($path) insert('product_images', ['product_id' => $id, 'path' => $path, 'sort' => 5]);
                else $bad++;
            }
            if ($bad) flash("تعذر رفع $bad صورة. الصيغ المسموحة: JPG وPNG وWEBP حتى 6 ميجابايت.", 'warn');

            // الخيارات
            $oldOpts = array_column(rows('SELECT id FROM product_options WHERE product_id = ?', [$id]), 'id');
            if ($oldOpts) {
                q('DELETE FROM product_option_values WHERE option_id IN (' . implode(',', array_map('intval', $oldOpts)) . ')');
                q('DELETE FROM product_options WHERE product_id = ?', [$id]);
            }
            $si = 0;
            foreach ((array)($_POST['opt'] ?? []) as $o) {
                $name = trim((string)($o['name'] ?? ''));
                $vals = array_filter((array)($o['values'] ?? []), fn($v) => trim((string)($v['value'] ?? '')) !== '');
                if ($name === '' || !$vals) continue;
                $oid = insert('product_options', ['product_id' => $id, 'name' => mb_substr($name, 0, 100), 'sort' => $si++]);
                $vi = 0;
                foreach ($vals as $v) {
                    insert('product_option_values', [
                        'option_id'  => $oid, 'value' => mb_substr(trim((string)$v['value']), 0, 100),
                        'price_diff' => (int)($v['diff'] ?? 0),
                        'stock'      => ($v['stock'] ?? '') === '' ? null : max(0, (int)$v['stock']),
                        'sort'       => $vi++,
                    ]);
                }
            }

            // محتويات الباقة
            q('DELETE FROM bundle_items WHERE bundle_id = ?', [$id]);
            if ($d['is_bundle']) {
                foreach ((array)($_POST['bundle'] ?? []) as $b) {
                    $bp = (int)($b['product_id'] ?? 0);
                    if ($bp && $bp !== $id) insert('bundle_items', ['bundle_id' => $id, 'product_id' => $bp, 'qty' => max(1, (int)($b['qty'] ?? 1))]);
                }
            }
            $pdo->commit();
            flash('تم حفظ المنتج.');
            redirect(aurl('product', ['id' => $id]));
        }
        $p = array_merge($p ?? [], $d, ['id' => $id]);
    }
    view('product', [
        'title'   => $id ? 'تعديل منتج' : 'منتج جديد',
        'p'       => $p, 'errors' => $errors, 'cats' => categories(false),
        'images'  => $id ? product_images($id) : [],
        'options' => $id ? product_options($id) : [],
        'bundle'  => $id ? rows('SELECT product_id, qty FROM bundle_items WHERE bundle_id = ?', [$id]) : [],
        'allProducts' => rows('SELECT id, name FROM products WHERE is_bundle = 0 AND id <> ? ORDER BY name', [$id]),
    ]);
    break;

case 'product_delete':
    if (is_post() && ($id = int_in('id'))) {
        if (val('SELECT COUNT(*) FROM order_items WHERE product_id = ?', [$id])) {
            update('products', ['active' => 0], $id);
            flash('المنتج مرتبط بطلبات سابقة، فتم إخفاؤه بدل حذفه.', 'warn');
        } else {
            foreach (product_images($id) as $im) @unlink(ROOT . '/' . $im['path']);
            q('DELETE FROM product_images WHERE product_id = ?', [$id]);
            $opts = array_column(rows('SELECT id FROM product_options WHERE product_id = ?', [$id]), 'id');
            if ($opts) q('DELETE FROM product_option_values WHERE option_id IN (' . implode(',', array_map('intval', $opts)) . ')');
            q('DELETE FROM product_options WHERE product_id = ?', [$id]);
            q('DELETE FROM bundle_items WHERE bundle_id = ? OR product_id = ?', [$id, $id]);
            q('DELETE FROM products WHERE id = ?', [$id]);
            flash('تم حذف المنتج.');
        }
    }
    redirect(aurl('products'));

case 'stock':
    if (is_post()) {
        foreach ((array)($_POST['stock'] ?? []) as $pid => $st) {
            if ($st !== '') q('UPDATE products SET stock = ? WHERE id = ?', [max(0, (int)$st), (int)$pid]);
        }
        flash('تم تحديث المخزون.');
    }
    redirect($_SERVER['HTTP_REFERER'] ?? aurl('products'));

/* ================= الأقسام ================= */
case 'categories':
    if (is_post()) {
        $act = input('act');
        $id = int_in('id');
        if ($act === 'save') {
            $name = mb_substr((string)input('name'), 0, 120);
            if ($name === '') flash('اكتب اسم القسم.', 'err');
            else {
                $d = ['name' => $name, 'sort' => int_in('sort'), 'active' => input('active') ? 1 : 0, 'slug' => slugify($name, 'categories', $id)];
                $id ? update('categories', $d, $id) : insert('categories', $d);
                flash('تم حفظ القسم.');
            }
        } elseif ($act === 'delete' && $id) {
            q('UPDATE products SET category_id = NULL WHERE category_id = ?', [$id]);
            q('DELETE FROM categories WHERE id = ?', [$id]);
            flash('تم حذف القسم، ونُقلت منتجاته إلى «بدون قسم».');
        }
        redirect(aurl('categories'));
    }
    view('categories', ['title' => 'الأقسام', 'items' => categories(false), 'edit' => int_in('edit') ? row('SELECT * FROM categories WHERE id = ?', [int_in('edit')]) : null]);
    break;

/* ================= الطلبات ================= */
case 'orders':
    $w = ['1=1']; $p = [];
    if (($st = (string)input('status')) !== '' && isset(ORDER_STATUSES[$st])) { $w[] = 'status = ?'; $p[] = $st; }
    if (($pm = (string)input('payment')) !== '' && isset(PAYMENT_METHODS[$pm])) { $w[] = 'payment = ?'; $p[] = $pm; }
    if (input('review') === '1') $w[] = "payment_status = 'review'";
    if (($s = (string)input('q')) !== '') { $w[] = '(number LIKE ? OR name LIKE ? OR phone LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('from'))) { $w[] = 'created_at >= ?'; $p[] = input('from') . ' 00:00:00'; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('to'))) { $w[] = 'created_at <= ?'; $p[] = input('to') . ' 23:59:59'; }
    $where = implode(' AND ', $w);
    if (input('export') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="orders-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['رقم الطلب', 'التاريخ', 'العميل', 'الجوال', 'المنطقة', 'العنوان', 'الدفع', 'حالة الدفع', 'الحالة', 'المجموع', 'الخصم', 'التوصيل', 'الإجمالي (ر.ي)', 'الكوبون']);
        foreach (rows("SELECT * FROM orders WHERE $where ORDER BY id DESC", $p) as $o) {
            fputcsv($out, [$o['number'], $o['created_at'], $o['name'], $o['phone'], $o['zone_name'], $o['address'], PAYMENT_METHODS[$o['payment']] ?? $o['payment'],
                PAYMENT_STATUSES[$o['payment_status']] ?? '', status_label($o['status']), $o['subtotal'], $o['discount'], $o['delivery_fee'], $o['total'], $o['coupon_code']]);
        }
        exit;
    }
    $pg = paginate((int)val("SELECT COUNT(*) FROM orders WHERE $where", $p), 30);
    $counts = [];
    foreach (rows('SELECT status, COUNT(*) n FROM orders GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];
    view('orders', ['title' => 'الطلبات', 'pg' => $pg, 'counts' => $counts,
        'items' => rows("SELECT * FROM orders WHERE $where ORDER BY id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p)]);
    break;

case 'order':
    $o = row('SELECT * FROM orders WHERE id = ?', [int_in('id')]);
    if (!$o) redirect(aurl('orders'));
    if (is_post()) {
        $st = (string)input('status');
        $ps = (string)input('payment_status');
        $note = mb_substr((string)input('note'), 0, 500);
        $chg = [];
        if (isset(ORDER_STATUSES[$st]) && $st !== $o['status']) {
            if ($o['status'] === 'cancelled') {
                flash('لا يمكن إعادة تفعيل طلب ملغي، أنشئ طلباً جديداً بدلاً منه.', 'err');
                redirect(aurl('order', ['id' => $o['id']]));
            }
            if ($st === 'cancelled') restock_order((int)$o['id']);
            $chg['status'] = $st;
        }
        if (isset(PAYMENT_STATUSES[$ps]) && $ps !== $o['payment_status']) $chg['payment_status'] = $ps;
        if ($chg || $note !== '') {
            if ($chg) update('orders', $chg + ['updated_at' => now()], (int)$o['id']);
            $txt = [];
            if (isset($chg['status'])) $txt[] = 'الحالة: ' . status_label($chg['status']);
            if (isset($chg['payment_status'])) $txt[] = 'الدفع: ' . PAYMENT_STATUSES[$chg['payment_status']];
            if ($note !== '') $txt[] = $note;
            insert('order_log', ['order_id' => $o['id'], 'status' => $chg['status'] ?? $o['status'], 'note' => implode(' | ', $txt), 'admin_id' => $A['id'], 'created_at' => now()]);
            flash('تم تحديث الطلب.');
        }
        redirect(aurl('order', ['id' => $o['id']]));
    }
    view('order', ['title' => 'الطلب ' . $o['number'], 'o' => $o,
        'items' => rows('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]),
        'log'   => rows('SELECT l.*, a.name admin FROM order_log l LEFT JOIN admins a ON a.id = l.admin_id WHERE order_id = ? ORDER BY l.id DESC', [$o['id']]),
        'cust'  => $o['customer_id'] ? row('SELECT * FROM customers WHERE id = ?', [$o['customer_id']]) : null]);
    break;

case 'invoice':
    $o = row('SELECT * FROM orders WHERE id = ?', [int_in('id')]);
    if (!$o) redirect(aurl('orders'));
    view('invoice', ['o' => $o, 'items' => rows('SELECT * FROM order_items WHERE order_id = ?', [$o['id']])]);
    break;

case 'receipt':
    $o = row('SELECT receipt_path FROM orders WHERE id = ?', [int_in('id')]);
    $f = $o && $o['receipt_path'] ? realpath(ROOT . '/' . $o['receipt_path']) : false;
    if (!$f || !str_starts_with($f, realpath(ROOT . '/uploads/receipts'))) { http_response_code(404); exit('غير موجود'); }
    header('Content-Type: ' . (mime_content_type($f) ?: 'application/octet-stream'));
    header('Cache-Control: private, max-age=3600');
    readfile($f);
    exit;

/* ================= الكوبونات ================= */
case 'coupons':
    if (is_post()) {
        $id = int_in('id');
        if (input('act') === 'delete' && $id) { q('DELETE FROM coupons WHERE id = ?', [$id]); flash('تم حذف الكوبون.'); }
        else {
            $code = mb_strtoupper(preg_replace('/\s+/', '', (string)input('code')));
            $d = ['code' => $code, 'type' => input('type') === 'fixed' ? 'fixed' : 'percent', 'value' => max(0, int_in('value')),
                  'min_total' => max(0, int_in('min_total')), 'max_uses' => input('max_uses') === '' ? null : max(1, int_in('max_uses')),
                  'expires' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('expires')) ? input('expires') . ' 23:59:59' : null,
                  'active' => input('active') ? 1 : 0];
            if ($code === '' || $d['value'] < 1) flash('اكتب الكود وقيمة الخصم.', 'err');
            elseif ($d['type'] === 'percent' && $d['value'] > 90) flash('نسبة الخصم يجب ألا تتجاوز 90%.', 'err');
            elseif (row('SELECT id FROM coupons WHERE UPPER(code) = ? AND id <> ?', [$code, $id])) flash('هذا الكود مستخدم.', 'err');
            else { $id ? update('coupons', $d, $id) : insert('coupons', $d); flash('تم حفظ الكوبون.'); }
        }
        redirect(aurl('coupons'));
    }
    view('coupons', ['title' => 'الكوبونات', 'items' => rows('SELECT * FROM coupons ORDER BY id DESC'),
        'edit' => int_in('edit') ? row('SELECT * FROM coupons WHERE id = ?', [int_in('edit')]) : null]);
    break;

/* ================= مناطق التوصيل ================= */
case 'zones':
    if (is_post()) {
        $id = int_in('id');
        if (input('act') === 'delete' && $id) { q('DELETE FROM zones WHERE id = ?', [$id]); flash('تم حذف المنطقة.'); }
        else {
            $d = ['name' => mb_substr((string)input('name'), 0, 120), 'fee' => max(0, int_in('fee')), 'sort' => int_in('sort'), 'active' => input('active') ? 1 : 0];
            if ($d['name'] === '') flash('اكتب اسم المنطقة.', 'err');
            else { $id ? update('zones', $d, $id) : insert('zones', $d); flash('تم حفظ المنطقة.'); }
        }
        redirect(aurl('zones'));
    }
    view('zones', ['title' => 'مناطق التوصيل', 'items' => zones(false), 'edit' => int_in('edit') ? row('SELECT * FROM zones WHERE id = ?', [int_in('edit')]) : null]);
    break;

/* ================= العملاء ================= */
case 'customers':
    $w = '1=1'; $p = [];
    if (($s = (string)input('q')) !== '') { $w = '(c.name LIKE ? OR c.phone LIKE ?)'; $p = ["%$s%", "%$s%"]; }
    $pg = paginate((int)val("SELECT COUNT(*) FROM customers c WHERE $w", $p), 30);
    view('customers', ['title' => 'العملاء', 'pg' => $pg,
        'items' => rows("SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) n,
                         (SELECT COALESCE(SUM(total),0) FROM orders o WHERE o.customer_id = c.id AND o.status <> 'cancelled') spent
                         FROM customers c WHERE $w ORDER BY c.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p)]);
    break;

/* ================= التقارير ================= */
case 'reports':
    $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('from')) ? input('from') : date('Y-m-01');
    $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('to')) ? input('to') : date('Y-m-d');
    $rng  = [$from . ' 00:00:00', $to . ' 23:59:59'];
    $base = "FROM orders WHERE status <> 'cancelled' AND created_at BETWEEN ? AND ?";
    $daily = rows("SELECT SUBSTR(created_at,1,10) d, COUNT(*) n, SUM(total) s $base GROUP BY SUBSTR(created_at,1,10) ORDER BY d", $rng);
    if (input('export') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="sales-' . $from . '-' . $to . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['التاريخ', 'عدد الطلبات', 'المبيعات (ر.ي)']);
        foreach ($daily as $r) fputcsv($out, [$r['d'], $r['n'], $r['s']]);
        exit;
    }
    view('reports', [
        'title' => 'التقارير', 'from' => $from, 'to' => $to, 'daily' => $daily,
        'tot'   => row("SELECT COUNT(*) n, COALESCE(SUM(total),0) s, COALESCE(SUM(discount),0) d, COALESCE(SUM(delivery_fee),0) f $base", $rng),
        'cancelled' => (int)val("SELECT COUNT(*) FROM orders WHERE status = 'cancelled' AND created_at BETWEEN ? AND ?", $rng),
        'byPay' => rows("SELECT payment, COUNT(*) n, SUM(total) s $base GROUP BY payment ORDER BY s DESC", $rng),
        'byZone' => rows("SELECT zone_name, COUNT(*) n, SUM(total) s $base GROUP BY zone_name ORDER BY s DESC LIMIT 10", $rng),
        'top'   => rows("SELECT oi.name, SUM(oi.qty) q, SUM(oi.line_total) s FROM order_items oi JOIN orders o ON o.id = oi.order_id
                         WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ? GROUP BY oi.name ORDER BY s DESC LIMIT 10", $rng),
        'coupons' => rows("SELECT coupon_code, COUNT(*) n, SUM(discount) d $base AND coupon_code IS NOT NULL GROUP BY coupon_code ORDER BY n DESC", $rng),
    ]);
    break;

/* ================= متابعة الطلبات الجديدة (للتنبيه) ================= */
case 'poll':
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $last = row("SELECT id, number, name, total FROM orders ORDER BY id DESC LIMIT 1");
    echo json_encode([
        'new'    => (int)val("SELECT COUNT(*) FROM orders WHERE status = 'new'"),
        'last'   => $last ? (int)$last['id'] : 0,
        'label'  => $last ? 'طلب ' . $last['number'] . ' من ' . $last['name'] . ' بقيمة ' . money((int)$last['total'], 'YER') : '',
        'url'    => $last ? aurl('order', ['id' => $last['id']]) : '',
    ], JSON_UNESCAPED_UNICODE);
    exit;

/* ================= الصفحات ================= */
case 'pages':
    view('pages', ['title' => 'صفحات المتجر', 'items' => rows('SELECT id, slug, title, active, sort, updated_at FROM pages ORDER BY sort, id')]);
    break;

case 'page_edit':
    $id = int_in('id');
    $pg = $id ? row('SELECT * FROM pages WHERE id = ?', [$id]) : null;
    $core = ['about', 'returns', 'shipping', 'privacy', 'terms'];
    if (is_post()) {
        if (input('act') === 'delete' && $pg) {
            if (in_array($pg['slug'], $core, true)) flash('هذه صفحة أساسية، يمكنك إخفاؤها بدل حذفها.', 'err');
            else { q('DELETE FROM pages WHERE id = ?', [$id]); flash('تم حذف الصفحة.'); }
            redirect(aurl('pages'));
        }
        $title = mb_substr((string)input('title'), 0, 150);
        if ($title === '') { flash('اكتب عنوان الصفحة.', 'err'); redirect(aurl('page_edit', $id ? ['id' => $id] : [])); }
        $d = ['title' => $title, 'body' => (string)input('body'), 'sort' => int_in('sort'), 'active' => input('active') ? 1 : 0, 'updated_at' => now()];
        if ($id) update('pages', $d, $id);
        else { $d['slug'] = slugify((string)input('slug') ?: $title, 'pages'); $id = insert('pages', $d); }
        flash('تم حفظ الصفحة.');
        redirect(aurl('page_edit', ['id' => $id]));
    }
    view('page_edit', ['title' => $pg ? 'تعديل: ' . $pg['title'] : 'صفحة جديدة', 'pg' => $pg, 'core' => $pg && in_array($pg['slug'], $core, true)]);
    break;

/* ================= الإعدادات ================= */
case 'settings':
    $keys = ['store_name', 'tagline', 'meta_description', 'topbar_text', 'hero_title', 'hero_title2', 'hero_text', 'promo_title', 'promo_text', 'promo_code',
             'phone_main', 'phone_orders', 'phone_service', 'phone_complaints', 'phone_payments', 'phone_returns', 'whatsapp',
             'sar_rate', 'default_currency', 'free_shipping_over', 'low_stock', 'wallets', 'footer_about', 'security_note',
             'tg_token', 'tg_chat_id', 'site_url', 'og_image_note'];
    if (is_post()) {
        foreach ($keys as $k) set_setting($k, mb_substr((string)input($k), 0, 2000));
        set_setting('tg_notify', input('tg_notify') ? '1' : '0');
        foreach (['cod', 'transfer', 'whatsapp'] as $m) set_setting('pay_' . $m, input('pay_' . $m) ? '1' : '0');
        flash('تم حفظ الإعدادات.');
        if (input('act') === 'tg_test') {
            [$okk, $er] = tg_send('✅ رسالة تجريبية من متجر ' . input('store_name', 'بن ياسين') . '. التنبيهات تعمل.');
            flash($okk ? 'وصلت الرسالة التجريبية إلى تيليجرام.' : 'لم تصل الرسالة: ' . $er, $okk ? 'ok' : 'err');
            redirect(aurl('settings') . '#tg');
        }
        redirect(aurl('settings'));
    }
    view('settings', ['title' => 'الإعدادات']);
    break;

/* ================= المشرفون ================= */
case 'admins':
    if (is_post()) {
        $act = input('act');
        if ($act === 'add') {
            $u = (string)input('username'); $pw = (string)($_POST['password'] ?? '');
            if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $u)) flash('اسم المستخدم بالإنجليزية (3 أحرف على الأقل).', 'err');
            elseif (mb_strlen($pw) < 8) flash('كلمة المرور 8 أحرف على الأقل.', 'err');
            elseif (row('SELECT id FROM admins WHERE username = ?', [$u])) flash('اسم المستخدم موجود.', 'err');
            else { insert('admins', ['name' => mb_substr((string)input('name'), 0, 100) ?: $u, 'username' => $u, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'created_at' => now()]); flash('تمت إضافة المشرف.'); }
        } elseif ($act === 'password') {
            $me = row('SELECT * FROM admins WHERE id = ?', [$A['id']]);
            $np = (string)($_POST['new_password'] ?? '');
            if (!password_verify((string)($_POST['password'] ?? ''), $me['password_hash'])) flash('كلمة المرور الحالية غير صحيحة.', 'err');
            elseif (mb_strlen($np) < 8) flash('كلمة المرور الجديدة 8 أحرف على الأقل.', 'err');
            else { update('admins', ['password_hash' => password_hash($np, PASSWORD_DEFAULT)], (int)$A['id']); flash('تم تغيير كلمة المرور.'); }
        } elseif ($act === 'delete') {
            $id = int_in('id');
            if ($id === (int)$A['id']) flash('لا يمكنك حذف حسابك.', 'err');
            else { q('DELETE FROM admins WHERE id = ?', [$id]); flash('تم حذف المشرف.'); }
        }
        redirect(aurl('admins'));
    }
    view('admins', ['title' => 'المشرفون', 'items' => rows('SELECT id, name, username, created_at FROM admins ORDER BY id')]);
    break;

default:
    redirect(aurl());
}
