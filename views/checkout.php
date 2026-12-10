<?php require __DIR__ . '/_head.php'; $cu = customer(); ?>
<div class="wrap">
  <div class="crumbs"><a href="<?= url('cart') ?>">السلة</a> / إتمام الطلب</div>
  <form method="post" enctype="multipart/form-data" class="two" id="checkout" data-capture="<?= e(url('capture')) ?>">
    <?= csrf_field() ?>
    <div>
      <?php if ($errors): ?><ul class="errs"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if (!$cu): ?><div class="flash flash-warn" style="margin-bottom:14px">عندك حساب؟ <a href="<?= url('login') ?>" style="text-decoration:underline">سجّل الدخول</a> لتعبئة بياناتك تلقائياً، أو أكمل كزائر.</div><?php endif; ?>
      <div class="panel" style="margin-bottom:16px">
        <h2>بيانات التوصيل</h2>
        <div class="field"><label for="name">الاسم الكامل</label><input id="name" type="text" name="name" value="<?= e($old['name']) ?>" required autocomplete="name"></div>
        <div class="field"><label for="phone">رقم الجوال</label><input id="phone" type="tel" name="phone" value="<?= e($old['phone']) ?>" required inputmode="tel" autocomplete="tel" class="ltr" style="text-align:right" placeholder="7XXXXXXXX"></div>
        <?php if (otp_required()): ?>
        <div class="field otp" id="otpBox" data-url="<?= e(url('otp')) ?>">
          <label for="otp_code">رمز التحقق</label>
          <div style="display:flex;gap:8px"><input id="otp_code" type="text" name="otp_code" inputmode="numeric" maxlength="4" class="ltr" style="text-align:center;letter-spacing:6px;max-width:150px" placeholder="----" autocomplete="one-time-code"><button type="button" class="btn btn-ghost btn-sm" id="otpSend">أرسل رمز التحقق</button></div>
          <div class="hint" id="otpMsg">للتأكد من رقمك نرسل لك رمزاً من 4 أرقام.</div>
        </div>
        <?php endif; ?>
        <?php if ($branches): ?>
        <div class="field"><label>طريقة الاستلام</label>
          <div class="pay" style="grid-template-columns:1fr 1fr">
            <label><input type="radio" name="delivery_type" value="delivery" <?= $old['delivery_type'] !== 'pickup' ? 'checked' : '' ?>><span><b>توصيل للبيت</b><small>حسب المنطقة</small></span></label>
            <label><input type="radio" name="delivery_type" value="pickup" <?= $old['delivery_type'] === 'pickup' ? 'checked' : '' ?>><span><b>استلام من الفرع</b><small>بدون رسوم توصيل</small></span></label>
          </div></div>
        <div class="field" id="branchBox" <?= $old['delivery_type'] === 'pickup' ? '' : 'hidden' ?>><label for="branch_id">الفرع</label>
          <select id="branch_id" name="branch_id"><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)$old['branch_id'] === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?><?= $b['address'] ? ' (' . e($b['address']) . ')' : '' ?></option><?php endforeach; ?></select></div>
        <?php endif; ?>
        <div class="field" id="zoneBox" <?= $old['delivery_type'] === 'pickup' ? 'hidden' : '' ?>><label for="zone_id">منطقة التوصيل</label>
          <select id="zone_id" name="zone_id" required>
            <option value="">اختر المنطقة</option>
            <?php foreach ($zones as $z): ?><option value="<?= (int)$z['id'] ?>" data-fee="<?= (int)$z['fee'] ?>" data-name="<?= e($z['name']) ?>" <?= (int)$old['zone_id'] === (int)$z['id'] ? 'selected' : '' ?>><?= e($z['name']) ?> (<?= (int)$z['fee'] ? money((int)$z['fee']) : 'مجاني' ?>)</option><?php endforeach; ?>
          </select></div>
        <div class="field" id="addrBox"><label for="address">العنوان بالتفصيل</label><textarea id="address" name="address" <?= $old['delivery_type'] === 'pickup' ? '' : 'required' ?> placeholder="الحي، الشارع، أقرب معلم"><?= e($old['address']) ?></textarea></div>
        <div class="field" style="margin:0"><label for="notes">ملاحظات (اختياري)</label><textarea id="notes" name="notes" style="min-height:60px" placeholder="وقت مناسب للتوصيل، أو أي ملاحظة"><?= e($old['notes']) ?></textarea></div>
      </div>
      <div class="panel">
        <h2>طريقة الدفع</h2>
        <div class="pay">
          <?php $desc = ['cod' => 'ادفع نقداً للمندوب عند استلام الطلب.', 'transfer' => 'حوّل المبلغ ثم ارفع صورة الإيصال.', 'whatsapp' => 'يُحفظ طلبك ونرسل تفاصيله إلى واتساب المتجر لتأكيده.'];
          foreach ($methods as $k => $lbl): ?>
          <label><input type="radio" name="payment" value="<?= $k ?>" <?= $old['payment'] === $k ? 'checked' : '' ?>><span><b><?= e($lbl) ?></b><small><?= e($desc[$k]) ?></small></span></label>
          <?php endforeach; ?>
        </div>
        <div id="transferBox" <?= $old['payment'] === 'transfer' ? '' : 'hidden' ?>>
          <div class="wallets"><b>حسابات التحويل:</b>
