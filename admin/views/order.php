<?php
$actions = '<a class="btn btn-g" href="' . aurl('invoice', ['id' => $o['id']]) . '" target="_blank">طباعة الفاتورة</a>'
  . '<a class="btn btn-g" href="' . e('https://wa.me/' . preg_replace('/\D/', '', (str_starts_with($o['phone'], '7') ? '967' : '') . $o['phone']) . '?text=' . rawurlencode('مرحباً ' . $o['name'] . '، بخصوص طلبك ' . $o['number'] . ' من ' . setting('store_name', 'بن ياسين'))) . '" target="_blank" rel="noopener">مراسلة العميل واتساب</a>';
require __DIR__ . '/_top.php';
$m = fn($v) => money((int)$v, 'YER');
?>
<div class="cols">
  <div>
    <div class="card"><h2>المنتجات <span class="pill <?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></h2>
      <div class="tbl"><table><thead><tr><th>المنتج</th><th>السعر</th><th>الكمية</th><th class="n">الإجمالي</th></tr></thead><tbody>
      <?php foreach ($items as $i): ?><tr><td><b><?= e($i['name']) ?></b><?php if ($i['options']): ?><div class="hint"><?= e($i['options']) ?></div><?php endif; ?></td><td><?= $m($i['price']) ?></td><td><?= (int)$i['qty'] ?></td><td class="n"><?= $m($i['line_total']) ?></td></tr><?php endforeach; ?>
      </tbody><tfoot>
        <tr><td colspan="3">المجموع</td><td class="n"><?= $m($o['subtotal']) ?></td></tr>
        <?php if ($o['discount']): ?><tr><td colspan="3">الخصم (<?= e($o['coupon_code']) ?>)</td><td class="n" style="color:var(--ok)">− <?= $m($o['discount']) ?></td></tr><?php endif; ?>
        <tr><td colspan="3">التوصيل (<?= e($o['zone_name']) ?>)</td><td class="n"><?= $m($o['delivery_fee']) ?></td></tr>
        <tr><td colspan="3"><b>الإجمالي</b></td><td class="n"><b style="font-size:18px"><?= $m($o['total']) ?></b><?php if ($o['currency'] === 'SAR'): ?><div class="hint">اختار العميل الريال السعودي: <?= money((int)$o['total'], 'SAR', (float)$o['rate']) ?> (سعر الصرف <?= e((float)$o['rate']) ?>)</div><?php endif; ?></td></tr>
      </tfoot></table></div>
    </div>
    <div class="card"><h2>العميل والتوصيل</h2>
      <div class="g2">
        <div><label>الاسم</label><?= e($o['name']) ?><?= $cust ? ' <span class="pill">عميل مسجل</span>' : '' ?></div>
        <div><label>الجوال</label><span class="num"><?= e($o['phone']) ?></span></div>
        <div><label><?= $o['delivery_type'] === 'pickup' ? 'الاستلام' : 'المنطقة' ?></label><?= $o['delivery_type'] === 'pickup' ? 'من الفرع: ' . e($branch['name'] ?? '—') : e($o['zone_name']) ?><?= $o['source'] === 'pos' ? ' <span class="pill">نقطة البيع</span>' : ($o['source'] === 'app' ? ' <span class="pill">من التطبيق</span>' : '') ?><?= $partner ? ' <span class="pill">من المتجر الشريك: ' . e($partner['name']) . '</span> <span class="hint num">' . e($partner['ref']) . '</span>' : '' ?></div>
        <div><label>العنوان</label><?= e($o['address']) ?></div>
      </div>
      <?php if ($o['notes']): ?><div style="margin-top:10px"><label>ملاحظات العميل</label><?= nl2br(e($o['notes'])) ?></div><?php endif; ?>
    </div>
    <?php if ($o['receipt_path']): ?>
    <div class="card receipt"><h2>إيصال التحويل <a class="btn btn-g btn-s" target="_blank" href="<?= aurl('receipt', ['id' => $o['id']]) ?>">فتح بالحجم الكامل</a></h2><img src="<?= aurl('receipt', ['id' => $o['id']]) ?>" alt="إيصال التحويل" loading="lazy"></div>
    <?php endif; ?>
  </div>
  <aside>
    <form class="card" method="post"><?= csrf_field() ?>
      <h2>تحديث الطلب</h2>
      <div class="f"><label for="status">حالة الطلب</label><select id="status" name="status" <?= $o['status'] === 'cancelled' ? 'disabled' : '' ?>><?php foreach (ORDER_STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><div class="hint">عند الإلغاء تُرجع الكميات إلى المخزون تلقائياً.</div></div>
      <div class="f"><label for="ps">حالة الدفع</label><select id="ps" name="payment_status"><?php foreach (PAYMENT_STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= $o['payment_status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><div class="hint">طريقة الدفع: <?= e(PAYMENT_METHODS[$o['payment']] ?? '') ?></div></div>
      <?php if ($o['source'] !== 'pos' && $o['delivery_type'] !== 'pickup'): ?>
      <div class="f"><label for="courier">المندوب</label><select id="courier" name="courier_id"><option value="">— بدون —</option><?php foreach ($couriers as $cr): ?><option value="<?= (int)$cr['id'] ?>" <?= (int)$o['courier_id'] === (int)$cr['id'] ? 'selected' : '' ?>><?= e($cr['name']) ?></option><?php endforeach; ?></select>
        <div class="hint"><?= $couriers ? 'تعيين المندوب ينقل الطلب إلى «مع المندوب».' : 'أضف المناديب من «الموظفون والصلاحيات» بدور «مندوب توصيل».' ?></div></div>
      <?php endif; ?>
      <?php if ($o['collected'] !== null): ?><div class="hint" style="margin-bottom:10px">المبلغ المحصّل: <b><?= money((int)$o['collected'], 'YER') ?></b> <?= (int)$o['settled'] ? '(تمت التسوية)' : '(لم تتم التسوية)' ?></div><?php endif; ?>
      <div class="f"><label for="note">ملاحظة داخلية (اختياري)</label><textarea id="note" name="note" style="min-height:70px"></textarea></div>
      <button class="btn btn-o" style="width:100%">حفظ</button>
    </form>
    <?php if ($dlv || ($dapps && $o['source'] !== 'pos' && $o['delivery_type'] !== 'pickup' && !in_array($o['status'], ['delivered', 'cancelled'], true))): ?>
    <div class="card" id="dlv"><h2>تطبيق التوصيل<?php if ($dlv): ?> <span class="pill <?= ['error' => 'cancelled', 'failed' => 'cancelled', 'delivered' => 'delivered', 'picked_up' => 'shipping'][$dlv['state']] ?? 'confirmed' ?>"><?= e(DELIVERY_STATES[$dlv['state']]) ?></span><?php endif; ?></h2>
      <?php if ($dlv): ?>
      <div><b><?= e($dlv['app']) ?></b><?php if ($dlv['ext_ref']): ?> <span class="hint">رقمه عندهم: <span class="num"><?= e($dlv['ext_ref']) ?></span></span><?php endif; ?></div>
      <?php if ($dlv['driver_name'] || $dlv['driver_phone']): ?><div>المندوب: <?= e($dlv['driver_name']) ?> <span class="num"><?= e($dlv['driver_phone']) ?></span></div><?php endif; ?>
      <?php if ($dlv['tracking_url']): ?><div><a style="color:var(--o);font-weight:800" target="_blank" rel="noopener noreferrer" href="<?= e($dlv['tracking_url']) ?>">تتبّع المندوب</a></div><?php endif; ?>
      <?php if ($dlv['reason']): ?><div class="hint">السبب: <?= e($dlv['reason']) ?></div><?php endif; ?>
      <?php if ($dlv['last_error']): ?><div class="hint" style="color:var(--err)"><?= e($dlv['last_error']) ?></div><?php endif; ?>
      <?php endif; ?>
      <?php if (!in_array($o['status'], ['delivered', 'cancelled'], true) && ($dlv['state'] ?? '') !== 'delivered'): ?>
      <form method="post" style="margin-top:10px"><?= csrf_field() ?>
        <?php if ($dlv && in_array($dlv['state'], ['queued', 'error'], true)): ?><button class="btn btn-o btn-s" name="act" value="dlv_retry">إعادة الإرسال</button><?php endif; ?>
        <?php if ($dlv): ?><button class="btn btn-d btn-s" name="act" value="dlv_cancel" data-confirm="سحب الطلب من <?= e($dlv['app']) ?>؟">سحب الطلب</button><?php endif; ?>
        <?php if (!$dlv || $dlv['state'] === 'failed'): ?>
        <div class="f" style="margin-top:8px"><label for="dapp">أرسل الطلب إلى</label><select id="dapp" name="app_id"><?php foreach ($dapps as $da): ?><option value="<?= (int)$da['id'] ?>"><?= e($da['name']) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-o" style="width:100%" name="act" value="dlv_assign">إرسال إلى تطبيق التوصيل</button>
        <?php endif; ?>
      </form>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="card"><h2>سجل الطلب</h2><div class="log">
      <?php foreach ($log as $l): ?><div><b><?= e(status_label((string)$l['status'])) ?></b> <?= e($l['note']) ?><small class="num"><?= e(substr($l['created_at'], 0, 16)) ?><?= $l['admin'] ? ' | ' . e($l['admin']) : '' ?></small></div><?php endforeach; ?>
    </div></div>
  </aside>
</div>
<?php require __DIR__ . '/_bot.php'; ?>
