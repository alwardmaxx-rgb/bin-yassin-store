"""اختبار واجهة المتاجر الشريكة (partner-api.php): المفاتيح، المنتجات، الطلب بلا تكرار، العزل بين الشركاء، الإلغاء، والإشعارات."""
import subprocess, time, sqlite3, os, sys, shutil, re, json, threading, hmac, hashlib, urllib.request, urllib.parse, urllib.error, http.cookiejar
from concurrent.futures import ThreadPoolExecutor
from http.server import BaseHTTPRequestHandler, HTTPServer

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
SHOTS = os.path.join(ROOT, 'tests', 'shots')
os.makedirs(SHOTS, exist_ok=True)
for f in os.listdir(ROOT + '/data'):
    if f.startswith('store.sqlite'):
        os.remove(os.path.join(ROOT, 'data', f))
shutil.rmtree(ROOT + '/uploads/products/demo', ignore_errors=True)

LOG = os.path.join(SHOTS, 'php-partner-api.log')
log = open(LOG, 'w')
PORT = os.environ.get('PARTNER_API_PORT', '8095')
srv = subprocess.Popen(['php', '-d', 'display_errors=stderr', '-d', 'log_errors=1', '-S', '127.0.0.1:' + PORT, '-t', ROOT], stdout=log, stderr=log,
                       env={**os.environ, 'PHP_CLI_SERVER_WORKERS': '4'})
time.sleep(1)
B = 'http://127.0.0.1:' + PORT

# خادم الشريك الذي يستقبل الإشعارات
hooks, hook_code = [], [200]
class Hook(BaseHTTPRequestHandler):
    def do_POST(self):
        hooks.append((self.headers.get('X-Signature'), self.rfile.read(int(self.headers['Content-Length']))))
        self.send_response(hook_code[0]); self.end_headers()
    def log_message(self, *a): pass
hs = HTTPServer(('127.0.0.1', 0), Hook)
threading.Thread(target=hs.serve_forever, daemon=True).start()

results = []
def ok(name, cond, extra=''):
    results.append(bool(cond))
    print(('PASS ' if cond else 'FAIL ') + name + (' :: ' + str(extra)[:300] if extra and not cond else ''))

def wait(f):
    for _ in range(50):
        if f(): return True
        time.sleep(.1)
    return False

def api(r, data=None, key=None, head=None, **q):
    h = head or {'X-Api-Key': KEY if key is None else key}
    body = None
    if data is not None:
        body = json.dumps(data).encode(); h['Content-Type'] = 'application/json'
    try:
        x = urllib.request.urlopen(urllib.request.Request(B + '/partner-api.php?' + urllib.parse.urlencode({'r': r, **q}), body, h))
    except urllib.error.HTTPError as e:
        x = e
    j = json.loads(x.read()); j['_code'] = x.code; j['_headers'] = x.headers
    return j

class Web:
    def __init__(self):
        self.o = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def get(self, p): return self.o.open(B + p).read().decode()
    def post(self, p, **d):
        d['_csrf'] = re.search(r'name="_csrf" value="(\w+)"', self.get(p)).group(1)
        return self.o.open(B + p, urllib.parse.urlencode(d).encode()).read().decode()

A = '/admin/index.php?p='
newkey = lambda html: re.search(r'id="newKey"[^>]*>(by_[a-f0-9]{48})<', html).group(1)

