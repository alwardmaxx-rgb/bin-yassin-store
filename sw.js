/* عامل الخدمة: يسرّع المتجر ويعرض صفحة بديلة بدون إنترنت */
const VER = 'by-v1';
const STATIC = ['offline.html', 'assets/css/store.css', 'assets/js/store.js', 'assets/img/logo-light.png', 'assets/img/logo-dark.png', 'assets/fonts/Cairo-Bold.ttf', 'assets/fonts/Cairo-Regular.ttf'];
self.addEventListener('install', e => {
  e.waitUntil(caches.open(VER).then(c => c.addAll(STATIC)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== VER).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', e => {
  const req = e.request;
  const url = new URL(req.url);
  if (req.method !== 'GET' || url.origin !== location.origin || /\/(admin|api\.php|cron\.php|install\.php|delivery\.php|delivery-api\.php)/.test(url.pathname)) return;
  // الصفحات: من الشبكة أولاً، وعند انقطاع الإنترنت صفحة بديلة
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('offline.html')));
    return;
  }
  // الملفات الثابتة والصور: من الذاكرة ثم تحديثها في الخلفية
  if (/\/(assets|uploads)\//.test(url.pathname)) {
    e.respondWith(caches.open(VER).then(async c => {
      const hit = await c.match(req);
      const net = fetch(req).then(r => { if (r.ok) c.put(req, r.clone()); return r; }).catch(() => hit);
      return hit || net;
    }));
  }
});
