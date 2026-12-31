<?php require __DIR__ . '/_head.php'; $sale = on_sale($p); $base = effective_price($p); ?>
<div class="wrap">
  <div class="crumbs"><a href="<?= url() ?>">الرئيسية</a> / <?php if ($cat): ?><a href="<?= url('shop', ['c' => $cat['id']]) ?>"><?= e($cat['name']) ?></a> / <?php endif; ?><?= e($p['name']) ?></div>
  <div class="pdp">
    <div class="gallery">
      <div class="main"><img id="mainImg" src="<?= e(upload_url($images[0]['path'] ?? null)) ?>" alt="<?= e($p['name']) ?>" width="700" height="700" fetchpriority="high"></div>
      <?php if (count($images) > 1): ?>
      <div class="thumbs"><?php foreach ($images as $i => $im): ?><button type="button" class="<?= $i ? '' : 'on' ?>" data-src="<?= e(upload_url($im['path'])) ?>" aria-label="صورة <?= $i + 1 ?>"><img src="<?= e(upload_url($im['path'])) ?>" alt="" loading="lazy"></button><?php endforeach; ?></div>
      <?php endif; ?>
    </div>
    <div>
      <?php if ((int)$p['is_bundle']): ?><span class="pill">باقة</span><?php endif; ?>
      <h1><?= e($p['name']) ?></h1>
      <?php if ($rating['count']): ?><a href="#reviews" class="rating-line"><?= stars($rating['avg']) ?> <b><?= e($rating['avg']) ?></b> <span>(<?= (int)$rating['count'] ?> تقييم)</span></a><?php endif; ?>
      <div class="price" data-base="<?= $base ?>" data-cur="<?= currency() ?>" data-rate="<?= sar_rate() ?>">
        <b id="price"><?= money($base) ?></b>
        <?php if ($sale): ?><s><?= money((int)$p['price']) ?></s><span class="off">وفّر <?= discount_pct($p) ?>%</span><?php endif; ?>
      </div>
      <?php if ($sale && $p['sale_ends']): ?><div class="hint">العرض ينتهي في <?= e(substr($p['sale_ends'], 0, 10)) ?></div><?php endif; ?>
      <div class="stock <?= $avail < 1 ? 'no' : ($avail <= 5 ? 'low' : 'ok') ?>"><?= $avail < 1 ? 'نفدت الكمية' : ($avail <= 5 ? "باقي $avail قطع فقط" : 'متوفر') ?></div>

      <?php if ($bundle): ?>
      <div class="bundle-box"><h3>محتويات الباقة</h3><ul><?php $sumItems = 0; foreach ($bundle as $b): $sumItems += (int)$b['price'] * (int)$b['qty']; ?><li><a href="<?= url('product', ['id' => $b['id']]) ?>"><?= e($b['name']) ?></a> × <?= (int)$b['qty'] ?></li><?php endforeach; ?></ul>
        <?php if ($sumItems > $base): ?><div class="hint">لو اشتريتها منفردة: <s><?= money($sumItems) ?></s>، توفّر <b><?= money($sumItems - $base) ?></b></div><?php endif; ?></div>
      <?php endif; ?>

      <?php if ($avail > 0): ?>
      <form method="post" action="<?= url('cart') ?>" id="addForm">
        <?= csrf_field() ?><input type="hidden" name="act" value="add"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
        <?php foreach ($options as $o): ?>
        <fieldset class="opt" style="border:0;padding:0;margin:0 0 16px"><legend style="font-weight:800;margin-bottom:6px"><?= e($o['name']) ?></legend><div class="vals">
          <?php foreach ($o['values'] as $i => $v): $dis = $v['stock'] !== null && (int)$v['stock'] < 1; ?>
          <label style="margin:0"><input type="radio" name="opt[<?= (int)$o['id'] ?>]" value="<?= (int)$v['id'] ?>" data-diff="<?= (int)$v['price_diff'] ?>" <?= $dis ? 'disabled' : '' ?> required><span class="v"><?= e($v['value']) ?><?php if ((int)$v['price_diff']): ?> <small>(<?= (int)$v['price_diff'] > 0 ? '+' : '−' ?><?= money(abs((int)$v['price_diff'])) ?>)</small><?php endif; ?></span></label>
          <?php endforeach; ?>
        </div></fieldset>
        <?php endforeach; ?>
        <label for="qty">الكمية</label>
        <div class="buy">
          <div class="qty"><button type="button" data-step="-1" aria-label="أنقص">−</button><input id="qty" type="number" name="qty" value="1" min="1" max="<?= $avail ?>"><button type="button" data-step="1" aria-label="زد">+</button></div>
          <button class="btn">أضف للسلة</button>
          <button class="btn btn-o" name="buy" value="1">اشترِ الآن</button>
        </div>
      </form>
      <?php endif; ?>
      <?php if ($avail < 1): ?>
      <form method="post" action="<?= url('notify_me') ?>" class="notify-me"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
        <b>أعلمني عند التوفر</b><div class="hint" style="margin:2px 0 8px">اكتب رقمك ونرسل لك رسالة فور رجوع المنتج.</div>
        <div style="display:flex;gap:8px"><input type="tel" name="phone" class="ltr" style="text-align:right" placeholder="7XXXXXXXX" required value="<?= e(customer()['phone'] ?? '') ?>"><button class="btn btn-o">أعلمني</button></div>
      </form>
      <?php endif; ?>
      <a class="btn btn-wa btn-block" target="_blank" rel="noopener" href="<?= e(wa_link('السلام عليكم، أبغى أطلب: ' . $p['name'])) ?>">اطلب مباشرة عبر الواتساب</a>
      <div class="trust"><div>🚚 توصيل لكل المحافظات</div><div>💵 الدفع عند الاستلام</div><div>↺ استبدال خلال 7 أيام</div></div>
      <?php if (trim((string)$p['description']) !== ''): ?><h2 style="font-size:19px;margin:24px 0 6px">الوصف</h2><div class="desc"><?= e($p['description']) ?></div><?php endif; ?>
    </div>
  </div>
  <?php if ($reviews): ?>
  <section class="blk" id="reviews" style="padding-top:0"><div class="sh"><h2>آراء العملاء</h2></div>
    <div class="reviews"><?php foreach ($reviews as $rv): ?>
      <div class="review"><div class="rh"><b><?= e($rv['name']) ?></b><?= stars((float)$rv['rating']) ?></div><?php if ($rv['body'] !== ''): ?><p><?= e($rv['body']) ?></p><?php endif; ?>
        <?php if ($rv['photo']): ?><img src="<?= e(upload_url($rv['photo'])) ?>" alt="صورة من العميل" loading="lazy"><?php endif; ?><div class="hint num"><?= e(substr($rv['created_at'], 0, 10)) ?></div></div>
    <?php endforeach; ?></div></section>
  <?php endif; ?>
  <?php if ($related): ?>
  <section class="blk" style="padding-top:0"><div class="sh"><h2>منتجات مشابهة</h2></div><div class="grid"><?php foreach (array_slice($related, 0, 4) as $p) require __DIR__ . '/_card.php'; ?></div></section>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/_foot.php'; ?>
