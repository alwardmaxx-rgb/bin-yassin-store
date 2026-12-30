"""اختبار تطبيقات التوصيل: صفحة الطلبات، وواجهة API، والإرسال الفوري (Webhook)، والتحصيل، وعزل كل شركة عن غيرها."""
import subprocess, time, sqlite3, os, sys, shutil, re, json, threading, hmac, hashlib, urllib.request, urllib.parse, urllib.error, http.cookiejar
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
SHOTS = os.path.join(ROOT, 'tests', 'shots')
os.makedirs(SHOTS, exist_ok=True)
for f in os.listdir(ROOT + '/data'):
    if f.startswith('store.sqlite'):
        os.remove(os.path.join(ROOT, 'data', f))
shutil.rmtree(ROOT + '/uploads/products/demo', ignore_errors=True)
LOG = os.path.join(SHOTS, 'php-delivery.log')
log = open(LOG, 'w')
PORT = os.environ.get('DELIVERY_PORT', '8096')
srv = subprocess.Popen(['php', '-d', 'display_errors=stderr', '-d', 'log_errors=1', '-S', '127.0.0.1:' + PORT, '-t', ROOT], stdout=log, stderr=log)
time.sleep(1)
B = 'http://127.0.0.1:' + PORT
results = []
def ok(name, cond, extra=''):
    results.append(bool(cond))
    print(('PASS ' if cond else 'FAIL ') + name + (' :: ' + str(extra)[:1500] if extra and not cond else ''))

# تطبيق توصيل وهمي يستقبل الطلبات
got, answer = [], {'code': 200, 'body': '{"data":{"id":"EXT-77"}}'}
class App(BaseHTTPRequestHandler):
    def do_POST(self):
        body = self.rfile.read(int(self.headers['Content-Length']))
        got.append((self.path, dict(self.headers), body))
        self.send_response(answer['code']); self.end_headers(); self.wfile.write(answer['body'].encode())
    def log_message(self, *a): pass
mock = ThreadingHTTPServer(('127.0.0.1', 0), App)
threading.Thread(target=mock.serve_forever, daemon=True).start()
MOCK = f'http://127.0.0.1:{mock.server_port}'

def fetch(url, data=None, h=None):
    try:
        r = urllib.request.urlopen(urllib.request.Request(url, data, h or {}))
        return r.status, r.read().decode()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode()

class Web:
    def __init__(self):
        self.o = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def get(self, p): return self.o.open(B + p).read().decode()
    def post(self, p, **d):
        d['_csrf'] = re.search(r'name="_csrf" value="(\w+)"', self.get(p)).group(1)
        return self.o.open(B + p, urllib.parse.urlencode(d).encode()).read().decode()

