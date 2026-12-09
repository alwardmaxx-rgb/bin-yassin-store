<?php require __DIR__ . '/_head.php'; ?>
<div class="wrap"><div class="narrow panel">
  <h1>تتبع طلبك</h1><p class="hint">أدخل رقم الطلب ورقم الجوال الذي طلبت به.</p>
  <?php if ($err): ?><div class="errs"><?= e($err) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="field"><label for="number">رقم الطلب</label><input id="number" type="text" name="number" class="ltr" style="text-align:right" placeholder="BY-261210-1234" required value="<?= e($_POST['number'] ?? '') ?>"></div>
    <div class="field"><label for="phone">رقم الجوال</label><input id="phone" type="tel" name="phone" class="ltr" style="text-align:right" required value="<?= e($_POST['phone'] ?? '') ?>"></div>
    <button class="btn btn-block">عرض الطلب</button>
  </form>
</div></div>
<?php require __DIR__ . '/_foot.php'; ?>
