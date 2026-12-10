<?php require __DIR__ . '/_top.php'; $all = input('f') === 'all'; ?>
<div class="tabs"><a href="<?= aurl('reviews') ?>" class="<?= $all ? '' : 'on' ?>">بانتظار المراجعة</a><a href="<?= aurl('reviews', ['f' => 'all']) ?>" class="<?= $all ? 'on' : '' ?>">الكل</a></div>
<form method="post" class="card" style="padding:10px 16px"><?= csrf_field() ?><input type="hidden" name="act" value="auto"><label class="chk" style="margin:0"><input type="checkbox" name="reviews_auto" value="1" <?= setting('reviews_auto', '0') === '1' ? 'checked' : '' ?> onchange="this.form.submit()"> انشر التقييمات تلقائياً بدون مراجعة</label></form>
<div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>المنتج</th><th>العميل</th><th>التقييم</th><th>الرأي</th><th></th></tr></thead><tbody>
<?php foreach ($items as $r): ?><tr><td><?= e($r['product']) ?></td><td><?= e($r['name']) ?><div class="hint num"><?= e(substr($r['created_at'], 0, 10)) ?></div></td><td style="color:var(--o);white-space:nowrap"><?= str_repeat('★', (int)$r['rating']) ?></td>
  <td style="max-width:360px"><?= e($r['body']) ?><?php if ($r['photo']): ?><br><img src="<?= e(upload_url($r['photo'])) ?>" alt="" style="height:60px;border-radius:8px;margin-top:4px"><?php endif; ?></td>
  <td class="n" style="white-space:nowrap"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><?php if ($all): ?><input type="hidden" name="f" value="all"><?php endif; ?>
    <?php if (!(int)$r['approved']): ?><button class="btn btn-o btn-s" name="act" value="approve">نشر</button><?php else: ?><button class="btn btn-g btn-s" name="act" value="hide">إخفاء</button><?php endif; ?>
    <button class="btn btn-d btn-s" name="act" value="delete" data-confirm="حذف التقييم؟">حذف</button></form></td></tr><?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="5" class="empty">لا توجد تقييمات <?= $all ? '' : 'بانتظار المراجعة' ?>.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/_bot.php'; ?>
