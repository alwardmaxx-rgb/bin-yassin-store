"""اختبار «ست البيت»: البحث العربي، الأسعار، الذكاء (خادم وهمي)، الصوت والصورة والكاميرا، والواجهة على الجوال والكمبيوتر."""
import subprocess, time, sqlite3, os, sys, shutil, re, json, threading, urllib.request, urllib.parse, http.cookiejar
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from playwright.sync_api import sync_playwright

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
SHOTS = os.path.join(ROOT, 'tests', 'shots')
os.makedirs(SHOTS, exist_ok=True)
for f in os.listdir(ROOT + '/data'):
    if f.startswith('store.sqlite'):
        os.remove(os.path.join(ROOT, 'data', f))
shutil.rmtree(ROOT + '/uploads/products/demo', ignore_errors=True)

# خدمة ذكاء وهمية: ترد بما نضعه في القائمة وتحفظ ما وصلها
calls, answers = [], []
class AI(BaseHTTPRequestHandler):
    def do_POST(self):
        calls.append((self.path, self.headers.get('x-goog-api-key'), json.loads(self.rfile.read(int(self.headers['Content-Length'])))))
        code, o = answers.pop(0) if answers else (500, None)
        if code == 'slow': time.sleep(11); return
        body = json.dumps({'candidates': [{'content': {'parts': [{'text': json.dumps(o, ensure_ascii=False)}]}}]} if code == 200 else {'error': {'message': 'quota'}}).encode()
        self.send_response(code); self.send_header('Content-Length', str(len(body))); self.end_headers(); self.wfile.write(body)
    def log_message(self, *a): pass
ai = ThreadingHTTPServer(('127.0.0.1', 0), AI)
threading.Thread(target=ai.serve_forever, daemon=True).start()

LOG = os.path.join(SHOTS, 'php-assistant.log')
log = open(LOG, 'w')
PORT = os.environ.get('ASSISTANT_PORT', '8094')
srv = subprocess.Popen(['php', '-d', 'display_errors=stderr', '-d', 'log_errors=1', '-S', '127.0.0.1:' + PORT, '-t', ROOT], stdout=log, stderr=log,
                       env={**os.environ, 'PHP_CLI_SERVER_WORKERS': '4', 'SITT_AI_URL': 'http://127.0.0.1:%d/' % ai.server_port})
time.sleep(1)
B = 'http://localhost:' + PORT

results = []
def ok(name, cond, extra=''):
    results.append(bool(cond))
    print(('PASS ' if cond else 'FAIL ') + name + (' :: ' + str(extra)[:400] if extra and not cond else ''))

class Web:
    def __init__(self):
        self.o = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def get(self, p): return self.o.open(B + p).read().decode()
    def post(self, p, **d):
        d['_csrf'] = re.search(r'name="_csrf" value="(\w+)"', self.get(p)).group(1)
        return self.o.open(B + p, urllib.parse.urlencode(d).encode()).read().decode()

def ask(q, photo=None, csrf=None, h='[]', web=None):
    w = web or Web()
    t = csrf if csrf is not None else re.search(r'data-csrf="(\w+)"', w.get('/')).group(1)
    b = 'xXx'; body = b''
    for k, v in {'_csrf': t, 'q': q, 'h': h}.items():
        body += f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
    if photo is not None:
        body += f'--{b}\r\nContent-Disposition: form-data; name="photo"; filename="a.jpg"\r\nContent-Type: image/jpeg\r\n\r\n'.encode() + photo + b'\r\n'
    body += f'--{b}--\r\n'.encode()
    try: r = w.o.open(urllib.request.Request(B + '/index.php?p=assistant', body, {'Content-Type': 'multipart/form-data; boundary=' + b}))
    except urllib.error.HTTPError as e: r = e
    j = json.loads(r.read()); j['_code'] = r.code; j['names'] = [i['name'] for i in j['items']]
    return j

