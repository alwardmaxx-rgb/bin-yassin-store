<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/seed.php';

$installed = (int)val('SELECT COUNT(*) FROM admins') > 0;
$err = null;
$checks = [
    'PHP 8.1 أو أحدث'           => version_compare(PHP_VERSION, '8.1', '>='),
    'إضافة PDO'                  => extension_loaded('pdo'),
    'إضافة mbstring'             => extension_loaded('mbstring'),
    'إضافة GD (للصور)'           => extension_loaded('gd'),
    'مجلد uploads قابل للكتابة' => is_writable(__DIR__ . '/uploads'),
    'مجلد data قابل للكتابة'    => is_writable(__DIR__ . '/data') || $GLOBALS['CFG']['db']['driver'] === 'mysql',
];

if (!$installed && is_post()) {
    csrf_check();
    $u = (string)input('username');
    $pw = (string)($_POST['password'] ?? '');
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $u)) $err = 'اسم المستخدم بالإنجليزية، 3 أحرف على الأقل.';
    elseif (mb_strlen($pw) < 8) $err = 'كلمة المرور 8 أحرف على الأقل.';
    elseif ($pw !== (string)($_POST['password2'] ?? '')) $err = 'كلمتا المرور غير متطابقتين.';
    else {
        set_setting('store_name', mb_substr((string)input('store_name'), 0, 100) ?: 'بن ياسين');
        insert('admins', ['name' => mb_substr((string)input('name'), 0, 100) ?: $u, 'username' => $u, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'created_at' => now()]);
        if (input('demo')) seed_demo();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)val('SELECT id FROM admins WHERE username = ?', [$u]);
        flash('تم تثبيت المتجر بنجاح. احذف ملف install.php من الاستضافة للأمان.', 'warn');
        redirect(aurl());
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>تثبيت المتجر</title><link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>"></head>
<body><div class="login"><div class="box" style="max-width:480px">
  <img src="<?= asset('assets/img/logo-light.png') ?>" alt="">
  <h1>تثبيت متجر بن ياسين</h1>
  <?php if ($installed): ?>
    <div class="flash flash-ok">المتجر مثبّت مسبقاً.</div>
    <p>للأمان، احذف ملف <b>install.php</b> من الاستضافة.</p>
    <a class="btn btn-o" style="width:100%" href="<?= aurl('login') ?>">الذهاب إلى لوحة التحكم</a>
  <?php else: ?>
    <div class="card" style="padding:12px 14px;margin-bottom:14px">
      <?php foreach ($checks as $l => $ok): ?><div style="display:flex;justify-content:space-between;font-size:14px"><span><?= e($l) ?></span><b style="color:<?= $ok ? 'var(--ok)' : 'var(--err)' ?>"><?= $ok ? '✓' : '✗' ?></b></div><?php endforeach; ?>
    </div>
    <?php if ($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
      <div class="f"><label for="sn">اسم المتجر</label><input id="sn" type="text" name="store_name" value="<?= e($_POST['store_name'] ?? 'بن ياسين') ?>"></div>
      <div class="f"><label for="n">اسمك</label><input id="n" type="text" name="name" value="<?= e($_POST['name'] ?? '') ?>"></div>
      <div class="f"><label for="u">اسم مستخدم المدير (بالإنجليزية)</label><input id="u" type="text" name="username" required dir="ltr" value="<?= e($_POST['username'] ?? '') ?>"></div>
      <div class="f"><label for="p">كلمة المرور (8 أحرف على الأقل)</label><input id="p" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
      <div class="f"><label for="p2">تأكيد كلمة المرور</label><input id="p2" type="password" name="password2" required minlength="8" autocomplete="new-password"></div>
      <label class="chk"><input type="checkbox" name="demo" value="1" checked> إضافة منتجات ومناطق تجريبية (تقدر تحذفها لاحقاً)</label>
      <button class="btn btn-o" style="width:100%;margin-top:12px">تثبيت المتجر</button>
    </form>
  <?php endif; ?>
</div></div></body></html>
