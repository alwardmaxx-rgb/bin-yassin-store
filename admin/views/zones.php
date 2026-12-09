<?php require __DIR__ . '/_top.php'; ?>
<div class="cols">
  <div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>المنطقة</th><th>رسوم التوصيل</th><th>الترتيب</th><th>الحالة</th><th></th></tr></thead><tbody>
  <?php foreach ($items as $z): ?>
  <tr><td><b><?= e($z['name']) ?></b></td><td><?= (int)$z['fee'] ? money((int)$z['fee'], 'YER') : 'مجاني' ?></td><td><?= (int)$z['sort'] ?></td>
    <td><span class="pill <?= (int)$z['active'] ? 'delivered' : 'off' ?>"><?= (int)$z['active'] ? 'متاح' : 'متوقف' ?></span></td>
    <td class="n"><a class="btn btn-g btn-s" href="<?= aurl('zones', ['edit' => $z['id']]) ?>">تعديل</a>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$z['id'] ?>"><button class="btn btn-d btn-s" data-confirm="حذف المنطقة؟">حذف</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="5" class="empty">لا توجد مناطق توصيل. أضف منطقة واحدة على الأقل ليتمكن العملاء من الطلب.</td></tr><?php endif; ?>
  </tbody></table></div></div>
  <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <h2><?= $edit ? 'تعديل المنطقة' : 'منطقة جديدة' ?></h2>
    <div class="f"><label for="name">اسم المنطقة</label><input id="name" type="text" name="name" value="<?= e($edit['name'] ?? '') ?>" required placeholder="مثل: صنعاء - داخل الأمانة"></div>
    <div class="f"><label for="fee">رسوم التوصيل (ر.ي)</label><input id="fee" type="number" min="0" name="fee" value="<?= e($edit['fee'] ?? '0') ?>"><div class="hint">اكتب 0 للتوصيل المجاني</div></div>
    <div class="f"><label for="sort">الترتيب</label><input id="sort" type="number" name="sort" value="<?= (int)($edit['sort'] ?? 0) ?>"></div>
    <label class="chk"><input type="checkbox" name="active" value="1" <?= (int)($edit['active'] ?? 1) ? 'checked' : '' ?>> متاح للعملاء</label>
    <button class="btn btn-o" style="margin-top:10px">حفظ</button> <?php if ($edit): ?><a class="btn btn-g" href="<?= aurl('zones') ?>">إلغاء</a><?php endif; ?>
    <p class="hint" style="margin-top:14px">التوصيل المجاني فوق مبلغ معين يُضبط من الإعدادات.</p>
  </form>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