PRODUCTS = [  # (الاسم، السعر، المخزون) بأسماء حقيقية من المتجر
    ('براد استيل 3 لتر يد اسود موديل 39-423', 6500, 5), ('براد شاهي منقوش موديل 44-1378', 4500, 5), ('كتالي استيل ذهبي ممتاز لتر AZ-7613', 9000, 5),
    ('ثلاجات شاي ميرانو 1 لتر مطلي )ذهبي ، فضي)', 12000, 5), ('ترامس زجاج مع قاعدة خشبية مربع جديد AZ-11755', 8000, 0), ('مقلى جرانيت مقاس 24', 7000, 5),
    ('مقلى جرانيت مقاس 28', 8500, 5), ('طاوة خبز المنيوم', 3000, 5), ('قلاصات عصير زجاج 6 حبات', 3500, 5), ('جاك زجاج حراري بغطاء ذهبي موديل 40-1055', 5000, 5),
    ('موب دريم قطن عصاء استيل مقاس 35CM', 5500, 5), ('برطمة زجاج مدور بقفل 6502', 1500, 5), ('مطايب زجاج مقلم ذهبي *6 حبات', 9500, 5),
    ('غلاية كهربائية 2 لتر', 11000, 5), ('مشن بلاستيك دائري', 900, 5), ('سكاكين مطبخ طقم 5 قطع', 4000, 5),
]
JPG = open(ROOT + '/assets/demo/p1.jpg', 'rb').read()

