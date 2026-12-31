"""اختبار واجهة تطبيق الجوال (app-api.php): التصفح، التسعير، الطلب بلا تكرار، التحقق بالرمز، الحساب، وحذف الحساب."""
import subprocess, time, sqlite3, os, sys, shutil, re, json, uuid, urllib.request, urllib.parse, urllib.error, http.cookiejar, base64

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
SHOTS = os.path.join(ROOT, 'tests', 'shots')
os.makedirs(SHOTS, exist_ok=True)
for f in os.listdir(ROOT + '/data'):
    if f.startswith('store.sqlite'):
        os.remove(os.path.join(ROOT, 'data', f))
shutil.rmtree(ROOT + '/uploads/products/demo', ignore_errors=True)

LOG = os.path.join(SHOTS, 'php-app-api.log')
log = open(LOG, 'w')
PORT = os.environ.get('APP_API_PORT', '8097')
srv = subprocess.Popen(['php', '-d', 'display_errors=stderr', '-d', 'log_errors=1', '-S', '127.0.0.1:' + PORT, '-t', ROOT], stdout=log, stderr=log)
time.sleep(1)
B = 'http://127.0.0.1:' + PORT
results = []
def ok(name, cond, extra=''):
    results.append(bool(cond))
    print(('PASS ' if cond else 'FAIL ') + name + (' :: ' + str(extra)[:300] if extra and not cond else ''))

def fetch(req):
    try:
        r = urllib.request.urlopen(req)
    except urllib.error.HTTPError as e:
        r = e
    return r.status if hasattr(r, 'status') else r.code, r.read(), r.headers

def api(r, data=None, token='', device='d1', **q):
    h = {'X-App-Token': token, 'X-Device': device}
    body = None
    if data is not None:
        body = json.dumps(data).encode(); h['Content-Type'] = 'application/json'
    code, txt, hd = fetch(urllib.request.Request(B + '/app-api.php?' + urllib.parse.urlencode({'r': r, **q}), body, h))
    j = json.loads(txt); j['_code'] = code; j['_headers'] = hd
    return j

def multipart(r, data, name, content, token=''):
    b = uuid.uuid4().hex
    body = (f'--{b}\r\nContent-Disposition: form-data; name="data"\r\n\r\n{json.dumps(data)}\r\n'
            f'--{b}\r\nContent-Disposition: form-data; name="receipt"; filename="{name}"\r\nContent-Type: image/png\r\n\r\n').encode() + content + f'\r\n--{b}--\r\n'.encode()
    code, txt, _ = fetch(urllib.request.Request(B + '/app-api.php?r=' + r, body, {'Content-Type': 'multipart/form-data; boundary=' + b, 'X-App-Token': token, 'X-Device': 'd1'}))
    j = json.loads(txt); j['_code'] = code
    return j

class Web:
    """متصفح بسيط لصفحات الموقع"""
    def __init__(self):
        self.o = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def get(self, p): return self.o.open(B + p).read().decode()
    def post(self, p, **d):
        d['_csrf'] = re.search(r'name="_csrf" value="(\w+)"', self.get(p)).group(1)
        return self.o.open(B + p, urllib.parse.urlencode(d).encode()).read().decode()

