<?php $actions = $pg ? '<a class="btn btn-g" target="_blank" href="' . url('page', ['s' => $pg['slug']]) . '">عرض في المتجر ↗</a>' : ''; require __DIR__ . '/_top.php'; ?>
<form method="post" class="form-cols"><?= csrf_field() ?>
  <div class="card">
    <div class="f"><label for="title">العنوان</label><input id="title" type="text" name="title" value="<?= e($pg['title'] ?? '') ?>" required></div>
    <?php if (!$pg): ?><div class="f"><label for="slug">الرابط بالإنجليزية (اختياري)</label><input id="slug" type="text" name="slug" dir="ltr" placeholder="مثل: wholesale"></div><?php endif; ?>
    <div class="f"><label for="body">المحتوى</label><textarea id="body" name="body" style="min-height:420px;line-height:1.9"><?= e($pg['body'] ?? '') ?></textarea>
      <div class="hint">للتنسيق: اكتب <b>## </b> في بداية السطر ليصبح عنواناً، و<b>- </b> في بدايته ليصبح نقطة في قائمة، واترك سطراً فارغاً بين الفقرات.</div></div>
  </div>
  <aside>
    <div class="card"><h2>النشر</h2>
      <label class="chk"><input type="checkbox" name="active" value="1" <?= (int)($pg['active'] ?? 1) ? 'checked' : '' ?>> ظاهرة في المتجر</label>
      <div class="f" style="margin-top:10px"><label for="sort">الترتيب في الفوتر</label><input id="sort" type="number" name="sort" value="<?= (int)($pg['sort'] ?? 10) ?>"></div>
      <button class="btn btn-o" style="width:100%">حفظ الصفحة</button>
    </div>
    <?php if ($pg && !$core): ?><div class="card"><button class="btn btn-d" style="width:100%" name="act" value="delete" data-confirm="حذف الصفحة نهائياً؟">حذف الصفحة</button></div><?php endif; ?>
  </aside>
</form>
<?php require __DIR__ . '/_bot.php'; ?>