<?= e(setting('wallets', "الكريمي: ...\nجوالي: ...\nون كاش: ...")) ?></div>
          <div class="field" style="margin-top:12px"><label for="receipt">صورة إيصال التحويل</label><input id="receipt" type="file" name="receipt" accept="image/jpeg,image/png,image/webp"><div class="hint">بعد مراجعة الإيصال نؤكد طلبك.</div></div>
        </div>
      </div>
    </div>
    <aside class="panel sticky" id="totals" data-net="<?= $s['subtotal'] - $s['discount'] ?>" data-pts="<?= $s['points_used'] ? $s['points_discount'] : 0 ?>" data-free="<?= (int)$s['free_over'] ?>" data-cur="<?= currency() ?>" data-rate="<?= sar_rate() ?>">
      <h2>طلبك</h2>
      <?php foreach ($s['lines'] as $l): ?>
      <div class="mini"><img src="<?= e(upload_url($l['image'])) ?>" alt=""><span><?= e($l['product']['name']) ?> <small class="hint">× <?= $l['qty'] ?><?= $l['options'] ? '، ' . e($l['options']) : '' ?></small></span><b><?= money($l['total']) ?></b></div>
      <?php endforeach; ?>
      <div class="sum" style="margin-top:8px"><span>المجموع</span><b><?= money($s['subtotal']) ?></b></div>
      <?php if ($s['discount']): ?><div class="sum"><span>الخصم (<?= e($s['coupon']['code']) ?>)</span><b class="d">− <?= money($s['discount']) ?></b></div><?php endif; ?>
      <?php if ($s['points_avail'] > 0): ?>
      <label class="points-use"><input type="checkbox" name="use_points" value="1" id="usePoints" <?= $old['use_points'] ? 'checked' : '' ?> data-disc="<?= $s['points_avail'] * point_value() ?>"> استخدم <?= (int)$s['points_avail'] ?> نقطة (خصم <?= money($s['points_avail'] * point_value()) ?>)</label>
      <?php endif; ?>
      <div class="sum"><span>التوصيل <span id="zoneName"><?= $s['zone'] ? '(' . e($s['zone']['name']) . ')' : '' ?></span></span><b id="feeVal"><?= $s['zone'] ? ($s['fee'] ? money($s['fee']) : 'مجاني') : 'اختر المنطقة' ?></b></div>
      <div class="sum t"><span>الإجمالي</span><span id="totalVal"><?= money($s['total']) ?></span></div>
      <?php if (currency() === 'SAR'): ?><div class="hint">المبلغ بالريال اليمني: <?= money($s['total'], 'YER') ?></div><?php endif; ?>
      <button class="btn btn-o btn-block" style="margin-top:14px">تأكيد الطلب</button>
      <div class="hint" style="text-align:center;margin-top:8px"><?= e(setting('security_note', 'لا نطلب أبداً بيانات البطاقة أو رمز التحقق عبر الهاتف أو الواتساب.')) ?></div>
    </aside>
  </form>
</div>
<?php require __DIR__ . '/_foot.php'; ?>
