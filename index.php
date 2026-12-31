<?php
require __DIR__ . '/inc/bootstrap.php';

if (!val('SELECT COUNT(*) FROM admins')) {
    redirect(base() . '/install.php');
}

/* تبديل العملة */
if (isset($_GET['cur']) && in_array($_GET['cur'], ['YER', 'SAR'], true)) {
    $_SESSION['currency'] = $_GET['cur'];
    $back = $_SERVER['HTTP_REFERER'] ?? url();
    redirect(parse_url($back, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '') || !parse_url($back, PHP_URL_HOST) ? $back : url());
}

$page = preg_replace('/[^a-z_]/', '', (string)($_GET['p'] ?? 'home'));

switch ($page) {

    /* ---------- الرئيسية ---------- */
    case 'home':
        render('home', [
            'title'    => setting('store_name', 'بن ياسين'),
            'seo_title' => seo_home_title(),
            'meta_desc' => seo_home_desc(),
            'jsonld'   => [store_ld(), ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => setting('store_name', 'بن ياسين'), 'url' => site_url('/'), 'inLanguage' => 'ar']],
            'facts'    => store_facts(categories()),
            'cats'     => categories(),
            'featured' => list_products(['featured' => 1], 8),
            'sale'     => list_products(['sale' => 1], 8),
            'bundles'  => list_products(['bundle' => 1], 4),
            'latest'   => list_products([], 8),
        ]);
        break;

    /* ---------- المتجر والأقسام والبحث ---------- */
    case 'shop':
        $f = ['category' => int_in('c'), 'q' => mb_substr((string)input('q'), 0, 80), 'sort' => input('sort'),
              'sale' => input('sale') === '1', 'bundle' => input('bundle') === '1'];
        $cat = $f['category'] ? row('SELECT * FROM categories WHERE id = ? AND active = 1', [$f['category']]) : null;
        $pg = paginate(list_products($f, 0, 0, true), 24);
        $title = $cat['name'] ?? ($f['q'] !== '' ? 'نتائج البحث' : ($f['sale'] ? 'العروض' : ($f['bundle'] ? 'الباقات' : 'كل المنتجات')));
        $plain = $f['q'] === '' && $pg['page'] === 1;
        $intro = $cat && $plain && !$f['sale'] && !$f['bundle'] ? category_intro($cat) : '';
        $here = url('shop', array_filter(['c' => $cat['id'] ?? null, 'sale' => $f['sale'] ? 1 : null, 'bundle' => $f['bundle'] ? 1 : null, 'page' => $pg['page'] > 1 ? $pg['page'] : null]));
        render('shop', [
            'title' => $title, 'intro' => $intro, 'canonical' => $here,
            'seo_title' => ($cat ? 'أسعار ' . $title . ' في ' . seo_place() : ($f['q'] !== '' || $f['sale'] || $f['bundle'] ? $title : 'كل الأدوات المنزلية وأسعارها في ' . seo_place()))
                . ($pg['page'] > 1 ? ' - صفحة ' . $pg['page'] : '') . ' | ' . setting('store_name', 'بن ياسين'),
            'noindex' => $f['q'] !== '' || !$pg['total'] || ($f['category'] && !$cat), // نتائج البحث والصفحات الفارغة لا تفيد الباحث
            'jsonld' => $cat ? breadcrumb_ld([[$title, url('shop', ['c' => $cat['id']])]]) : null,
            'cat' => $cat, 'f' => $f, 'pg' => $pg, 'cats' => categories(),
            'products' => list_products($f, $pg['per'], $pg['offset']),
        ] + ($intro !== '' ? ['meta_desc' => mb_strimwidth(preg_replace('/\s+/u', ' ', $intro), 0, 170, '…')] : []));
        break;

    /* ---------- صفحة المنتج ---------- */
    case 'product':
        $p = row('SELECT * FROM products WHERE (id = ? OR slug = ?) AND active = 1', [int_in('id'), (string)input('s')]);
        if (!$p) { http_response_code(404); render('404', ['title' => 'غير موجود']); break; }
        render('product', [
            'title'   => $p['name'],
            'p'       => $p,
            'images'  => product_images((int)$p['id']),
            'options' => product_options((int)$p['id']),
            'bundle'  => (int)$p['is_bundle'] ? bundle_items((int)$p['id']) : [],
            'cat'     => $p['category_id'] ? row('SELECT * FROM categories WHERE id = ?', [$p['category_id']]) : null,
            'related' => array_values(array_filter(list_products(['category' => $p['category_id']], 5), fn($r) => $r['id'] != $p['id'])),
            'avail'   => available_qty($p, []),
            'reviews' => rows('SELECT * FROM reviews WHERE product_id = ? AND approved = 1 ORDER BY id DESC LIMIT 20', [$p['id']]),
            'rating'  => product_rating((int)$p['id']),
            'track'   => ['view_item', ['id' => (int)$p['id'], 'name' => $p['name'], 'value' => effective_price($p)]],
        ] + product_seo($p));
        break;

    /* ---------- السلة ---------- */
    case 'cart':
        if (is_post()) {
            csrf_check();
            $act = input('act');
            if ($act === 'add') {
                $err = cart_add(int_in('product_id'), (array)($_POST['opt'] ?? []), max(1, int_in('qty', 1)));
                // طلب من الصفحة بدون إعادة تحميل: نرد بـ JSON ليتأكد العميل على الزر نفسه
                if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch' && input('buy') !== '1') {
                    $warn = array_values(array_map(fn($f) => $f[1], array_filter($_SESSION['flash'] ?? [], fn($f) => $f[0] === 'warn')));
                    unset($_SESSION['flash']);
                    header('Content-Type: application/json; charset=utf-8');
                    header('Cache-Control: no-store');
                    echo json_encode(['ok' => !$err, 'msg' => $err ?: ($warn[0] ?? 'أُضيف للسلة'), 'count' => cart_count()], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                if ($err) {
                    flash($err, 'err');
                    redirect($_SERVER['HTTP_REFERER'] ?? url());
                }
                flash('تمت الإضافة إلى السلة.');
                if (input('buy') === '1') redirect(url('checkout'));
            } elseif ($act === 'update') {
                foreach ((array)($_POST['qty'] ?? []) as $k => $q) cart_set((string)$k, (int)$q);
                flash('تم تحديث السلة.');
            } elseif ($act === 'remove') {
                cart_set((string)input('key'), 0);
            } elseif ($act === 'coupon') {
                $code = mb_strtoupper((string)input('code'));
                if ($code === '') { unset($_SESSION['coupon']); flash('تمت إزالة الكوبون.'); }
                else {
                    $sub = array_sum(array_column(cart_lines(), 'total'));
                    [$c, , $err] = coupon_check($code, $sub);
                    if ($err) flash($err, 'err');
                    else { $_SESSION['coupon'] = $c['code']; flash('تم تطبيق الكوبون.'); }
                }
            }
            redirect(url('cart'));
        }
        render('cart', ['noindex' => true, 'title' => 'سلة المشتريات', 's' => cart_summary()]);
        break;

    /* ---------- إتمام الطلب ---------- */
    case 'checkout':
        $c = customer();
        $zoneId = int_in('zone_id', (int)($c['zone_id'] ?? 0));
        $pickup = input('delivery_type') === 'pickup';
        $branchId = $pickup ? int_in('branch_id') : 0;
        $s = cart_summary($pickup ? null : ($zoneId ?: null), input('use_points') === '1');
        if (!$s['lines']) { flash('سلتك فارغة.', 'warn'); redirect(url('cart')); }
        $errors = [];
        $old = ['name' => $c['name'] ?? '', 'phone' => $c['phone'] ?? '', 'address' => $c['address'] ?? '', 'notes' => '', 'payment' => 'cod', 'zone_id' => $zoneId];
        $methods = array_filter(PAYMENT_METHODS, fn($k) => $k !== 'cash' && setting('pay_' . $k, '1') === '1', ARRAY_FILTER_USE_KEY);
        if (is_post()) {
            csrf_check();
            $old = array_merge($old, [
                'name' => mb_substr((string)input('name'), 0, 120), 'phone' => normalize_phone((string)input('phone')),
                'address' => mb_substr((string)input('address'), 0, 500), 'notes' => mb_substr((string)input('notes'), 0, 500),
                'payment' => (string)input('payment'),
            ]);
            if (mb_strlen($old['name']) < 2) $errors[] = 'اكتب الاسم.';
            if (!valid_phone($old['phone'])) $errors[] = 'رقم الجوال غير صحيح.';
            $branch = $pickup ? row('SELECT * FROM branches WHERE id = ? AND active = 1 AND pickup = 1', [$branchId]) : null;
            if ($pickup && !$branch) $errors[] = 'اختر الفرع الذي ستستلم منه.';
            if (!$pickup && !$s['zone']) $errors[] = 'اختر منطقة التوصيل.';
            if (!$pickup && mb_strlen($old['address']) < 5) $errors[] = 'اكتب العنوان بالتفصيل.';
            if (!isset($methods[$old['payment']])) $errors[] = 'اختر طريقة الدفع.';
            $verified = 0;
            if (!$errors && otp_required()) {
                if (($_SESSION['otp_ok'] ?? '') !== $old['phone']) {
                    $code = (string)input('otp_code');
                    if ($code === '') $errors[] = 'اضغط «أرسل رمز التحقق» وأدخل الرمز الذي وصلك على جوالك.';
                    else { [$okk, $er] = otp_verify($old['phone'], $code); if (!$okk) $errors[] = $er; }
                }
                if (!$errors) $verified = 1;
            }
            $receipt = null;
            if (!$errors && $old['payment'] === 'transfer') {
                $receipt = upload_image($_FILES['receipt'] ?? [], 'receipts');
                if (!$receipt) $errors[] = 'ارفع صورة إيصال التحويل (JPG أو PNG، حتى 6 ميجابايت).';
            }
            if (!$errors) {
                if ($pickup) { $s['zone'] = ['id' => null, 'name' => 'استلام من الفرع: ' . $branch['name']]; $old['address'] = $old['address'] ?: ('استلام من ' . $branch['name']); }
                [$oid, $err] = place_order($old + ['customer_id' => $c['id'] ?? null, 'receipt' => $receipt, 'phone_verified' => $verified, 'session_key' => session_key(),
                    'delivery_type' => $pickup ? 'pickup' : 'delivery', 'branch_id' => $branch['id'] ?? null], $s);
                if ($err) $errors[] = $err;
                else {
                    cart_clear();
                    $_SESSION['my_orders'][] = $oid;
                    notify_new_order($oid);
                    order_status_notify($oid, 'new');
                    delivery_auto($oid, true);
                    mark_recovered($oid);
                    unset($_SESSION['otp_ok']);
                    if ($c && (!$c['address'] || !$c['zone_id'])) update('customers', ['address' => $old['address'], 'zone_id' => $s['zone']['id']], (int)$c['id']);
                    $o = row('SELECT number FROM orders WHERE id = ?', [$oid]);
                    redirect(url('order', ['n' => $o['number'], 'new' => 1]));
                }
            }
        }
        render('checkout', ['noindex' => true, 'title' => 'إتمام الطلب', 's' => $s, 'zones' => zones(), 'old' => $old + ['delivery_type' => $pickup ? 'pickup' : 'delivery', 'branch_id' => $branchId, 'use_points' => input('use_points') === '1'], 'errors' => $errors, 'methods' => $methods,
            'branches' => rows('SELECT * FROM branches WHERE active = 1 AND pickup = 1 ORDER BY sort, name'),
            'track' => ['begin_checkout', ['value' => $s['subtotal'] - $s['discount'], 'items' => count($s['lines'])]]]);
        break;

    /* ---------- عرض الطلب ---------- */
    case 'order':
        $o = row('SELECT * FROM orders WHERE number = ?', [(string)input('n')]);
        $c = customer();
        $allowed = $o && (in_array((int)$o['id'], $_SESSION['my_orders'] ?? [], true) || ($c && (int)$o['customer_id'] === (int)$c['id']));
        if (!$allowed) { flash('أدخل رقم الطلب ورقم الجوال لعرض الطلب.', 'warn'); redirect(url('track')); }
        render('order', [
            'noindex' => true,
            'title' => 'الطلب ' . $o['number'], 'o' => $o, 'new' => input('new') === '1',
            'track' => input('new') === '1' ? ['purchase', ['id' => $o['number'], 'value' => (int)$o['total']]] : null,
            'items' => rows('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]),
            'log'   => rows('SELECT * FROM order_log WHERE order_id = ? ORDER BY id', [$o['id']]),
            'reviewed' => array_map('intval', array_column(rows('SELECT product_id FROM reviews WHERE order_id = ?', [$o['id']]), 'product_id')),
        ]);
        break;

    /* ---------- تتبع الطلب ---------- */
    case 'track':
        $err = null;
        if (is_post()) {
            csrf_check();
            if (too_many_attempts('track', 10)) $err = 'محاولات كثيرة، حاول بعد قليل.';
            else {
                note_attempt('track');
                $o = row('SELECT id, number FROM orders WHERE number = ? AND phone = ?', [mb_strtoupper((string)input('number')), normalize_phone((string)input('phone'))]);
                if ($o) { $_SESSION['my_orders'][] = (int)$o['id']; redirect(url('order', ['n' => $o['number']])); }
                $err = 'لم نجد طلباً بهذه البيانات.';
            }
        }
        render('track', ['noindex' => true, 'title' => 'تتبع الطلب', 'err' => $err]);
        break;

    /* ---------- الحسابات ---------- */
    case 'register':
    case 'login':
        if (customer()) redirect(url('account'));
        $err = null;
        if (is_post()) {
            csrf_check();
            $phone = normalize_phone((string)input('phone'));
            $pass = (string)($_POST['password'] ?? '');
            if ($page === 'register') {
                $name = mb_substr((string)input('name'), 0, 120);
                if (mb_strlen($name) < 2) $err = 'اكتب الاسم.';
                elseif (!valid_phone($phone)) $err = 'رقم الجوال غير صحيح.';
                elseif (mb_strlen($pass) < 6) $err = 'كلمة المرور 6 أحرف على الأقل.';
                elseif (row('SELECT id FROM customers WHERE phone = ?', [$phone])) $err = 'هذا الرقم مسجل مسبقاً، سجّل الدخول.';
                else {
                    $id = insert('customers', ['name' => $name, 'phone' => $phone, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'created_at' => now()]);
                    session_regenerate_id(true);
                    $_SESSION['customer_id'] = $id;
                    flash('أهلاً بك ' . $name . '، تم إنشاء حسابك.');
                    redirect(cart_count() ? url('checkout') : url('account'));
                }
            } else {
                if (too_many_attempts('login', 6)) $err = 'محاولات كثيرة، حاول بعد 10 دقائق.';
                else {
                    $u = row('SELECT * FROM customers WHERE phone = ?', [$phone]);
                    if ($u && password_verify($pass, $u['password_hash'])) {
                        session_regenerate_id(true);
                        $_SESSION['customer_id'] = (int)$u['id'];
                        redirect(cart_count() ? url('checkout') : url('account'));
                    }
                    note_attempt('login');
                    $err = 'رقم الجوال أو كلمة المرور غير صحيحة.';
                }
            }
        }
        render('auth', ['noindex' => true, 'title' => $page === 'login' ? 'تسجيل الدخول' : 'حساب جديد', 'mode' => $page, 'err' => $err]);
        break;

    case 'logout':
        unset($_SESSION['customer_id']);
        session_regenerate_id(true);
        redirect(url());

    case 'account':
        $c = customer();
        if (!$c) redirect(url('login'));
        if (is_post()) {
            csrf_check();
            $data = ['name' => mb_substr((string)input('name'), 0, 120) ?: $c['name'], 'address' => mb_substr((string)input('address'), 0, 500), 'zone_id' => int_in('zone_id') ?: null];
            $np = (string)($_POST['new_password'] ?? '');
            if ($np !== '') {
                if (!password_verify((string)($_POST['password'] ?? ''), $c['password_hash'])) { flash('كلمة المرور الحالية غير صحيحة.', 'err'); redirect(url('account')); }
                if (mb_strlen($np) < 6) { flash('كلمة المرور الجديدة 6 أحرف على الأقل.', 'err'); redirect(url('account')); }
                $data['password_hash'] = password_hash($np, PASSWORD_DEFAULT);
            }
            update('customers', $data, (int)$c['id']);
            flash('تم حفظ بياناتك.');
            redirect(url('account'));
        }
        render('account', ['noindex' => true, 'title' => 'حسابي', 'c' => $c, 'zones' => zones(),
            'orders' => rows('SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC', [$c['id']]),
            'plog' => rows('SELECT * FROM points_log WHERE customer_id = ? ORDER BY id DESC LIMIT 15', [$c['id']])]);
        break;

    /* رابط حذف الحساب المطلوب في صفحة التطبيق على جوجل بلاي، ويعمل بدون التطبيق */
    case 'delete_account':
        $err = null;
        if (is_post()) {
            csrf_check();
            $phone = normalize_phone((string)input('phone'));
            if (hit_limit('login:' . $phone, 8) || hit_limit('login:' . client_ip(), 60)) $err = 'محاولات كثيرة، حاول بعد 10 دقائق.';
            else {
                $u = row('SELECT * FROM customers WHERE phone = ?', [$phone]);
                if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
                    delete_customer($u);
                    unset($_SESSION['customer_id'], $_SESSION['my_orders']);
                    session_regenerate_id(true);
                    flash('تم حذف حسابك وبياناتك.');
                    redirect(url());
                }
                $err = 'رقم الجوال أو كلمة المرور غير صحيحة.';
            }
        }
        render('delete_account', ['noindex' => true, 'title' => 'حذف الحساب', 'err' => $err]);
        break;

    case 'capture':
        if (is_post()) { csrf_check(); capture_cart((string)input('name'), normalize_phone((string)input('phone'))); }
        http_response_code(204);
        exit;

    case 'notify_me':
        if (is_post()) {
            csrf_check();
            $pid = int_in('product_id');
            $ph = normalize_phone((string)input('phone'));
            if (!valid_phone($ph) || !row('SELECT id FROM products WHERE id = ?', [$pid])) flash('اكتب رقم جوال صحيح.', 'err');
            else {
                if (!row('SELECT id FROM stock_alerts WHERE product_id = ? AND phone = ? AND notified_at IS NULL', [$pid, $ph])) insert('stock_alerts', ['product_id' => $pid, 'phone' => $ph, 'created_at' => now()]);
                flash('تمام! سنرسل لك رسالة فور توفر المنتج.');
            }
            redirect(url('product', ['id' => $pid]));
        }
        redirect(url());

    case 'review':
        if (!is_post()) redirect(url());
        csrf_check();
        $o = row('SELECT * FROM orders WHERE number = ?', [(string)input('n')]);
        $cu = customer();
        $okOwn = $o && (in_array((int)$o['id'], $_SESSION['my_orders'] ?? [], true) || ($cu && (int)$o['customer_id'] === (int)$cu['id']));
        $pid = int_in('product_id');
        if (!$okOwn || $o['status'] !== 'delivered' || !row('SELECT id FROM order_items WHERE order_id = ? AND product_id = ?', [$o['id'], $pid])) { flash('لا يمكن تقييم هذا المنتج.', 'err'); redirect(url('track')); }
        if (row('SELECT id FROM reviews WHERE order_id = ? AND product_id = ?', [$o['id'], $pid])) { flash('قيّمت هذا المنتج مسبقاً، شكراً لك.', 'warn'); redirect(url('order', ['n' => $o['number']])); }
        $rating = max(1, min(5, int_in('rating', 5)));
        $photo = upload_image($_FILES['photo'] ?? [], 'reviews', 5);
        insert('reviews', ['product_id' => $pid, 'order_id' => $o['id'], 'customer_id' => $o['customer_id'], 'name' => mb_substr($o['name'], 0, 60),
            'rating' => $rating, 'body' => mb_substr((string)input('body'), 0, 1000), 'photo' => $photo, 'approved' => setting('reviews_auto', '0') === '1' ? 1 : 0, 'created_at' => now()]);
        flash('شكراً لتقييمك! سيظهر بعد مراجعته.');
        redirect(url('order', ['n' => $o['number']]));

    case 'otp':
        header('Content-Type: application/json; charset=utf-8');
        if (!is_post()) { echo '{}'; exit; }
        csrf_check();
        [$okk, $er] = otp_send(normalize_phone((string)input('phone')));
        echo json_encode(['ok' => $okk, 'msg' => $okk ? 'أرسلنا رمزاً من 4 أرقام إلى جوالك.' : $er], JSON_UNESCAPED_UNICODE);
        exit;

    /* ---------- مساعد التسوق «ست البيت» ---------- */
    case 'assistant':
        sitt_handle();

    case 'page':
        $pgx = row('SELECT * FROM pages WHERE slug = ? AND active = 1', [(string)input('s')]);
        if (!$pgx) { http_response_code(404); render('404', ['title' => 'الصفحة غير موجودة']); break; }
        render('page', ['title' => $pgx['title'], 'canonical' => url('page', ['s' => $pgx['slug']]), 'jsonld' => $pgx['slug'] === 'about' ? store_ld() : null, 'page' => $pgx, 'meta_desc' => mb_substr(preg_replace('/\s+/u', ' ', strip_tags(str_replace('## ', '', (string)$pgx['body']))), 0, 160)]);
        break;

    case 'contact':
        render('contact', ['title' => 'تواصل معنا', 'jsonld' => store_ld(), 'meta_desc' => 'أرقام ' . setting('store_name', 'بن ياسين') . ' للأدوات المنزلية في ' . seo_place() . ': الطلبات ' . setting('phone_orders', '785566941') . '، وخدمة العملاء ' . setting('phone_service', '785566942') . '.']);
        break;

    default:
        http_response_code(404);
        render('404', ['title' => 'الصفحة غير موجودة']);
}
