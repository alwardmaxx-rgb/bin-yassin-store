<?php require __DIR__ . '/_top.php';
$s = fn($k, $d = '') => e(setting($k, $d));
$mode = setting('sms_mode', 'off');
$on = fn($k, $d = '0') => setting($k, $d) === '1' ? 'checked' : '';
$msgLabels = ['new' => 'عند استلام الطلب', 'confirmed' => 'عند التأكيد', 'shipping' => 'مع المندوب', 'delivered' => 'عند التسليم', 'cancelled' => 'عند الإلغاء', 'otp' => 'رمز التحقق', 'abandoned' => 'تذكير السلة المتروكة', 'restock' => 'رجوع المنتج للتوفر'];
$defOn = ['new' => '1', 'confirmed' => '0', 'preparing' => '0', 'shipping' => '1', 'delivered' => '1', 'cancelled' => '1'];
?>
<form method="post"><?= csrf_field() ?>
<div class="cols">
 <div>
  <div class="card"><h2>مزود الرسائل (SMS أو واتساب)</h2>
    <div class="f"><label for="sms_mode">طريقة الإرسال</label>
      <select id="sms_mode" name="sms_mode">
        <option value="off" <?= $mode === 'off' ? 'selected' : '' ?>>متوقف</option>
        <option value="log" <?= $mode === 'log' ? 'selected' : '' ?>>تجريبي: تُحفظ في السجل بدون إرسال</option>
        <option value="http" <?= $mode === 'http' ? 'selected' : '' ?>>مزود رسائل SMS أو واتساب عبر رابط HTTP</option>
        <option value="wa_cloud" <?= $mode === 'wa_cloud' ? 'selected' : '' ?>>واتساب الأعمال الرسمي (WhatsApp Cloud API)</option>
      </select>
      <div class="hint">ابدأ بالوضع التجريبي لتجرب كل شيء، ثم اختر مزودك بعد التعاقد.</div></div>
    <fieldset class="opt-group" data-mode="http"><legend><b>مزود عبر HTTP</b></legend>
      <p class="hint">يعمل مع أغلب مزودي الرسائل في اليمن والخليج. انسخ رابط الإرسال من توثيق المزود، وضع مكان الرقم <b dir="ltr">{to}</b> (دولي 967…) أو <b dir="ltr">{to_local}</b> (7…)، ومكان النص <b dir="ltr">{message}</b>.</p>
      <div class="f"><label for="sms_url">رابط الإرسال</label><input id="sms_url" type="text" name="sms_url" value="<?= $s('sms_url') ?>" dir="ltr" placeholder="https://api.provider.com/send?user=USER&amp;pass=PASS&amp;to={to}&amp;msg={message}"></div>
      <div class="g2">
        <div class="f"><label for="sms_method">الطريقة</label><select id="sms_method" name="sms_method"><option>GET</option><option <?= setting('sms_method') === 'POST' ? 'selected' : '' ?>>POST</option></select></div>
        <div class="f"><label for="sms_content_type">صيغة الجسم (POST)</label><select id="sms_content_type" name="sms_content_type"><option value="form">Form</option><option value="json" <?= setting('sms_content_type') === 'json' ? 'selected' : '' ?>>JSON</option></select></div>
      </div>
      <div class="f"><label for="sms_body">جسم الطلب (POST فقط)</label><textarea id="sms_body" name="sms_body" dir="ltr" style="min-height:70px" placeholder='{"to":"{to}","text":"{message}"}'><?= $s('sms_body') ?></textarea></div>
      <div class="f"><label for="sms_headers">ترويسات إضافية (سطر لكل ترويسة)</label><textarea id="sms_headers" name="sms_headers" dir="ltr" style="min-height:50px" placeholder="Authorization: Bearer XXXXX"><?= $s('sms_headers') ?></textarea></div>
      <div class="f"><label for="sms_success">نص يدل على نجاح الإرسال (اختياري)</label><input id="sms_success" type="text" name="sms_success" value="<?= $s('sms_success') ?>" dir="ltr" placeholder="success"></div>
    </fieldset>
    <fieldset class="opt-group" data-mode="wa_cloud"><legend><b>واتساب الأعمال الرسمي</b></legend>
      <p class="hint">من Meta for Developers: أنشئ تطبيق WhatsApp، وانسخ رمز الوصول ومعرّف رقم الهاتف. لإرسال رسائل للعملاء خارج نافذة 24 ساعة، أنشئ قالباً معتمداً فيه متغير واحد واكتب اسمه.</p>
      <div class="f"><label for="wa_token">رمز الوصول (Access Token)</label><input id="wa_token" type="password" name="wa_token" value="<?= $s('wa_token') ?>" dir="ltr" autocomplete="off"></div>
      <div class="g3">
        <div class="f"><label for="wa_phone_id">Phone Number ID</label><input id="wa_phone_id" type="text" name="wa_phone_id" value="<?= $s('wa_phone_id') ?>" dir="ltr"></div>
        <div class="f"><label for="wa_template">اسم القالب</label><input id="wa_template" type="text" name="wa_template" value="<?= $s('wa_template') ?>" dir="ltr"></div>
        <div class="f"><label for="wa_lang">لغة القالب</label><input id="wa_lang" type="text" name="wa_lang" value="<?= $s('wa_lang', 'ar') ?>" dir="ltr"></div>
      </div>
      <p class="hint">رمز التحقق له قالب مستقل: أنشئه في Meta من فئة «المصادقة» (Authentication) بزر «نسخ الرمز»، واكتب اسمه هنا. نص الرسالة تحدده Meta.</p>
      <div class="g2">
        <div class="f"><label for="wa_otp_template">اسم قالب رمز التحقق</label><input id="wa_otp_template" type="text" name="wa_otp_template" value="<?= $s('wa_otp_template') ?>" dir="ltr" placeholder="otp_code"></div>
        <div class="f"><label for="wa_otp_lang">لغة قالب رمز التحقق</label><input id="wa_otp_lang" type="text" name="wa_otp_lang" value="<?= $s('wa_otp_lang', 'ar') ?>" dir="ltr"></div>
      </div>
    </fieldset>
    <div class="g2" style="align-items:end">
      <div class="f"><label for="test_phone">تجربة: أرسل رسالة إلى</label><input id="test_phone" type="text" name="test_phone" dir="ltr" placeholder="7XXXXXXXX"></div>
      <div class="f"><button class="btn btn-g" name="act" value="test_msg">احفظ وأرسل رسالة تجريبية</button>
        <button class="btn btn-g" name="act" value="test_otp">احفظ وأرسل رمزاً تجريبياً</button></div>
    </div>
  </div>

  <div class="card"><h2>نصوص الرسائل</h2>
    <p class="hint" style="margin-top:-6px">المتغيرات: {name} الاسم، {number} رقم الطلب، {total} الإجمالي، {store} اسم المتجر، {phone} رقم خدمة العملاء، {link} الرابط، {code} الرمز، {product} المنتج.</p>
    <?php foreach ($msgLabels as $k => $l): ?>
    <div class="f"><label for="msg_<?= $k ?>" style="display:flex;justify-content:space-between;gap:8px"><span><?= e($l) ?></span>
      <?php if (isset($defOn[$k])): ?><span class="chk" style="margin:0;font-weight:600"><input type="checkbox" name="msg_on_<?= $k ?>" value="1" <?= $on('msg_on_' . $k, $defOn[$k]) ?>> مفعّلة</span><?php endif; ?></label>
      <textarea id="msg_<?= $k ?>" name="msg_<?= $k ?>" style="min-height:56px"><?= e(msg_template($k)) ?></textarea></div>
    <?php endforeach; ?>
  </div>
 </div>
 <div>
  <div class="card" id="sitt"><h2>المساعد الذكي «ست البيت»</h2>
    <label class="chk"><input type="checkbox" name="sitt_on" value="1" <?= $on('sitt_on', '1') ?>> أظهر ست البيت في المتجر</label>
    <p class="hint">البحث بالكتابة والصوت يعمل بدون مفتاح. البحث بالصور والكاميرا وفهم الكلام الحر يحتاج مفتاح Google Gemini، وله خطة مجانية.</p>
    <div class="f"><label for="gemini_key">مفتاح Gemini</label><input id="gemini_key" type="password" name="gemini_key" value="<?= $s('gemini_key') ?>" dir="ltr" autocomplete="off">
      <div class="hint">أنشئه من <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">Google AI Studio</a> والصقه هنا. في الخطة المجانية قد تستخدم Google الرسائل والصور لتحسين خدماتها.</div></div>
    <div class="f"><label for="sitt_daily">أقصى عدد رسائل ذكية في اليوم</label><input id="sitt_daily" type="number" min="1" name="sitt_daily" value="<?= $s('sitt_daily', '300') ?>">
      <div class="hint">بعده تكمل ست البيت بالبحث العادي حتى اليوم التالي.</div></div>
    <button class="btn btn-g btn-s" name="act" value="test_ai">احفظ وجرّب المفتاح</button>
  </div>
  <div class="card"><h2>رمز التحقق عند الطلب (OTP)</h2>
    <label class="chk"><input type="checkbox" name="otp_enabled" value="1" <?= $on('otp_enabled') ?>> اطلب رمز تحقق من جوال العميل قبل تأكيد الطلب</label>
    <p class="hint">يقلل الطلبات الوهمية والأرقام الخاطئة. يعمل فقط عندما يكون مزود الرسائل مفعّلاً.</p>
  </div>
  <div class="card"><h2>السلة المتروكة</h2>
    <label class="chk"><input type="checkbox" name="abandoned_auto" value="1" <?= $on('abandoned_auto') ?>> أرسل تذكيراً تلقائياً</label>
    <div class="f"><label for="abandoned_hours">بعد كم ساعة؟</label><input id="abandoned_hours" type="number" min="1" name="abandoned_hours" value="<?= $s('abandoned_hours', '3') ?>"></div>
    <p class="hint">يحتاج تفعيل المهام التلقائية (Cron) في الأسفل.</p>
  </div>
  <div class="card" id="api"><h2>ربط نظام المبيعات (API)</h2>
    <label class="chk"><input type="checkbox" name="api_enabled" value="1" <?= $on('api_enabled') ?>> تفعيل واجهة الربط</label>
    <div class="f"><label>الرابط</label><code class="num" style="display:block;background:var(--bg);padding:8px;border-radius:8px;white-space:normal;overflow-wrap:anywhere"><?= e(site_url('/api.php')) ?></code></div>
    <div class="f"><label>الرمز السري</label><code class="num" style="display:block;background:var(--bg);padding:8px;border-radius:8px;white-space:normal;overflow-wrap:anywhere"><?= setting('api_token') ? e(setting('api_token')) : 'لم يُنشأ بعد' ?></code></div>
    <button class="btn btn-g btn-s" name="act" value="api_token" data-confirm="إنشاء رمز جديد يوقف الرمز القديم. متابعة؟">إنشاء رمز جديد</button>
    <p class="hint" style="margin-top:8px">أعطِ الرابط والرمز لمبرمج نظام المبيعات، وتوثيق الواجهة في ملف README بالمستودع: قراءة المنتجات، وتحديث المخزون، وجلب طلبات المتجر.</p>
  </div>
  <div class="card"><h2>قياس الإعلانات</h2>
    <div class="f"><label for="meta_pixel">Meta Pixel ID (فيسبوك وإنستغرام)</label><input id="meta_pixel" type="text" name="meta_pixel" value="<?= $s('meta_pixel') ?>" dir="ltr" placeholder="123456789012345"></div>
    <div class="f"><label for="ga4_id">Google Analytics 4</label><input id="ga4_id" type="text" name="ga4_id" value="<?= $s('ga4_id') ?>" dir="ltr" placeholder="G-XXXXXXXXXX"></div>
    <p class="hint">يُسجَّل تلقائياً: مشاهدة المنتج، والإضافة للسلة، وبدء الطلب، والشراء بقيمته.</p>
  </div>
  <div class="card" id="cron"><h2>المهام التلقائية (Cron)</h2>
    <p class="hint">تشغّل النسخ الاحتياطي اليومي وتذكير السلات المتروكة. في cPanel افتح «Cron Jobs» وأضف مهمة كل 30 دقيقة بهذا الأمر:</p>
    <code class="num" style="display:block;background:var(--bg);padding:8px;border-radius:8px;white-space:normal;overflow-wrap:anywhere;font-size:12px">wget -q -O /dev/null "<?= e(site_url('/cron.php?key=' . setting('cron_key'))) ?>"</code>
    <button class="btn btn-g btn-s" name="act" value="cron_key" style="margin-top:8px">مفتاح جديد</button>
    <?php if ($lr = setting('cron_last', '')): ?><div class="hint">آخر تشغيل: <span class="num"><?= e($lr) ?></span></div><?php endif; ?>
  </div>
 </div>
</div>
<button class="btn btn-o">حفظ إعدادات الربط</button>
</form>
<?php require __DIR__ . '/_bot.php'; ?>
