<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/backup.php';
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
            $a = row('SELECT * FROM admins WHERE username = ? AND COALESCE(active, 1) = 1', [(string)input('username')]);
            if ($a && password_verify((string)($_POST['password'] ?? ''), $a['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$a['id'];
                redirect(aurl(home_page_for($a)));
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
if (!can($page)) {
    if ($page === 'dashboard') redirect(aurl(home_page_for($A)));
    http_response_code(403);
    flash('ليست لديك صلاحية لفتح هذه الصفحة.', 'err');
    redirect(aurl(home_page_for($A)));
}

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
        'dlv'         => delivery_apps(false) ? ['open' => (int)val("SELECT COUNT(*) FROM deliveries WHERE state IN ('queued', 'sending', 'sent', 'accepted', 'picked_up')"),
                                                'bad' => (int)val("SELECT COUNT(*) FROM deliveries d JOIN orders o ON o.id = d.order_id WHERE d.state IN ('error', 'failed') AND o.status NOT IN ('delivered', 'cancelled')")] : null,
        'days'        => $days,
        'recent'      => rows('SELECT * FROM orders ORDER BY id DESC LIMIT 8'),
        'lowStock'    => rows('SELECT id, name, stock FROM products WHERE active = 1 AND stock <= ? ORDER BY stock LIMIT 8', [(int)setting('low_stock', '5')]),
        'top'         => rows("SELECT oi.name, SUM(oi.qty) q, SUM(oi.line_total) s FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'cancelled' AND o.created_at LIKE ? GROUP BY oi.name ORDER BY q DESC LIMIT 5", [$month . '%']),
    ]);
    break;

/* ================= المنتجات ================= */
case 'products':
    $w = ['1=1']; $p = [];
    if (($s = (string)input('q')) !== '') { $w[] = '(p.name LIKE ? OR p.sku = ? OR p.barcode = ?)'; array_push($p, "%$s%", $s, $s); }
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
            'sku'         => mb_substr((string)input('sku'), 0, 64) ?: null,
            'barcode'     => mb_substr((string)input('barcode'), 0, 64) ?: null,
            'cost'        => max(0, int_in('cost')),
            'is_bundle'   => input('is_bundle') ? 1 : 0,
            'featured'    => input('featured') ? 1 : 0,
            'active'      => input('active') ? 1 : 0,
        ];
        if (mb_strlen($d['name']) < 2) $errors[] = 'اكتب اسم المنتج.';
        if ($d['price'] < 1) $errors[] = 'اكتب سعر المنتج.';
        if ($d['sale_price'] !== null && $d['sale_price'] >= $d['price']) $errors[] = 'سعر العرض يجب أن يكون أقل من السعر الأصلي.';
        foreach (['sku' => 'رمز المنتج', 'barcode' => 'الباركود'] as $k => $lbl) {
            if ($d[$k] !== null && row("SELECT id FROM products WHERE $k = ? AND id <> ?", [$d[$k], $id])) $errors[] = "$lbl مستخدم لمنتج آخر.";
        }
        $wasStock = $p ? (int)$p['stock'] : 0;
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
            if ($wasStock < 1 && $d['stock'] > 0) after_restock($id);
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
            if ($st !== '') set_stock((int)$pid, (int)$st);
        }
        flash('تم تحديث المخزون.');
    }
    redirect($_SERVER['HTTP_REFERER'] ?? aurl('products'));

/* ================= استيراد وتصدير المنتجات ================= */
case 'export_products':
    header('Content-Type: text/csv; charset=utf-8');
    $tpl = input('template') === '1';
    header('Content-Disposition: attachment; filename="' . ($tpl ? 'products-template' : 'products-' . date('Ymd')) . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['رقم', 'الرمز', 'الباركود', 'الاسم', 'القسم', 'السعر', 'سعر العرض', 'التكلفة', 'المخزون', 'ظاهر']);
    if ($tpl) {
        fputcsv($out, ['', 'POT-24', '6281234567890', 'قدر جرانيت 24 سم', 'أدوات المطبخ', '12000', '', '8000', '20', '1']);
    } else {
        foreach (rows('SELECT p.*, c.name cat FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id') as $r) {
            fputcsv($out, [$r['id'], $r['sku'], $r['barcode'], $r['name'], $r['cat'], $r['price'], $r['sale_price'], $r['cost'], $r['stock'], $r['active']]);
        }
    }
    exit;

case 'import':
    $result = null;
    if (is_post()) {
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) flash('اختر ملف CSV (حتى 5 ميجابايت).', 'err');
        elseif (!preg_match('/\.(csv|txt)$/i', (string)$f['name'])) flash('احفظ ملف Excel بصيغة CSV UTF-8 ثم ارفعه.', 'err');
        else {
            $rowsIn = read_csv($f['tmp_name']);
            if (!$rowsIn) flash('الملف فارغ أو أسماء الأعمدة غير معروفة.', 'err');
            else {
                $result = import_products($rowsIn, (bool)input('create'), input('mode') === 'stock');
                flash("تم: تحديث {$result['updated']}، وإضافة {$result['created']}، وتخطي {$result['skipped']}.");
            }
        }
    }
    view('import', ['title' => 'استيراد وتصدير المنتجات', 'result' => $result]);
    break;

/* ================= نقطة البيع (كاشير) ================= */
case 'pos':
    view('pos', ['title' => 'نقطة البيع', 'branches' => rows('SELECT * FROM branches WHERE active = 1 ORDER BY sort, name')]);
    break;

