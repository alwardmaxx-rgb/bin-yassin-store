# تطبيق متجر بن ياسين (أندرويد وآيفون)

تطبيق Flutter يعرض منتجات المتجر ويستقبل الطلبات مباشرة من `https://binyasinhome.com`. الأسعار والخصومات والتوصيل كلها تُحسب في المتجر، فأي تعديل في لوحة التحكم يظهر في التطبيق دون تحديثه.

- معرّف التطبيق في المتجرين: `com.binyasinhome.app`. **لا يمكن تغييره بعد أول رفع.**
- الإصدار الحالي: `1.0.0+1`
- يعمل على أندرويد 7 فأحدث، وآيفون iOS 15 فأحدث.

> التطبيق يحتاج الملف `app-api.php` على الموقع. إن ظهرت رسالة تعذّر الاتصال فتأكد أولاً أن هذا الرابط يفتح ويعرض بيانات:
> https://binyasinhome.com/app-api.php?r=config

---

## 1. تجهيز الكمبيوتر (ويندوز، مرة واحدة)

1. ثبّت [Android Studio](https://developer.android.com/studio)، وافتحه مرة واحدة حتى يكمل تنزيل أدواته.
2. من Android Studio: `More Actions` ثم `SDK Manager` ثم `SDK Tools`، وفعّل **Android SDK Command-line Tools** واضغط `Apply`.
3. ثبّت [Flutter](https://docs.flutter.dev/install) الإصدار **3.50.4** أو أحدث.
4. افتح PowerShell ونفّذ:

```powershell
flutter doctor --android-licenses
flutter doctor
```

يجب أن تظهر علامة ✓ أمام Flutter وأمام Android toolchain. تجاهل أي ملاحظة عن Visual Studio، فهي لبرامج ويندوز.

ضع المشروع في مسار قصير بالإنجليزية بلا مسافات، مثل `C:\dev\binyasin`، لأن أدوات أندرويد قد تفشل مع المسارات العربية.

## 2. التجربة على جوالك

من داخل مجلد المشروع (الذي فيه `pubspec.yaml`):

```powershell
flutter pub get
flutter run
```

فعّل قبلها "تصحيح USB" من خيارات المطوّر في الجوال ووصّله بالكمبيوتر. ولعمل ملف تثبّته بنفسك على أي جوال:

```powershell
flutter build apk --release
```

الناتج: `build\app\outputs\flutter-apk\app-release.apk`

## 3. مفتاح التوقيع (مرة واحدة، مهم جداً)

جوجل بلاي لا تقبل إلا نسخة موقّعة بمفتاحك. أنشئه مرة واحدة:

```powershell
& "C:\Program Files\Android\Android Studio\jbr\bin\keytool.exe" -genkeypair -v -keystore "$env:USERPROFILE\binyasin-upload.jks" -storetype PKCS12 -keyalg RSA -keysize 2048 -validity 10000 -alias upload
```

سيطلب كلمة مرور وبعض البيانات. ثم أنشئ الملف `android\key.properties` بهذا المحتوى (بالشرطة `/` لا `\`):

```properties
storeFile=C:/Users/اسمك/binyasin-upload.jks
storePassword=كلمة-المرور
keyAlias=upload
keyPassword=كلمة-المرور
```

- إن كان اسم المستخدم في ويندوز بالعربية فضع ملف المفتاح في مسار إنجليزي مثل `C:/keys/binyasin-upload.jks`.
- احتفظ بنسخة من ملف `.jks` وكلمة مروره في مكان آمن خارج الكمبيوتر.
- لا ترسلهما لأحد ولا ترفعهما إلى GitHub. المشروع مضبوط ليتجاهلهما.

## 4. نسخة جوجل بلاي

```powershell
flutter build appbundle --release
```

الناتج الذي ترفعه: `build\app\outputs\bundle\release\app-release.aab`

إن ظهر تنبيه أن النسخة "موقّعة للتجربة" فملف `key.properties` غير موجود في مكانه.

## 5. نسخة الآيفون

لا يمكن بناء تطبيق آيفون على ويندوز، فأبل تشترط برنامج Xcode وهو لا يعمل إلا على Mac. أمامك طريقتان، وكلتاهما تحتاج عضوية [Apple Developer](https://developer.apple.com/programs/) (99 دولاراً في السنة).

### أ. عندك جهاز Mac

تحتاج Xcode 26 أو أحدث.

```bash
flutter pub get
open ios/Runner.xcworkspace
```

في Xcode اختر `Runner` ثم `Signing & Capabilities`، وحدد فريقك في `Team`. ثم:

```bash
flutter build ipa --release
```

ارفع الملف الناتج في `build/ios/ipa` ببرنامج **Transporter** من متجر أبل.

### ب. بلا جهاز Mac، عن طريق Codemagic

يبني النسخة على Mac سحابي ويرفعها إلى أبل. الحساب الشخصي فيه [250 دقيقة مجانية كل شهر](https://docs.codemagic.io/billing/pricing/). ملف الإعداد `codemagic.yaml` جاهز في مستودع المتجر.

1. في [App Store Connect](https://appstoreconnect.apple.com) أنشئ التطبيق بالمعرّف `com.binyasinhome.app`.
2. من `Users and Access` ثم `Integrations` أنشئ مفتاح API بصلاحية `App Manager`، ونزّل ملف `.p8` (يُنزَّل مرة واحدة فقط).
3. سجّل في [Codemagic](https://codemagic.io) بحساب GitHub وأضف مستودع المتجر.
4. في إعدادات Codemagic أضف مفتاح App Store Connect وسمّه `binyasin`.
5. من `Code signing identities` أنشئ شهادة `Apple Distribution`، ثم ارفعها في التبويب نفسه، وأضف ملف التوزيع (Provisioning profile) من نوع App Store. [الشرح الرسمي](https://docs.codemagic.io/yaml-code-signing/signing-ios/).
6. شغّل `بن ياسين آيفون`، وتظهر النسخة بعدها في App Store Connect تحت TestFlight.

## 6. رفع إصدار جديد لاحقاً

غيّر السطر `version` في `pubspec.yaml` قبل كل رفع، مثل `1.0.1+2`. الرقم بعد `+` يجب أن يزيد في كل مرة.

---

## مجلدات المشروع

| المجلد | محتواه |
|---|---|
| `lib/core` | الاتصال بالمتجر، حالة التطبيق، الألوان |
| `lib/screens` | الشاشات |
| `lib/widgets` | العناصر المشتركة مثل بطاقة المنتج |
| `test` | الاختبارات، وتشغيلها بالأمر `flutter test` |

لتجربة التطبيق على نسخة أخرى من المتجر: `flutter run --dart-define=API_BASE=https://example.com`

إجابات نماذج المتجرين ونصوص صفحة التطبيق في [STORE_LISTING.md](STORE_LISTING.md).
