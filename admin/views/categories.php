<?php require __DIR__ . '/_top.php'; ?>
<div class="cols">
  <div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>القسم</th><th>المنتجات</th><th>الترتيب</th><th>الحالة</th><th></th></tr></thead><tbody>
  <?php foreach ($items as $c): ?>
  <tr><td><b><?= e($c['name']) ?></b></td><td><a href="<?= aurl('products', ['c' => $c['id']]) ?>"><?= (int)$c['n'] ?></a></td><td><?= (int)$c['sort'] ?></td>
    <td><span class="pill <?= (int)$c['active'] ? 'delivered' : 'off' ?>"><?= (int)$c['active'] ? 'ظاهر' : 'مخفي' ?></span></td>
    <td class="n"><a class="btn btn-g btn-s" href="<?= aurl('categories', ['edit' => $c['id']]) ?>">تعديل</a>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-d btn-s" data-confirm="حذف القسم «<?= e($c['name']) ?>»؟">حذف</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="5" class="empty">لا توجد أقسام بعد.</td></tr><?php endif; ?>
  </tbody></table></div></div>
  <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <h2><?= $edit ? 'تعديل القسم' : 'قسم جديد' ?></h2>
    <div class="f"><label for="name">اسم القسم</label><input id="name" type="text" name="name" value="<?= e($edit['name'] ?? '') ?>" required></div>
    <div class="f"><label for="description">وصف القسم (اختياري)</label><textarea id="description" name="description" style="min-height:70px"><?= e($edit['description'] ?? '') ?></textarea><div class="hint">يظهر أعلى صفحة القسم وفي نتائج جوجل. إن تركته فارغاً يُكتب تلقائياً من عدد المنتجات وأسعارها.</div></div>
    <div class="f"><label for="sort">الترتيب</label><input id="sort" type="number" name="sort" value="<?= (int)($edit['sort'] ?? 0) ?>"><div class="hint">الأصغر يظهر أولاً</div></div>
    <label class="chk"><input type="checkbox" name="active" value="1" <?= (int)($edit['active'] ?? 1) ? 'checked' : '' ?>> ظاهر في المتجر</label>
    <button class="btn btn-o" style="margin-top:10px">حفظ</button> <?php if ($edit): ?><a class="btn btn-g" href="<?= aurl('categories') ?>">إلغاء</a><?php endif; ?>
  </form>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
