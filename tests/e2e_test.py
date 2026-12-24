"""اختبار شامل لمتجر بن ياسين: التثبيت، الطلب بطرق الدفع الثلاث، لوحة التحكم، والأمان."""
import subprocess, time, sqlite3, os, sys, shutil, re
from playwright.sync_api import sync_playwright

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
SHOTS = os.path.join(ROOT, 'tests', 'shots')
os.makedirs(SHOTS, exist_ok=True)
for f in os.listdir(ROOT + '/data'):
    if f.startswith('store.sqlite'):
        os.remove(os.path.join(ROOT, 'data', f))
shutil.rmtree(ROOT + '/uploads/products/demo', ignore_errors=True)

LOG = os.path.join(SHOTS, 'php.log')
log = open(LOG, 'w')
srv = subprocess.Popen(['php', '-d', 'display_errors=stderr', '-d', 'log_errors=1', '-S', '127.0.0.1:8099', '-t', ROOT], stdout=log, stderr=log)
time.sleep(1)
B = 'http://127.0.0.1:8099'
results = []
def ok(name, cond, extra=''):
    results.append((name, bool(cond), extra))
    print(('PASS ' if cond else 'FAIL ') + name + (' :: ' + str(extra) if extra else ''))

def db():
    return sqlite3.connect(ROOT + '/data/store.sqlite')

