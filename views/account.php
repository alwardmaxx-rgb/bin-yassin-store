<?php require __DIR__ . '/_head.php'; ?>
<div class="wrap">
  <div class="crumbs"><a href="<?= url() ?>">الرئيسية</a> / حسابي</div>
  <div class="two">
    <div class="panel">
      <h2>طلباتي</h2>
      <?php if ($orders): ?>
      <table class="t"><thead><tr><th>رقم الطلب</th><th>التاريخ</th><th>الحالة</th><th>الإجمالي</th></tr></thead><tbody>
      <?php foreach ($orders as $o): ?><tr><td><a class="num" style="color:var(--o);font-weight:800" href="<?= url('order', ['n' => $o['number']]) ?>"><?= e($o['number']) ?></a></td><td class="num"><?= e(substr($o['created_at'], 0, 10)) ?></td><td><span class="pill <?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td><td><?= money((int)$o['total'], $o['currency'], (float)$o['rate']) ?></td></tr><?php endforeach; ?>
      </tbody></table>
      <?php else: ?><div class="empty"><b>لا توجد طلبات بعد</b><a class="btn btn-o" style="margin-top:10px" href="<?= url('shop') ?>">ابدأ التسوق</a></div><?php endif; ?>
    </div>
    <aside class="panel">
      <?php if (points_on()): ?>
      <div class="points-card"><span>رصيد نقاطك</span><b><?= (int)$c['points'] ?> نقطة</b><small>تساوي <?= money((int)$c['points'] * point_value()) ?>، وتستخدمها عند الطلب. تكسب <?= (int)setting('points_per_1000', '10') ?> نقاط عن كل 1,000 ر.ي بعد تسليم الطلب.</small></div>
      <?php if ($plog): ?><details style="margin-bottom:14px"><summary style="cursor:pointer;font-weight:700">سجل النقاط</summary><table class="t"><?php foreach ($plog as $pl): ?><tr><td><?= e($pl['note']) ?></td><td class="num" style="color:<?= $pl['points'] > 0 ? 'var(--ok)' : 'var(--err)' ?>"><?= $pl['points'] > 0 ? '+' : '' ?><?= (int)$pl['points'] ?></td></tr><?php endforeach; ?></table></details><?php endif; ?>
      <?php endif; ?>
      <h2>بياناتي</h2>
      <form method="post"><?= csrf_field() ?>
        <div class="field"><label for="name">الاسم</label><input id="name" type="text" name="name" value="<?= e($c['name']) ?>"></div>
        <div class="field"><label>رقم الجوال</label><div class="num" style="font-weight:800"><?= e($c['phone']) ?></div></div>
        <div class="field"><label for="zone_id">منطقة التوصيل</label><select id="zone_id" name="zone_id"><option value="">—</option><?php foreach ($zones as $z): ?><option value="<?= (int)$z['id'] ?>" <?= (int)$c['zone_id'] === (int)$z['id'] ? 'selected' : '' ?>><?= e($z['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="address">العنوان</label><textarea id="address" name="address"><?= e($c['address']) ?></textarea></div>
        <details style="margin-bottom:14px"><summary style="cursor:pointer;font-weight:700">تغيير كلمة المرور</summary>
          <div class="field" style="margin-top:10px"><label for="pw">كلمة المرور الحالية</label><input id="pw" type="password" name="password" autocomplete="current-password"></div>
          <div class="field"><label for="npw">كلمة المرور الجديدة</label><input id="npw" type="password" name="new_password" minlength="6" autocomplete="new-password"></div>
        </details>
        <button class="btn btn-block">حفظ</button>
      </form>
      <a class="btn btn-ghost btn-block" style="margin-top:8px" href="<?= url('logout') ?>">تسجيل الخروج</a>
      <a class="hint" style="display:block;text-align:center;margin-top:12px;text-decoration:underline" href="<?= url('delete_account') ?>">حذف الحساب</a>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/_foot.php'; ?>
