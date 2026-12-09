<?php require __DIR__ . '/_top.php'; ?>
<div class="cols">
  <div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>الاسم</th><th>اسم المستخدم</th><th>تاريخ الإضافة</th><th></th></tr></thead><tbody>
  <?php foreach ($items as $a): ?><tr><td><b><?= e($a['name']) ?></b><?= (int)$a['id'] === (int)admin()['id'] ? ' <span class="pill new">أنت</span>' : '' ?></td><td class="num"><?= e($a['username']) ?></td><td class="num"><?= e(substr((string)$a['created_at'], 0, 10)) ?></td>
    <td class="n"><?php if ((int)$a['id'] !== (int)admin()['id']): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-d btn-s" data-confirm="حذف هذا المشرف؟">حذف</button></form><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
  <div>
    <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="add"><h2>إضافة مشرف</h2>
      <div class="f"><label for="an">الاسم</label><input id="an" type="text" name="name"></div>
      <div class="f"><label for="au">اسم المستخدم (بالإنجليزية)</label><input id="au" type="text" name="username" required dir="ltr" autocomplete="off"></div>
      <div class="f"><label for="ap">كلمة المرور</label><input id="ap" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
      <button class="btn btn-o">إضافة</button></form>
    <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="password"><h2>تغيير كلمة مروري</h2>
      <div class="f"><label for="cp">كلمة المرور الحالية</label><input id="cp" type="password" name="password" required autocomplete="current-password"></div>
      <div class="f"><label for="np">كلمة المرور الجديدة</label><input id="np" type="password" name="new_password" required minlength="8" autocomplete="new-password"></div>
      <button class="btn">تغيير</button></form>
  </div>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
