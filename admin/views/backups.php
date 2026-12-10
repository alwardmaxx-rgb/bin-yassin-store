<?php $actions = '<form method="post" class="inline">' . csrf_field() . '<button class="btn btn-o">إنشاء نسخة الآن</button></form>'; require __DIR__ . '/_top.php'; ?>
<p class="hint" style="margin-top:-8px">تُنشأ نسخة تلقائية يومياً عند تفعيل المهام التلقائية (Cron)، ويُحتفظ بآخر 14 نسخة. حمّل نسخة أسبوعياً واحفظها خارج الاستضافة. آخر نسخة: <b class="num"><?= e(setting('backup_last', '—')) ?></b></p>
<div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>النسخة</th><th>التاريخ</th><th>الحجم</th><th></th></tr></thead><tbody>
<?php foreach ($items as $b): ?><tr><td class="num"><?= e($b['name']) ?></td><td class="num"><?= e($b['time']) ?></td><td class="num"><?= number_format($b['size'] / 1024, 1) ?> KB</td><td class="n"><a class="btn btn-g btn-s" href="<?= aurl('backups', ['download' => $b['name']]) ?>">تحميل</a></td></tr><?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="4" class="empty">لا توجد نسخ بعد. اضغط «إنشاء نسخة الآن».</td></tr><?php endif; ?>
</tbody></table></div></div>
<div class="card"><h2>الصور المرفوعة</h2><p class="hint">قاعدة البيانات في النسخة أعلاه. أما صور المنتجات والإيصالات فهي في مجلد <b>uploads</b>: انسخه من مدير الملفات في cPanel أو من «Backup» في cPanel بشكل دوري.</p></div>
<?php require __DIR__ . '/_bot.php'; ?>
