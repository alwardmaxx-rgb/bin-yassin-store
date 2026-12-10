<?php require __DIR__ . '/_top.php'; $tot = array_sum(array_column($items, 'amount')); ?>
<form class="filters"><input type="hidden" name="p" value="expenses"><div><label for="m">الشهر</label><input id="m" type="month" name="m" value="<?= e($m) ?>"></div><button class="btn btn-g">عرض</button></form>
<div class="cols">
  <div>
    <div class="kpis"><div class="kpi o"><span>مصروفات الشهر</span><b><?= money($tot, 'YER') ?></b></div><?php foreach (array_slice($byCat, 0, 3) as $bc): ?><div class="kpi"><span><?= e($bc['category'] ?: 'بدون تصنيف') ?></span><b><?= money((int)$bc['s'], 'YER') ?></b></div><?php endforeach; ?></div>
    <div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>التاريخ</th><th>البند</th><th>التصنيف</th><th class="n">المبلغ</th><th></th></tr></thead><tbody>
    <?php foreach ($items as $x): ?><tr><td class="num"><?= e($x['spent_on']) ?></td><td><b><?= e($x['title']) ?></b><?php if ($x['note']): ?><div class="hint"><?= e($x['note']) ?></div><?php endif; ?></td><td><?= e($x['category']) ?></td><td class="n"><b><?= money((int)$x['amount'], 'YER') ?></b></td>
      <td class="n"><a class="btn btn-g btn-s" href="<?= aurl('expenses', ['edit' => $x['id'], 'm' => $m]) ?>">تعديل</a>
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><input type="hidden" name="m" value="<?= e($m) ?>"><button class="btn btn-d btn-s" data-confirm="حذف المصروف؟">حذف</button></form></td></tr><?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="5" class="empty">لا توجد مصروفات في هذا الشهر.</td></tr><?php endif; ?>
    </tbody></table></div></div>
  </div>
  <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>"><input type="hidden" name="m" value="<?= e($m) ?>">
    <h2><?= $edit ? 'تعديل مصروف' : 'مصروف جديد' ?></h2>
    <div class="f"><label for="title">البند</label><input id="title" type="text" name="title" value="<?= e($edit['title'] ?? '') ?>" required placeholder="مثل: إعلانات إنستغرام"></div>
    <div class="g2"><div class="f"><label for="amount">المبلغ (ر.ي)</label><input id="amount" type="number" min="1" name="amount" value="<?= e($edit['amount'] ?? '') ?>" required></div>
      <div class="f"><label for="spent_on">التاريخ</label><input id="spent_on" type="date" name="spent_on" value="<?= e($edit['spent_on'] ?? date('Y-m-d')) ?>"></div></div>
    <div class="f"><label for="category">التصنيف</label><input id="category" type="text" name="category" list="cats" value="<?= e($edit['category'] ?? '') ?>" placeholder="تسويق، رواتب، إيجار، توصيل، تغليف…">
      <datalist id="cats"><?php foreach (array_unique(array_merge(['تسويق', 'رواتب', 'إيجار', 'توصيل', 'تغليف', 'كهرباء وإنترنت'], $cats)) as $ct): ?><option value="<?= e($ct) ?>"><?php endforeach; ?></datalist></div>
    <div class="f"><label for="note">ملاحظة</label><textarea id="note" name="note" style="min-height:60px"><?= e($edit['note'] ?? '') ?></textarea></div>
    <button class="btn btn-o">حفظ</button> <?php if ($edit): ?><a class="btn btn-g" href="<?= aurl('expenses', ['m' => $m]) ?>">إلغاء</a><?php endif; ?>
    <p class="hint" style="margin-top:12px">تدخل المصروفات في حساب صافي الربح في «التقارير والأرباح».</p>
  </form>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
