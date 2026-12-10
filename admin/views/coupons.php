<?php require __DIR__ . '/_top.php'; ?>
<div class="cols">
  <div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>الكود</th><th>الخصم</th><th>الحد الأدنى</th><th>الاستخدام</th><th>ينتهي</th><th>الحالة</th><th></th></tr></thead><tbody>
  <?php foreach ($items as $c): $exp = $c['expires'] && $c['expires'] < now(); ?>
  <tr><td><b class="num"><?= e($c['code']) ?></b><?php if ($c['influencer']): ?><div class="hint"><?= e($c['influencer']) ?> (<?= (int)$c['commission'] ?>%)</div><?php endif; ?></td>
    <td><?= $c['type'] === 'fixed' ? money((int)$c['value'], 'YER') : (int)$c['value'] . '%' ?></td>
    <td><?= (int)$c['min_total'] ? money((int)$c['min_total'], 'YER') : '—' ?></td>
    <td><?= (int)$c['used'] ?><?= $c['max_uses'] !== null ? ' / ' . (int)$c['max_uses'] : '' ?></td>
    <td class="num"><?= $c['expires'] ? e(substr($c['expires'], 0, 10)) : '—' ?></td>
    <td><span class="pill <?= !(int)$c['active'] || $exp ? 'off' : 'delivered' ?>"><?= !(int)$c['active'] ? 'متوقف' : ($exp ? 'منتهي' : 'فعّال') ?></span></td>
    <td class="n"><a class="btn btn-g btn-s" href="<?= aurl('coupons', ['edit' => $c['id']]) ?>">تعديل</a>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-d btn-s" data-confirm="حذف الكوبون؟">حذف</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="7" class="empty">لا توجد كوبونات.</td></tr><?php endif; ?>
  </tbody></table></div></div>
  <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <h2><?= $edit ? 'تعديل الكوبون' : 'كوبون جديد' ?></h2>
    <div class="f"><label for="code">الكود</label><input id="code" type="text" name="code" value="<?= e($edit['code'] ?? '') ?>" required dir="ltr" placeholder="WELCOME10"></div>
    <div class="g2">
      <div class="f"><label for="type">النوع</label><select id="type" name="type"><option value="percent">نسبة %</option><option value="fixed" <?= ($edit['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>مبلغ ثابت (ر.ي)</option></select></div>
      <div class="f"><label for="value">القيمة</label><input id="value" type="number" min="1" name="value" value="<?= e($edit['value'] ?? '') ?>" required></div>
    </div>
    <div class="f"><label for="min_total">الحد الأدنى للطلب (ر.ي)</label><input id="min_total" type="number" min="0" name="min_total" value="<?= e($edit['min_total'] ?? '0') ?>"></div>
    <div class="g2">
      <div class="f"><label for="max_uses">عدد الاستخدامات</label><input id="max_uses" type="number" min="1" name="max_uses" value="<?= e($edit['max_uses'] ?? '') ?>" placeholder="بلا حد"></div>
      <div class="f"><label for="expires">ينتهي في</label><input id="expires" type="date" name="expires" value="<?= e(substr((string)($edit['expires'] ?? ''), 0, 10)) ?>"></div>
    </div>
    <div class="g2">
      <div class="f"><label for="influencer">اسم المؤثر (اختياري)</label><input id="influencer" type="text" name="influencer" value="<?= e($edit['influencer'] ?? '') ?>"></div>
      <div class="f"><label for="commission">عمولته %</label><input id="commission" type="number" min="0" max="50" name="commission" value="<?= e($edit['commission'] ?? '0') ?>"></div>
    </div>
    <label class="chk"><input type="checkbox" name="active" value="1" <?= (int)($edit['active'] ?? 1) ? 'checked' : '' ?>> فعّال</label>
    <button class="btn btn-o" style="margin-top:10px">حفظ</button> <?php if ($edit): ?><a class="btn btn-g" href="<?= aurl('coupons') ?>">إلغاء</a><?php endif; ?>
    <p class="hint" style="margin-top:14px">للعروض على منتج محدد (سعر قبل وبعد)، اكتب «سعر العرض» في صفحة المنتج. وللباقات، أنشئ منتجاً واختر «هذا المنتج باقة».</p>
  </form>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