case 'pos_search':
    header('Content-Type: application/json; charset=utf-8');
    $qs = trim((string)input('q'));
    $exact = $qs !== '' ? find_product_by_code($qs) : null;
    $list = $exact ? [$exact] : ($qs === '' ? rows('SELECT * FROM products WHERE active = 1 ORDER BY featured DESC, id DESC LIMIT 24')
        : rows('SELECT * FROM products WHERE active = 1 AND name LIKE ? ORDER BY name LIMIT 24', ["%$qs%"]));
    echo json_encode(['exact' => (bool)$exact, 'items' => array_map(fn($p) => [
        'id' => (int)$p['id'], 'name' => $p['name'], 'sku' => $p['sku'], 'price' => effective_price($p), 'stock' => (int)$p['stock'],
        'image' => upload_url(product_image((int)$p['id'])),
        'options' => array_map(fn($o) => ['id' => (int)$o['id'], 'name' => $o['name'], 'values' => array_map(fn($v) => ['id' => (int)$v['id'], 'value' => $v['value'], 'diff' => (int)$v['price_diff'], 'stock' => $v['stock'] === null ? null : (int)$v['stock']], $o['values'])], product_options((int)$p['id'])),
    ], $list)], JSON_UNESCAPED_UNICODE);
    exit;

case 'pos_checkout':
    header('Content-Type: application/json; charset=utf-8');
    if (!is_post()) { echo json_encode(['ok' => false]); exit; }
    $in = json_decode((string)input('payload'), true) ?: [];
    [$lines, $err] = build_lines((array)($in['items'] ?? []));
    if ($err) { echo json_encode(['ok' => false, 'error' => $err], JSON_UNESCAPED_UNICODE); exit; }
    $sub = array_sum(array_column($lines, 'total'));
    $disc = min($sub, max(0, (int)($in['discount'] ?? 0)));
    $pay = in_array($in['payment'] ?? '', ['cash', 'transfer'], true) ? $in['payment'] : 'cash';
    $branch = (int)($in['branch_id'] ?? 0) ?: null;
    $sumP = ['lines' => $lines, 'subtotal' => $sub, 'coupon' => null, 'discount' => $disc, 'zone' => null, 'fee' => 0, 'total' => $sub - $disc];
    [$oid, $err] = place_order([
        'name' => mb_substr(trim((string)($in['name'] ?? '')), 0, 120) ?: 'عميل المحل', 'phone' => normalize_phone((string)($in['phone'] ?? '')),
        'address' => '', 'notes' => mb_substr((string)($in['notes'] ?? ''), 0, 300), 'payment' => $pay, 'customer_id' => null,
        'status' => 'delivered', 'payment_status' => 'paid', 'source' => 'pos', 'branch_id' => $branch, 'delivery_type' => 'pickup',
        'currency' => 'YER', 'collected' => $sub - $disc, 'settled' => 1, 'admin_id' => $A['id'], 'log_note' => 'بيع من نقطة البيع بواسطة ' . $A['name'],
    ], $sumP);
    if ($err) { echo json_encode(['ok' => false, 'error' => $err], JSON_UNESCAPED_UNICODE); exit; }
    $o = row('SELECT number, total FROM orders WHERE id = ?', [$oid]);
    echo json_encode(['ok' => true, 'id' => $oid, 'number' => $o['number'], 'total' => (int)$o['total'], 'invoice' => aurl('invoice', ['id' => $oid])], JSON_UNESCAPED_UNICODE);
    exit;

/* ================= المناديب ================= */
case 'my_deliveries':
    $me = (int)$A['id'];
    $own = ($A['role'] ?? 'admin') === 'courier';
    $w = $own ? 'courier_id = ?' : 'courier_id IS NOT NULL';
    $pp = $own ? [$me] : [];
    view('my_deliveries', ['title' => $own ? 'توصيلاتي' : 'كل التوصيلات',
        'pending' => rows("SELECT o.*, a.name courier FROM orders o LEFT JOIN admins a ON a.id = o.courier_id WHERE $w AND status = 'shipping' ORDER BY o.id", $pp),
        'done'    => rows("SELECT * FROM orders WHERE $w AND status = 'delivered' AND collected_at LIKE ? ORDER BY collected_at DESC", array_merge($pp, [date('Y-m-d') . '%'])),
        'owed'    => (int)val("SELECT COALESCE(SUM(collected),0) FROM orders WHERE $w AND settled = 0 AND collected IS NOT NULL AND source <> 'pos'", $pp)]);
    break;

