<?php require __DIR__ . '/_top.php'; ?>
<div class="cols">
  <div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>الفرع</th><th>العنوان</th><th>الاستلام</th><th>الطلبات</th><th></th></tr></thead><tbody>
  <?php foreach ($items as $b): ?><tr><td><b><?= e($b['name']) ?></b><div class="hint num"><?= e($b['phone']) ?></div></td><td><?= e($b['address']) ?></td>
    <td><span class="pill <?= (int)$b['pickup'] && (int)$b['active'] ? 'delivered' : 'off' ?>"><?= (int)$b['active'] ? ((int)$b['pickup'] ? 'متاح للاستلام' : 'بيع فقط') : 'متوقف' ?></span></td><td><?= (int)$b['n'] ?></td>
    <td class="n"><a class="btn btn-g btn-s" href="<?= aurl('branches', ['edit' => $b['id']]) ?>">تعديل</a>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-d btn-s" data-confirm="حذف الفرع؟">حذف</button></form></td></tr><?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="5" class="empty">لا توجد فروع. أضف فرعك ليظهر خيار «الاستلام من الفرع» للعملاء، ولتُنسب له مبيعات الكاشير.</td></tr><?php endif; ?>
  </tbody></table></div></div>
  <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <h2><?= $edit ? 'تعديل الفرع' : 'فرع جديد' ?></h2>
    <div class="f"><label for="name">اسم الفرع</label><input id="name" type="text" name="name" value="<?= e($edit['name'] ?? '') ?>" required placeholder="مثل: فرع حدة"></div>
    <div class="f"><label for="address">العنوان</label><input id="address" type="text" name="address" value="<?= e($edit['address'] ?? '') ?>"></div>
    <div class="g2"><div class="f"><label for="phone">الهاتف</label><input id="phone" type="text" name="phone" value="<?= e($edit['phone'] ?? '') ?>" dir="ltr"></div><div class="f"><label for="sort">الترتيب</label><input id="sort" type="number" name="sort" value="<?= (int)($edit['sort'] ?? 0) ?>"></div></div>
    <label class="chk"><input type="checkbox" name="pickup" value="1" <?= (int)($edit['pickup'] ?? 1) ? 'checked' : '' ?>> متاح لاستلام طلبات المتجر الإلكتروني</label>
    <label class="chk"><input type="checkbox" name="active" value="1" <?= (int)($edit['active'] ?? 1) ? 'checked' : '' ?>> فعّال</label>
    <button class="btn btn-o" style="margin-top:10px">حفظ</button> <?php if ($edit): ?><a class="btn btn-g" href="<?= aurl('branches') ?>">إلغاء</a><?php endif; ?>
    <p class="hint" style="margin-top:12px">المخزون حالياً موحّد لكل الفروع (مخزن واحد).</p>
  </form>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
