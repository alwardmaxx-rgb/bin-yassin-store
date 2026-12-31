<?php require __DIR__ . '/_top.php';
$s = fn($k, $d = '') => e(setting($k, $d));
$gv = setting('google_verify', '') !== '';
$row = function (bool $ok, string $t, string $todo = '', string $href = '') {
    echo '<div style="padding:7px 0;border-bottom:1px solid var(--line)"><span class="pill ' . ($ok ? 'paid' : 'review') . '">' . ($ok ? 'جاهز' : 'ناقص') . '</span> ' . e($t);
    if (!$ok && $todo !== '') echo '<div class="hint">' . e($todo) . ($href !== '' ? ' <a href="' . e($href) . '">افتحها</a>' : '') . '</div>';
    echo '</div>';
};
?>
<style>.card li a,.card .hint a{color:var(--o);font-weight:800;text-decoration:underline}</style>
<form method="post"><?= csrf_field() ?>
<div class="cols">
 <div>
  <div class="card" id="google"><h2>جوجل مشرفي المواقع (Google Search Console) <span class="pill <?= $gv ? 'paid' : 'review' ?>"><?= $gv ? 'الرمز مضاف' : 'غير مربوط' ?></span></h2>
    <ol style="margin:0 0 12px;padding-right:20px;line-height:1.9">
      <li>افتح <a href="https://search.google.com/search-console/welcome" target="_blank" rel="noopener">Google Search Console</a> بحساب جوجل الخاص بك.</li>
      <li>اختر «بادئة عنوان <bdi>URL</bdi>» <bdi>(URL prefix)</bdi>، واكتب: <code dir="ltr"><?= e(site_url('/')) ?></code></li>
      <li>من طرق التحقق اختر «علامة <bdi>HTML</bdi>» <bdi>(HTML tag)</bdi>، وانسخ الوسم والصقه هنا، ثم احفظ.</li>
      <li>ارجع إلى جوجل واضغط «تحقق» <bdi>(Verify)</bdi>.</li>
      <li>من قائمة «خرائط الموقع» <bdi>(Sitemaps)</bdi> أضف: <code dir="ltr">sitemap.php</code></li>
    </ol>
    <div class="f"><label for="google_verify">وسم أو رمز التحقق من جوجل</label><input id="google_verify" type="text" name="google_verify" value="<?= $s('google_verify') ?>" dir="ltr" autocomplete="off" placeholder='&lt;meta name="google-site-verification" content="..."&gt;'>
      <div class="hint">اتركه هنا بعد التحقق، فحذفه يلغي الربط.</div></div>
    <button class="btn btn-o">حفظ</button>
  </div>
  <div class="card"><h2>Bing (يفيد في Copilot وبعض مواقع الذكاء)</h2>
    <p class="hint">افتح <a href="https://www.bing.com/webmasters" target="_blank" rel="noopener">Bing Webmaster Tools</a>. أسهل طريقة أن تستورد الموقع من Google Search Console بعد ربطه، فلا تحتاج رمزاً. أو الصق وسم التحقق هنا.</p>
    <div class="f"><label for="bing_verify">وسم أو رمز التحقق من Bing (اختياري)</label><input id="bing_verify" type="text" name="bing_verify" value="<?= $s('bing_verify') ?>" dir="ltr" autocomplete="off" placeholder='&lt;meta name="msvalidate.01" content="..."&gt;'></div>
  </div>
  <div class="card"><h2>عنوان المتجر في نتائج البحث</h2>
    <div class="f"><label for="seo_title">العنوان</label><input id="seo_title" type="text" name="seo_title" value="<?= $s('seo_title') ?>" maxlength="120" placeholder="<?= e(seo_home_title()) ?>">
      <div class="hint">اتركه فارغاً ليُستخدم العنوان المقترح. الوصف تحته من <a href="<?= aurl('settings') ?>">الإعدادات</a>.</div></div>
  </div>
 </div>
 <div>
  <div class="card"><h2>معلومات المتجر</h2>
    <p class="hint">تظهر للزبائن، وتقرؤها جوجل ومواقع الذكاء عند السؤال عن متجر في مدينتك. اكتب المعلومات الحقيقية فقط.</p>
    <div class="f"><label for="store_city">المدينة</label><input id="store_city" type="text" name="store_city" value="<?= $s('store_city') ?>" placeholder="مثل: صنعاء"></div>
    <div class="f"><label for="store_address">عنوان المحل</label><input id="store_address" type="text" name="store_address" value="<?= $s('store_address') ?>" placeholder="الشارع والحي وأقرب معلم"></div>
    <div class="f"><label for="store_hours">أوقات الدوام</label><input id="store_hours" type="text" name="store_hours" value="<?= $s('store_hours') ?>" placeholder="مثل: يومياً من 9 صباحاً إلى 10 مساءً"></div>
    <div class="f"><label for="social_links">روابط حساباتك وموقعك على خرائط جوجل</label><textarea id="social_links" name="social_links" dir="ltr" placeholder="https://www.instagram.com/..."><?= $s('social_links') ?></textarea><div class="hint">رابط في كل سطر.</div></div>
  </div>
  <div class="card"><h2>جاهزية المتجر</h2>
    <?php
    $row($gv, 'رمز جوجل مضاف', 'اتبع الخطوات في مربع جوجل مشرفي المواقع.');
    $row(setting('store_city', '') !== '' && setting('store_address', '') !== '', 'المدينة وعنوان المحل', 'اكتبهما في مربع معلومات المتجر.');
    $row($st['zones'] > 0, 'مناطق التوصيل ورسومها', 'أضف مناطق التوصيل، فهي تظهر في الصفحة الرئيسية.', aurl('zones'));
    $row($st['total'] > 0 && !$st['noimg'], 'صور المنتجات', $st['total'] ? "{$st['noimg']} من {$st['total']} منتج بلا صورة." : 'لا توجد منتجات.', aurl('products'));
    $row($st['total'] > 0 && !$st['nodesc'], 'أوصاف المنتجات', $st['total'] ? "{$st['nodesc']} من {$st['total']} منتج بلا وصف." : 'لا توجد منتجات.', aurl('products'));
    ?>
    <p class="hint">ترتيب النتائج تقرره جوجل ومواقع الذكاء، ولا يمكن حجز المركز الأول. يساعدك أيضاً ملف المحل على <a href="https://business.google.com/" target="_blank" rel="noopener">خرائط جوجل</a> وتقييمات زبائنك الحقيقية.</p>
  </div>
 </div>
</div>
<button class="btn btn-o">حفظ</button>
</form>
<?php require __DIR__ . '/_bot.php'; ?>
