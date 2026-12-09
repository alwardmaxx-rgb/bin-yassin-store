<?php /** @var array $p */ $sale = on_sale($p); $out = (int)$p['stock'] < 1; ?>
<article class="card">
  <a class="img" href="<?= url('product', ['id' => $p['id']]) ?>">
    <img src="<?= e(upload_url($p['image'] ?? null)) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="400" height="400">
    <?php if ($out): ?><span class="tag out">نفدت الكمية</span>
    <?php elseif ($sale): ?><span class="tag">خصم <?= discount_pct($p) ?>%</span>
    <?php elseif ((int)$p['is_bundle']): ?><span class="tag b">باقة</span><?php endif; ?>
  </a>
  <div class="bd">
    <h3><a href="<?= url('product', ['id' => $p['id']]) ?>"><?= e($p['name']) ?></a></h3>
    <div class="price"><b><?= money(effective_price($p)) ?></b><?php if ($sale): ?><s><?= money((int)$p['price']) ?></s><?php endif; ?></div>
    <?php if (!$out): ?>
      <?php if ((int)val('SELECT COUNT(*) FROM product_options WHERE product_id = ?', [$p['id']])): ?>
        <a class="btn btn-ghost btn-sm btn-block" href="<?= url('product', ['id' => $p['id']]) ?>">اختر الخيارات</a>
      <?php else: ?>
        <form method="post" action="<?= url('cart') ?>"><?= csrf_field() ?><input type="hidden" name="act" value="add"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-block">أضف للسلة</button></form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</article>
