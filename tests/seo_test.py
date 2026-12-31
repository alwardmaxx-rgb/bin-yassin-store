"""اختبار الظهور في محركات البحث: صفحة الربط، العناوين والروابط المعتمدة، البيانات المنظمة، خريطة الموقع."""
import subprocess, time, sqlite3, os, sys, shutil, re, json, html, urllib.request, urllib.parse, urllib.error, http.cookiejar
import xml.etree.ElementTree as ET

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
SHOTS = os.path.join(ROOT, 'tests', 'shots')
os.makedirs(SHOTS, exist_ok=True)
for f in os.listdir(ROOT + '/data'):
    if f.startswith('store.sqlite'):
        os.remove(os.path.join(ROOT, 'data', f))
shutil.rmtree(ROOT + '/uploads/products/demo', ignore_errors=True)

LOG = os.path.join(SHOTS, 'php-seo.log')
log = open(LOG, 'w')
PORT = 8104
srv = subprocess.Popen(['php', '-d', 'display_errors=stderr', '-d', 'log_errors=1', '-S', f'127.0.0.1:{PORT}', '-t', ROOT], stdout=log, stderr=log)
time.sleep(1)
B = f'http://127.0.0.1:{PORT}'
results = []
def ok(name, cond, extra=''):
    results.append((name, bool(cond)))
    print(('PASS ' if cond else 'FAIL ') + name + (' :: ' + str(extra)[:300] if extra and not cond else ''))

def client():
    return urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
anon, adm = client(), client()
def get(path, o=anon, data=None):
    try:
        with o.open(B + path, urllib.parse.urlencode(data).encode() if data is not None else None, timeout=20) as r: return r.read().decode()
    except urllib.error.HTTPError as e: return e.read().decode()
def post(path, data):
    tok = re.search(r'name="_csrf" value="([^"]+)"', get(path, adm)).group(1)
    return get(path, adm, {**data, '_csrf': tok})
tag = lambda h, rx: html.unescape((re.search(rx, h) or [None, ''])[1])
title = lambda h: tag(h, r'<title>(.*?)</title>')
canon = lambda h: tag(h, r'rel="canonical" href="([^"]*)"').replace(B, '')
def lds(h):
    j = json.loads((re.search(r'ld\+json">(.*?)</script>', h) or [None, '[]'])[1])
    return {x['@type']: x for x in (j if isinstance(j, list) else [j])}

