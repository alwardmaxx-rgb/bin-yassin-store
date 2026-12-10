<?php require __DIR__ . '/_head.php'; ?>
<div class="wrap">
  <div class="crumbs"><a href="<?= url() ?>">الرئيسية</a> / <?= e($page['title']) ?></div>
  <article class="prose">
    <h1><?= e($page['title']) ?></h1>
    <?= render_page_body((string)$page['body']) ?>
    <p class="hint">آخر تحديث: <span class="num"><?= e(substr((string)$page['updated_at'], 0, 10)) ?></span></p>
  </article>
</div>
<?php require __DIR__ . '/_foot.php'; ?>
