<?php require __DIR__ . '/_top.php';
$box = 'display:block;background:var(--bg);padding:8px;border-radius:8px;white-space:normal;overflow-wrap:anywhere'; ?>
<?php if ($newKey): ?>
<div class="card" style="border:2px solid var(--o)"><h2>مفتاح «<?= e($newKey['name']) ?>»</h2>
  <p><b>انسخه الآن، فلن يظهر مرة ثانية.</b> أرسله لصاحب المتجر الشريك وحده، ومعه رابط الدليل.</p>
  <code class="num" dir="ltr" id="newKey" style="<?= $box ?>"><?= e($newKey['key']) ?></code>
</div>
<?php endif; ?>
<div class="cols">
 <div>
  <div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>الشريك</th><th>الحالة</th><th>الطلبات</th><th>مبيعات مسلّمة</th><th>عمولته</th><th></th></tr></thead><tbody>
  <?php foreach ($items as $p): ?><tr>
    <td><b><?= e($p['name']) ?></b><div class="hint num"><?= e($p['phone']) ?></div><div class="hint">المفتاح: <span class="num" dir="ltr">…<?= e($p['key_hint']) ?></span></div></td>
    <td><span class="pill <?= (int)$p['active'] ? 'delivered' : 'off' ?>"><?= (int)$p['active'] ? ((int)$p['can_order'] ? 'يعرض ويطلب' : 'يعرض فقط') : 'متوقف' ?></span><div class="hint"><?= $p['last_seen'] ? 'آخر اتصال: <span class="num">' . e(substr($p['last_seen'], 0, 16)) . '</span>' : 'لم يتصل بعد' ?></div></td>
    <td><?= (int)$p['n'] ?></td><td><?= money((int)$p['sales'], 'YER') ?></td><td><?= money((int)$p['due'], 'YER') ?><div class="hint"><?= (int)$p['commission'] ?>%</div></td>
    <td class="n"><a class="btn btn-g btn-s" href="<?= aurl('partners', ['edit' => $p['id']]) ?>">تعديل</a>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-g btn-s" name="act" value="key" data-confirm="المفتاح الحالي لـ <?= e($p['name']) ?> سيتوقف فوراً. إنشاء مفتاح جديد؟">مفتاح جديد</button></form></td></tr><?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="6" class="empty">لا يوجد شركاء. أضف أول متجر أو تطبيق تريد أن تظهر فيه منتجاتك.</td></tr><?php endif; ?>
  </tbody></table></div></div>
  <div class="card"><h2>كيف يتم الربط؟</h2>
    <ol style="padding-inline-start:20px;line-height:2"><li>أضف المتجر الشريك هنا، وانسخ مفتاحه.</li><li>أرسل له المفتاح ورابط الدليل، ومبرمجه يكمل الربط.</li><li>تظهر منتجاتك عنده بأسعارها ومخزونها الحالي، وتصلك طلباته في صفحة الطلبات مثل أي طلب، والدفع عند الاستلام.</li></ol>
    <div class="f"><label>رابط الدليل والواجهة</label><code class="num" dir="ltr" style="<?= $box ?>"><?= e(site_url('/partner-api.php')) ?></code></div>
    <p class="hint">المنتجات المخفية أو التي بلا سعر لا تظهر عند الشركاء، ولا تظهر لهم تكلفة الشراء ولا طلبات غيرهم.</p>
  </div>
  <?php if ($hooks): ?><div class="card"><h2>إشعارات لم تصل للشركاء</h2><div class="tbl"><table><thead><tr><th>الشريك</th><th>الطلب</th><th>المحاولات</th><th>الرد</th></tr></thead><tbody>
  <?php foreach ($hooks as $h): ?><tr><td><?= e($h['name']) ?></td><td class="num"><?= e($h['number']) ?></td><td><?= (int)$h['tries'] ?> <?= $h['state'] === 'failed' ? '(توقفت)' : '' ?></td><td class="hint" dir="ltr"><?= e(mb_substr((string)$h['response'], 0, 120)) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div><?php endif; ?>
 </div>
 <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <h2><?= $edit ? 'تعديل الشريك' : 'شريك جديد' ?></h2>
  <div class="f"><label for="name">اسم المتجر أو التطبيق</label><input id="name" type="text" name="name" value="<?= e($edit['name'] ?? '') ?>" required></div>
  <div class="f"><label for="phone">جوال المسؤول (اختياري)</label><input id="phone" type="text" name="phone" value="<?= e($edit['phone'] ?? '') ?>" dir="ltr"></div>
  <div class="f"><label for="commission">عمولة الشريك %</label><input id="commission" type="number" min="0" max="50" name="commission" value="<?= (int)($edit['commission'] ?? 0) ?>">
    <div class="hint">من قيمة المنتجات في الطلبات المسلّمة. تُحسب لك هنا ولا تغيّر سعر العميل. التعديل يسري على الطلبات الجديدة.</div></div>
  <label class="chk"><input type="checkbox" name="can_order" value="1" <?= (int)($edit['can_order'] ?? 1) ? 'checked' : '' ?>> يستطيع إرسال الطلبات (بدونها يعرض المنتجات فقط)</label>
  <label class="chk"><input type="checkbox" name="active" value="1" <?= (int)($edit['active'] ?? 1) ? 'checked' : '' ?>> الربط فعّال</label>
  <div class="f" style="margin-top:10px"><label for="webhook_url">رابط الإشعارات (اختياري، من مبرمج الشريك)</label><input id="webhook_url" type="text" name="webhook_url" value="<?= e($edit['webhook_url'] ?? '') ?>" dir="ltr" placeholder="https://">
    <div class="hint">نرسل إليه كل تغيّر في حالة طلباته.</div></div>
  <?php if ($edit): ?><div class="f"><label>سر توقيع الإشعارات</label><code class="num" dir="ltr" style="<?= $box ?>"><?= e($edit['webhook_secret']) ?></code></div><?php endif; ?>
  <button class="btn btn-o" style="margin-top:10px"><?= $edit ? 'حفظ' : 'إضافة وإنشاء المفتاح' ?></button> <?php if ($edit): ?><a class="btn btn-g" href="<?= aurl('partners') ?>">إلغاء</a><?php endif; ?>
 </form>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
