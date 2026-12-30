"""اختبار المميزات المتقدمة: الصلاحيات، الكاشير، الاستيراد، API، الرسائل ورمز التحقق، المناديب، النقاط،
التقييمات، السلة المتروكة، أعلمني عند التوفر، الفروع، المصروفات والأرباح، النسخ الاحتياطي، المهام التلقائية، PWA."""
import subprocess, time, sqlite3, os, sys, shutil, re, json, csv, io
from playwright.sync_api import sync_playwright

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
SHOTS = os.path.join(ROOT, 'tests', 'shots')
os.makedirs(SHOTS, exist_ok=True)
for f in os.listdir(ROOT + '/data'):
    if f.startswith('store.sqlite'):
        os.remove(os.path.join(ROOT, 'data', f))
shutil.rmtree(ROOT + '/data/backups', ignore_errors=True)
shutil.rmtree(ROOT + '/uploads/products/demo', ignore_errors=True)

LOG = os.path.join(SHOTS, 'php-features.log')
log = open(LOG, 'w')
srv = subprocess.Popen(['php', '-d', 'display_errors=stderr', '-d', 'log_errors=1', '-S', '127.0.0.1:8098', '-t', ROOT], stdout=log, stderr=log)
time.sleep(1)
B = 'http://127.0.0.1:8098'
results = []
def ok(name, cond, extra=''):
    results.append((name, bool(cond), extra))
    print(('PASS ' if cond else 'FAIL ') + name + (' :: ' + str(extra)[:160] if extra else ''))

def db():
    c = sqlite3.connect(ROOT + '/data/store.sqlite')
    c.isolation_level = None
    return c

def login(ctx, user, pw):
    p = ctx.new_page()
    p.on('dialog', lambda d: d.accept())
    p.goto(B + '/admin/index.php?p=login')
    p.fill('#u', user); p.fill('#pw', pw); p.click('button')
    p.wait_for_load_state()
    return p

def last_msg(c, kind=None):
    q = 'select phone, body, kind, status from messages ' + ("where kind like ? " if kind else '') + 'order by id desc limit 1'
    return c.execute(q, (kind,) if kind else ()).fetchone()