case 'deliver':
    $o = row('SELECT * FROM orders WHERE id = ?', [int_in('id')]);
    $own = ($A['role'] ?? 'admin') === 'courier';
    if (!$o || ($own && (int)$o['courier_id'] !== (int)$A['id']) || $o['status'] !== 'shipping') { flash('الطلب غير متاح.', 'err'); redirect(aurl('my_deliveries')); }
    if (is_post()) {
        if (input('act') === 'failed') {
            insert('order_log', ['order_id' => $o['id'], 'status' => 'shipping', 'note' => 'تعذر التسليم: ' . mb_substr((string)input('reason'), 0, 300), 'admin_id' => $A['id'], 'created_at' => now()]);
            flash('تم تسجيل سبب تعذر التسليم.', 'warn');
        } else {
            $paid = $o['payment_status'] === 'paid';
            $col = $paid ? 0 : max(0, int_in('collected'));
            update('orders', ['status' => 'delivered', 'collected' => $col, 'collected_at' => now(), 'payment_status' => $paid || $col >= (int)$o['total'] ? 'paid' : $o['payment_status'], 'updated_at' => now()], (int)$o['id']);
            insert('order_log', ['order_id' => $o['id'], 'status' => 'delivered', 'note' => 'سلّمه المندوب' . ($col ? ' وحصّل ' . money($col, 'YER') : ''), 'admin_id' => $A['id'], 'created_at' => now()]);
            on_status_change((int)$o['id'], 'delivered');
            flash('تم تسجيل التسليم.');
        }
    }
    redirect(aurl('my_deliveries'));

