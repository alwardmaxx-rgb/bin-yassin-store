<?php require __DIR__ . '/_top.php'; ?>
<div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>المندوب</th><th>للتوصيل الآن</th><th>سلّم اليوم</th><th>مبالغ لم تُسوَّ</th><th></th></tr></thead><tbody>
<?php foreach ($items as $c): ?>
<tr><td><b><?= e($c['name']) ?></b><div class="hint num"><?= e($c['phone']) ?></div></td><td><?= (int)$c['pending'] ?></td><td><?= (int)$c['today'] ?></td>
  <td><b style="color:<?= $c['owed'] ? 'var(--o)' : 'inherit' ?>"><?= money((int)$c['owed'], 'YER') ?></b> <span class="hint">(<?= (int)$c['owed_n'] ?> طلب)</span></td>
  <td class="n"><?php if ($c['owed_n']): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="courier_id" value="<?= (int)$c['id'] ?>"><button class="btn btn-o btn-s" data-confirm="هل استلمت من <?= e($c['name']) ?> مبلغ <?= e(money((int)$c['owed'], 'YER')) ?>؟">استلمت المبلغ (تسوية)</button></form><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="5" class="empty">لا يوجد مناديب. أضفهم من «الموظفون والصلاحيات» بدور «مندوب توصيل»، وكل مندوب يدخل من جواله ويرى طلباته فقط.</td></tr><?php endif; ?>
</tbody></table></div></div>
<div class="card"><h2>طلبات محصّلة لم تُسوَّ</h2><div class="tbl"><table><thead><tr><th>الطلب</th><th>المندوب</th><th>وقت التسليم</th><th class="n">المحصّل</th></tr></thead><tbody>
<?php foreach ($unsettled as $o): ?><tr><td><a class="num" style="color:var(--o);font-weight:800" href="<?= aurl('order', ['id' => $o['id']]) ?>"><?= e($o['number']) ?></a></td><td><?= e($o['courier']) ?></td><td class="num"><?= e(substr((string)$o['collected_at'], 0, 16)) ?></td><td class="n"><?= money((int)$o['collected'], 'YER') ?></td></tr><?php endforeach; ?>
<?php if (!$unsettled): ?><tr><td colspan="4" class="empty">لا توجد مبالغ معلقة ✓</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/_bot.php'; ?>
