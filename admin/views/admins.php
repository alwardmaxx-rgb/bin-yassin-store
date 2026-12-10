<?php require __DIR__ . '/_top.php'; ?>
<div class="cols">
  <div>
  <div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>الموظف</th><th>الدور</th><th>الجوال</th><th>الحالة</th><th></th></tr></thead><tbody>
  <?php foreach ($items as $a): $me = (int)$a['id'] === (int)admin()['id']; ?>
  <tr><td><b><?= e($a['name']) ?></b><?= $me ? ' <span class="pill new">أنت</span>' : '' ?><div class="hint num"><?= e($a['username']) ?></div></td>
    <td><?= e(ROLES[$a['role'] ?? 'admin'] ?? '') ?></td><td class="num"><?= e($a['phone']) ?></td>
    <td><span class="pill <?= (int)$a['active'] ? 'delivered' : 'off' ?>"><?= (int)$a['active'] ? 'فعّال' : 'موقوف' ?></span></td>
    <td class="n"><?php if (!$me): ?><details><summary class="btn btn-g btn-s">تعديل</summary>
      <form method="post" style="margin-top:8px;text-align:right;min-width:220px"><?= csrf_field() ?><input type="hidden" name="act" value="update"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
        <div class="f"><label>الدور</label><select name="role"><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>" <?= ($a['role'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="f"><label>الجوال</label><input type="text" name="phone" value="<?= e($a['phone']) ?>" dir="ltr"></div>
        <div class="f"><label>كلمة مرور جديدة (اختياري)</label><input type="password" name="new_password" minlength="8" autocomplete="new-password"></div>
        <label class="chk"><input type="checkbox" name="active" value="1" <?= (int)$a['active'] ? 'checked' : '' ?>> الحساب فعّال</label>
        <button class="btn btn-s">حفظ</button></form>
      <form method="post" style="margin-top:6px"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-d btn-s" data-confirm="حذف هذا الموظف؟">حذف</button></form>
    </details><?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
  <div class="card"><h2>ماذا يرى كل دور؟</h2><table><tbody>
    <tr><td><b>مدير عام</b></td><td>كل شيء، ومنها الإعدادات والموظفون والنسخ الاحتياطي.</td></tr>
    <tr><td><b>مشرف</b></td><td>كل شيء عدا الإعدادات والربط والموظفين والنسخ الاحتياطي.</td></tr>
    <tr><td><b>موظف طلبات</b></td><td>لوحة المعلومات والطلبات والعملاء.</td></tr>
    <tr><td><b>موظف مخزن</b></td><td>المنتجات والأقسام والمخزون والاستيراد.</td></tr>
    <tr><td><b>كاشير</b></td><td>نقطة البيع في الفرع وطباعة الفاتورة.</td></tr>
    <tr><td><b>مندوب توصيل</b></td><td>طلباته فقط من جواله، وتأكيد التسليم والمبلغ.</td></tr>
  </tbody></table></div>
  </div>
  <div>
    <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="add"><h2>إضافة موظف</h2>
      <div class="f"><label for="an">الاسم</label><input id="an" type="text" name="name"></div>
      <div class="f"><label for="ar">الدور</label><select id="ar" name="role"><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>" <?= $k === 'orders' ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="f"><label for="aph">الجوال (للمندوب)</label><input id="aph" type="text" name="phone" dir="ltr"></div>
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