case 'couriers':
    if (is_post() && ($cid = int_in('courier_id'))) {
        $n = q("UPDATE orders SET settled = 1, settled_at = ? WHERE courier_id = ? AND settled = 0 AND collected IS NOT NULL", [now(), $cid])->rowCount();
        flash("تمت تسوية $n طلب للمندوب.");
        redirect(aurl('couriers'));
    }
    view('couriers', ['title' => 'المناديب والتحصيل',
        'items' => rows("SELECT a.id, a.name, a.phone, a.active,
            (SELECT COUNT(*) FROM orders o WHERE o.courier_id = a.id AND o.status = 'shipping') pending,
            (SELECT COUNT(*) FROM orders o WHERE o.courier_id = a.id AND o.status = 'delivered' AND o.collected_at LIKE ?) today,
            (SELECT COALESCE(SUM(collected),0) FROM orders o WHERE o.courier_id = a.id AND o.settled = 0 AND o.collected IS NOT NULL) owed,
            (SELECT COUNT(*) FROM orders o WHERE o.courier_id = a.id AND o.settled = 0 AND o.collected IS NOT NULL) owed_n
            FROM admins a WHERE a.role = 'courier' ORDER BY a.active DESC, a.name", [date('Y-m-d') . '%']),
        'unsettled' => rows("SELECT o.*, a.name courier FROM orders o JOIN admins a ON a.id = o.courier_id WHERE o.settled = 0 AND o.collected IS NOT NULL ORDER BY o.collected_at DESC LIMIT 100")]);
    break;

/* ================= تطبيقات التوصيل ================= */
case 'delivery_apps':
    if (is_post()) {
        $id = int_in('id');
        $act = (string)input('act');
        $cur = $id ? row('SELECT * FROM delivery_apps WHERE id = ?', [$id]) : null;
        if ($id && !$cur) redirect(aurl('delivery_apps'));
        if ($act === 'settle' && $cur) {
            flash('تمت تسوية ' . delivery_settle($id) . ' طلب مع ' . $cur['name'] . '.');
            redirect(aurl('delivery_apps'));
        }
        if ($act === 'key' && $cur) {
            update('delivery_apps', ['access_key' => delivery_new_key()], $id);
            flash('تم إنشاء رابط ومفتاح جديدين، والقديم لم يعد يعمل. أرسل الجديد إلى الشركة.');
            redirect(aurl('delivery_apps', ['edit' => $id]));
        }
        if ($act === 'delete' && $cur) {
            if (val('SELECT COUNT(*) FROM deliveries WHERE app_id = ?', [$id])) { update('delivery_apps', ['active' => 0], $id); flash('للتطبيق طلبات سابقة، فتم إيقافه بدل حذفه.', 'warn'); }
            else { q('DELETE FROM delivery_apps WHERE id = ?', [$id]); flash('تم الحذف.'); }
            redirect(aurl('delivery_apps'));
        }
        $txt = fn($k, $n = 2000) => mb_substr((string)input($k), 0, $n);
        $d = ['name' => $txt('name', 100), 'phone' => normalize_phone($txt('phone', 30)), 'mode' => isset(DELIVERY_MODES[input('mode')]) ? input('mode') : 'page',
              'auto_on' => isset(DELIVERY_AUTO[input('auto_on')]) ? input('auto_on') : 'manual', 'pickup_address' => $txt('pickup_address', 300),
              'push_url' => $txt('push_url'), 'push_type' => input('push_type') === 'form' ? 'form' : 'json', 'push_headers' => $txt('push_headers'), 'push_body' => $txt('push_body', 5000),
              'cancel_url' => $txt('cancel_url'), 'status_map' => $txt('status_map'), 'active' => input('active') ? 1 : 0];
        $err = null;
        if ($d['name'] === '') $err = 'اكتب اسم التطبيق.';
        elseif ($d['mode'] === 'push' && !delivery_url_ok($d['push_url'])) $err = 'اكتب رابط استقبال الطلبات من التطبيق، ويبدأ بـ https://';
        elseif ($d['cancel_url'] !== '' && !delivery_url_ok($d['cancel_url'])) $err = 'رابط الإلغاء يجب أن يبدأ بـ https://';
        if ($err) {
            flash($err, 'err');
            view('delivery_apps', ['title' => 'تطبيقات التوصيل', 'items' => delivery_apps(false), 'edit' => $d + ($cur ?? ['id' => 0])]);
            break;
        }
        if ($id) update('delivery_apps', $d, $id);
        else $id = insert('delivery_apps', $d + ['access_key' => delivery_new_key(), 'created_at' => now()]);
        flash('تم الحفظ.');
        if ($act === 'test') {
            [$okk, $msg] = $d['mode'] === 'push' ? delivery_test(row('SELECT * FROM delivery_apps WHERE id = ?', [$id])) : [false, 'التجربة لطريقة Webhook فقط.'];
            flash($okk ? 'وصل الطلب التجريبي إلى التطبيق.' : 'لم يصل الطلب التجريبي: ' . $msg, $okk ? 'ok' : 'err');
        }
        redirect(aurl('delivery_apps', ['edit' => $id]));
    }
    $ed = int_in('edit') ? row('SELECT * FROM delivery_apps WHERE id = ?', [int_in('edit')]) : null;
    view('delivery_apps', ['title' => 'تطبيقات التوصيل', 'items' => delivery_apps(false), 'edit' => $ed]);
    break;

/* ================= السلات المتروكة ================= */
case 'abandoned':
    if (is_post() && ($id = int_in('id'))) {
        $a = row('SELECT * FROM abandoned WHERE id = ?', [$id]);
        if ($a && send_abandoned_reminder($a)) flash('تم إرسال التذكير.'); else flash('تعذر الإرسال. تأكد من تفعيل مزود الرسائل.', 'err');
        redirect(aurl('abandoned'));
    }
    $mins = date('Y-m-d H:i:s', time() - 1800);
    view('abandoned', ['title' => 'السلات المتروكة',
        'items' => rows('SELECT * FROM abandoned WHERE recovered_order_id IS NULL AND updated_at < ? ORDER BY updated_at DESC LIMIT 100', [$mins]),
        'recovered' => (int)val('SELECT COUNT(*) FROM abandoned WHERE recovered_order_id IS NOT NULL AND reminded_at IS NOT NULL')]);
    break;

/* ================= طلبات «أعلمني عند التوفر» ================= */
case 'stock_alerts':
    view('stock_alerts', ['title' => 'طلبات «أعلمني عند التوفر»',
        'items' => rows('SELECT p.id, p.name, p.stock, COUNT(*) n, MAX(s.created_at) last FROM stock_alerts s JOIN products p ON p.id = s.product_id WHERE s.notified_at IS NULL GROUP BY p.id, p.name, p.stock ORDER BY n DESC'),
        'sent' => (int)val('SELECT COUNT(*) FROM stock_alerts WHERE notified_at IS NOT NULL')]);
    break;

/* ================= التقييمات ================= */
case 'reviews':
    if (is_post() && ($id = int_in('id'))) {
        if (input('act') === 'delete') {
            $rv = row('SELECT photo FROM reviews WHERE id = ?', [$id]);
            if ($rv && $rv['photo']) @unlink(ROOT . '/' . $rv['photo']);
            q('DELETE FROM reviews WHERE id = ?', [$id]);
            flash('تم حذف التقييم.');
        } else { q('UPDATE reviews SET approved = ? WHERE id = ?', [input('act') === 'approve' ? 1 : 0, $id]); flash('تم تحديث التقييم.'); }
        redirect(aurl('reviews', array_filter(['f' => input('f')])));
    }
    if (is_post() && input('act') === 'auto') { set_setting('reviews_auto', input('reviews_auto') ? '1' : '0'); flash('تم الحفظ.'); redirect(aurl('reviews')); }
    $f = input('f') === 'all' ? '' : 'WHERE r.approved = 0';
    view('reviews', ['title' => 'تقييمات العملاء', 'items' => rows("SELECT r.*, p.name product FROM reviews r JOIN products p ON p.id = r.product_id $f ORDER BY r.id DESC LIMIT 100")]);
    break;

/* ================= الفروع ================= */
case 'branches':
    if (is_post()) {
        $id = int_in('id');
        if (input('act') === 'delete' && $id) { q('DELETE FROM branches WHERE id = ?', [$id]); flash('تم حذف الفرع.'); }
        else {
            $d = ['name' => mb_substr((string)input('name'), 0, 120), 'address' => mb_substr((string)input('address'), 0, 300), 'phone' => normalize_phone((string)input('phone')),
                  'pickup' => input('pickup') ? 1 : 0, 'active' => input('active') ? 1 : 0, 'sort' => int_in('sort')];
            if ($d['name'] === '') flash('اكتب اسم الفرع.', 'err');
            else { $id ? update('branches', $d, $id) : insert('branches', $d); flash('تم حفظ الفرع.'); }
        }
        redirect(aurl('branches'));
    }
    view('branches', ['title' => 'الفروع', 'items' => rows("SELECT b.*, (SELECT COUNT(*) FROM orders o WHERE o.branch_id = b.id AND o.status <> 'cancelled') n FROM branches b ORDER BY sort, name"),
        'edit' => int_in('edit') ? row('SELECT * FROM branches WHERE id = ?', [int_in('edit')]) : null]);
    break;

/* ================= المصروفات ================= */
case 'expenses':
    if (is_post()) {
        $id = int_in('id');
        if (input('act') === 'delete' && $id) { q('DELETE FROM expenses WHERE id = ?', [$id]); flash('تم حذف المصروف.'); }
        else {
            $d = ['title' => mb_substr((string)input('title'), 0, 150), 'amount' => max(0, int_in('amount')), 'category' => mb_substr((string)input('category'), 0, 60),
                  'spent_on' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('spent_on')) ? input('spent_on') : date('Y-m-d'), 'note' => mb_substr((string)input('note'), 0, 500)];
            if ($d['title'] === '' || $d['amount'] < 1) flash('اكتب البند والمبلغ.', 'err');
            else { if ($id) update('expenses', $d, $id); else insert('expenses', $d + ['admin_id' => $A['id'], 'created_at' => now()]); flash('تم حفظ المصروف.'); }
        }
        redirect(aurl('expenses', array_filter(['m' => input('m')])));
    }
    $m = preg_match('/^\d{4}-\d{2}$/', (string)input('m')) ? input('m') : date('Y-m');
    view('expenses', ['title' => 'المصروفات', 'm' => $m,
        'items' => rows('SELECT * FROM expenses WHERE spent_on LIKE ? ORDER BY spent_on DESC, id DESC', [$m . '%']),
        'byCat' => rows('SELECT category, SUM(amount) s FROM expenses WHERE spent_on LIKE ? GROUP BY category ORDER BY s DESC', [$m . '%']),
        'cats'  => array_column(rows('SELECT DISTINCT category FROM expenses WHERE category <> \'\' ORDER BY category'), 'category'),
        'edit'  => int_in('edit') ? row('SELECT * FROM expenses WHERE id = ?', [int_in('edit')]) : null]);
    break;

