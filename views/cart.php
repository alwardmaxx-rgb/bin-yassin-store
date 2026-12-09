<?php require __DIR__ . '/_head.php'; ?>
<div class="wrap">
  <div class="crumbs"><a href="<?= url() ?>">الرئيسية</a> / السلة</div>
  <?php if (!$s['lines']): ?>
    <div class="empty" style="margin:30px 0 60px"><b>سلتك فارغة</b>تصفح المنتجات وأضف ما يعجبك.<br><br><a class="btn btn-o" href="<?= url('shop') ?>">تسوّق الآن</a></div>
  <?php else: ?>
  <div class="two">
    <div class="panel">
      <h2>سلة المشتريات (<?= cart_count() ?>)</h2>
      <form method="post" id="cartForm"><?= csrf_field() ?><input type="hidden" name="act" value="update">
        <?php foreach ($s['lines'] as $l): ?>
        <div class="line">
          <a href="<?= url('product', ['id' => $l['product']['id']]) ?>"><img src="<?= e(upload_url($l['image'])) ?>" alt="" loading="lazy"></a>
          <div><h3><a href="<?= url('product', ['id' => $l['product']['id']]) ?>"><?= e($l['product']['name']) ?></a></h3>
            <?php if ($l['options']): ?><div class="o"><?= e($l['options']) ?></div><?php endif; ?>
            <div class="o"><?= money($l['unit']) ?> للقطعة</div></div>
          <div class="r">
            <div class="qty"><button type="button" data-step="-1" aria-label="أنقص">−</button><input type="number" name="qty[<?= e($l['key']) ?>]" value="<?= $l['qty'] ?>" min="0" max="<?= $l['avail'] ?>" aria-label="الكمية" data-autosubmit><button type="button" data-step="1" aria-label="زد">+</button></div>
            <b><?= money($l['total']) ?></b>
            <button class="link-btn" form="rm-<?= e(md5($l['key'])) ?>">حذف</button>
          </div>
        </div>
        <?php endforeach; ?>
        <button class="btn btn-ghost btn-sm" style="margin-top:10px">تحديث السلة</button>
      </form>
      <?php foreach ($s['lines'] as $l): ?><form method="post" id="rm-<?= e(md5($l['key'])) ?>" hidden><?= csrf_field() ?><input type="hidden" name="act" value="remove"><input type="hidden" name="key" value="<?= e($l['key']) ?>"></form><?php endforeach; ?>
    </div>
    <aside class="panel sticky">
      <h2>ملخص الطلب</h2>
      <?php if ($s['free_over'] > 0): $left = $s['free_over'] - ($s['subtotal'] - $s['discount']); ?>
      <div class="free-bar"><?= $left > 0 ? 'أضف ' . money($left) . ' واحصل على توصيل مجاني' : '🎉 طلبك مؤهل للتوصيل المجاني' ?><i><b style="width:<?= min(100, (int)(($s['subtotal'] - $s['discount']) * 100 / $s['free_over'])) ?>%"></b></i></div>
      <?php endif; ?>
      <div class="sum"><span>المجموع</span><b><?= money($s['subtotal']) ?></b></div>
      <?php if ($s['discount']): ?><div class="sum"><span>الخصم (<?= e($s['coupon']['code']) ?>)</span><b class="d">− <?= money($s['discount']) ?></b></div><?php endif; ?>
      <div class="sum"><span>التوصيل</span><span class="hint" style="margin:0">يُحسب حسب المنطقة</span></div>
      <div class="sum t"><span>الإجمالي</span><span><?= money($s['subtotal'] - $s['discount']) ?></span></div>
      <form method="post" class="coupon"><?= csrf_field() ?><input type="hidden" name="act" value="coupon">
        <label class="sr" for="code">كوبون الخصم</label>
        <input id="code" type="text" name="code" placeholder="كوبون الخصم" value="<?= e($_SESSION['coupon'] ?? '') ?>">
        <button class="btn btn-ghost btn-sm"><?= !empty($_SESSION['coupon']) ? 'تحديث' : 'تطبيق' ?></button>
      </form>
      <a class="btn btn-o btn-block" style="margin-top:14px" href="<?= url('checkout') ?>">إتمام الطلب</a>
      <a class="btn btn-ghost btn-block" style="margin-top:8px" href="<?= url('shop') ?>">متابعة التسوق</a>
    </aside>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/_foot.php'; ?>
