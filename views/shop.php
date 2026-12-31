<?php require __DIR__ . '/_head.php'; $qs = fn(array $x) => url('shop', array_filter(array_merge(['c' => $f['category'] ?: null, 'q' => $f['q'] ?: null, 'sort' => $f['sort'] ?: null, 'sale' => $f['sale'] ? 1 : null, 'bundle' => $f['bundle'] ? 1 : null], $x), fn($v) => $v !== null && $v !== '')); ?>
<div class="wrap">
  <div class="crumbs"><a href="<?= url() ?>">الرئيسية</a> / <?= e($title) ?></div>
  <div class="shop">
    <aside class="side" aria-label="الأقسام">
      <h3>الأقسام</h3>
      <a href="<?= url('shop') ?>" class="<?= !$f['category'] && !$f['sale'] && !$f['bundle'] ? 'on' : '' ?>">كل المنتجات</a>
      <a href="<?= url('shop', ['sale' => 1]) ?>" class="<?= $f['sale'] ? 'on' : '' ?>">العروض</a>
      <a href="<?= url('shop', ['bundle' => 1]) ?>" class="<?= $f['bundle'] ? 'on' : '' ?>">الباقات</a>
      <?php foreach ($cats as $c): ?>
      <a href="<?= url('shop', ['c' => $c['id']]) ?>" class="<?= $f['category'] == $c['id'] ? 'on' : '' ?>"><?= e($c['name']) ?> <span><?= (int)$c['n'] ?></span></a>
      <?php endforeach; ?>
    </aside>
    <div>
      <div class="bar">
        <h1><?= e($title) ?><?php if ($f['q'] !== ''): ?>: «<?= e($f['q']) ?>»<?php endif; ?></h1>
        <form><input type="hidden" name="p" value="shop">
          <?php foreach (['c' => $f['category'] ?: '', 'q' => $f['q'], 'sale' => $f['sale'] ? 1 : '', 'bundle' => $f['bundle'] ? 1 : ''] as $k => $v) if ($v !== '') echo '<input type="hidden" name="' . $k . '" value="' . e($v) . '">'; ?>
          <label class="sr" for="sort">الترتيب</label>
          <select id="sort" name="sort" onchange="this.form.submit()">
            <option value="">الترتيب: المميز أولاً</option>
            <option value="price_asc" <?= $f['sort'] === 'price_asc' ? 'selected' : '' ?>>السعر: من الأقل</option>
            <option value="price_desc" <?= $f['sort'] === 'price_desc' ? 'selected' : '' ?>>السعر: من الأعلى</option>
            <option value="name" <?= $f['sort'] === 'name' ? 'selected' : '' ?>>الاسم</option>
          </select>
        </form>
      </div>
      <?php if ($intro !== ''): ?><p class="cat-intro"><?= nl2br(e($intro)) ?></p><?php endif; ?>
      <?php if ($products): ?>
        <div class="grid"><?php foreach ($products as $p) require __DIR__ . '/_card.php'; ?></div>
        <?= pager_html($pg, fn($i) => $qs(['page' => $i])) ?>
      <?php else: ?>
        <div class="empty"><b>لم نجد منتجات</b>جرّب كلمة بحث أخرى أو تصفح الأقسام.</div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/_foot.php'; ?>