try:
    Web().post('/install.php', username='admin', password='Secret#2026', password2='Secret#2026', demo='1', store_name='بن ياسين')
    c = sqlite3.connect(ROOT + '/data/store.sqlite'); c.isolation_level = None
    one = lambda s, *a: c.execute(s, a).fetchone()
    def setting(k, v):
        c.execute('delete from settings where k=?', (k,)); c.execute('insert into settings values (?,?)', (k, v))
    pid = lambda n: one('select id from products where name like ?', n + '%')[0]

    # التصفح
    cfg = api('config')
    ok('config', cfg['ok'] and cfg['zones'] and cfg['phones'] and len(cfg['pages']) >= 5, cfg)
    ok('no session cookie', 'Set-Cookie' not in cfg['_headers'])
    ok('transfer hidden until wallets set', [p['key'] for p in cfg['payments']] == ['cod', 'whatsapp'], cfg['payments'])
    setting('wallets', 'الكريمي: 123456')
    ok('transfer shown with wallets', 'transfer' in [p['key'] for p in api('config')['payments']])
    h = api('home')
    ok('home sections', h['categories'] and h['sale'] and h['featured'] and h['latest'] and h['bundles'])
    ok('images are absolute', h['featured'][0]['image'].startswith(B + '/uploads/'), h['featured'][0])
    pr = api('products', q='قدر')
    ok('search', pr['total'] >= 1 and all(set(i) >= {'id', 'name', 'price', 'avail', 'has_options'} for i in pr['items']))
    pan, towel, pot = pid('مقلاة'), pid('مناشف'), pid('طقم قدور')
    ok('products by ids', {i['id'] for i in api('products', ids=f'{pan},{towel},x,999999')['items']} == {pan, towel})
    d = api('product', id=pan)
    ok('product options', d['has_options'] and len(d['options'][0]['values']) == 3 and d['related'], d)
    ok('missing product 404', api('product', id=999999)['_code'] == 404)
    pv = api('page', s='privacy')
    ok('privacy covers app and deletion', 'تطبيق الجوال' in pv['body'] and 'p=delete_account' in pv['body'])
    ok('privacy on web matches', 'حذف الحساب والبيانات' in Web().get('/index.php?p=page&s=privacy'))
    ok('cost never exposed', 'cost' not in json.dumps([h, d, pr], default=str))

    # التسعير
    z = cfg['zones'][0]
    v28 = [v for v in d['options'][0]['values'] if v['value'].startswith('28')][0]
    items = [{'pid': pan, 'vals': [v28['id']], 'qty': 2}, {'pid': towel, 'vals': [], 'qty': 1}]
    qt = api('quote', {'items': items, 'zone_id': z['id']})
    ok('quote totals', qt['subtotal'] == 2 * 11500 + 3500 and qt['total'] == qt['subtotal'] + qt['fee'], qt)
    qx = api('quote', {'items': [{'pid': towel, 'vals': [], 'qty': 500}, {'pid': pan, 'vals': [], 'qty': 1}, {'pid': 99999, 'qty': 1}]})
    ok('quote clamps and warns', len(qx['lines']) == 1 and qx['lines'][0]['qty'] == 40 and len(qx['warnings']) == 3, qx)
    ok('bad coupon', api('quote', {'items': items, 'coupon': 'NOPE'})['coupon_error'])
    c.execute("insert into coupons (code, type, value, active) values ('APP10','percent',10,1)")
    ok('good coupon', api('quote', {'items': items, 'coupon': 'app10'})['discount'] == 2650)
    c.execute('update products set price=0, sale_price=null where id=?', (pot,))
    ok('zero-price product not sellable', api('product', id=pot)['avail'] == 0 and not api('quote', {'items': [{'pid': pot, 'qty': 1}]})['lines'])
    ok('garbage body rejected', api('quote', 'x')['_code'] == 400 and api('quote', {'items': 'x'})['_code'] == 422)

    # الطلب كزائر
    base = {'items': items, 'zone_id': z['id'], 'name': 'أحمد', 'phone': '٧٧٧١١١٢٢٢', 'address': 'حي السنينة، قرب المسجد', 'payment': 'cod', 'delivery_type': 'delivery', 'currency': 'YER'}
    rid = uuid.uuid4().hex
    r = api('order', {**base, 'request_id': rid, 'expected_total': 1})
    ok('changed total blocked', r['_code'] == 409 and r['quote']['total'] == qt['total'], r)
    ok('missing address blocked', api('order', {**base, 'address': '', 'request_id': rid, 'expected_total': qt['total']})['_code'] == 422)
    st0 = one('select stock from products where id=?', towel)[0]
    r = api('order', {**base, 'request_id': rid, 'expected_total': qt['total']})
    ok('guest order placed', r['ok'] and r['order']['total'] == qt['total'] and r['order']['phone'] == '777111222', r)
    r2 = api('order', {**base, 'request_id': rid, 'expected_total': qt['total']})
    ok('retry returns same order', r2['order']['number'] == r['order']['number'] and one('select count(*) from orders')[0] == 1 and one('select stock from products where id=?', towel)[0] == st0 - 1)
    ok('order source app', one('select source from orders')[0] == 'app')
    ok('track by phone', api('track', {'number': r['order']['number'].lower(), 'phone': '777111222'})['order']['items'])
    ok('track wrong phone', api('track', {'number': r['order']['number'], 'phone': '777000000'})['_code'] == 404)

    # إعادة الطلب والتقييم
    num = r['order']['number']
    it = {i['pid']: i for i in r['order']['items']}
    ok('order items can be reordered', it[pan]['vals'] == [v28['id']] and it[towel]['vals'] == [] and not it[pan]['can_review'], it)
    rv = {'number': num, 'phone': '777111222', 'product_id': pan, 'rating': 5, 'body': 'ممتاز'}
    ok('review before delivery blocked', api('review', rv)['_code'] == 422)
    c.execute("update orders set status='delivered' where number=?", (num,))
    ok('review needs matching phone', api('review', {**rv, 'phone': '777000000'})['_code'] == 404 and api('review', {**rv, 'phone': ''})['_code'] == 404)
    ok('review needs stars and bought product', api('review', {**rv, 'rating': 9})['_code'] == 422 and api('review', {**rv, 'product_id': pot})['_code'] == 422)
    rr = api('review', rv)
    ok('review saved for approval', rr['ok'] and one('select rating, body, approved from reviews order by id desc limit 1') == (5, 'ممتاز', 0) and not [i for i in rr['order']['items'] if i['pid'] == pan][0]['can_review'], rr)
    ok('review once per product', api('review', rv)['_code'] == 422)
    c.execute("update orders set status='new' where number=?", (num,))

    # مختارات الرئيسية
    ok('home picks have images and stock', all(len(k['items']) >= 3 and all(i['image'] and i['avail'] > 0 for i in k['items']) for k in api('home')['picks']))

    # الدفع بالتحويل
    png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
    tr = {**base, 'payment': 'transfer', 'expected_total': qt['total']}
    ok('transfer needs receipt', api('order', {**tr, 'request_id': uuid.uuid4().hex})['_code'] == 422)
    ok('fake image rejected', multipart('order', {**tr, 'request_id': uuid.uuid4().hex}, 'x.png', b'<?php echo 1;')['_code'] == 422)
    r = multipart('order', {**tr, 'request_id': uuid.uuid4().hex}, 'r.png', png)
    ok('transfer order with receipt', r['ok'] and one('select payment_status from orders order by id desc limit 1')[0] == 'review', r)
    r = api('order', {**base, 'payment': 'whatsapp', 'currency': 'SAR', 'request_id': uuid.uuid4().hex, 'expected_total': qt['total']})
    ok('whatsapp order link', r['order']['whatsapp_url'].startswith('https://wa.me/') and r['order']['currency'] == 'SAR', r)

    # الحساب
    ok('register validates', api('register', {'name': 'سارة', 'phone': '733', 'password': 'pass123'})['_code'] == 422)
    reg = api('register', {'name': 'سارة علي', 'phone': '733444555', 'password': 'pass123'}); tok = reg['token']
    ok('register', reg['customer']['phone'] == '733444555' and tok not in str(c.execute('select * from app_tokens').fetchall()))
    ok('me needs token', api('me')['_code'] == 401 and api('me', token='bad')['_code'] == 401 and api('me', token=tok)['ok'])
    ok('profile', api('profile', {'name': 'سارة', 'address': 'شارع حدة', 'zone_id': z['id']}, tok)['customer']['zone_id'] == z['id'])
    r = multipart('order', {**tr, 'phone': '733444555', 'request_id': uuid.uuid4().hex}, 'r.png', png, tok); num = r['order']['number']
    receipt = one('select receipt_path from orders where number=?', num)[0]
    ok('customer orders', [o['number'] for o in api('orders', token=tok)['orders']] == [num] and api('order_view', token=tok, n=num)['ok'])
    other = api('register', {'name': 'آخر', 'phone': '711000111', 'password': 'pass123'})['token']
    ok("cannot view others' orders", api('order_view', token=other, n=num)['_code'] == 404)
    tok2 = api('login', {'phone': '733444555', 'password': 'pass123'})['token']
    ok('password change revokes other devices', api('password', {'password': 'pass123', 'new_password': 'newpass1'}, tok)['ok'] and api('me', token=tok2)['_code'] == 401 and api('me', token=tok)['ok'])
    ok('logout', api('logout', {}, other)['ok'] and api('me', token=other)['_code'] == 401)

    # النقاط
    setting('points_enabled', '1'); setting('points_min', '10')
    c.execute("update customers set points=100 where phone='733444555'")
    q2 = api('quote', {'items': items, 'zone_id': z['id'], 'use_points': True}, tok)
    ok('points discount', q2['points_discount'] == 1000 and q2['total'] == qt['total'] - 1000, q2)

    # رمز التحقق
    setting('sms_mode', 'log'); setting('otp_enabled', '1')
    ph = '770123123'
    b2 = {**base, 'phone': ph, 'expected_total': qt['total']}
    r = api('order', {**b2, 'request_id': uuid.uuid4().hex, 'otp_code': '1234'})
    ok('order needs OTP', r['_code'] == 422 and r.get('field') == 'otp', r)
    ok('OTP sent', api('otp', {'phone': ph})['ok'] and api('otp', {'phone': ph})['_code'] == 422)
    code = re.search(r'(\d{4})', one("select body from messages where kind='otp' order by id desc")[0]).group(1)
    ok('OTP bound to device', api('order', {**b2, 'request_id': uuid.uuid4().hex, 'otp_code': code}, device='d2')['_code'] == 422)
    ok('OTP order', api('order', {**b2, 'request_id': uuid.uuid4().hex, 'otp_code': code})['ok'] and one('select phone_verified from orders order by id desc')[0] == 1)
    for _ in range(4): api('otp', {'phone': ph}, device='d%s' % uuid.uuid4().hex)
    # واتساب الرسمي: الرمز بقالب المصادقة المستقل، ولا يُطلب قبل ضبط القالب
    def otp_php(code):
        return subprocess.run(['php', '-r', "require 'inc/bootstrap.php'; " + code], cwd=ROOT, capture_output=True, text=True).stdout
    setting('sms_mode', 'wa_cloud'); setting('wa_template', 'order_update')
    ok('cloud OTP off without its template', otp_php('echo json_encode(otp_required());').endswith('false'))
    setting('wa_otp_template', 'otp_code')
    ok('cloud OTP on with its template', otp_php('echo json_encode(otp_required());').endswith('true'))
    t = json.loads(otp_php("echo json_encode(wa_cloud_payload('967711111111', 'نص', '4821'));"))['template']
    ok('cloud OTP payload', t['name'] == 'otp_code' and [(x['type'], x['parameters'][0]['text']) for x in t['components']] == [('body', '4821'), ('button', '4821')]
       and t['components'][1]['sub_type'] == 'url' and t['components'][1]['index'] == '0', t)
    t = json.loads(otp_php("echo json_encode(wa_cloud_payload('967711111111', 'نص'));"))['template']
    ok('cloud status payload unchanged', t['name'] == 'order_update' and t['components'] == [{'type': 'body', 'parameters': [{'type': 'text', 'text': 'نص'}]}], t)
    setting('sms_mode', 'log')
    ok('OTP capped per phone across devices', api('otp', {'phone': ph}, device='zz')['_code'] == 429)

    # الحماية من التخمين
    codes = [api('login', {'phone': '733444555', 'password': 'wrong%d' % i})['_code'] for i in range(9)]
    ok('login throttled', codes[0] == 422 and codes[-1] == 429, codes)

    # حذف الحساب
    ok('delete needs password', api('delete_account', {'password': 'x'}, tok)['_code'] == 422)
    ok('delete account', api('delete_account', {'password': 'newpass1'}, tok)['ok'])
    ok('account gone', not one("select id from customers where phone='733444555'") and api('me', token=tok)['_code'] == 401)
    ok('open order kept for delivery', one('select phone, anonymize, customer_id from orders where number=?', num) == ('733444555', 1, None))
    c.execute("update orders set status='delivered', updated_at='2026-01-01 00:00:00' where number=?", (num,))
    setting('cron_key', 'k')
    fetch(B + '/cron.php?key=k')
    ok('contact data purged later', one('select phone, address, receipt_path, total from orders where number=?', num) == ('', '', None, qt['total']) and not os.path.exists(os.path.join(ROOT, receipt)))
    api('register', {'name': 'ويب', 'phone': '712000222', 'password': 'pass123'})
    w = Web()
    ok('web deletion page', 'بن ياسين' in w.get('/index.php?p=delete_account') and 'غير صحيحة' in w.post('/index.php?p=delete_account', phone='712000222', password='bad'))
    ok('web deletion works', 'تم حذف حسابك' in w.post('/index.php?p=delete_account', phone='712000222', password='pass123') and not one("select id from customers where phone='712000222'"))
    ok('unknown route', api('zzz')['_code'] == 404)
finally:
    srv.terminate()
    log.close()
    phperr = [l for l in open(LOG) if re.search(r'PHP (Warning|Fatal|Notice|Deprecated|Parse)|app-api:', l) and 'in Unknown on line 0' not in l]
    ok('no PHP warnings/errors', not phperr, ''.join(phperr[:5]))
    print('\n%d/%d passed' % (sum(results), len(results)))
    sys.exit(0 if all(results) else 1)
