<?php require __DIR__ . '/_top.php';
$v = fn($k, $d = '') => e($edit[$k] ?? $d);
$saved = !empty($edit['id']) && !empty($edit['access_key']);
$mode = $edit['mode'] ?? 'page';
$have = array_column($items, 'name');
$sug = array_diff(['توصيل ون', 'تساهيل'], $have);
$name = $edit['name'] ?? (in_array(input('add'), $sug, true) ? input('add') : '');
?>
<?php if (!$items || $sug): ?>
<div class="card"><h2>أضف تطبيقاً</h2>
  <p class="hint" style="margin-top:-6px">أضف الشركة، ثم أرسل لها الرابط. بعدها يظهر لها كل طلب تسنده إليها، وتحدّث حالته بنفسها، وترى ذلك هنا.</p>
  <?php foreach ($sug as $sn): ?><a class="btn btn-g btn-s" href="<?= aurl('delivery_apps', ['add' => $sn]) ?>#form">+ <?= e($sn) ?></a> <?php endforeach; ?>
  <a class="btn btn-g btn-s" href="<?= aurl('delivery_apps') ?>#form">+ تطبيق آخر</a>
</div>
<?php endif; ?>
<div class="cols">
 <div>
  <div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>التطبيق</th><th>طريقة الربط</th><th>الإسناد</th><th>مبالغ عندهم لك</th><th></th></tr></thead><tbody>
  <?php foreach ($items as $a): $ow = delivery_owed((int)$a['id']); ?>
  <tr><td><b><?= e($a['name']) ?></b> <?php if (!(int)$a['active']): ?><span class="pill off">متوقف</span><?php endif; ?><div class="hint num"><?= e($a['phone']) ?></div></td>
    <td><?= ['page' => 'صفحة طلبات', 'api' => 'API', 'push' => 'Webhook'][$a['mode']] ?? '' ?></td>
    <td><?= $a['auto_on'] === 'manual' ? 'يدوي' : 'تلقائي' ?></td>
    <td><b style="color:<?= $ow['s'] ? 'var(--o)' : 'inherit' ?>"><?= money((int)$ow['s'], 'YER') ?></b> <span class="hint">(<?= (int)$ow['n'] ?> طلب)</span></td>
    <td class="n"><?php if ($ow['n']): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-o btn-s" name="act" value="settle" data-confirm="هل استلمت من <?= e($a['name']) ?> مبلغ <?= e(money((int)$ow['s'], 'YER')) ?>؟">استلمت المبلغ</button></form><?php endif; ?>
      <a class="btn btn-g btn-s" href="<?= aurl('delivery_apps', ['edit' => $a['id']]) ?>">إعداد</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="5" class="empty">لم تربط أي تطبيق توصيل بعد.</td></tr><?php endif; ?>
  </tbody></table></div></div>

  <?php if ($saved): $link = site_url('/delivery.php?k=' . $edit['access_key']); ?>
  <div class="card" id="share"><h2>أرسل هذا إلى <?= e($edit['name']) ?></h2>
    <?php if (!(int)$edit['active']): ?><div class="flash flash-warn">الربط متوقف، فلن يفتح الرابط حتى تفعّله.</div><?php endif; ?>
    <?php if ($mode === 'page'): ?>
    <div class="f"><label for="dlink">رابط صفحة الطلبات</label><div class="copy"><input id="dlink" type="text" readonly value="<?= e($link) ?>"><button type="button" class="btn btn-o btn-s" data-copy="dlink">نسخ</button></div></div>
    <a class="btn btn-g btn-s" target="_blank" rel="noopener noreferrer" href="<?= e($link) ?>">فتح الصفحة</a>
    <?php if ($edit['phone']): ?><a class="btn btn-g btn-s" target="_blank" rel="noopener noreferrer" href="https://wa.me/<?= e(intl_phone($edit['phone'])) ?>?text=<?= e(rawurlencode('طلبات ' . setting('store_name', 'بن ياسين') . ' المطلوب توصيلها تظهر هنا: ' . $link)) ?>">إرساله واتساب</a><?php endif; ?>
    <?php else: ?>
    <div class="f"><button type="button" class="btn btn-o" data-copy="ddoc">نسخ تعليمات الربط للمبرمج</button></div>
    <details><summary class="hint" style="cursor:pointer">عرض التعليمات</summary><textarea id="ddoc" readonly dir="auto" style="min-height:320px;font-size:13px;margin-top:8px"><?= e(delivery_dev_doc($edit)) ?></textarea></details>
    <?php endif; ?>
    <p class="hint">فيه مفتاح سري: من يملكه يرى أسماء عملائك وعناوينهم في الطلبات المسندة إلى هذه الشركة. أرسله للشركة فقط، وإن تسرّب فأنشئ غيره.</p>
    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
      <button class="btn btn-g btn-s" name="act" value="key" data-confirm="الرابط والمفتاح القديمان سيتوقفان فوراً. متابعة؟">إنشاء رابط ومفتاح جديدين</button>
      <button class="btn btn-d btn-s" name="act" value="delete" data-confirm="حذف <?= e($edit['name']) ?>؟">حذف التطبيق</button></form>
  </div>
  <?php endif; ?>
 </div>

 <form class="card" method="post" id="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <h2><?= $saved ? 'إعداد ' . e($edit['name']) : 'تطبيق جديد' ?></h2>
  <div class="g2"><div class="f"><label for="dname">اسم التطبيق أو الشركة</label><input id="dname" type="text" name="name" value="<?= e($name) ?>" required></div>
    <div class="f"><label for="dphone">رقم التواصل (اختياري)</label><input id="dphone" type="text" name="phone" value="<?= $v('phone') ?>" dir="ltr"></div></div>
  <div class="f"><label for="dlv_mode">طريقة الربط</label><select id="dlv_mode" name="mode"><?php foreach (DELIVERY_MODES as $k => $l): ?><option value="<?= $k ?>" <?= $mode === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <div class="hint">ابدأ بصفحة الطلبات، فهي تعمل فوراً من أي جوال. وإن كان لدى الشركة مبرمج، فاختر API أو Webhook ليظهر الطلب داخل تطبيقهم.</div></div>
  <div class="f"><label for="auto_on">متى يظهر الطلب عندهم؟</label><select id="auto_on" name="auto_on"><?php foreach (DELIVERY_AUTO as $k => $l): ?><option value="<?= $k ?>" <?= ($edit['auto_on'] ?? 'manual') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <div class="hint">التلقائي لا يرسل طلبات الاستلام من الفرع، ولا التحويلات قبل مراجعة إيصالها. إن فعّلته لأكثر من تطبيق، فالأقدم إضافةً يأخذ الطلب.</div></div>
  <div class="f"><label for="pickup_address">عنوان استلام الطلبات من المتجر</label><input id="pickup_address" type="text" name="pickup_address" value="<?= $v('pickup_address') ?>"></div>
  <fieldset class="opt-group" data-mode="push"><legend><b>إرسال الطلب إلى التطبيق</b></legend>
    <p class="hint">خذ هذه البيانات من مبرمج الشركة.</p>
    <div class="f"><label for="push_url">رابط استقبال الطلبات</label><input id="push_url" type="text" name="push_url" value="<?= $v('push_url') ?>" dir="ltr" placeholder="https://"></div>
    <div class="f"><label for="push_headers">ترويسات إضافية (سطر لكل ترويسة)</label><textarea id="push_headers" name="push_headers" dir="ltr" style="min-height:50px" placeholder="Authorization: Bearer XXXXX"><?= $v('push_headers') ?></textarea></div>
    <details <?= !empty($edit['push_body']) || !empty($edit['cancel_url']) || ($edit['push_type'] ?? '') === 'form' ? 'open' : '' ?>><summary class="hint" style="cursor:pointer">إن كان للتطبيق صيغة خاصة به</summary>
      <div class="f" style="margin-top:8px"><label for="push_type">نوع البيانات</label><select id="push_type" name="push_type"><option value="json">JSON</option><option value="form" <?= ($edit['push_type'] ?? '') === 'form' ? 'selected' : '' ?>>Form</option></select></div>
      <div class="f"><label for="push_body">جسم الطلب (اتركه فارغاً لصيغتنا)</label><textarea id="push_body" name="push_body" dir="ltr" placeholder='{"ref":"{number}","name":"{name}","phone":"{phone}","address":"{area} {address}","cod":{due}}'><?= $v('push_body') ?></textarea>
        <div class="hint" dir="ltr" style="text-align:left">{number} {name} {phone} {phone_local} {area} {address} {notes} {items} {items_count} {due} {total} {delivery_fee} {store} {store_phone} {store_address}</div></div>
      <div class="f"><label for="cancel_url">رابط إلغاء الطلب عندهم (اختياري)</label><input id="cancel_url" type="text" name="cancel_url" value="<?= $v('cancel_url') ?>" dir="ltr" placeholder="https://.../orders/{ref}/cancel"></div>
    </details>
    <button class="btn btn-g btn-s" name="act" value="test" style="margin-top:8px">احفظ وأرسل طلباً تجريبياً</button>
  </fieldset>
  <fieldset class="opt-group" data-mode="api push"><legend><b>أسماء الحالات عندهم (اختياري)</b></legend>
    <div class="f"><label for="status_map">سطر لكل حالة: حالتهم = حالتنا</label><textarea id="status_map" name="status_map" dir="ltr" style="min-height:60px" placeholder="order_finished = delivered"><?= $v('status_map') ?></textarea>
      <div class="hint">حالاتنا: <span dir="ltr">accepted, picked_up, delivered, failed</span>. الأسماء الشائعة مثل completed معروفة تلقائياً.</div></div>
  </fieldset>
  <label class="chk"><input type="checkbox" name="active" value="1" <?= (int)($edit['active'] ?? 1) ? 'checked' : '' ?>> الربط مفعّل</label>
  <button class="btn btn-o" style="margin-top:10px">حفظ</button>
  <?php if ($saved): ?><a class="btn btn-g" href="<?= aurl('delivery_apps') ?>">إلغاء</a><?php endif; ?>
 </form>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
