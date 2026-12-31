</main>
<footer class="ftr">
  <div class="wrap">
    <div>
      <img src="<?= asset('assets/img/logo-dark-sm.webp') ?>" alt="<?= e(setting('store_name', 'بن ياسين')) ?>" width="66" height="64">
      <p><?= e(setting('footer_about', 'متجر بن ياسين للأدوات المنزلية. كل ما يحتاجه بيتك من أدوات المطبخ والتنظيف والتخزين بجودة عالية وأسعار مناسبة.')) ?></p>
    </div>
    <div>
      <h4>تسوّق</h4>
      <a href="<?= url('shop') ?>">كل المنتجات</a>
      <a href="<?= url('shop', ['sale' => 1]) ?>">العروض</a>
      <a href="<?= url('shop', ['bundle' => 1]) ?>">الباقات</a>
    </div>
    <div>
      <h4>خدمة العملاء</h4>
      <a href="<?= url('track') ?>">تتبع طلبك</a>
      <a href="<?= url('account') ?>">حسابي</a>
      <a href="<?= url('contact') ?>">تواصل معنا</a>
      <?php foreach (footer_pages() as $fp): ?><a href="<?= url('page', ['s' => $fp['slug']]) ?>"><?= e($fp['title']) ?></a><?php endforeach; ?>
    </div>
    <div>
      <h4>تواصل معنا</h4>
      <div>الطلبات: <span class="num"><?= e(setting('phone_orders', '785566941')) ?></span></div>
      <div>الرقم العام: <span class="num"><?= e(setting('phone_main', '785566940')) ?></span></div>
      <div>الشكاوى: <span class="num"><?= e(setting('phone_complaints', '785566943')) ?></span></div>
      <p style="font-size:13px;margin-top:10px"><?= e(setting('security_note', 'لا نطلب أبداً بيانات البطاقة أو رمز التحقق عبر الهاتف أو الواتساب.')) ?></p>
    </div>
  </div>
  <div class="copy">© <?= date('Y') ?> <?= e(setting('store_name', 'بن ياسين')) ?>. جميع الحقوق محفوظة.</div>
</footer>
<?php $pg_now = $_GET['p'] ?? 'home'; $cu_t = customer(); $cc_t = cart_count();
$tabs = [
  ['home', url(), 'الرئيسية', '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h5v-6h4v6h5V10"/>', $pg_now === 'home'],
  ['shop', url('shop'), 'المنتجات', '<rect x="3.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.6"/>', in_array($pg_now, ['shop', 'product'], true) && empty($_GET['sale'])],
  ['sale', url('shop', ['sale' => 1]), 'العروض', '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="8" cy="8" r="1.6"/>', $pg_now === 'shop' && !empty($_GET['sale'])],
  ['cart', url('cart'), 'السلة', '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20.5" r="1.3"/><circle cx="17" cy="20.5" r="1.3"/>', in_array($pg_now, ['cart', 'checkout'], true)],
  ['account', url($cu_t ? 'account' : 'login'), $cu_t ? 'حسابي' : 'دخول', '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>', in_array($pg_now, ['account', 'login', 'register', 'track', 'order'], true)],
]; ?>
<nav class="tabbar" aria-label="التنقل السريع">
  <?php foreach ($tabs as [$k, $href, $lbl, $ico, $on]): ?>
  <a href="<?= e($href) ?>" class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>>
    <span class="ti"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico ?></svg><?php if ($k === 'cart'): ?><span class="badge tb" data-cart-count<?= $cc_t ? '' : ' hidden' ?>><?= $cc_t ?></span><?php endif; ?></span>
    <span class="tl"><?= e($lbl) ?></span>
  </a>
  <?php endforeach; ?>
</nav>
<a class="wa-float" href="<?= e(wa_link('السلام عليكم، أبغى أستفسر عن منتج')) ?>" target="_blank" rel="noopener" aria-label="تواصل عبر واتساب"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.4.8 3.2.6a2.7 2.7 0 0 0 1.8-1.2 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3z"/></svg></a>
<?php if (sitt_on()) require __DIR__ . '/_assistant.php'; ?>
<?php if (!empty($track)): ?><script>window.BY_TRACK=<?= json_encode($track, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script><?php endif; ?>
<script src="<?= asset('assets/js/store.js') ?>" defer></script>
</body>
</html>
