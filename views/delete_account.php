<?php require __DIR__ . '/_head.php'; $cu = customer(); ?>
<div class="wrap"><div class="narrow panel">
  <h1>حذف حساب <?= e(setting('store_name', 'بن ياسين')) ?></h1>
  <p>لحذف حسابك في متجر وتطبيق <?= e(setting('store_name', 'بن ياسين')) ?> وبياناتك، أدخل رقم جوالك وكلمة المرور. <b>لا يمكن التراجع عن الحذف.</b></p>
  <ul style="line-height:1.9">
    <li>يُحذف فوراً: الاسم ورقم الجوال والعنوان وكلمة المرور والنقاط والتقييمات والرسائل.</li>
    <li>الطلبات الجارية تكتمل كالمعتاد. نحتفظ ببيانات التواصل فيها <?= ORDER_CONTACT_DAYS ?> يوماً بعد انتهائها لخدمة الاستبدال، ثم تُمحى تلقائياً.</li>
    <li>تبقى أصناف الطلبات ومبالغها بدون اسمك للحسابات.</li>
  </ul>
  <?php if ($err): ?><div class="errs"><?= e($err) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="field"><label for="phone">رقم الجوال</label><input id="phone" type="tel" name="phone" class="ltr" style="text-align:right" required autocomplete="tel" value="<?= e($_POST['phone'] ?? $cu['phone'] ?? '') ?>"></div>
    <div class="field"><label for="password">كلمة المرور</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
    <button class="btn btn-o btn-block">حذف الحساب نهائياً</button>
  </form>
  <p class="hint" style="margin-top:14px">نسيت كلمة المرور، أو طلبت كزائر بدون حساب؟ <a href="<?= e(wa_link('أريد حذف حسابي وبياناتي من المتجر')) ?>" target="_blank" rel="noopener" style="text-decoration:underline">راسلنا على الواتساب</a> من رقمك المسجل ونحذف بياناتك.</p>
</div></div>
<?php require __DIR__ . '/_foot.php'; ?>