try:
    Web().post('/install.php', username='admin', password='Secret#2026', password2='Secret#2026', demo='1', store_name='بن ياسين')
    c = sqlite3.connect(ROOT + '/data/store.sqlite', timeout=10); c.isolation_level = None
    one = lambda s, *a: c.execute(s, a).fetchone()
    def setting(k, v):
        c.execute('delete from settings where k=?', (k,)); c.execute('insert into settings values (?,?)', (k, v))
    pid = lambda n: one('select id from products where name like ?', n + '%')[0]
    stock = lambda i: one('select stock from products where id=?', i)[0]
    w = Web(); w.post(A + 'login', username='admin', password='Secret#2026')

    # لوحة التحكم والمفاتيح
    html = w.post(A + 'partners', act='save', name='متجر الأول', commission='10', can_order='1', active='1')
    KEY = newkey(html)
    ok('key shown once', KEY not in w.get(A + 'partners'))
    ok('key stored hashed', KEY not in str(c.execute('select * from partners').fetchall()))
    KEY2 = newkey(w.post(A + 'partners', act='save', name='متجر الثاني', commission='0', active='1'))
    ok('http webhook rejected', 'https://' in w.post(A + 'partners', act='save', name='x', webhook_url='http://a.b') and one('select count(*) from partners')[0] == 2)
    ok('partners page needs login', 'name="password"' in Web().get(A + 'partners'))
    ok('no key', api('store', key='')['_code'] == 401 and api('store', key='by_x')['_code'] == 401)
    st = api('store')
    ok('store', st['ok'] and st['commission_pct'] == 10 and st['can_order'], st)
    ok('no session cookie', 'Set-Cookie' not in st['_headers'])
    ok('bearer works', api('store', head={'Authorization': 'Bearer ' + KEY})['ok'])
    docs = Web().get('/partner-api.php')
    ok('docs page public without secrets', 'دليل الربط' in docs and KEY not in docs)

    # المنتجات
    pan, towel, pot = pid('مقلاة'), pid('مناشف'), pid('طقم قدور')
    c.execute('update products set price=0, sale_price=null where id=?', (pot,))
    c.execute('update products set cost=4321 where id=?', (pan,))
    allp = api('products', per=100)
    ids = [p['id'] for p in allp['items']]
    ok('unpriced hidden', pan in ids and pot not in ids and api('product', id=pot)['_code'] == 404)
    ok('cost never exposed', 'cost' not in json.dumps(allp, default=str) and '4321' not in json.dumps(allp['items']))
    p1, p2 = api('products', per=3), api('products', per=3, page=2)
    ok('paging', len(p1['items']) == 3 and p1['pages'] == -(-allp['total'] // 3) and not {i['id'] for i in p1['items']} & {i['id'] for i in p2['items']})
    ok('past last page is empty', api('products', page=999)['items'] == [])
    d = api('product', id=pan)['product']
    ok('product detail', d['images'][0].startswith(B) and len(d['options'][0]['values']) == 3, d)
    ok('categories count', sum(x['products'] for x in api('categories')['items']) <= allp['total'])
    z = api('zones')['items'][0]

    # التسعير
    v28 = [v for v in d['options'][0]['values'] if v['value'].startswith('28')][0]
    items = [{'product_id': pan, 'options': [v28['id']], 'qty': 2}, {'product_id': towel, 'qty': 1}]
    base = {'items': items, 'zone_id': z['id'], 'customer': {'name': 'أحمد', 'phone': '٧٧٧١١١٢٢٢', 'address': 'حي السنينة، قرب المسجد'}}
    qt = api('quote', base)['quote']
    ok('quote', qt['subtotal'] == 2 * (d['price'] + v28['price_diff']) + 3500 and qt['total'] == qt['subtotal'] + qt['delivery_fee'], qt)
    err = lambda **k: api('quote', {**base, **k})['error']
    ok('missing option', err(items=[{'product_id': pan, 'qty': 1}]) == 'bad_options')
    ok('two values of one option', err(items=[{'product_id': pan, 'options': [v['id'] for v in d['options'][0]['values'][:2]], 'qty': 1}]) == 'bad_options')
    ok('bad qty', all(err(items=[{'product_id': towel, 'qty': x}]) == 'bad_qty' for x in (0, -3, '1.5', None, [1])))
    ok('unavailable product', err(items=[{'product_id': pot, 'qty': 1}]) == 'product_unavailable')
    ok('split lines cannot exceed stock', err(items=[{'product_id': towel, 'qty': 30}, {'product_id': towel, 'qty': 30}]) == 'out_of_stock')
    ok('bad zone', err(zone_id=999) == 'bad_zone')
    ok('garbage', api('quote', 'x')['_code'] == 400 and err(items='x') == 'bad_items' and err(items=['x']) == 'bad_items')

    # الطلب
    o = {**base, 'ref': 'A-1', 'expected_total': qt['total']}
    ok('view-only partner cannot order', api('order', o, key=KEY2)['error'] == 'orders_disabled')
    r = api('order', {**o, 'expected_total': 1})
    ok('changed total blocked', r['error'] == 'total_changed' and r['quote']['total'] == qt['total'])
    ok('customer validated', [api('order', {**o, 'customer': {**base['customer'], k: ''}})['field'] for k in ('name', 'phone', 'address')] == ['name', 'phone', 'address'])
    ok('ref validated', api('order', {**o, 'ref': ''})['error'] == 'bad_ref')
    ok('nothing saved yet', one('select count(*) from orders')[0] == 0 and one('select count(*) from partner_orders')[0] == 0)
    s0 = stock(towel)
    r = api('order', o); num = r['order']['number']
    ok('order placed', r['_code'] == 201 and r['order']['total'] == qt['total'] and r['order']['customer']['phone'] == '777111222', r)
    r = api('order', o)
    ok('retry returns same order', r['duplicate'] and r['order']['number'] == num and one('select count(*) from orders')[0] == 1 and stock(towel) == s0 - 1)
    with ThreadPoolExecutor(6) as ex:
        rs = list(ex.map(lambda _: api('order', {**o, 'ref': 'RACE'}), range(6)))
    ok('concurrent retries make one order', one("select count(*) from partner_orders where ref='RACE'")[0] == 1 and one('select count(*) from orders')[0] == 2 and any(x['ok'] for x in rs), rs)
    c.execute("update partner_orders set order_id=null, created_at='2026-01-01 00:00:00' where ref='RACE'")
    ok('interrupted save recovered', api('order', {**o, 'ref': 'RACE'})['duplicate'] and one('select count(*) from orders')[0] == 2)
    ok('order by ref and number', api('order', ref='A-1')['order']['number'] == num and api('order', number=num)['ok'] and api('orders')['total'] == 2)

    # العزل بين الشركاء
    c.execute("update partners set can_order=1 where name='متجر الثاني'")
    ok('other partner sees nothing', api('order', key=KEY2, number=num)['_code'] == 404 and api('orders', key=KEY2)['items'] == [] and api('cancel', {'number': num}, key=KEY2)['_code'] == 404)
    ok('same ref for another partner is separate', api('order', o, key=KEY2)['order']['number'] != num)

    # الإدارة والإشعارات
    oid = one('select id from orders where number=?', num)[0]
    ok('admin order shows partner', 'متجر الأول' in w.get(A + f'order&id={oid}'))
    c.execute("update partners set webhook_url=? where name='متجر الأول'", (f'http://127.0.0.1:{hs.server_port}/h',))
    sec = one("select webhook_secret from partners where name='متجر الأول'")[0]
    w.post(A + f'order&id={oid}', status='confirmed', payment_status='unpaid', note='')
    ok('webhook delivered', wait(lambda: hooks))
    sig, raw = hooks[0]; ev = json.loads(raw)
    ok('webhook signed', sig == 'sha256=' + hmac.new(sec.encode(), raw, hashlib.sha256).hexdigest() and ev['order']['status'] == 'confirmed' and ev['order']['ref'] == 'A-1', ev)
    ok('cancel after confirm refused', api('cancel', {'ref': 'A-1'})['error'] == 'cannot_cancel')
    hook_code[0] = 500
    w.post(A + f'order&id={oid}', status='delivered', payment_status='paid', note='')
    ok('failed webhook kept', wait(lambda: one("select count(*) from partner_hooks where state='pending' and tries=1 and response like 'HTTP 500%'")[0] == 1))
    hook_code[0] = 200
    c.execute('update partner_hooks set next_at=0'); setting('cron_key', 'k')
    urllib.request.urlopen(B + '/cron.php?key=k').read()
    ok('cron resends', json.loads(hooks[-1][1])['order']['status'] == 'delivered' and one("select count(*) from partner_hooks where state<>'sent'")[0] == 0)
    page = w.get(A + 'partners')
    ok('commission on delivered only', f"{qt['subtotal'] // 10:,} ر.ي" in page and f"{qt['subtotal']:,} ر.ي" in page)
    ok('reports label', 'المتاجر الشريكة' in w.get(A + 'reports'))
    s1 = stock(towel)
    r = api('cancel', {'ref': 'RACE'})
    ok('cancel restocks once', r['order']['status'] == 'cancelled' and stock(towel) == s1 + 1 and api('cancel', {'ref': 'RACE'})['_code'] == 409 and stock(towel) == s1 + 1)

    # إيقاف المفاتيح
    i1 = one("select id from partners where name='متجر الأول'")[0]
    k3 = newkey(w.post(A + 'partners', act='key', id=i1))
    ok('rotated key', api('store')['_code'] == 401 and api('store', key=k3)['ok'])
    w.post(A + f'partners&edit={i1}', act='save', id=i1, name='متجر الأول', commission='10')
    ok('disabled partner', api('store', key=k3)['error'] == 'disabled')
    c.execute('update partners set active=1'); KEY = k3
    ok('unknown route', api('zzz')['_code'] == 404)
    codes = {api('store', key=k3)['_code'] for _ in range(310)}
    ok('rate limit', codes == {200, 429}, codes)
except Exception as ex:  # sys.exit في finally يخفي الاستثناء، فنسجله فشلاً
    ok('test completed', False, repr(ex))
finally:
    srv.terminate(); hs.shutdown()
    log.close()
    phperr = [l for l in open(LOG) if re.search(r'PHP (Warning|Fatal|Notice|Deprecated|Parse)|partner-api:|partner hooks:', l) and 'in Unknown on line 0' not in l]
    ok('no PHP warnings/errors', not phperr, ''.join(phperr[:5]))
    print('\n%d/%d passed' % (sum(results), len(results)))
    sys.exit(0 if all(results) else 1)