try:
    Web().post('/install.php', username='admin', password='Secret#2026', password2='Secret#2026', store_name='بن ياسين')
    c = sqlite3.connect(ROOT + '/data/store.sqlite', timeout=10); c.isolation_level = None
    def setting(k, v):
        c.execute('delete from settings where k=?', (k,)); c.execute('insert into settings values (?,?)', (k, v))
    c.execute("delete from products"); c.execute("delete from categories")
    c.execute("insert into categories (id,name,slug,sort,active) values (1,'الشاي والقهوة','tea',1,1),(2,'المطبخ','kitchen',2,1)")
    os.makedirs(ROOT + '/uploads/products/demo', exist_ok=True)
    for i, (n, p, s) in enumerate(PRODUCTS, 1):
        shutil.copy(ROOT + f'/assets/demo/p{(i - 1) % 12 + 1}.jpg', ROOT + f'/uploads/products/demo/s{i}.jpg')
        c.execute('insert into products (id,category_id,name,slug,description,price,stock,is_bundle,featured,active) values (?,?,?,?,?,?,?,0,0,1)', (i, 1 if i < 6 else 2, n, f's{i}', '', p, s))
        c.execute('insert into product_images (product_id,path,sort) values (?,?,0)', (i, f'uploads/products/demo/s{i}.jpg'))
    c.execute("insert into products (id,name,slug,price,stock,active) values (99,'براد مخفي','hid',100,5,0)")
    c.execute("delete from zones"); c.execute("insert into zones (name,fee,sort,active) values ('حدة',1000,0,1)")
    pid = lambda n: next(i for i, x in enumerate(PRODUCTS, 1) if x[0].startswith(n))

    # البحث بدون مفتاح
    home = Web().get('/')
    ok('no camera without key', 'id="sittCam"' not in home and 'id="sittMic"' in home)
    for q, want in [('ابغى براد شاي', 'براد'), ('أشتي إبريق', 'براد'), ('عندكم ترمس؟', 'ثلاجات شاي'), ('زمزمية', 'ثلاجات شاي'), ('مقلاة ٢٨', 'مقلى جرانيت مقاس 28'),
                    ('كاسات عصير', 'قلاصات'), ('ممسحة', 'موب'), ('الغلاية الكهربائية', 'غلاية كهربائية'), ('مصفاة', 'مشن'), ('سكين', 'سكاكين'), ('مرطبان', 'برطمة'), ('هل يوجد مقالي', ('مقلى', 'طاوة'))]:
        r = ask(q); ok('search: ' + q, r['names'] and r['names'][0].startswith(want), r['names'])
    ok('hidden product never shown', all('مخفي' not in n for n in ask('براد')['names']))
    r = ask('براد تحت 5000'); ok('max price', r['names'] == ['براد شاهي منقوش موديل 44-1378'], r)
    r = ask('مقلى أقل من 7 الف ونص'); ok('thousands word', r['names'] and all('28' not in n for n in r['names']), r)
    r = ask('غلاية تحت 2 لتر'); ok('litres are not a price', r['names'], r)
    r = ask('براد بـ 100 ريال'); ok('small number is not a budget', r['names'], r)
    r = ask('براد تحت 1000'); ok('nothing in budget says so', 'ما لقيت شيء بسعر' in r['reply'] and r['names'], r)
    r = ask('دراجة نارية'); ok('unknown item', not r['items'] and 'ما لقيت' in r['reply'], r)
    r = ask('المطبخ'); ok('category chip', len(r['items']) == 8 and 'قسم' in r['reply'], r)
    r = ask('فكرة هدية'); ok('gift', len(r['items']) > 2, r)
    r = ask('السلام عليكم'); ok('greeting', 'أهلاً' in r['reply'] and not r['items'], r)
    r = ask('كم التوصيل؟'); ok('delivery', 'حدة' in r['reply'] and '1,000' in r['reply'], r)
    r = ask('كيف طرق الدفع'); ok('payment', 'عند الاستلام' in r['reply'], r)
    ok('csrf required', ask('براد', csrf='x')['_code'] == 419)
    ok('empty rejected', ask('  ')['_code'] == 422)
    ok('no AI call without key', not calls)

    # الذكاء
    setting('gemini_key', 'KEY-TEST')
    b1, b2 = pid('براد استيل'), pid('براد شاهي')
    answers[:] = [(200, {'reply': 'هذا يناسبك', 'product_ids': [b2, b1, 99, 12345], 'search': []})]
    r = ask('شي اسوي فيه شاهي', h=json.dumps([{'r': 'her', 't': 'أهلا'}, {'r': 'me', 't': 'مرحبا'}, {'r': 'her', 't': 'حياك'}]))
    ok('AI order kept, only real candidates', r['reply'] == 'هذا يناسبك' and [i['id'] for i in r['items']] == [b2, b1], r)
    ok('key in header, history starts with user', calls[0][1] == 'KEY-TEST' and [x['role'] for x in calls[0][2]['contents']] == ['user', 'model', 'user'], calls[0][2]['contents'])
    ok('key never reaches the page', 'KEY-TEST' not in Web().get('/'))
    calls.clear(); answers[:] = [(200, {'reply': '', 'product_ids': [], 'search': ['مقلى', 'طاوة']}), (200, {'reply': 'يشبه هذي', 'product_ids': [pid('مقلى')], 'search': []})]
    r = ask('', photo=JPG)
    ok('photo search in two steps', r['reply'] == 'يشبه هذي' and r['names'] == ['مقلى جرانيت مقاس 24'], r)
    ok('photos start with the light model', all('lite' in x[0] for x in calls), [x[0] for x in calls])
    ok('photo sent both times', len(calls) == 2 and all(x[2]['contents'][-1]['parts'][0]['inlineData']['mimeType'] == 'image/jpeg' for x in calls))
    calls.clear(); answers[:] = [(429, None), (200, {'reply': 'من الثاني', 'product_ids': [], 'search': []})]
    ok('next model when quota ends', ask('براد')['reply'] == 'من الثاني' and calls[0][0] != calls[1][0])
    calls.clear(); answers[:] = [('slow', None), (200, {'reply': 'بعد الانتظار', 'product_ids': [], 'search': []})]
    t0 = time.time(); r = ask('براد'); ok('slow model is skipped', r['reply'] == 'بعد الانتظار' and time.time() - t0 < 11, (r, time.time() - t0))
    calls.clear(); answers[:] = [(400, None)]
    r = ask('براد'); ok('bad key falls back to normal search', len(calls) == 1 and r['ok'] and r['names'], r)
    answers[:] = []
    r = ask('', photo=JPG); ok('photo failure is polite', r['ok'] and 'ما قدرت' in r['reply'], r)
    ok('fake photo rejected', ask('', photo=b'<?php echo 1;')['_code'] == 422)
    setting('sitt_daily', '1'); calls.clear()
    r = ask('براد'); ok('daily cap uses normal search', not calls and r['names'], r)
    setting('sitt_daily', '300')
    w = Web(); t = re.search(r'data-csrf="(\w+)"', w.get('/')).group(1); setting('gemini_key', '')
    codes = [ask('براد', csrf=t, web=w)['_code'] for _ in range(27)]
    ok('rate limit', codes[0] == 200 and codes[-1] == 429, codes)
    c.execute('delete from app_hits')

    # تطبيق الجوال
    def app(q, photo=None, ai=True, h=(), dev='d1', **kw):
        data = json.dumps({'q': q, 'ai': ai, 'h': list(h)}); hd = {'X-Device': dev, 'Content-Type': 'application/json'}
        b = data.encode()
        if photo is not None:
            hd['Content-Type'] = 'multipart/form-data; boundary=xXx'
            b = (f'--xXx\r\nContent-Disposition: form-data; name="data"\r\n\r\n{data}\r\n--xXx\r\nContent-Disposition: form-data; name="photo"; filename="a.jpg"\r\nContent-Type: image/jpeg\r\n\r\n').encode() + photo + b'\r\n--xXx--\r\n'
        try: r = urllib.request.urlopen(urllib.request.Request(B + '/app-api.php?r=assistant', b, hd))
        except urllib.error.HTTPError as e: r = e
        j = json.loads(r.read()); j['_code'] = r.code; return j
    conf = lambda: json.loads(urllib.request.urlopen(B + '/app-api.php?r=config').read())['assistant']
    ok('app: config without key', conf() == {'ai': False})
    r = app('ابغى براد شاي'); ok('app: local search with app product shape', r['ok'] and r['items'][0]['name'].startswith('براد') and isinstance(r['items'][0]['price'], int) and r['items'][0]['image'].startswith('http') and r['items'][0]['avail'] == 5, r)
    setting('gemini_key', 'KEY-TEST'); calls.clear()
    ok('app: config with key', conf() == {'ai': True})
    r = app('براد', ai=False); ok('app: nothing sent to AI without consent', r['ok'] and r['items'] and not calls, r)
    r = app('', photo=JPG, ai=False); ok('app: photo not sent without consent', r['ok'] and not calls, r)
    answers[:] = [(200, {'reply': 'هذا يناسبك', 'product_ids': [b2, 99], 'search': []})]
    r = app('براد', h=[{'r': 'me', 't': 'مرحبا'}, {'r': 'her', 't': 'حياك'}])
    ok('app: AI answer with history', r['reply'] == 'هذا يناسبك' and [i['id'] for i in r['items']] == [b2] and len(calls[0][2]['contents']) == 3, r)
    calls.clear(); answers[:] = [(200, {'reply': '', 'product_ids': [], 'search': ['مقلى']}), (200, {'reply': 'يشبه هذي', 'product_ids': [pid('مقلى')], 'search': []})]
    r = app('', photo=JPG); ok('app: photo search', r['reply'] == 'يشبه هذي' and r['items'][0]['id'] == pid('مقلى') and 'inlineData' in calls[0][2]['contents'][-1]['parts'][0], r)
    r = app('', photo=b'x'); ok('app: fake photo rejected', r['_code'] == 422 and r['error'], r)
    ok('app: empty rejected', app(' ')['_code'] == 422)
    codes = [app('براد', ai=False, dev='d2')['_code'] for _ in range(27)]; ok('app: rate limit', codes[0] == 200 and codes[-1] == 429, codes)
    setting('sitt_on', '0'); ok('app: switched off', conf() is None and app('براد')['_code'] == 404); setting('sitt_on', '1')
    setting('gemini_key', ''); calls.clear(); answers[:] = []; c.execute('delete from app_hits')
    ok('privacy page names the AI provider', 'Google Gemini' in Web().get('/index.php?p=page&s=privacy'))

    # لوحة التحكم
    w = Web(); w.post('/admin/index.php?p=login', username='admin', password='Secret#2026')
    I = '/admin/index.php?p=integrations'
    answers[:] = [(200, {'reply': 'هلا والله', 'product_ids': [], 'search': []})]
    ok('admin key test', 'هلا والله' in w.post(I, act='test_ai', gemini_key='K2', sitt_on='1', sitt_daily='50'))
    w.post(I, gemini_key='K2'); ok('switch off', 'id="sittFab"' not in Web().get('/') and ask('براد', csrf='x')['_code'] == 404)
    w.post(I, gemini_key='K2', sitt_on='1')

    # الواجهة
    with sync_playwright() as p:
        br = p.chromium.launch(args=['--use-fake-device-for-media-stream', '--use-fake-ui-for-media-stream'])
        SPEECH = """window.SpeechRecognition = window.webkitSpeechRecognition = class { start(){ setTimeout(()=>{ if (this.lang==='ar-YE') { this.onerror({error:'language-not-supported'}); this.onend(); return; }
            window.__lang=this.lang; this.onresult({results:[[{transcript:'مقلاة'}]]}); this.onend(); }, 150) } stop(){} abort(){} }"""
        m = br.new_context(**p.devices['Pixel 7']); m.add_init_script(SPEECH); pg = m.new_page()
        errs = []; pg.on('pageerror', lambda e: errs.append(str(e)))
        pg.goto(B + '/index.php?p=shop')
        f, wa = pg.locator('#sittFab').bounding_box(), pg.locator('.wa-float').bounding_box()
        ok('mobile: icon above WhatsApp', f['y'] + f['height'] + 6 <= wa['y'] and abs(f['x'] + f['width'] / 2 - wa['x'] - wa['width'] / 2) < 3, (f, wa))
        pg.wait_for_timeout(500); pg.screenshot(path=SHOTS + '/sitt-1-icon-mobile.png')
        pg.click('#sittFab'); pg.wait_for_timeout(300)
        ok('mobile: full screen', pg.locator('#sitt').bounding_box()['height'] >= pg.viewport_size['height'] - 1)
        pg.screenshot(path=SHOTS + '/sitt-2-open-mobile.png')
        pg.click('#sittMic'); pg.wait_for_selector('.sitt-p')
        ok('voice: retries dialect then searches', pg.evaluate('__lang') == 'ar-SA' and any(w in pg.inner_text('.sitt-p b') for w in ('مقلى', 'طاوة')))
        pg.click('.sitt-p button'); pg.wait_for_function("document.querySelector('.sitt-p button').textContent.includes('✓')")
        ok('add to cart from chat', pg.locator('.tabbar [data-cart-count]').inner_text() == '1')
        answers[:] = [(200, {'reply': '', 'product_ids': [], 'search': ['براد', 'ترمس']}), (200, {'reply': 'هذا براد شاي استيل، وعندنا مثله:', 'product_ids': [b1, b2, pid('كتالي')], 'search': []})]
        pg.set_input_files('#sittFile', ROOT + '/assets/demo/p1.jpg'); pg.wait_for_selector('text=هذا براد شاي استيل'); pg.wait_for_timeout(400)
        pg.screenshot(path=SHOTS + '/sitt-3-photo-mobile.png')
        ok('mobile: no sideways scroll', pg.evaluate("document.getElementById('sittLog').scrollWidth <= document.getElementById('sittLog').clientWidth && document.documentElement.scrollWidth <= innerWidth"))
        pg.go_back(); ok('back button closes chat only', pg.locator('#sitt').is_hidden() and 'p=shop' in pg.url)
        pg.goto(B + '/'); pg.click('#sittFab'); ok('chat kept between pages', 'هذا براد شاي استيل' in pg.inner_text('#sittLog'))
        pg.click('#sittClear'); ok('clear', pg.locator('.sitt-m').count() == 1)
        d = br.new_context(viewport={'width': 1280, 'height': 800}, color_scheme='dark', permissions=['camera']).new_page(); d.on('pageerror', lambda e: errs.append(str(e)))
        d.goto(B + '/')
        f, wa = d.locator('#sittFab').bounding_box(), d.locator('.wa-float').bounding_box()
        ok('desktop: icon above WhatsApp', f['y'] + f['height'] + 6 <= wa['y'], (f, wa))
        d.click('#sittFab'); answers[:] = [(200, {'reply': 'يشبه هذي المقالي:', 'product_ids': [], 'search': ['مقلى']}), (200, {'reply': 'يشبه هذي المقالي:', 'product_ids': [pid('مقلى'), pid('مقلى') + 1], 'search': []})]
        d.click('#sittCam'); d.wait_for_function("document.getElementById('sittVid').videoWidth > 0"); d.click('#sittSnap'); d.wait_for_selector('.sitt-p')
        ok('desktop camera', d.locator('.sitt-p').count() == 2 and d.locator('#sittCamBox').is_hidden())
        d.wait_for_timeout(300); d.screenshot(path=SHOTS + '/sitt-4-desktop-dark.png')
        d.keyboard.press('Escape'); ok('escape closes', d.locator('#sitt').is_hidden())
        ok('no JS errors', not errs, errs)
        br.close()
except Exception as ex:
    import traceback; traceback.print_exc()
    ok('test completed', False, repr(ex))
finally:
    srv.terminate(); ai.shutdown()
    log.close()
    phperr = [l for l in open(LOG) if re.search(r'PHP (Warning|Fatal|Notice|Deprecated|Parse)', l) and 'in Unknown on line 0' not in l]
    ok('no PHP warnings/errors', not phperr, ''.join(phperr[:5]))
    print(f'{sum(results)}/{len(results)} passed')
    sys.exit(0 if all(results) else 1)
