<?php require __DIR__ . '/_head.php'; $icons = ['🍳', '🧽', '📦', '🍽️', '🎁', '🧺', '🔪', '☕']; ?>
<section class="hero">
  <div class="wrap">
    <div>
      <h1><?= e(setting('hero_title', 'بيتك أسهل')) ?><br><span><?= e(setting('hero_title2', 'مع بن ياسين')) ?></span></h1>
      <p><?= e(setting('hero_text', 'أدوات المطبخ والتنظيف والتخزين والتقديم، بجودة تدوم وأسعار تناسبك، وتوصل لباب بيتك.')) ?></p>
      <div class="ctas">
        <a class="btn btn-o" href="<?= url('shop') ?>">تسوّق الآن</a>
        <a class="btn btn-ghost" href="<?= url('shop', ['sale' => 1]) ?>">شوف العروض</a>
      </div>
    </div>
    <div class="hero-art" aria-hidden="true"><span class="disc"></span><span class="slash"></span><span class="slash2"></span><img src="<?= asset('assets/img/logo-dark.png') ?>" alt=""><div class="stage" data-three="<?= e(asset('assets/vendor/three.module.min.js')) ?>"></div></div>
  </div>
</section>
<div class="perks"><div class="wrap">
  <div class="perk"><i>🚚</i><div><b>توصيل سريع</b><span>لكل المحافظات</span></div></div>
  <div class="perk"><i>💵</i><div><b>ادفع عند الاستلام</b><span>أو حوّل عبر المحفظة</span></div></div>
  <div class="perk"><i>↺</i><div><b>استبدال خلال 7 أيام</b><span>بدون تعقيد</span></div></div>
  <div class="perk"><i>✓</i><div><b>جودة مضمونة</b><span>منتجات مختارة بعناية</span></div></div>
</div></div>

<?php if ($cats): ?>
<section class="blk"><div class="wrap">
  <div class="sh"><h2>تسوّق حسب القسم</h2><a href="<?= url('shop') ?>">كل المنتجات ←</a></div>
  <div class="cats">
    <?php foreach ($cats as $i => $c): ?>
    <a class="cat" href="<?= url('shop', ['c' => $c['id']]) ?>"><span class="ic" aria-hidden="true"><?= $icons[$i % count($icons)] ?></span><?= e($c['name']) ?><small><?= (int)$c['n'] ?> منتج</small></a>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if ($sale): ?>
<section class="blk" style="padding-top:0"><div class="wrap">
  <div class="sh"><h2>عروض لفترة محدودة</h2><a href="<?= url('shop', ['sale' => 1]) ?>">كل العروض ←</a></div>
  <div class="grid"><?php foreach ($sale as $p) require __DIR__ . '/_card.php'; ?></div>
</div></section>
<?php endif; ?>

<?php if (setting('promo_code', '') !== ''): ?>
<section class="blk" style="padding-top:0"><div class="wrap">
  <div class="promo">
    <div><h3><?= e(setting('promo_title', 'خصم على أول طلب')) ?></h3><p><?= e(setting('promo_text', 'استخدم الكود عند إتمام الطلب')) ?></p></div>
    <span class="code ltr"><?= e(setting('promo_code')) ?></span>
  </div>
</div></section>
<?php endif; ?>

<?php if ($bundles): ?>
<section class="blk" style="padding-top:0"><div class="wrap">
  <div class="sh"><h2>باقات جاهزة توفّر عليك</h2><a href="<?= url('shop', ['bundle' => 1]) ?>">كل الباقات ←</a></div>
  <div class="grid"><?php foreach ($bundles as $p) require __DIR__ . '/_card.php'; ?></div>
</div></section>
<?php endif; ?>

<section class="blk" style="padding-top:0"><div class="wrap">
  <div class="sh"><h2><?= $featured ? 'الأكثر طلباً' : 'وصل حديثاً' ?></h2><a href="<?= url('shop') ?>">المزيد ←</a></div>
  <?php $list = $featured ?: $latest; if (count($list) > 4) $list = array_slice($list, 0, intdiv(count($list), 4) * 4); if ($list): ?>
  <div class="grid"><?php foreach ($list as $p) require __DIR__ . '/_card.php'; ?></div>
  <?php else: ?><div class="empty"><b>لا توجد منتجات بعد</b>أضف منتجاتك من لوحة التحكم.</div><?php endif; ?>
</div></section>
<script type="module" src="<?= asset('assets/js/hero3d.js') ?>"></script>
<?php require __DIR__ . '/_foot.php'; ?>
