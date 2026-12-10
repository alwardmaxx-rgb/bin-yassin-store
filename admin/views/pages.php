<?php $actions = '<a class="btn btn-o" href="' . aurl('page_edit') . '">+ صفحة جديدة</a>'; require __DIR__ . '/_top.php'; ?>
<p class="hint" style="margin-top:-8px">تظهر الصفحات الفعّالة في أسفل كل صفحة من المتجر. النصوص الحالية مقترحة، فراجعها وعدّلها حسب طريقة عملك.</p>
<div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>الصفحة</th><th>الرابط</th><th>آخر تحديث</th><th>الحالة</th><th></th></tr></thead><tbody>
<?php foreach ($items as $p): ?>
<tr><td><b><?= e($p['title']) ?></b></td><td><a class="num" target="_blank" href="<?= url('page', ['s' => $p['slug']]) ?>" style="color:var(--o)">?p=page&amp;s=<?= e($p['slug']) ?></a></td>
  <td class="num"><?= e(substr((string)$p['updated_at'], 0, 10)) ?></td>
  <td><span class="pill <?= (int)$p['active'] ? 'delivered' : 'off' ?>"><?= (int)$p['active'] ? 'ظاهرة' : 'مخفية' ?></span></td>
  <td class="n"><a class="btn btn-g btn-s" href="<?= aurl('page_edit', ['id' => $p['id']]) ?>">تعديل</a></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/_bot.php'; ?>