try:
    with sync_playwright() as p:
        br = p.chromium.launch()
        ctx = br.new_context(viewport={'width': 1366, 'height': 900}, locale='ar')
        pg = ctx.new_page()
        errors = []
        pg.on('pageerror', lambda e: errors.append(str(e)))
        pg.on('dialog', lambda d: d.accept())

        # 1) التثبيت
        pg.goto(B + '/')
        ok('redirects to installer', 'install.php' in pg.url)
        pg.fill('#n', 'المدير')
        pg.fill('#u', 'admin')
        pg.fill('#p', 'Secret#2026')
        pg.fill('#p2', 'Secret#2026')
        pg.click('button.btn-o')
        pg.wait_for_load_state()
        ok('install -> admin dashboard', '/admin/' in pg.url and 'لوحة المعلومات' in pg.content(), pg.url)
        c = db()
        ok('demo products seeded', c.execute('select count(*) from products').fetchone()[0] == 14)
        pg.screenshot(path=SHOTS + '/admin-dashboard-empty.png')

        # 2) واجهة المتجر
        shop = ctx.new_page(); shop.on('pageerror', lambda e: errors.append(str(e))); shop.on('dialog', lambda d: d.accept())
        shop.goto(B + '/')
        ok('home loads', 'بيتك أسهل' in shop.content())
        shop.screenshot(path=SHOTS + '/store-home.png', full_page=True)

        # منتج بخيارات
        pid = c.execute("select id from products where name like 'مقلاة%'").fetchone()[0]
        shop.goto(f'{B}/index.php?p=product&id={pid}')
        shop.screenshot(path=SHOTS + '/store-product.png', full_page=False)
        shop.click('text=28 سم')
        price_txt = shop.inner_text('#price')
        ok('option updates price', '11,500' in price_txt, price_txt)
        shop.fill('#qty', '2')
        shop.click('button:has-text("أضف للسلة")')
        # التأكيد يظهر على الزر نفسه بدون إعادة تحميل، ويقفز عداد السلة
        shop.wait_for_selector('#addForm button[data-state=done]', timeout=5000)
        ok('added to cart (in place)', 'أُضيف' in shop.inner_text('#addForm button[data-state=done]') and shop.inner_text('.cartbtn .badge').strip() == '2')

        # منتج بسيط من البطاقة
        shop.goto(B + '/index.php?p=shop&c=' + str(c.execute("select id from categories where name='التنظيف'").fetchone()[0]))
        shop.locator('.card:has-text("مناشف") button:has-text("أضف للسلة")').click()
        shop.wait_for_load_state()
        shop.goto(B + '/index.php?p=cart')
        ok('cart has 2 lines', shop.locator('.line').count() == 2)
        shop.fill('#code', 'welcome10')
        shop.click('button:has-text("تطبيق")')
        shop.wait_for_load_state()
        ok('coupon applied', 'تم تطبيق الكوبون' in shop.content() and 'WELCOME10' in shop.content())
        shop.screenshot(path=SHOTS + '/store-cart.png', full_page=True)

        # إتمام الطلب: الدفع عند الاستلام
        shop.click('a:has-text("إتمام الطلب")')
        shop.wait_for_load_state()
        shop.fill('#name', 'أحمد علي')
        shop.fill('#phone', '771234567')
        shop.select_option('#zone_id', value=str(c.execute("select id from zones where name like 'عدن%'").fetchone()[0]))
        tot = shop.inner_text('#totalVal')
        ok('live total with zone fee', tot.strip() != '', tot)
        shop.fill('#address', 'المنصورة، شارع الكورنيش، جوار الصيدلية')
        shop.screenshot(path=SHOTS + '/store-checkout.png', full_page=True)
        shop.click('button:has-text("تأكيد الطلب")')
        shop.wait_for_load_state()
        ok('order placed (COD)', 'تم استلام طلبك' in shop.content(), shop.url)
        shop.screenshot(path=SHOTS + '/store-order-done.png', full_page=False)
        o = c.execute('select number,subtotal,discount,delivery_fee,total,payment from orders order by id desc limit 1').fetchone()
        # 2 مقلاة 28 سم = 23000 + مناشف 3500 = 26500، خصم 10% = 2650، توصيل عدن 3000
        ok('order totals correct', o[1:5] == (26500, 2650, 3000, 26850), o)
        ok('stock decremented', c.execute(f'select stock from products where id={pid}').fetchone()[0] == 23)
        ok('coupon usage counted', c.execute("select used from coupons where code='WELCOME10'").fetchone()[0] == 1)

        # طلب ثانٍ: تحويل مع إيصال وبالريال السعودي
        shop.goto(B + '/index.php?cur=SAR')
        bid = c.execute("select id from products where name='باقة مطبخ العروس'").fetchone()[0]
        shop.goto(f'{B}/index.php?p=product&id={bid}')
        ok('SAR prices shown', 'ر.س' in shop.inner_text('#price'))
        shop.click('button:has-text("اشترِ الآن")')
        shop.wait_for_load_state()
        ok('buy now -> checkout', 'p=checkout' in shop.url)
        shop.fill('#name', 'سارة محمد')
        shop.fill('#phone', '733000111')
        shop.select_option('#zone_id', value=str(c.execute("select id from zones where name like 'صنعاء - داخل%'").fetchone()[0]))
        shop.fill('#address', 'حدة، شارع الخمسين، عمارة 12')
        shop.check('input[value=transfer]')
        shop.set_input_files('#receipt', ROOT + '/assets/demo/p1.jpg')
        shop.click('button:has-text("تأكيد الطلب")')
        shop.wait_for_load_state()
        o2 = c.execute('select payment,payment_status,receipt_path,currency,total from orders order by id desc limit 1').fetchone()
        ok('transfer order with receipt', o2[0] == 'transfer' and o2[1] == 'review' and o2[2] and o2[3] == 'SAR', o2)
        p1 = c.execute("select stock from products where name like 'طقم قدور%'").fetchone()[0]
        ok('bundle decremented component stock', p1 == 11, p1)

        # طلب ثالث: واتساب، بعد إنشاء حساب
        shop.goto(B + '/index.php?cur=YER')
        shop.goto(B + '/index.php?p=register')
        shop.fill('#name', 'خالد ناصر')
        shop.fill('#phone', '777888999')
        shop.fill('#password', 'pass123')
        shop.click('button.btn-o')
        shop.wait_for_load_state()
        ok('registered', 'p=account' in shop.url, shop.url)
        tid = c.execute("select id from products where name like 'ترمس%'").fetchone()[0]
        shop.goto(f'{B}/index.php?p=product&id={tid}')
        shop.click('text=ذهبي')
        shop.click('button:has-text("اشترِ الآن")')
        shop.wait_for_load_state()
        ok('checkout prefilled name', shop.input_value('#name') == 'خالد ناصر')
        shop.select_option('#zone_id', value=str(c.execute("select id from zones where name like 'تعز%'").fetchone()[0]))
        shop.fill('#address', 'شارع جمال، جوار البنك')
        shop.check('input[value=whatsapp]')
        shop.click('button:has-text("تأكيد الطلب")')
        shop.wait_for_load_state()
        href = shop.get_attribute('#waSend', 'href') or ''
        ok('whatsapp link generated', href.startswith('https://wa.me/967785566941?text='), href[:60])
        o3 = c.execute('select total, customer_id from orders order by id desc limit 1').fetchone()
        ok('whatsapp order total (7500+1000+3000)', o3[0] == 11500 and o3[1], o3)
        shop.goto(B + '/index.php?p=account')
        ok('account shows orders', shop.locator('table.t tbody tr').count() == 1)

        # تتبع الطلب من جلسة جديدة
        g = br.new_context().new_page()
        num = c.execute('select number from orders order by id limit 1').fetchone()[0]
        g.goto(B + '/index.php?p=order&n=' + num)
        ok('order hidden from strangers', 'p=track' in g.url)
        g.fill('#number', num); g.fill('#phone', '771234567'); g.click('button.btn')
        g.wait_for_load_state()
        ok('track order works', num in g.content() and 'p=order' in g.url)

        # 3) لوحة التحكم
        pg.goto(B + '/admin/index.php')
        pg.screenshot(path=SHOTS + '/admin-dashboard.png', full_page=True)
        ok('dashboard shows new orders', '3' in pg.inner_text('.kpi.o b'))
        pg.goto(B + '/admin/index.php?p=orders')
        pg.screenshot(path=SHOTS + '/admin-orders.png', full_page=True)
        oid = c.execute('select id from orders order by id limit 1').fetchone()[0]
        pg.goto(f'{B}/admin/index.php?p=order&id={oid}')
        pg.select_option('#status', 'cancelled')
        pg.fill('#note', 'العميل ألغى الطلب')
        pg.click('button:has-text("حفظ")')
        pg.wait_for_load_state()
        ok('order cancelled', c.execute(f'select status from orders where id={oid}').fetchone()[0] == 'cancelled')
        ok('stock restored on cancel (25 -2 order -1 bundle +2)', c.execute(f'select stock from products where id={pid}').fetchone()[0] == 24)
        o3id = c.execute("select id from orders where payment='whatsapp'").fetchone()[0]
        gold = c.execute("select v.stock from product_option_values v where v.value='ذهبي'").fetchone()[0]
        pg.goto(f'{B}/admin/index.php?p=order&id={o3id}')
        pg.select_option('#status', 'cancelled'); pg.click('button:has-text("حفظ")'); pg.wait_for_load_state()
        ok('option stock restored on cancel', c.execute("select v.stock from product_option_values v where v.value='ذهبي'").fetchone()[0] == gold + 1, gold)
        o2id = c.execute("select id from orders where payment='transfer'").fetchone()[0]
        pg.goto(f'{B}/admin/index.php?p=order&id={o2id}')
        ok('receipt visible to admin', pg.locator('.receipt img').count() == 1)
        rs = pg.request.get(f'{B}/admin/index.php?p=receipt&id={o2id}')
        ok('receipt served to admin', rs.status == 200 and rs.headers.get('content-type', '').startswith('image/'))
        anon = br.new_context().request.get(f'{B}/admin/index.php?p=receipt&id={o2id}', max_redirects=0)
        ok('receipt blocked for anonymous', anon.status in (302, 303))
        pg.screenshot(path=SHOTS + '/admin-order.png', full_page=True)

        # منتج جديد بخيارات وصورة
        pg.goto(B + '/admin/index.php?p=product')
        pg.fill('#name', 'إبريق شاي زجاجي')
        pg.fill('#price', '6000')
        pg.fill('#sale_price', '5000')
        pg.fill('#stock', '15')
        pg.set_input_files('#images', [ROOT + '/assets/demo/p6.jpg', ROOT + '/assets/demo/p7.jpg'])
        pg.click('#addOpt')
        grp = pg.locator('.opt-group').last
        grp.locator('input[type=text]').nth(0).fill('السعة')
        grp.locator('.opt-row').nth(0).locator('input').nth(0).fill('1 لتر')
        grp.locator('.opt-row').nth(1).locator('input').nth(0).fill('1.5 لتر')
        grp.locator('.opt-row').nth(1).locator('input').nth(1).fill('1500')
        pg.select_option('#category_id', label='أدوات التقديم والضيافة')
        pg.click('button:has-text("حفظ المنتج")')
        pg.wait_for_load_state()
        np_ = c.execute("select id, sale_price from products where name='إبريق شاي زجاجي'").fetchone()
        ok('admin created product', np_ and np_[1] == 5000)
        ok('product images uploaded', c.execute(f'select count(*) from product_images where product_id={np_[0]}').fetchone()[0] == 2)
        ok('product option saved', c.execute(f'select count(*) from product_option_values v join product_options o on o.id=v.option_id where o.product_id={np_[0]}').fetchone()[0] == 2)
        pg.screenshot(path=SHOTS + '/admin-product.png', full_page=True)

        # كوبون ومنطقة وإعدادات
        pg.goto(B + '/admin/index.php?p=coupons')
        pg.fill('#code', 'eid2027'); pg.select_option('#type', 'fixed'); pg.fill('#value', '2000'); pg.click('button:has-text("حفظ")')
        pg.wait_for_load_state()
        ok('coupon created uppercase', c.execute("select count(*) from coupons where code='EID2027'").fetchone()[0] == 1)
        pg.goto(B + '/admin/index.php?p=settings')
        pg.fill('#sar_rate', '150'); pg.fill('#free_shipping_over', '50000')
        pg.click('button:has-text("حفظ الإعدادات")')
        pg.wait_for_load_state()
        ok('settings saved', c.execute("select v from settings where k='sar_rate'").fetchone()[0] == '150')
        pg.goto(B + '/admin/index.php?p=reports')
        pg.screenshot(path=SHOTS + '/admin-reports.png', full_page=True)
        ok('reports page', 'صافي المبيعات' in pg.content())
        csv = pg.request.get(B + '/admin/index.php?p=orders&export=csv')
        ok('orders CSV export', csv.status == 200 and 'رقم الطلب' in csv.text())
        pg.goto(B + '/admin/index.php?p=invoice&id=' + str(o2id))
        ok('invoice page', 'فاتورة' in pg.content())

        # الصفحات والسياسات
        shop.goto(B + '/')
        for t in ['من نحن', 'سياسة الاستبدال والاسترجاع', 'سياسة الخصوصية', 'الشروط والأحكام', 'سياسة التوصيل']:
            ok('footer link: ' + t, shop.locator('footer a', has_text=t).count() == 1)
        shop.locator('footer a', has_text='سياسة الاستبدال والاسترجاع').click()
        shop.wait_for_load_state()
        ok('returns page renders headings and list', shop.locator('.prose h2').count() >= 3 and shop.locator('.prose li').count() >= 3)
        shop.screenshot(path=SHOTS + '/store-policy.png', full_page=True)
        pg.goto(B + '/admin/index.php?p=pages')
        ok('admin pages list', pg.locator('tbody tr').count() == 5)
        aid = c.execute("select id from pages where slug='about'").fetchone()[0]
        pg.goto(f'{B}/admin/index.php?p=page_edit&id={aid}')
        pg.fill('#body', 'نص تجريبي <script>alert(1)</script>\n\n## عنوان\n- نقطة أولى')
        pg.click('button:has-text("حفظ الصفحة")'); pg.wait_for_load_state()
        shop.goto(B + '/index.php?p=page&s=about')
        ok('page edit saved and escaped', 'نقطة أولى' in shop.content() and '<script>alert(1)' not in shop.content())
        pg.goto(B + '/admin/index.php?p=page_edit')
        pg.fill('#title', 'البيع بالجملة'); pg.fill('#slug', 'wholesale'); pg.fill('#body', 'تواصل معنا للأسعار.')
        pg.click('button:has-text("حفظ الصفحة")'); pg.wait_for_load_state()
        ok('new page created', c.execute("select count(*) from pages where slug='wholesale'").fetchone()[0] == 1)

        # التنبيهات
        pj = pg.request.get(B + '/admin/index.php?p=poll').json()
        ok('poll endpoint returns new orders', pj['last'] > 0 and 'label' in pj, pj)
        ok('poll requires login', br.new_context().request.get(B + '/admin/index.php?p=poll', max_redirects=0).status in (302, 303))
        pg.goto(B + '/admin/index.php')
        ok('bell button present', pg.locator('#bellBtn').count() == 1)
        pg.click('#bellBtn')
        ok('bell toggles on', 'مفعّل' in pg.inner_text('#bellBtn'))
        pg.goto(B + '/admin/index.php?p=settings')
        pg.click('button:has-text("رسالة تجريبية")'); pg.wait_for_load_state()
        ok('telegram test fails gracefully without token', 'لم تصل الرسالة' in pg.content())

        # محركات البحث
        sm = br.new_context().request.get(B + '/sitemap.php')
        import xml.dom.minidom
        try:
            xml.dom.minidom.parseString(sm.body()); valid = True
        except Exception:
            valid = False
        ok('sitemap is valid XML with products and pages', valid and sm.text().count('p=product') >= 14 and 'p=page' in sm.text())
        shop.goto(f'{B}/index.php?p=product&id={pid}')
        ok('og:image is product image', 'uploads/products' in (shop.get_attribute('meta[property="og:image"]', 'content') or ''))
        ok('og:title has product name', 'مقلاة' in (shop.get_attribute('meta[property="og:title"]', 'content') or ''))
        import json as _j
        ld = _j.loads(shop.inner_text('script[type="application/ld+json"]') if shop.locator('script[type="application/ld+json"]').count() else '{}')
        ok('product structured data', ld.get('@type') == 'Product' and ld['offers']['priceCurrency'] == 'YER', ld.get('offers'))
        ok('canonical link present', shop.locator('link[rel=canonical]').count() == 1)
        rb = br.new_context().request.get(B + '/robots.txt')
        ok('robots.txt served', rb.status == 200 and 'Sitemap:' in rb.text())

        # أمان: CSRF و صلاحيات
        r = br.new_context().request.post(B + '/index.php?p=cart', form={'act': 'add', 'product_id': str(pid)})
        ok('CSRF blocks forged POST', r.status == 419)
        r = br.new_context().request.get(B + '/admin/index.php?p=orders', max_redirects=0)
        ok('admin requires login', r.status in (302, 303))
        r = br.new_context().request.get(B + '/install.php')
        ok('installer locked after install', 'مثبّت مسبقاً' in r.text())

        # جوال
        m = br.new_context(viewport={'width': 390, 'height': 844}, device_scale_factor=2, is_mobile=True, has_touch=True)
        mp = m.new_page()
        mp.goto(B + '/')
        mp.screenshot(path=SHOTS + '/mobile-home.png', full_page=False)
        mp.goto(f'{B}/index.php?p=product&id={pid}')
        mp.screenshot(path=SHOTS + '/mobile-product.png', full_page=False)
        sw = mp.evaluate('document.documentElement.scrollWidth')
        ok('no horizontal overflow on mobile', sw <= 390, sw)
        ma = m.new_page()
        ma.goto(B + '/admin/index.php?p=login')
        ma.fill('#u', 'admin'); ma.fill('#pw', 'Secret#2026'); ma.click('button')
        ma.wait_for_load_state()
        ma.screenshot(path=SHOTS + '/mobile-admin.png', full_page=False)
        ok('no JS errors', not errors, errors[:3])
        br.close()
finally:
    srv.terminate()
    log.close()
    phperr = [l for l in open(LOG) if re.search(r'PHP (Warning|Fatal|Notice|Deprecated|Parse)', l) and 'in Unknown on line 0' not in l]  # تجاهل تحذيرات إعداد الخادم عند بدء PHP
    ok('no PHP warnings/errors', not phperr, ''.join(phperr[:5]))
    print('\n%d/%d passed' % (sum(r[1] for r in results), len(results)))
    sys.exit(0 if all(r[1] for r in results) else 1)
