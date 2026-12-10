<?php require __DIR__ . '/_top.php'; ?>
<p class="hint" style="margin-top:-8px">عملاء كتبوا أرقامهم في صفحة الطلب ولم يكملوا (بعد 30 دقيقة). أرسل لهم تذكيراً برسالة أو تواصل معهم على الواتساب. تذكيرات نجحت في استرجاع طلب: <b><?= $recovered ?></b>.</p>
<div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>العميل</th><th>المنتجات</th><th>القيمة</th><th>آخر نشاط</th><th></th></tr></thead><tbody>
<?php foreach ($items as $a): $cart = json_decode((string)$a['cart'], true) ?: []; $tel = intl_phone((string)$a['phone']); ?>
<tr><td><b><?= e($a['name'] ?: '—') ?></b><div class="hint num"><?= e($a['phone']) ?></div></td>
  <td style="font-size:13px"><?php foreach ($cart as $ci): ?><?= e($ci['name']) ?> × <?= (int)$ci['qty'] ?><br><?php endforeach; ?></td>
  <td><b><?= money((int)$a['total'], 'YER') ?></b></td><td class="num"><?= e(substr($a['updated_at'], 5, 11)) ?><?php if ($a['reminded_at']): ?><div class="pill delivered">ذُكّر</div><?php endif; ?></td>
  <td class="n" style="white-space:nowrap"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-g btn-s">تذكير برسالة</button></form>
    <a class="btn btn-g btn-s" target="_blank" rel="noopener" href="https://wa.me/<?= e($tel) ?>?text=<?= e(rawurlencode(fill_template(msg_template('abandoned'), ['name' => $a['name'] ?: 'عميلنا', 'link' => site_url('/index.php?p=cart')]))) ?>">واتساب</a></td></tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="5" class="empty">لا توجد سلات متروكة الآن.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/_bot.php'; ?>
