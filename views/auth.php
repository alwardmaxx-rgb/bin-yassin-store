<?php require __DIR__ . '/_head.php'; $reg = $mode === 'register'; ?>
<div class="wrap"><div class="narrow panel">
  <h1><?= $reg ? 'إنشاء حساب' : 'تسجيل الدخول' ?></h1>
  <p class="hint"><?= $reg ? 'تابع طلباتك واحفظ عنوانك لطلبات أسرع.' : 'أهلاً بعودتك.' ?></p>
  <?php if ($err): ?><div class="errs"><?= e($err) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <?php if ($reg): ?><div class="field"><label for="name">الاسم</label><input id="name" type="text" name="name" required autocomplete="name" value="<?= e($_POST['name'] ?? '') ?>"></div><?php endif; ?>
    <div class="field"><label for="phone">رقم الجوال</label><input id="phone" type="tel" name="phone" class="ltr" style="text-align:right" required autocomplete="tel" value="<?= e($_POST['phone'] ?? '') ?>"></div>
    <div class="field"><label for="password">كلمة المرور</label><input id="password" type="password" name="password" required minlength="<?= $reg ? 6 : 1 ?>" autocomplete="<?= $reg ? 'new-password' : 'current-password' ?>"></div>
    <button class="btn btn-o btn-block"><?= $reg ? 'إنشاء الحساب' : 'دخول' ?></button>
  </form>
  <p style="text-align:center;margin-top:14px"><?= $reg ? 'عندك حساب؟ <a href="' . url('login') . '" style="color:var(--o);font-weight:800">سجّل الدخول</a>' : 'ما عندك حساب؟ <a href="' . url('register') . '" style="color:var(--o);font-weight:800">أنشئ حساباً</a>' ?></p>
</div></div>
<?php require __DIR__ . '/_foot.php'; ?>
