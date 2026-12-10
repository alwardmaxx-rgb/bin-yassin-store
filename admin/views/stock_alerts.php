<?php require __DIR__ . '/_top.php'; ?>
<p class="hint" style="margin-top:-8px">عملاء طلبوا إشعاراً عند توفر منتج نفد. عندما ترفع المخزون، تصلهم رسالة تلقائياً (إذا كان مزود الرسائل مفعّلاً). أُرسل حتى الآن: <b><?= $sent ?></b> إشعار.</p>
<div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>المنتج</th><th>عدد المنتظرين</th><th>المخزون الحالي</th><th>آخر طلب</th><th></th></tr></thead><tbody>
<?php foreach ($items as $i): ?><tr><td><b><?= e($i['name']) ?></b></td><td><b style="color:var(--o)"><?= (int)$i['n'] ?></b></td><td><?= (int)$i['stock'] ?></td><td class="num"><?= e(substr($i['last'], 0, 10)) ?></td><td class="n"><a class="btn btn-g btn-s" href="<?= aurl('product', ['id' => $i['id']]) ?>">تحديث المخزون</a></td></tr><?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="5" class="empty">لا توجد طلبات انتظار.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/_bot.php'; ?>
