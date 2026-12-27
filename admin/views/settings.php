<?php require __DIR__ . '/_top.php';
$s = fn($k, $d = '') => e(setting($k, $d));
$t = function ($k, $l, $d = '', $h = '') use ($s) { echo '<div class="f"><label for="' . $k . '">' . e($l) . '</label><input id="' . $k . '" type="text" name="' . $k . '" value="' . $s($k, $d) . '">' . ($h ? '<div class="hint">' . e($h) . '</div>' : '') . '</div>'; };
?>
<form method="post"><?= csrf_field() ?>
<div class="cols">
  <div>
    <div class="card"><h2>المتجر</h2>
      <div class="g2"><?php $t('store_name', 'اسم المتجر', 'بن ياسين'); $t('tagline', 'الشعار النصي', 'بيتك أسهل'); ?></div>
      <?php $t('site_url', 'رابط الموقع الكامل', '', 'مثل https://binyasinhome.com، يُستخدم في خريطة الموقع وروابط المشاركة. اتركه فارغاً ليُكتشف تلقائياً.'); ?>
      <?php $t('meta_description', 'وصف المتجر لمحركات البحث', 'متجر بن ياسين للأدوات المنزلية: أدوات المطبخ والتنظيف والتخزين والتقديم بأفضل الأسعار.'); $t('topbar_text', 'نص الشريط العلوي', 'توصيل لجميع المحافظات | الدفع عند الاستلام'); ?>
    </div>
    <div class="card"><h2>الواجهة الرئيسية</h2>
      <div class="g2"><?php $t('hero_title', 'العنوان (السطر الأول)', 'بيتك أسهل'); $t('hero_title2', 'العنوان (السطر الثاني، برتقالي)', 'مع بن ياسين'); ?></div>
      <?php $t('hero_text', 'النص تحت العنوان', 'أدوات المطبخ والتنظيف والتخزين والتقديم، بجودة تدوم وأسعار تناسبك، وتوصل لباب بيتك.'); ?>
      <div class="g3"><?php $t('promo_title', 'عنوان شريط العرض', 'خصم على أول طلب'); $t('promo_text', 'نص شريط العرض', 'استخدم الكود عند إتمام الطلب'); $t('promo_code', 'كود العرض', '', 'اتركه فارغاً لإخفاء الشريط'); ?></div>
    </div>
    <div class="card"><h2>الدفع والتحويل</h2>
      <label class="chk"><input type="checkbox" name="pay_cod" value="1" <?= setting('pay_cod', '1') === '1' ? 'checked' : '' ?>> الدفع عند الاستلام</label>
      <label class="chk"><input type="checkbox" name="pay_transfer" value="1" <?= setting('pay_transfer', '1') === '1' ? 'checked' : '' ?>> التحويل عبر محفظة أو بنك (مع رفع الإيصال)</label>
      <label class="chk"><input type="checkbox" name="pay_whatsapp" value="1" <?= setting('pay_whatsapp', '1') === '1' ? 'checked' : '' ?>> إرسال الطلب إلى الواتساب</label>
      <div class="f" style="margin-top:10px"><label for="wallets">حسابات التحويل (تظهر للعميل)</label><textarea id="wallets" name="wallets"><?= $s('wallets', "الكريمي: ...\nجوالي: ...\nون كاش: ...") ?></textarea><div class="hint">اكتب كل حساب في سطر: اسم المحفظة أو البنك، الاسم، والرقم.</div></div>
    </div>
  </div>
  <div>
    <div class="card"><h2>العملة والتوصيل</h2>
      <?php $t('sar_rate', 'سعر صرف الريال السعودي (كم ريال يمني = 1 ر.س)', '140', 'تُخزّن كل الأسعار بالريال اليمني، وتُحوّل للريال السعودي بهذا السعر. حدّثه عند تغير الصرف.'); ?>
      <div class="f"><label for="default_currency">العملة الافتراضية</label><select id="default_currency" name="default_currency"><option value="YER">ريال يمني</option><option value="SAR" <?= setting('default_currency', 'YER') === 'SAR' ? 'selected' : '' ?>>ريال سعودي</option></select></div>
      <?php $t('free_shipping_over', 'توصيل مجاني للطلبات فوق (ر.ي)', '0', 'اكتب 0 لإيقافه'); $t('low_stock', 'تنبيه المخزون المنخفض عند', '5'); ?>
    </div>
    <div class="card"><h2>أرقام التواصل</h2>
      <?php $t('whatsapp', 'رقم الواتساب بالصيغة الدولية', '967785566941', 'بدون + أو أصفار في البداية. تصل إليه طلبات الواتساب.'); $t('phone_main', 'الرقم العام', '785566940'); $t('phone_orders', 'الطلبات', '785566941'); $t('phone_service', 'خدمة العملاء', '785566942'); $t('phone_complaints', 'الشكاوى', '785566943'); $t('phone_payments', 'الدفع والفواتير', '785566944'); $t('phone_returns', 'المرتجعات', '785566945'); ?>
    </div>
    <div class="card"><h2>نقاط الولاء</h2>
      <label class="chk"><input type="checkbox" name="points_enabled" value="1" <?= setting('points_enabled', '0') === '1' ? 'checked' : '' ?>> تفعيل نقاط الولاء للعملاء المسجلين</label>
      <div class="g2"><?php $t('points_per_1000', 'نقاط لكل 1,000 ر.ي', '10'); $t('point_value', 'قيمة النقطة (ر.ي)', '10'); ?></div>
      <div class="g2"><?php $t('points_min', 'أقل رصيد للاستخدام', '100'); $t('points_max_pct', 'أقصى خصم بالنقاط من الطلب %', '50'); ?></div>
      <div class="hint">مثال الإعدادات الافتراضية: طلب بـ 20,000 ر.ي يعطي 200 نقطة = 2,000 ر.ي خصم في طلب قادم (عائد 10%). تُضاف النقاط بعد تسليم الطلب، وتُسحب إذا أُلغي.</div>
    </div>
    <div class="card" id="tg"><h2>تنبيهات الطلبات على تيليجرام</h2>
      <label class="chk"><input type="checkbox" name="tg_notify" value="1" <?= setting('tg_notify', '1') === '1' ? 'checked' : '' ?>> أرسل رسالة مع كل طلب جديد</label>
      <?php $t('tg_token', 'رمز البوت (Bot Token)', '', 'من @BotFather في تيليجرام: أرسل /newbot واتبع الخطوات، ثم انسخ الرمز هنا.'); $t('tg_chat_id', 'رقم المحادثة (Chat ID)', '', 'أرسل أي رسالة لبوتك، ثم أرسل رسالة لـ @userinfobot ليعطيك رقمك. لمجموعة: أضف البوت للمجموعة.'); ?>
      <button class="btn btn-g btn-s" name="act" value="tg_test" formnovalidate>احفظ ثم أرسل رسالة تجريبية</button>
      <div class="hint">احفظ الإعدادات أولاً، ثم اضغط زر الرسالة التجريبية.</div>
    </div>
    <div class="card"><h2>الفوتر</h2>
      <div class="f"><label for="footer_about">نبذة عن المتجر</label><textarea id="footer_about" name="footer_about" style="min-height:80px"><?= $s('footer_about', 'متجر بن ياسين للأدوات المنزلية. كل ما يحتاجه بيتك من أدوات المطبخ والتنظيف والتخزين بجودة عالية وأسعار مناسبة.') ?></textarea></div>
      <?php $t('security_note', 'التنبيه الأمني', 'لا نطلب أبداً بيانات البطاقة أو رمز التحقق عبر الهاتف أو الواتساب.'); ?>
    </div>
  </div>
</div>
<button class="btn btn-o">حفظ الإعدادات</button>
</form>
<?php require __DIR__ . '/_bot.php'; ?>