try:
    post('/install.php', {'store_name': 'بن ياسين', 'name': 'مدير', 'username': 'admin', 'password': 'Secret#2026', 'password2': 'Secret#2026', 'demo': '1'})
    c = sqlite3.connect(ROOT + '/data/store.sqlite'); c.isolation_level = None
    one = lambda q, *a: c.execute(q, a).fetchone()[0]
    post('/admin/index.php?p=login', {'username': 'admin', 'password': 'Secret#2026'})

    # الصفحة الرئيسية قبل كتابة أي بيانات
    h = get('/')
    ok('home title has keywords', 'أدوات منزلية' in title(h) and 'اليمن' in title(h), title(h))
    ok('home canonical', canon(h) == '/', canon(h))
    st = lds(h).get('OnlineStore', {})
    ok('no invented address', st and 'address' not in st, st)
    ok('no verification tag before linking', 'google-site-verification' not in h)
    ok('home facts show real zones and fees', 'صنعاء - داخل الأمانة (1,000 ر.ي)' in h and 'الدفع عند الاستلام' in h)

    # صفحة الربط في لوحة التحكم
    S = '/admin/index.php?p=seo'
    base = {'seo_title': '', 'store_city': 'صنعاء', 'store_address': 'شارع <تجربة>', 'store_hours': 'يومياً 9 - 10', 'social_links': 'https://www.instagram.com/x\njavascript:alert(1)', 'bing_verify': ''}
    r = post(S, {**base, 'google_verify': '<meta name="google-site-verification" content="AbCdEfGhIjKlMnOpQrStUvWx_-1234567890abcdefg" />'})
    ok('full google tag accepted', one("select v from settings where k='google_verify'") == 'AbCdEfGhIjKlMnOpQrStUvWx_-1234567890abcdefg' and 'الرمز مضاف' in r)
    h = get('/')
    ok('google tag on home', '<meta name="google-site-verification" content="AbCdEfGhIjKlMnOpQrStUvWx_-1234567890abcdefg">' in h)
    r = post(S, {**base, 'google_verify': '"><script>alert(1)</script>'})
    ok('bad code rejected, old kept', 'غير صحيح' in r and one("select v from settings where k='google_verify'").startswith('AbCd'))
    st = lds(h).get('HomeGoodsStore', {})
    ok('store address in structured data', st.get('address', {}).get('addressLocality') == 'صنعاء' and st['telephone'].startswith('+967') and st['sameAs'] == ['https://www.instagram.com/x'], st)
    ok('address escaped and visible', 'شارع &lt;تجربة&gt;' in h and '<تجربة>' not in h and 'شارع &lt;تجربة&gt;' in get('/index.php?p=contact'))
    ok('city in title', 'صنعاء واليمن' in title(h), title(h))
    ok('settings page keeps seo data', 'google_verify' not in get('/admin/index.php?p=settings', adm))
    ok('admin page needs login', 'google_verify' not in get(S))

    # المنتج
    pid = one("select id from products where name like 'مقلاة%'")
    h = get(f'/index.php?p=product&id={pid}&utm_source=x&fbclid=1')
    L = lds(h)
    ok('product canonical drops tracking', canon(h) == f'/index.php?p=product&id={pid}', canon(h))
    ok('product structured data', L['Product']['offers']['price'] == '9500' and L['Product']['offers']['priceCurrency'] == 'YER' and 'brand' not in L['Product'], L)
    ok('product breadcrumb', [i['name'] for i in L['BreadcrumbList']['itemListElement']][1:] == ['أدوات المطبخ', 'مقلاة جرانيت غير لاصقة'])
    ok('product title and description', 'سعر مقلاة' in title(h) and '9,500' in tag(h, r'name="description" content="([^"]*)"'))
    ok('product by slug canonical is id', canon(get('/index.php?p=product&s=' + urllib.parse.quote(one('select slug from products where id=?', pid)))) == f'/index.php?p=product&id={pid}')

    c.execute("insert into products (category_id,name,slug,price,stock,active) values (null,'صنف بلا سعر','nop',0,1,1)")
    h = get('/index.php?p=product&s=nop')
    ok('no zero price announced', 'offers' not in lds(h)['Product'] and 'سعر صنف' not in title(h) and 'بسعر' not in tag(h, r'name="description" content="([^"]*)"'))
    c.execute("update settings set v='للأدوات المنزلية بسعر الجملة' where k='tagline'")
    if not c.execute("select 1 from settings where k='tagline'").fetchone(): c.execute("insert into settings values ('tagline','للأدوات المنزلية بسعر الجملة')")
    ok('owner tagline kept in home title', title(get('/')) == 'بن ياسين | للأدوات المنزلية بسعر الجملة في صنعاء واليمن', title(get('/')))

    # الأقسام والبحث
    cid = one("select id from categories where name='أدوات المطبخ'")
    h = get(f'/index.php?p=shop&c={cid}&sort=price_asc')
    ok('category canonical, title, intro', canon(h) == f'/index.php?p=shop&c={cid}' and 'أسعار أدوات المطبخ' in title(h) and 'class="cat-intro"' in h and 'بأسعار من 4,500 ر.ي' in h, (canon(h), title(h)))
    post(f'/admin/index.php?p=categories&edit={cid}', {'act': 'save', 'id': cid, 'name': 'أدوات المطبخ', 'sort': 0, 'active': 1, 'description': 'وصف خاص للقسم'})
    ok('custom category description', '<p class="cat-intro">وصف خاص للقسم</p>' in get(f'/index.php?p=shop&c={cid}'))
    for i in range(30): c.execute("insert into products (category_id,name,slug,price,stock,active) values (?,?,?,?,?,1)", (cid, f'صنف {i}', f'x{i}', 1000, 1))
    h = get(f'/index.php?p=shop&c={cid}&page=2')
    ok('page 2 has its own canonical', canon(h) == f'/index.php?p=shop&c={cid}&page=2' and 'صفحة 2' in title(h) and 'noindex' not in h, canon(h))
    for u in ['/index.php?p=shop&q=' + urllib.parse.quote('مقلاة'), '/index.php?p=shop&c=99999', '/index.php?p=login', '/index.php?p=track', '/index.php?p=cart']:
        h = get(u); ok('noindex ' + u[:30], 'content="noindex, follow"' in h and 'rel="canonical"' not in h)
    ok('shop, contact and pages indexable', all('content="index, follow' in get(u) for u in ['/index.php?p=shop', '/index.php?p=contact', '/index.php?p=page&s=about']))

    # خريطة الموقع
    x = ET.fromstring(get('/sitemap.php'))
    ns = {'s': 'http://www.sitemaps.org/schemas/sitemap/0.9', 'i': 'http://www.google.com/schemas/sitemap-image/1.1'}
    locs = [l.text for l in x.findall('.//s:loc', ns)]
    ok('sitemap has all products and images', sum('p=product' in l for l in locs) == one('select count(*) from products where active=1') and len(x.findall('.//i:loc', ns)) == one('select count(*) from product_images'))
    ok('sitemap urls equal canonicals', f'{B}/index.php?p=product&id={pid}' in locs and f'{B}/index.php?p=shop&c={cid}' in locs and len(locs) == len(set(locs)))

    # ترقية متجر قديم بلا عمود الوصف
    c.execute('alter table categories drop column description'); c.execute("update settings set v='6' where k='schema_v'")
    get('/'); ok('old store upgraded', 'description' in [r[1] for r in c.execute('pragma table_info(categories)')])
finally:
    srv.terminate(); log.close()
    phperr = [l for l in open(LOG) if re.search(r'PHP (Warning|Fatal|Notice|Deprecated|Parse)', l) and 'in Unknown on line 0' not in l]
    ok('no PHP warnings/errors', not phperr, ''.join(phperr[:5]))
    print('\n%d/%d passed' % (sum(r[1] for r in results), len(results)))
    sys.exit(0 if all(r[1] for r in results) else 1)