/* ================= النسخ الاحتياطي ================= */
case 'backups':
    if (is_post()) {
        [$okk, $msg] = run_backup();
        flash($okk ? 'تم إنشاء النسخة: ' . $msg : $msg, $okk ? 'ok' : 'err');
        redirect(aurl('backups'));
    }
    if (($f = (string)input('download')) !== '') {
        $path = backup_dir() . '/' . basename($f);
        if (!preg_match('/^backup-[\d_-]+\.(sqlite|sql)(\.gz)?$/', basename($f)) || !is_file($path)) { http_response_code(404); exit('غير موجود'); }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($f) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
    view('backups', ['title' => 'النسخ الاحتياطي', 'items' => list_backups()]);
    break;

/* ================= الأقسام ================= */
case 'categories':
    if (is_post()) {
        $act = input('act');
        $id = int_in('id');
        if ($act === 'save') {
            $name = mb_substr((string)input('name'), 0, 120);
            if ($name === '') flash('اكتب اسم القسم.', 'err');
            else {
                $d = ['name' => $name, 'sort' => int_in('sort'), 'active' => input('active') ? 1 : 0, 'slug' => slugify($name, 'categories', $id), 'description' => mb_substr((string)input('description'), 0, 2000)];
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
    if (input('dlv') === 'open') $w[] = "id IN (SELECT order_id FROM deliveries WHERE state IN ('queued', 'sending', 'sent', 'accepted', 'picked_up'))";
    if (input('dlv') === 'bad') $w[] = "status NOT IN ('delivered', 'cancelled') AND id IN (SELECT order_id FROM deliveries WHERE state IN ('error', 'failed'))";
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
    if (is_post() && ($act = (string)input('act')) !== '') {
        $oid = (int)$o['id'];
        $msg = [false, 'إجراء غير معروف.'];
        if ($act === 'dlv_assign') $msg = delivery_assign($oid, int_in('app_id'), (int)$A['id']);
        elseif ($act === 'dlv_retry' && ($d = delivery_of($oid))) $msg = delivery_push((int)$d['id']);
        elseif ($act === 'dlv_cancel') { delivery_unassign($oid, (int)$A['id']); $msg = [true, 'أُلغي إسناد الطلب.']; }
        flash($msg[1] === 'OK' ? 'وصل الطلب إلى التطبيق.' : $msg[1], $msg[0] ? 'ok' : 'err');
        redirect(aurl('order', ['id' => $oid]));
    }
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
        if (isset($_POST['courier_id'])) {
            $cid = int_in('courier_id') ?: null;
            if ($cid && !row("SELECT id FROM admins WHERE id = ? AND role = 'courier' AND active = 1", [$cid])) $cid = null;
            if ($cid !== ($o['courier_id'] !== null ? (int)$o['courier_id'] : null)) {
                $chg['courier_id'] = $cid;
                if ($cid && in_array($chg['status'] ?? $o['status'], ['new', 'confirmed', 'preparing'], true)) $chg['status'] = 'shipping';
                $cn = $cid ? val('SELECT name FROM admins WHERE id = ?', [$cid]) : null;
                if ($cid) delivery_unassign((int)$o['id'], (int)$A['id']);
                $note = trim($note . ' ' . ($cid ? 'تعيين المندوب: ' . $cn : 'إلغاء تعيين المندوب'));
            }
        }
        if ($chg || $note !== '') {
            if ($chg) update('orders', $chg + ['updated_at' => now()], (int)$o['id']);
            if (isset($chg['status'])) on_status_change((int)$o['id'], $chg['status']);
            elseif (isset($chg['payment_status'])) delivery_auto((int)$o['id']); // كان ينتظر مراجعة الإيصال
            $txt = [];
            if (isset($chg['status'])) $txt[] = 'الحالة: ' . status_label($chg['status']);
            if (isset($chg['payment_status'])) $txt[] = 'الدفع: ' . PAYMENT_STATUSES[$chg['payment_status']];
            if ($note !== '') $txt[] = $note;
            insert('order_log', ['order_id' => $o['id'], 'status' => $chg['status'] ?? $o['status'], 'note' => implode(' | ', $txt), 'admin_id' => $A['id'], 'created_at' => now()]);
            flash('تم تحديث الطلب.');
        }
        redirect(aurl('order', ['id' => $o['id']]));
    }
    view('order', ['title' => 'الطلب ' . $o['number'], 'o' => $o, 'partner' => order_partner((int)$o['id']),
        'items' => rows('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]),
        'log'   => rows('SELECT l.*, a.name admin FROM order_log l LEFT JOIN admins a ON a.id = l.admin_id WHERE order_id = ? ORDER BY l.id DESC', [$o['id']]),
        'cust'  => $o['customer_id'] ? row('SELECT * FROM customers WHERE id = ?', [$o['customer_id']]) : null,
        'couriers' => rows("SELECT id, name FROM admins WHERE role = 'courier' AND active = 1 ORDER BY name"),
        'dlv' => delivery_of((int)$o['id']), 'dapps' => delivery_apps(),
        'branch' => $o['branch_id'] ? row('SELECT * FROM branches WHERE id = ?', [$o['branch_id']]) : null]);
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
                  'active' => input('active') ? 1 : 0, 'influencer' => mb_substr((string)input('influencer'), 0, 120) ?: null, 'commission' => max(0, min(50, int_in('commission')))];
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
        'title' => 'التقارير والأرباح', 'from' => $from, 'to' => $to, 'daily' => $daily,
        'tot'   => row("SELECT COUNT(*) n, COALESCE(SUM(total),0) s, COALESCE(SUM(discount),0) d, COALESCE(SUM(delivery_fee),0) f $base", $rng),
        'cancelled' => (int)val("SELECT COUNT(*) FROM orders WHERE status = 'cancelled' AND created_at BETWEEN ? AND ?", $rng),
        'byPay' => rows("SELECT payment, COUNT(*) n, SUM(total) s $base GROUP BY payment ORDER BY s DESC", $rng),
        'byZone' => rows("SELECT zone_name, COUNT(*) n, SUM(total) s $base GROUP BY zone_name ORDER BY s DESC LIMIT 10", $rng),
        'top'   => rows("SELECT oi.name, SUM(oi.qty) q, SUM(oi.line_total) s FROM order_items oi JOIN orders o ON o.id = oi.order_id
                         WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ? GROUP BY oi.name ORDER BY s DESC LIMIT 10", $rng),
        'coupons' => rows("SELECT o.coupon_code, c.influencer, c.commission, COUNT(*) n, SUM(o.discount) d, SUM(o.subtotal - o.discount) net
                           FROM orders o LEFT JOIN coupons c ON UPPER(c.code) = UPPER(o.coupon_code)
                           WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ? AND o.coupon_code IS NOT NULL GROUP BY o.coupon_code, c.influencer, c.commission ORDER BY n DESC", $rng),
        'profit' => [
            'revenue'  => (int)val("SELECT COALESCE(SUM(subtotal - discount - points_discount),0) $base", $rng),
            'cogs'     => (int)val("SELECT COALESCE(SUM(oi.cost * oi.qty),0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ?", $rng),
            'expenses' => (int)val('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE spent_on BETWEEN ? AND ?', [$from, $to]),
            'nocost'   => (int)val("SELECT COUNT(DISTINCT oi.product_id) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ? AND oi.cost = 0", $rng),
        ],
        'bySource' => rows("SELECT source, COUNT(*) n, SUM(total) s $base GROUP BY source", $rng),
        'byBranch' => rows("SELECT b.name, COUNT(*) n, SUM(o.total) s FROM orders o JOIN branches b ON b.id = o.branch_id WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ? GROUP BY b.name ORDER BY s DESC", $rng),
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

/* ================= الربط والرسائل ================= */
case 'integrations':
    $keys = ['sms_mode', 'sms_url', 'sms_method', 'sms_body', 'sms_content_type', 'sms_headers', 'sms_success', 'wa_token', 'wa_phone_id', 'wa_template', 'wa_lang', 'wa_otp_template', 'wa_otp_lang',
             'ga4_id', 'meta_pixel', 'gemini_key'];
    foreach (array_keys(MSG_DEFAULTS) as $mk) $keys[] = 'msg_' . $mk;
    if (is_post()) {
        $act = input('act');
        if ($act === 'api_token') {
            set_setting('api_token', bin2hex(random_bytes(24)));
            flash('تم إنشاء رمز جديد للواجهة. الرمز القديم لم يعد يعمل.');
            redirect(aurl('integrations') . '#api');
        }
        if ($act === 'cron_key') {
            set_setting('cron_key', bin2hex(random_bytes(16)));
            flash('تم إنشاء مفتاح جديد للمهام التلقائية.');
            redirect(aurl('integrations') . '#cron');
        }
        foreach ($keys as $k) if (isset($_POST[$k])) set_setting($k, mb_substr((string)$_POST[$k], 0, 3000));
        foreach (['otp_enabled', 'api_enabled', 'abandoned_auto', 'sitt_on'] as $k) set_setting($k, input($k) ? '1' : '0');
        foreach (['new', 'confirmed', 'preparing', 'shipping', 'delivered', 'cancelled'] as $s) set_setting('msg_on_' . $s, input('msg_on_' . $s) ? '1' : '0');
        set_setting('abandoned_hours', (string)max(1, int_in('abandoned_hours', 3)));
        set_setting('sitt_daily', (string)max(1, int_in('sitt_daily', 300)));
        flash('تم حفظ إعدادات الربط.');
        if ($act === 'test_ai') {
            $err = 'اكتب المفتاح أولاً.';
            $o = sitt_ai_on() ? sitt_gemini([['role' => 'user', 'parts' => [['text' => 'اكتبي في reply تحية قصيرة، واتركي بقية الحقول فارغة.']]]], $err) : null;
            flash($o ? 'الذكاء يعمل ✓ رد ست البيت: ' . mb_substr($o['reply'], 0, 150) : 'لم يعمل المفتاح: ' . $err, $o ? 'ok' : 'err');
            redirect(aurl('integrations') . '#sitt');
        }
        if (input('otp_enabled') && setting('sms_mode') === 'wa_cloud' && !otp_ready()) flash('رمز التحقق لن يُطلب من العملاء حتى تكتب اسم قالب رمز التحقق.', 'err');
        if ($act === 'test_msg' || $act === 'test_otp') {
            $to = normalize_phone((string)input('test_phone'));
            $code = $act === 'test_otp' ? (string)random_int(1000, 9999) : '';
            [$okk, $resp] = $code !== '' ? send_message($to, fill_template(msg_template('otp'), ['code' => $code]), 'test', $code)
                : send_message($to, 'رسالة تجريبية من ' . setting('store_name', 'بن ياسين') . '. الرسائل تعمل ✓', 'test');
            flash($okk ? 'تم إرسال الرسالة التجريبية. الرد: ' . mb_substr((string)$resp, 0, 150) : 'لم تُرسل: ' . mb_substr((string)$resp, 0, 200), $okk ? 'ok' : 'err');
        }
        redirect(aurl('integrations'));
    }
    if (setting('cron_key', '') === '') set_setting('cron_key', bin2hex(random_bytes(16)));
    view('integrations', ['title' => 'الربط والرسائل']);
    break;

/* ================= الظهور في جوجل ومواقع الذكاء ================= */
case 'seo':
    if (is_post()) {
        $bad = [];
        foreach (['google_verify' => 'جوجل', 'bing_verify' => 'Bing'] as $k => $l) {
            $code = verify_code((string)input($k));
            if ($code === null) $bad[] = $l; else set_setting($k, $code);
        }
        foreach (['seo_title' => 120, 'store_city' => 60, 'store_address' => 250, 'store_hours' => 150, 'social_links' => 2000] as $k => $max) set_setting($k, mb_substr((string)input($k), 0, $max));
        $bad ? flash('رمز ' . implode(' و', $bad) . ' غير صحيح ولم يُحفظ. انسخ وسم HTML كاملاً كما يظهر لك والصقه. بقية البيانات حُفظت.', 'err') : flash('تم الحفظ.');
        redirect(aurl('seo'));
    }
    view('seo', ['title' => 'الظهور في جوجل ومواقع الذكاء', 'st' => [
        'total' => (int)val('SELECT COUNT(*) FROM products WHERE active = 1'),
        'nodesc' => (int)val("SELECT COUNT(*) FROM products WHERE active = 1 AND (description IS NULL OR description = '')"),
        'noimg' => (int)val('SELECT COUNT(*) FROM products p WHERE active = 1 AND NOT EXISTS (SELECT 1 FROM product_images i WHERE i.product_id = p.id)'),
        'zones' => count(zones()),
    ]]);
    break;

/* ================= المتاجر الشريكة ================= */
case 'partners':
    if (is_post()) {
        $id = int_in('id');
        $old = $id ? row('SELECT * FROM partners WHERE id = ?', [$id]) : null;
        if ($id && !$old) redirect(aurl('partners'));
        if (input('act') === 'key' && $old) {
            [$key, $d] = partner_key_new();
            update('partners', $d, $id);
            $_SESSION['partner_key'] = ['name' => $old['name'], 'key' => $key];
            redirect(aurl('partners'));
        }
        $hook = mb_substr((string)input('webhook_url'), 0, 500);
        $d = ['name' => mb_substr((string)input('name'), 0, 120), 'phone' => normalize_phone((string)input('phone')), 'commission' => max(0, min(50, int_in('commission'))),
              'can_order' => input('can_order') ? 1 : 0, 'active' => input('active') ? 1 : 0, 'webhook_url' => $hook];
        $back = aurl('partners', $id ? ['edit' => $id] : []);
        if ($d['name'] === '') { flash('اكتب اسم المتجر الشريك.', 'err'); redirect($back); }
        if ($hook !== '' && (!str_starts_with($hook, 'https://') || !filter_var($hook, FILTER_VALIDATE_URL))) { flash('رابط الإشعارات يجب أن يبدأ بـ https://', 'err'); redirect($back); }
        if ($id) update('partners', $d, $id);
        else {
            [$key, $kd] = partner_key_new();
            insert('partners', $d + $kd + ['webhook_secret' => bin2hex(random_bytes(24)), 'created_at' => now()]);
            $_SESSION['partner_key'] = ['name' => $d['name'], 'key' => $key];
        }
        flash($id ? 'تم حفظ الشريك.' : 'تمت إضافة الشريك.');
        redirect(aurl('partners'));
    }
    $newKey = $_SESSION['partner_key'] ?? null;
    unset($_SESSION['partner_key']);
    $del = "FROM partner_orders l JOIN orders o ON o.id = l.order_id WHERE l.partner_id = p.id AND o.status = 'delivered'";
    view('partners', ['title' => 'المتاجر الشريكة', 'newKey' => $newKey,
        'items' => rows("SELECT p.*, (SELECT COUNT(*) FROM partner_orders l WHERE l.partner_id = p.id AND l.order_id IS NOT NULL) n,
            (SELECT COALESCE(SUM(o.subtotal), 0) $del) sales, (SELECT COALESCE(SUM(l.commission), 0) $del) due FROM partners p ORDER BY p.active DESC, p.id DESC"),
        'hooks' => rows("SELECT h.*, p.name, o.number FROM partner_hooks h JOIN partners p ON p.id = h.partner_id JOIN orders o ON o.id = h.order_id WHERE h.state <> 'sent' AND h.tries > 0 ORDER BY h.id DESC LIMIT 20"),
        'edit' => int_in('edit') ? row('SELECT * FROM partners WHERE id = ?', [int_in('edit')]) : null]);
    break;

case 'messages':
    $pg = paginate((int)val('SELECT COUNT(*) FROM messages'), 50);
    view('messages', ['title' => 'سجل الرسائل', 'pg' => $pg, 'items' => rows("SELECT * FROM messages ORDER BY id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}")]);
    break;

/* ================= الإعدادات ================= */
case 'settings':
    $keys = ['store_name', 'tagline', 'meta_description', 'topbar_text', 'hero_title', 'hero_title2', 'hero_text', 'promo_title', 'promo_text', 'promo_code',
             'phone_main', 'phone_orders', 'phone_service', 'phone_complaints', 'phone_payments', 'phone_returns', 'whatsapp',
             'sar_rate', 'default_currency', 'free_shipping_over', 'low_stock', 'wallets', 'footer_about', 'security_note',
             'tg_token', 'tg_chat_id', 'site_url', 'og_image_note', 'points_per_1000', 'point_value', 'points_min', 'points_max_pct'];
    if (is_post()) {
        foreach ($keys as $k) set_setting($k, mb_substr((string)input($k), 0, 2000));
        set_setting('tg_notify', input('tg_notify') ? '1' : '0');
        set_setting('points_enabled', input('points_enabled') ? '1' : '0');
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
        $role = array_key_exists((string)input('role'), ROLES) ? (string)input('role') : 'orders';
        if ($act === 'add') {
            $u = (string)input('username'); $pw = (string)($_POST['password'] ?? '');
            if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $u)) flash('اسم المستخدم بالإنجليزية (3 أحرف على الأقل).', 'err');
            elseif (mb_strlen($pw) < 8) flash('كلمة المرور 8 أحرف على الأقل.', 'err');
            elseif (row('SELECT id FROM admins WHERE username = ?', [$u])) flash('اسم المستخدم موجود.', 'err');
            else { insert('admins', ['name' => mb_substr((string)input('name'), 0, 100) ?: $u, 'username' => $u, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => $role, 'phone' => normalize_phone((string)input('phone')), 'active' => 1, 'created_at' => now()]); flash('تمت إضافة الموظف.'); }
        } elseif ($act === 'update') {
            $id = int_in('id');
            if ($id === (int)$A['id']) flash('لا يمكنك تغيير دورك أو إيقاف حسابك.', 'err');
            else {
                $d = ['role' => $role, 'active' => input('active') ? 1 : 0, 'phone' => normalize_phone((string)input('phone'))];
                $np = (string)($_POST['new_password'] ?? '');
                if ($np !== '') {
                    if (mb_strlen($np) < 8) { flash('كلمة المرور 8 أحرف على الأقل.', 'err'); redirect(aurl('admins')); }
                    $d['password_hash'] = password_hash($np, PASSWORD_DEFAULT);
                }
                update('admins', $d, $id);
                flash('تم تحديث الموظف.');
            }
        } elseif ($act === 'password') {
            $me = row('SELECT * FROM admins WHERE id = ?', [$A['id']]);
            $np = (string)($_POST['new_password'] ?? '');
            if (!password_verify((string)($_POST['password'] ?? ''), $me['password_hash'])) flash('كلمة المرور الحالية غير صحيحة.', 'err');
            elseif (mb_strlen($np) < 8) flash('كلمة المرور الجديدة 8 أحرف على الأقل.', 'err');
            else { update('admins', ['password_hash' => password_hash($np, PASSWORD_DEFAULT)], (int)$A['id']); flash('تم تغيير كلمة المرور.'); }
        } elseif ($act === 'delete') {
            $id = int_in('id');
            if ($id === (int)$A['id']) flash('لا يمكنك حذف حسابك.', 'err');
            elseif (val('SELECT COUNT(*) FROM orders WHERE courier_id = ?', [$id]) || val('SELECT COUNT(*) FROM order_log WHERE admin_id = ?', [$id])) { update('admins', ['active' => 0], $id); flash('للموظف سجل في الطلبات، فتم إيقاف حسابه بدل حذفه.', 'warn'); }
            else { q('DELETE FROM admins WHERE id = ?', [$id]); flash('تم حذف الموظف.'); }
        }
        redirect(aurl('admins'));
    }
    view('admins', ['title' => 'الموظفون والصلاحيات', 'items' => rows('SELECT id, name, username, role, phone, active, created_at FROM admins ORDER BY active DESC, id')]);
    break;

default:
    redirect(aurl());
}