try:
    ad = Web()
    ad.post('/install.php', username='admin', password='Secret#2026', password2='Secret#2026', demo='1', store_name='بن ياسين')
    ad.post('/admin/index.php?p=login', username='admin', password='Secret#2026')
    c = sqlite3.connect(ROOT + '/data/store.sqlite', timeout=10); c.isolation_level = None
    one = lambda s, *a: c.execute(s, a).fetchone()
    pid = one('select p.id from products p where is_bundle = 0 and stock > 0 and not exists (select 1 from product_options o where o.product_id = p.id) order by p.id limit 1')[0]
    c.execute('update products set stock = 500 where id = ?', (pid,))
    zone = one('select id from zones order by id limit 1')[0]
    n = [0]
    def order(**kw):
        n[0] += 1
        body = {'items': [{'pid': pid, 'qty': 2}], 'name': 'عميل "تجربة"', 'phone': '777%06d' % n[0], 'address': 'شارع حدة\nجوار المسجد', 'zone_id': zone, 'payment': 'cod', 'notes': '', 'request_id': '%032x' % n[0], **kw}
        send = lambda r: fetch(B + '/app-api.php?r=' + r, json.dumps(body).encode(), {'Content-Type': 'application/json', 'X-Device': 'd%d' % n[0]})
        body['expected_total'] = json.loads(send('quote')[1])['total']
        code, t = send('order')
        assert code == 200, t
        return one('select id, number, total from orders order by id desc limit 1')
    page = lambda oid: f'/admin/index.php?p=order&id={oid}'
    setst = lambda oid, st: ad.post(page(oid), status=st, payment_status=one('select payment_status from orders where id=?', oid)[0])
    dl = lambda oid: one('select state, tries, ext_ref, last_error, app_id, id from deliveries where order_id=? order by id desc limit 1', oid)
    st = lambda oid: one('select status, payment_status, collected, settled from orders where id=?', oid)
    def add(name, **kw):
        ad.post('/admin/index.php?p=delivery_apps', name=name, active='1', **{'mode': 'page', 'auto_on': 'manual', **kw})
        return one('select id, access_key from delivery_apps where name=?', name)

    # ---------- صفحة الطلبات ----------
    ok('صفحة الإعداد تعرض توصيل وتساهيل', all(x in ad.get('/admin/index.php?p=delivery_apps') for x in ('توصيل ون', 'تساهيل')))
    a1, k1 = add('توصيل ون')
    a2, k2 = add('تساهيل')
    o1 = order()
    link = f'/delivery.php?k={k1}'
    ok('لا يظهر الطلب قبل إسناده', o1[1] not in fetch(B + link)[1])
    ad.post(page(o1[0]), act='dlv_assign', app_id=a1)
    code, h = fetch(B + link)
    ok('يظهر الطلب بعد إسناده', code == 200 and o1[1] in h and 'شارع حدة' in h and 'حصّل' in h)
    ok('اسم العميل محمي من HTML', 'عميل &quot;تجربة&quot;' in h)
    ok('الشركة الأخرى لا تراه', o1[1] not in fetch(B + f'/delivery.php?k={k2}')[1])
    ok('رابط خاطئ مرفوض', fetch(B + '/delivery.php?k=' + 'a' * 48)[0] == 404)
    did = dl(o1[0])[5]
    act = lambda k, d, state, **x: fetch(B + f'/delivery.php?k={k}', urllib.parse.urlencode({'id': d, 'state': state, **x}).encode())
    act(k2, did, 'delivered')
    ok('شركة لا تغيّر طلب شركة أخرى', dl(o1[0])[0] == 'sent')
    ok('مفتاح الصفحة لا يفتح API', fetch(B + '/delivery-api.php?r=orders', h={'Authorization': 'Bearer ' + k1})[0] == 401)
    act(k1, did, 'accepted'); ok('قبول', dl(o1[0])[0] == 'accepted' and st(o1[0])[0] == 'new')
    act(k1, did, 'picked_up'); ok('استلام المندوب ينقل الطلب إلى الشحن', st(o1[0])[0] == 'shipping')
    act(k1, did, 'delivered', collected=o1[2])
    ok('التسليم والتحصيل', st(o1[0]) == ('delivered', 'paid', o1[2], 0), st(o1[0]))
    logs = one('select count(*) from order_log where order_id=?', o1[0])[0]
    act(k1, did, 'delivered', collected=0)
    ok('تكرار التسليم لا يغيّر شيئاً', st(o1[0])[2] == o1[2] and one('select count(*) from order_log where order_id=?', o1[0])[0] == logs)
    ok('المبلغ يظهر على الشركة', f'{o1[2]:,}' in ad.get('/admin/index.php?p=delivery_apps'))
    ad.post('/admin/index.php?p=delivery_apps', act='settle', id=a1)
    ok('التسوية', st(o1[0])[3] == 1)

    # تعذر، ثم إسناد إلى شركة أخرى، ثم سحب
    o2 = order(); ad.post(page(o2[0]), act='dlv_assign', app_id=a1)
    act(k1, dl(o2[0])[5], 'failed', reason='لا يرد')
    ok('تعذر التسليم لا يلغي الطلب', dl(o2[0])[0] == 'failed' and st(o2[0])[0] == 'new' and 'لا يرد' in ad.get(page(o2[0])))
    ok('تنبيه في لوحة المعلومات', 'تحتاج تدخلك' in ad.get('/admin/index.php') and o2[1] in ad.get('/admin/index.php?p=orders&dlv=bad'))
    ad.post(page(o2[0]), act='dlv_assign', app_id=a2)
    ok('إعادة الإسناد لشركة أخرى', o2[1] in fetch(B + f'/delivery.php?k={k2}')[1] and dl(o2[0])[4] == a2)
    ad.post(page(o2[0]), act='dlv_cancel')
    act(k2, dl(o2[0])[5], 'delivered')
    ok('بعد السحب لا تستطيع الشركة تسليمه', dl(o2[0])[0] == 'cancelled' and st(o2[0])[0] == 'new')

    # تغيير الرابط يوقف القديم، والإيقاف يوقف الربط
    ad.post('/admin/index.php?p=delivery_apps', act='key', id=a1)
    ok('الرابط القديم توقف', fetch(B + link)[0] == 404)
    ad.post('/admin/index.php?p=delivery_apps', id=a2, name='تساهيل', mode='page', auto_on='manual')
    ok('إيقاف الربط يغلق الصفحة', fetch(B + f'/delivery.php?k={k2}')[0] == 404)

    # ---------- API ----------
    a3, k3 = add('شركة API', mode='api', auto_on='confirmed', status_map='order_finished = delivered')
    H = {'Authorization': 'Bearer ' + k3, 'Content-Type': 'application/json'}
    api = lambda r, d=None, h=H: (lambda x: (x[0], json.loads(x[1])))(fetch(B + '/delivery-api.php?r=' + r, json.dumps(d).encode() if d is not None else None, h))
    ok('ping', api('ping')[1]['ok'] and api('ping', h={})[0] == 401)
    o3 = order(); ok('لا إسناد تلقائي قبل التأكيد', dl(o3[0]) is None)
    setst(o3[0], 'confirmed')
    r = api('orders')[1]
    ok('الإسناد التلقائي عند التأكيد', r['count'] == 1 and r['orders'][0]['number'] == o3[1] and r['orders'][0]['amount_due'] == o3[2] and r['orders'][0]['customer']['phone'].startswith('967777'), r)
    ok('طلب غير مسند لا يُعدّل من API', api('status', {'number': o1[1], 'status': 'delivered'})[0] == 404)
    ok('حالة مجهولة لا تكسر الربط', api('status', {'number': o3[1], 'status': 'weird'})[1].get('ignored') and dl(o3[0])[0] == 'sent')
    api('status', {'order': {'number': o3[1]}, 'status': 'Out for delivery', 'driver_name': 'سالم', 'tracking_url': 'javascript:alert(1)'})
    ok('حالة شائعة داخل كائن، ورفض رابط تتبع ضار', st(o3[0])[0] == 'shipping' and one('select tracking_url, driver_name from deliveries where order_id=?', o3[0]) == (None, 'سالم'))
    api('status', {'number': o3[1], 'status': 'order_finished', 'collected': 5})
    ok('جدول الحالات، وتحصيل ناقص لا يعدّ مدفوعاً', st(o3[0])[:3] == ('delivered', 'unpaid', 5), st(o3[0]))
    ok('الطلب المسلّم يخرج من القائمة', api('orders')[1]['count'] == 0 and api('orders&done=1')[1]['count'] == 1)
    ad.post(page(o2[0]), status='confirmed', payment_status='unpaid')
    ok('طلب سحبه الموظف لا يعود تلقائياً', dl(o2[0])[0] == 'cancelled')
    # إيصال بانتظار المراجعة
    o4 = order(); c.execute("update orders set payment='transfer', payment_status='review' where id=?", (o4[0],))
    setst(o4[0], 'confirmed'); ok('التحويل ينتظر مراجعة الإيصال', dl(o4[0]) is None)
    ad.post(page(o4[0]), status='confirmed', payment_status='paid')
    r = api('orders')[1]
    ok('بعد اعتماد الإيصال يُسند بلا تحصيل', r['count'] == 1 and r['orders'][0]['amount_due'] == 0, r)
    setst(o4[0], 'cancelled'); ok('إلغاء الطلب يسحبه من التطبيق', api('orders')[1]['count'] == 0 and api('status', {'number': o4[1], 'status': 'delivered'})[0] == 409)
    ad.post('/admin/index.php?p=delivery_apps', id=a3, name='شركة API', mode='api', auto_on='manual', active='1')

    # ---------- Webhook ----------
    P = {'mode': 'push', 'push_type': 'json', 'push_headers': 'X-Shop: 42'}
    ad.post('/admin/index.php?p=delivery_apps', name='غير مشفر', active='1', push_url='http://example.com/x', auto_on='manual', **P)
    ok('رابط غير مشفر مرفوض', one("select count(*) from delivery_apps where name='غير مشفر'")[0] == 0)
    a4, k4 = add('شركة Push', push_url=MOCK + '/new', auto_on='new', **P)
    ad.post('/admin/index.php?p=delivery_apps', id=a4, name='شركة Push', active='1', push_url=MOCK + '/new', auto_on='new', act='test', **P)
    ok('الطلب التجريبي', json.loads(got[-1][2])['event'] == 'order.test')
    got.clear(); o5 = order(); time.sleep(.5)
    p, hd, b = got[-1]; j = json.loads(b)
    ok('الطلب يصل فور إنشائه', len(got) == 1 and j['event'] == 'order.created' and j['order']['number'] == o5[1] and hd['X-Shop'] == '42', got)
    ok('التوقيع صحيح', hd['X-Signature'] == 'sha256=' + hmac.new(k4.encode(), b, hashlib.sha256).hexdigest())
    ok('حفظ رقمه عند التطبيق', dl(o5[0])[:3] == ('sent', 1, 'EXT-77'), dl(o5[0]))
    code, t = fetch(B + f'/delivery-api.php?key={k4}', json.dumps({'id': 'EXT-77', 'status': 'picked-up'}).encode(), {'Content-Type': 'application/json'})
    ok('تحديث برقم التطبيق ومفتاح في الرابط', code == 200 and st(o5[0])[0] == 'shipping', t)
    setst(o5[0], 'cancelled')
    ok('إبلاغ التطبيق بالإلغاء', json.loads(got[-1][2]) == {'event': 'order.cancelled', 'order': {'number': o5[1], 'reference': 'EXT-77'}}, got[-1])
    # فشل ثم إعادة تلقائية
    answer['code'] = 500; o6 = order(); time.sleep(.5)
    ok('فشل الإرسال لا يوقف الطلب', dl(o6[0])[0] == 'error' and '500' in dl(o6[0])[3])
    ad.get('/admin/index.php?p=integrations'); cron = '/cron.php?key=' + one("select v from settings where k='cron_key'")[0]
    answer['code'] = 200; got.clear(); fetch(B + cron); ok('لا يعيد قبل موعده', not got)
    c.execute("update deliveries set next_try='2020-01-01 00:00:00' where order_id=?", (o6[0],))
    fetch(B + cron); fetch(B + cron)
    ok('المهام التلقائية تعيد الإرسال مرة واحدة', len(got) == 1 and dl(o6[0])[0] == 'sent', (len(got), dl(o6[0])))
    answer.update(code=200, body='{"success":false,"message":"no"}'); o7 = order(); time.sleep(.5)
    ok('رد success=false يعد فشلاً', dl(o7[0])[0] == 'error')
    answer['body'] = '{"id":9}'; ad.post(page(o7[0]), act='dlv_retry'); ok('إعادة يدوية', dl(o7[0])[0] == 'sent')
    # صيغة خاصة
    ad.post('/admin/index.php?p=delivery_apps', id=a4, name='شركة Push', active='1', push_url=MOCK + '/new', auto_on='new', push_body='{"ref":"{number}","n":"{name}","a":"{address}","cod":{due}}', **P)
    o8 = order(); time.sleep(.5); j = json.loads(got[-1][2])
    ok('الصيغة الخاصة JSON سليمة مع علامات الاقتباس', j == {'ref': o8[1], 'n': 'عميل "تجربة"', 'a': 'شارع حدة\nجوار المسجد', 'cod': o8[2]}, j)
    got.clear(); ad.post(page(o8[0]), act='dlv_cancel')
    ok('بلا رابط إلغاء يُنبَّه الموظف', not got and 'فاتصل بالشركة' in ad.get(page(o8[0])))

    # الصلاحيات
    ad.post('/admin/index.php?p=admins', act='add', name='موظف', username='emp1', password='Staff#2026', role='orders')
    em = Web(); em.post('/admin/index.php?p=login', username='emp1', password='Staff#2026')
    ok('المفاتيح للمدير العام فقط', k4 not in em.get(f'/admin/index.php?p=delivery_apps&edit={a4}') and k4 in ad.get(f'/admin/index.php?p=delivery_apps&edit={a4}'))
except Exception:
    import traceback
    ok('اكتمل الاختبار', False, traceback.format_exc()[-1500:])
finally:
    srv.terminate(); mock.shutdown(); log.close()
    bad = [l for l in open(LOG) if re.search(r'PHP (Warning|Fatal|Notice|Deprecated|Parse)|delivery', l) and re.search(r'PHP |Exception', l)]
    ok('لا أخطاء PHP', not bad, ''.join(bad[:5]))
    print('\n%d/%d passed' % (sum(results), len(results)))
    sys.exit(0 if results and all(results) else 1)