try:
    with sync_playwright() as p:
        br = p.chromium.launch()
        errors = []
        actx = br.new_context(viewport={'width': 1366, 'height': 900})
        ad = actx.new_page()
        ad.on('pageerror', lambda e: errors.append(str(e)))
        ad.on('dialog', lambda d: d.accept())
        # التثبيت
        ad.goto(B + '/install.php')
        ad.fill('#u', 'admin'); ad.fill('#p', 'Secret#2026'); ad.fill('#p2', 'Secret#2026'); ad.click('button.btn-o'); ad.wait_for_load_state()
        c = db()
        ok('fresh install with current schema', c.execute("select v from settings where k='schema_v'").fetchone()[0] == re.search(r"SCHEMA_VERSION = '(.+?)'", open(ROOT + '/inc/schema.php').read()).group(1))

        # الربط والرسائل: وضع تجريبي + OTP + API
        ad.goto(B + '/admin/index.php?p=integrations')
        ad.select_option('#sms_mode', 'log')
        ad.check('input[name=otp_enabled]'); ad.check('input[name=api_enabled]'); ad.check('input[name=msg_on_confirmed]')
        ad.click('button:has-text("حفظ إعدادات الربط")'); ad.wait_for_load_state()
        ad.click('button:has-text("إنشاء رمز جديد")'); ad.wait_for_load_state()
        token = c.execute("select v from settings where k='api_token'").fetchone()[0]
        ok('integrations saved (log mode, otp, api token)', c.execute("select v from settings where k='sms_mode'").fetchone()[0] == 'log' and len(token) == 48)
        ad.screenshot(path=SHOTS + '/f-integrations.png', full_page=True)

        # نقاط الولاء
        ad.goto(B + '/admin/index.php?p=settings')
        ad.check('input[name=points_enabled]'); ad.fill('#points_min', '10')
        ad.click('button:has-text("حفظ الإعدادات")'); ad.wait_for_load_state()
        ok('points enabled', c.execute("select v from settings where k='points_enabled'").fetchone()[0] == '1')

        # فرع
        ad.goto(B + '/admin/index.php?p=branches')
        ad.fill('#name', 'فرع حدة'); ad.fill('#address', 'شارع حدة'); ad.click('button:has-text("حفظ")'); ad.wait_for_load_state()
        branch_id = c.execute("select id from branches").fetchone()[0]
        ok('branch created', branch_id)

        # الموظفون
        for name, user, role, phone in [('علي المندوب', 'courier1', 'courier', '770000001'), ('سالم الكاشير', 'cashier1', 'cashier', ''), ('منى المخزن', 'stock1', 'stock', '')]:
            ad.goto(B + '/admin/index.php?p=admins')
            ad.fill('#an', name); ad.select_option('#ar', role); ad.fill('#aph', phone); ad.fill('#au', user); ad.fill('#ap', 'Staff#2026')
            ad.click('form:has(input[value=add]) button.btn-o'); ad.wait_for_load_state()
        ok('staff with roles created', c.execute("select count(*) from admins where role in ('courier','cashier','stock')").fetchone()[0] == 3)
        courier_id = c.execute("select id from admins where username='courier1'").fetchone()[0]

        # استيراد CSV: رموز وباركود وتكلفة
        pan = c.execute("select id from products where name like 'مقلاة%'").fetchone()[0]
        towel = c.execute("select id from products where name like 'مناشف%'").fetchone()[0]
        exp = ad.request.get(B + '/admin/index.php?p=export_products')
        ok('export products CSV', exp.status == 200 and 'الباركود' in exp.text() and exp.text().count('\n') >= 15)
        rows = list(csv.reader(io.StringIO(exp.text().lstrip('﻿'))))
        out = io.StringIO(); w = csv.writer(out); w.writerow(rows[0])
        for r in rows[1:]:
            if r[3].startswith('مقلاة'): r[1], r[2], r[7] = 'PAN-01', '6280000000011', '6000'
            if r[3].startswith('مناشف'): r[1], r[2], r[7] = 'TWL-06', '6280000000028', '2000'
            if r[3].startswith('طقم قدور'): r[7] = '30000'
            w.writerow(r)
        w.writerow(['', 'NEW-1', '6280000000035', 'إبريق ماء زجاجي', 'أدوات التقديم والضيافة', '4000', '', '2500', '12', '1'])
        path = os.path.join(SHOTS, 'import.csv'); open(path, 'w', encoding='utf-8-sig').write(out.getvalue())
        ad.goto(B + '/admin/index.php?p=import')
        ad.set_input_files('#file', path); ad.check('input[value=full]'); ad.check('input[name=create]')
        ad.click('button:has-text("استيراد")'); ad.wait_for_load_state()
        ok('CSV import updated codes and costs', c.execute(f"select sku, barcode, cost from products where id={pan}").fetchone() == ('PAN-01', '6280000000011', 6000))
        ok('CSV import created new product', c.execute("select count(*) from products where sku='NEW-1'").fetchone()[0] == 1)
        # استيراد المخزون فقط بفاصلة منقوطة
        open(path, 'w', encoding='utf-8').write('sku;stock\nTWL-06;55\nUNKNOWN;3\n')
        ad.goto(B + '/admin/index.php?p=import'); ad.set_input_files('#file', path); ad.click('button:has-text("استيراد")'); ad.wait_for_load_state()
        ok('stock-only import (semicolon)', c.execute(f"select stock from products where id={towel}").fetchone()[0] == 55 and 'لم نجد المنتج' in ad.content())

        # API
        anon = br.new_context().request
        ok('API rejects without token', anon.get(B + '/api.php?r=ping').status == 401)
        H = {'Authorization': 'Bearer ' + token}
        ok('API ping', anon.get(B + '/api.php?r=ping', headers=H).json().get('ok') is True)
        prods = anon.get(B + '/api.php?r=products', headers=H).json()
        ok('API products with sku', any(i['sku'] == 'PAN-01' for i in prods['items']))
        r = anon.post(B + '/api.php?r=stock', headers={**H, 'Content-Type': 'application/json'}, data=json.dumps({'items': [{'sku': 'PAN-01', 'stock': 40}, {'barcode': '6280000000028', 'delta': -5}, {'sku': 'NOPE', 'stock': 1}]}))
        rj = r.json()
        ok('API stock update', rj['updated'] == 2 and rj['not_found'] == ['NOPE'] and c.execute(f'select stock from products where id={pan}').fetchone()[0] == 40 and c.execute(f'select stock from products where id={towel}').fetchone()[0] == 50, rj)

        # العميل: تسجيل + طلب مع رمز تحقق
        sctx = br.new_context(viewport={'width': 1366, 'height': 900})
        s = sctx.new_page(); s.on('pageerror', lambda e: errors.append(str(e)))
        s.goto(B + '/index.php?p=register'); s.fill('#name', 'خالد ناصر'); s.fill('#phone', '777888999'); s.fill('#password', 'pass123'); s.click('button.btn-o'); s.wait_for_load_state()
        cust = c.execute("select id from customers where phone='777888999'").fetchone()[0]
        s.goto(f'{B}/index.php?p=product&id={pan}'); s.click('text=28 سم'); s.fill('#qty', '2'); s.locator('#addForm button.btn').first.click(); s.wait_for_load_state()
        s.goto(B + '/index.php?p=checkout')
        ok('OTP field shown', s.locator('#otpBox').count() == 1)
        s.select_option('#zone_id', value=str(c.execute("select id from zones where name like 'عدن%'").fetchone()[0]))
        s.fill('#address', 'المنصورة، شارع الكورنيش')
        s.click('button:has-text("تأكيد الطلب")'); s.wait_for_load_state()
        ok('order blocked without OTP', 'رمز التحقق' in s.inner_text('.errs'))
        s.select_option('#zone_id', value=str(c.execute("select id from zones where name like 'عدن%'").fetchone()[0]))
        s.click('#otpSend'); s.wait_for_timeout(800)
        m = last_msg(c, 'otp')
        code = re.search(r'(\d{4})', m[1]).group(1) if m else ''
        ok('OTP message logged to intl number', m and m[0] == '967777888999' and code, m)
        s.fill('#otp_code', '0000' if code != '0000' else '1111')
        s.click('button:has-text("تأكيد الطلب")'); s.wait_for_load_state()
        ok('wrong OTP rejected', 'غير صحيح' in s.content())
        s.select_option('#zone_id', value=str(c.execute("select id from zones where name like 'عدن%'").fetchone()[0]))
        s.fill('#otp_code', code)
        s.click('button:has-text("تأكيد الطلب")'); s.wait_for_load_state()
        o1 = c.execute('select id, number, phone_verified, total, cost from orders o left join (select order_id, sum(cost*qty) cost from order_items group by order_id) x on x.order_id=o.id order by o.id desc limit 1').fetchone()
        ok('order placed with verified phone', 'تم استلام طلبك' in s.content() and o1[2] == 1, o1)
        ok('order items store cost', o1[4] == 12000, o1)
        ok('status "new" SMS logged', last_msg(c, 'status_new') is not None)

        # تعيين المندوب
        ad.goto(f'{B}/admin/index.php?p=order&id={o1[0]}')
        ad.select_option('#courier', str(courier_id)); ad.click('button:has-text("حفظ")'); ad.wait_for_load_state()
        st = c.execute(f'select status, courier_id from orders where id={o1[0]}').fetchone()
        ok('courier assigned -> shipping', st == ('shipping', courier_id), st)
        ok('shipping SMS logged', last_msg(c, 'status_shipping') is not None)

        # المندوب من الجوال
        mctx = br.new_context(viewport={'width': 390, 'height': 844}, is_mobile=True, has_touch=True)
        cp = login(mctx, 'courier1', 'Staff#2026')
        ok('courier lands on deliveries', 'p=my_deliveries' in cp.url and o1[1] in cp.content(), cp.url)
        cp.screenshot(path=SHOTS + '/f-courier.png', full_page=True)
        cp.goto(B + '/admin/index.php?p=products'); cp.wait_for_load_state()
        ok('courier cannot open products', 'p=my_deliveries' in cp.url)
        cp.goto(B + '/admin/index.php?p=my_deliveries')
        cp.click('button:has-text("تم التسليم")'); cp.wait_for_load_state()
        d = c.execute(f'select status, collected, payment_status, points_earned from orders where id={o1[0]}').fetchone()
        ok('courier delivered & collected', d[0] == 'delivered' and d[1] == o1[3] and d[2] == 'paid', d)
        pts = c.execute(f'select points from customers where id={cust}').fetchone()[0]
        ok('points awarded on delivery', pts == d[3] and pts > 0, (pts, d[3]))

        # التسوية
        ad.goto(B + '/admin/index.php?p=couriers')
        ok('settlement shows owed', 'علي المندوب' in ad.content() and 'استلمت المبلغ' in ad.content())
        ad.click('button:has-text("استلمت المبلغ")'); ad.wait_for_load_state()
        ok('settled', c.execute(f'select settled from orders where id={o1[0]}').fetchone()[0] == 1)

        # التقييم
        s.goto(B + '/index.php?p=order&n=' + o1[1])
        ok('review form after delivery', s.locator('.rate-form').count() == 1)
        s.click('.rate-form label[title="4"]'); s.fill('.rate-form textarea', 'مقلاة ممتازة ولا يلتصق فيها الأكل')
        s.click('.rate-form button'); s.wait_for_load_state()
        ok('review pending', c.execute('select approved, rating from reviews').fetchone() == (0, 4))
        ad.goto(B + '/admin/index.php?p=reviews'); ad.click('button:has-text("نشر")'); ad.wait_for_load_state()
        s.goto(f'{B}/index.php?p=product&id={pan}')
        ld = json.loads(s.inner_text('script[type="application/ld+json"]'))
        ok('approved review shown + aggregateRating', 'مقلاة ممتازة' in s.content() and ld.get('aggregateRating', {}).get('ratingValue') == '4')

        # استخدام النقاط ثم الإلغاء
        s.goto(f'{B}/index.php?p=product&id={towel}'); s.locator('#addForm button.btn').first.click(); s.wait_for_load_state()
        s.goto(B + '/index.php?p=checkout')
        ok('points option offered', s.locator('#usePoints').count() == 1)
        s.check('#usePoints')
        s.check('input[value=pickup]')
        s.select_option('#branch_id', str(branch_id))
        s.check('input[value=cod]')
        s.click('#otpSend'); s.wait_for_timeout(800)
        # تجاوز فترة انتظار الدقيقة: الرمز السابق تحقق والجلسة نفسها، فننتظر رسالة جديدة أو نستخدم otp_ok
        m2 = last_msg(c, 'otp'); code2 = re.search(r'(\d{4})', m2[1]).group(1)
        s.fill('#otp_code', code2)
        s.click('button:has-text("تأكيد الطلب")'); s.wait_for_load_state()
        o2 = c.execute('select id, points_used, points_discount, delivery_type, branch_id, delivery_fee, total, subtotal from orders order by id desc limit 1').fetchone()
        ok('pickup order with points', o2[3] == 'pickup' and o2[4] == branch_id and o2[5] == 0 and o2[1] > 0 and o2[6] == o2[7] - o2[2], o2)
        left = c.execute(f'select points from customers where id={cust}').fetchone()[0]
        ad.goto(f'{B}/admin/index.php?p=order&id={o2[0]}'); ad.select_option('#status', 'cancelled'); ad.click('button:has-text("حفظ")'); ad.wait_for_load_state()
        ok('points refunded on cancel', c.execute(f'select points from customers where id={cust}').fetchone()[0] == left + o2[1])

        # السلة المتروكة
        g = br.new_context().new_page()
        g.goto(f'{B}/index.php?p=product&id={towel}'); g.locator('#addForm button.btn').first.click(); g.wait_for_load_state()
        g.goto(B + '/index.php?p=checkout'); g.fill('#name', 'زائر'); g.fill('#phone', '733111222'); g.press('#phone', 'Tab'); g.wait_for_timeout(700)
        ab = c.execute("select id from abandoned where phone='733111222'").fetchone()
        ok('abandoned cart captured', ab is not None)
        c.execute("update abandoned set updated_at='2026-01-01 10:00:00' where phone='733111222'")
        ad.goto(B + '/admin/index.php?p=abandoned')
        ad.click('button:has-text("تذكير برسالة")'); ad.wait_for_load_state()
        ok('abandoned reminder sent', last_msg(c, 'abandoned') is not None and c.execute("select reminded_at from abandoned where phone='733111222'").fetchone()[0])

        # أعلمني عند التوفر
        ad.goto(B + '/admin/index.php?p=products')
        ad.fill(f'input[name="stock[{towel}]"]', '0'); ad.click('button:has-text("حفظ تعديلات المخزون")'); ad.wait_for_load_state()
        g.goto(f'{B}/index.php?p=product&id={towel}')
        ok('notify-me form on out of stock', g.locator('.notify-me').count() == 1)
        g.fill('.notify-me input[name=phone]', '711222333'); g.click('.notify-me button'); g.wait_for_load_state()
        ok('stock alert saved', c.execute('select count(*) from stock_alerts where notified_at is null').fetchone()[0] == 1)
        ad.goto(B + '/admin/index.php?p=products')
        ad.fill(f'input[name="stock[{towel}]"]', '8'); ad.click('button:has-text("حفظ تعديلات المخزون")'); ad.wait_for_load_state()
        ok('restock message sent', last_msg(c, 'restock') is not None and c.execute('select notified_at from stock_alerts').fetchone()[0])

        # الكاشير
        kctx = br.new_context(viewport={'width': 1366, 'height': 900})
        kp = login(kctx, 'cashier1', 'Staff#2026')
        kp.on('pageerror', lambda e: errors.append(str(e)))
        ok('cashier lands on POS', 'p=pos' in kp.url)
        stock_before = c.execute(f'select stock from products where id={towel}').fetchone()[0]
        kp.fill('#scan', '6280000000028'); kp.press('#scan', 'Enter'); kp.wait_for_timeout(800)
        kp.fill('#scan', 'PAN-01'); kp.press('#scan', 'Enter'); kp.wait_for_timeout(800)
        if kp.locator('#optDlg[open]').count():
            kp.click('#optDlg button[value=ok]')
        kp.wait_for_timeout(300)
        ok('POS lines added by barcode/sku', kp.locator('.pl').count() == 2)
        kp.select_option('#branch', str(branch_id)); kp.fill('#paid', '20000'); kp.wait_for_timeout(200)
        kp.screenshot(path=SHOTS + '/f-pos.png', full_page=True)
        kp.click('#checkout'); kp.wait_for_timeout(1200)
        po = c.execute("select source, status, payment_status, branch_id, total from orders order by id desc limit 1").fetchone()
        ok('POS sale saved', 'تم البيع' in kp.inner_text('#done') and po[:4] == ('pos', 'delivered', 'paid', branch_id), po)
        ok('POS decremented stock', c.execute(f'select stock from products where id={towel}').fetchone()[0] == stock_before - 1)
        kp.goto(B + '/admin/index.php?p=reports'); kp.wait_for_load_state()
        ok('cashier blocked from reports', 'p=pos' in kp.url)

        # موظف المخزن
        sp = login(br.new_context(), 'stock1', 'Staff#2026')
        ok('stock user lands on products', 'p=products' in sp.url)
        sp.goto(B + '/admin/index.php?p=orders'); sp.wait_for_load_state()
        ok('stock user blocked from orders', 'p=products' in sp.url)

        # كوبون مؤثر + مصروف + الأرباح
        ad.goto(B + '/admin/index.php?p=coupons')
        ad.fill('#code', 'SARA10'); ad.fill('#value', '10'); ad.fill('#influencer', 'سارة للطبخ'); ad.fill('#commission', '5'); ad.click('button:has-text("حفظ")'); ad.wait_for_load_state()
        ok('influencer coupon', c.execute("select influencer, commission from coupons where code='SARA10'").fetchone() == ('سارة للطبخ', 5))
        ad.goto(B + '/admin/index.php?p=expenses')
        ad.fill('#title', 'إعلانات إنستغرام'); ad.fill('#amount', '15000'); ad.fill('#category', 'تسويق'); ad.click('button:has-text("حفظ")'); ad.wait_for_load_state()
        ok('expense saved', c.execute('select amount from expenses').fetchone()[0] == 15000)
        ad.goto(B + '/admin/index.php?p=reports')
        txt = ad.inner_text('main')
        ok('profit report with costs & expenses', 'صافي الربح' in txt and 'تكلفة البضاعة' in txt and 'نقطة البيع' in txt)
        ad.screenshot(path=SHOTS + '/f-reports.png', full_page=True)

        # النسخ الاحتياطي والمهام التلقائية
        ad.goto(B + '/admin/index.php?p=backups'); ad.click('button:has-text("إنشاء نسخة الآن")'); ad.wait_for_load_state()
        bk = [f for f in os.listdir(ROOT + '/data/backups') if f.startswith('backup-')]
        ok('backup created', len(bk) == 1, bk)
        dl = ad.request.get(B + '/admin/index.php?p=backups&download=' + bk[0])
        ok('backup download', dl.status == 200 and len(dl.body()) > 1000)
        ok('backup traversal blocked', ad.request.get(B + '/admin/index.php?p=backups&download=../config.php').status == 404)
        key = c.execute("select v from settings where k='cron_key'").fetchone()[0]
        ok('cron rejects bad key', anon.get(B + '/cron.php?key=bad').status == 403)
        cr = anon.get(B + '/cron.php?key=' + key)
        ok('cron runs', cr.status == 200 and c.execute("select v from settings where k='cron_last'").fetchone())

        # PWA
        mf = anon.get(B + '/manifest.webmanifest')
        ok('PWA manifest', mf.status == 200 and json.loads(mf.text())['short_name'] == 'بن ياسين')
        ok('service worker + offline page', anon.get(B + '/sw.js').status == 200 and anon.get(B + '/offline.html').status == 200)
        s.goto(B + '/')
        ok('manifest linked in head', s.locator('link[rel=manifest]').count() == 1)

        # سجل الرسائل والتحليلات
        ad.goto(B + '/admin/index.php?p=messages')
        ok('message log lists messages', ad.locator('tbody tr').count() >= 6)
        ad.goto(B + '/admin/index.php?p=integrations'); ad.fill('#ga4_id', 'G-TEST12345'); ad.fill('#meta_pixel', '123456789012345')
        ad.click('button:has-text("حفظ إعدادات الربط")'); ad.wait_for_load_state()
        s.goto(B + '/')
        ok('analytics tags injected', 'G-TEST12345' in s.content() and "fbq('init','123456789012345')" in s.content())
        ad.goto(B + '/admin/index.php')
        ad.screenshot(path=SHOTS + '/f-admin-nav.png', full_page=True)
        ok('no JS errors', not errors, errors[:3])
        br.close()
finally:
    srv.terminate()
    log.close()
    phperr = [l for l in open(LOG) if re.search(r'PHP (Warning|Fatal|Notice|Deprecated|Parse)', l) and 'in Unknown on line 0' not in l]
    ok('no PHP warnings/errors', not phperr, ''.join(phperr[:5]))
    print('\n%d/%d passed' % (sum(r[1] for r in results), len(results)))
    sys.exit(0 if all(r[1] for r in results) else 1)
