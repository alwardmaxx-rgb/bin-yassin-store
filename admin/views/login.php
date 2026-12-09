<!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>دخول لوحة التحكم</title><link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>"></head>
<body><div class="login"><form class="box" method="post"><?= csrf_field() ?>
  <img src="<?= asset('assets/img/logo-light.png') ?>" alt="<?= e(setting('store_name', 'بن ياسين')) ?>">
  <h1>دخول لوحة التحكم</h1>
  <?php if ($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>
  <div class="f"><label for="u">اسم المستخدم</label><input id="u" type="text" name="username" required autocomplete="username" dir="ltr"></div>
  <div class="f"><label for="pw">كلمة المرور</label><input id="pw" type="password" name="password" required autocomplete="current-password"></div>
  <button class="btn btn-o" style="width:100%">دخول</button>
</form></div></body></html>
