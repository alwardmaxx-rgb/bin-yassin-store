</main>
<footer class="ftr">
  <div class="wrap">
    <div>
      <img src="<?= asset('assets/img/logo-dark.png') ?>" alt="<?= e(setting('store_name', 'بن ياسين')) ?>" width="66" height="64">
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
<a class="wa-float" href="<?= e(wa_link('السلام عليكم، أبغى أستفسر عن منتج')) ?>" target="_blank" rel="noopener" aria-label="تواصل عبر واتساب"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.4.8 3.2.6a2.7 2.7 0 0 0 1.8-1.2 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3z"/></svg></a>
<?php if (!empty($track)): ?><script>window.BY_TRACK=<?= json_encode($track, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script><?php endif; ?>
<script src="<?= asset('assets/js/store.js') ?>" defer></script>
</body>
</html>
