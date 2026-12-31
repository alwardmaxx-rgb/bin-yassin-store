<?php /* نافذة «ست البيت»: مساعد التسوق. الردود من inc/assistant.php */
$sitt_ai = sitt_ai_on();
$sitt_img = asset('assets/img/sitt-albait.svg');
$sitt_cats = array_filter(categories(), fn($c) => (int)$c['n'] > 0);
usort($sitt_cats, fn($a, $b) => $b['n'] <=> $a['n']);
?>
<link rel="stylesheet" href="<?= asset('assets/css/assistant.css') ?>">
<button type="button" class="sitt-fab" id="sittFab" aria-haspopup="dialog" aria-controls="sitt" aria-expanded="false" aria-label="ست البيت، مساعدة التسوق">
  <img src="<?= $sitt_img ?>" alt="" width="64" height="64"><span class="sitt-tag" aria-hidden="true">ست البيت</span>
</button>
<section class="sitt" id="sitt" role="dialog" aria-modal="true" aria-labelledby="sittT" hidden
  data-url="<?= e(url('assistant')) ?>" data-cart="<?= e(url('cart')) ?>" data-csrf="<?= e(csrf_token()) ?>" data-img="<?= $sitt_img ?>"
  data-hi="أهلاً بك في بيتك! أنا ست البيت. اكتب لي<?= $sitt_ai ? ' أو تكلم أو أرسل صورة' : ' أو تكلم' ?>، وأنا أطلّع لك المنتج المناسب من متجرنا.">
  <header>
    <img src="<?= $sitt_img ?>" alt="" width="52" height="52">
    <div><h2 id="sittT">ست البيت</h2><p>مساعدتك في التسوق</p></div>
    <button type="button" class="sitt-clear" id="sittClear">مسح المحادثة</button>
    <button type="button" class="sitt-x" id="sittX" aria-label="إغلاق"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
  </header>
  <div class="sitt-log" id="sittLog" role="log" aria-live="polite" tabindex="0" aria-label="المحادثة"></div>
  <div class="sitt-chips" id="sittChips">
    <button type="button">فكرة هدية</button>
    <button type="button">العروض</button>
    <?php foreach (array_slice($sitt_cats, 0, 5) as $c): ?><button type="button"><?= e($c['name']) ?></button><?php endforeach; ?>
  </div>
  <form class="sitt-form" id="sittForm">
    <div class="sitt-row">
      <label class="sr" for="sittQ">رسالتك</label>
      <input id="sittQ" type="text" maxlength="400" autocomplete="off" enterkeyhint="send" placeholder="اكتب رسالتك هنا…">
      <button type="submit" class="sitt-send" aria-label="إرسال"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 3L3 10.5l7 3.5 3.5 7z"/></svg></button>
    </div>
    <div class="sitt-tools">
      <button type="button" id="sittMic" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11.5a6.5 6.5 0 0 0 13 0M12 18v3"/></svg><span>تكلم</span></button>
      <?php if ($sitt_ai): ?>
      <button type="button" id="sittCam"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h3.5L9 5.5h6L16.5 8H20v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg><span>كاميرا</span></button>
      <button type="button" id="sittPic"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="M4 17l5-4 3.5 3 3-2.5 5 4"/></svg><span>المعرض</span></button>
      <input type="file" id="sittFile" accept="image/*" hidden><input type="file" id="sittShot" accept="image/*" capture="environment" hidden>
      <?php endif; ?>
    </div>
    <p class="sitt-note">الأسعار من المتجر.<?= $sitt_ai ? ' الرسائل والصور تعالجها خدمة Google، فلا ترسل بيانات شخصية.' : '' ?> للاستفسار: <a href="<?= e(wa_link('السلام عليكم، أبغى أستفسر عن منتج')) ?>" target="_blank" rel="noopener">واتساب</a></p>
  </form>
  <?php if ($sitt_ai): ?>
  <div class="sitt-cam" id="sittCamBox" hidden>
    <video id="sittVid" playsinline muted></video>
    <div><button type="button" id="sittSnap">التقط الصورة</button><button type="button" id="sittCamX">إلغاء</button></div>
  </div>
  <?php endif; ?>
</section>
<script src="<?= asset('assets/js/assistant.js') ?>" defer></script>
