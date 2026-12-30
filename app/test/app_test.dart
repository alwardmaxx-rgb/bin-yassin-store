import 'dart:convert';

import 'package:binyasin/core/api.dart';
import 'package:binyasin/core/app_state.dart';
import 'package:binyasin/core/models.dart';
import 'package:binyasin/main.dart';
import 'package:binyasin/screens/home_screen.dart';
import 'package:binyasin/screens/order_screen.dart';
import 'package:binyasin/widgets/common.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

Json product(int id, {String name = 'قدر', int price = 1000, int avail = 5, bool options = false}) =>
    {'id': id, 'name': name, 'price': price, 'old_price': null, 'off': 0, 'image': null, 'avail': avail, 'bundle': false, 'has_options': options};

const customer = {'name': 'سارة', 'phone': '733444555', 'address': 'شارع حدة', 'zone_id': 1, 'points': null};

Json line(int pid, int qty, {int unit = 1000, int avail = 5, List<int> vals = const []}) =>
    {'pid': pid, 'vals': vals, 'name': 'قدر', 'options': '', 'unit': unit, 'qty': qty, 'avail': avail, 'total': unit * qty, 'image': null};

/// متجر وهمي بنفس شكل ردود app-api.php.
class FakeStore {
  bool offline = false;
  final calls = <(String, Json)>[];
  final overrides = <String, (int, Json) Function(Json)>{};

  late final client = MockClient((req) async {
    if (offline) throw http.ClientException('offline');
    final r = req.url.queryParameters['r']!;
    final body = req.method == 'POST' && req.body.startsWith('{') ? jsonDecode(req.body) as Json : <String, dynamic>{...req.url.queryParameters};
    calls.add((r, body));
    final (code, data) = overrides[r]?.call(body) ?? (200, reply(r, body));
    return http.Response.bytes(utf8.encode(jsonEncode({'ok': code == 200, ...data})), code);
  });

  Json quote(Json b) {
    final lines = [for (final i in b['items'] as List) line(i['pid'] as int, i['qty'] as int)];
    final sub = lines.fold(0, (s, l) => s + (l['total'] as int));
    final fee = b['zone_id'] == null ? 0 : 500;
    return {'lines': lines, 'subtotal': sub, 'discount': 0, 'coupon': null, 'coupon_error': null, 'fee': fee, 'zone': fee == 0 ? null : 'صنعاء', 'free_over': 0, 'total': sub + fee, 'warnings': <String>[]};
  }

  Json reply(String r, Json b) => switch (r) {
        'config' => {
            'store': 'بن ياسين', 'whatsapp': '967785566941', 'phones': [{'label': 'الطلبات', 'number': '785566941'}], 'currency': 'YER', 'sar_rate': 140,
            'payments': [{'key': 'cod', 'label': 'الدفع عند الاستلام', 'desc': 'نقداً'}], 'wallets': '',
            'zones': [{'id': 1, 'name': 'صنعاء', 'fee': 500}], 'branches': <Json>[], 'free_over': 0, 'otp_required': false, 'points': null,
            'pages': [{'slug': 'privacy', 'title': 'سياسة الخصوصية'}], 'security_note': '',
          },
        'home' => {
            'hero': {'title': 'بيتك أسهل', 'title2': 'مع بن ياسين', 'text': 'أدوات'}, 'promo': null,
            'categories': [{'id': 1, 'name': 'قدور', 'count': 2}], 'sale': <Json>[], 'bundles': <Json>[], 'featured': <Json>[],
            'latest': [product(1), product(2, name: 'صحن بلا سعر', price: 0, avail: 0)],
          },
        'quote' => quote(b),
        'order' => {
            'order': {
              'number': 'BY-261227-1234', 'status': 'new', 'status_label': 'جديد', 'created_at': '2026-12-27 10:00', 'subtotal': 1000, 'discount': 0, 'points_discount': 0,
              'delivery_fee': 500, 'total': 1500, 'currency': 'YER', 'rate': 1, 'payment': 'cod', 'payment_label': 'الدفع عند الاستلام', 'payment_status_label': 'غير مدفوع',
              'name': b['name'] ?? 'سارة', 'phone': b['phone'] ?? '', 'zone': 'صنعاء', 'address': b['address'] ?? '', 'items': <Json>[], 'whatsapp_url': null,
            },
          },
        'me' || 'profile' => {'customer': customer},
        'login' || 'register' => {'token': 'tok', 'customer': customer},
        _ => <String, dynamic>{},
      };

  List<Json> sent(String r) => [for (final c in calls) if (c.$1 == r) c.$2];
}

Future<AppState> start(WidgetTester t, FakeStore s, {Size size = const Size(390, 844), double text = 1}) async {
  t.view.physicalSize = size;
  t.view.devicePixelRatio = 1;
  t.platformDispatcher.textScaleFactorTestValue = text;
  addTearDown(t.view.reset);
  addTearDown(t.platformDispatcher.clearTextScaleFactorTestValue);
  final app = await AppState.load(Api(client: s.client, base: 'https://test'));
  await t.pumpWidget(BinYasinApp(app));
  await t.pumpAndSettle();
  return app;
}

CartItem item(int pid, {int qty = 1}) => CartItem.fromJson(line(pid, qty));

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({'intro_seen': true});
    FlutterSecureStorage.setMockInitialValues({});
  });

  testWidgets('الرئيسية: إضافة منتج للسلة، والمنتج بلا سعر للاستفسار فقط', (t) async {
    final app = await start(t, FakeStore());
    expect(find.text('بيتك أسهل'), findsOneWidget);
    await t.scrollUntilVisible(find.byTooltip('أضف إلى السلة'), 200, scrollable: find.byType(Scrollable).first);
    expect(find.text('اسأل عن السعر'), findsOneWidget);
    expect(find.byTooltip('أضف إلى السلة'), findsOneWidget);
    await t.ensureVisible(find.byTooltip('أضف إلى السلة'));
    await t.pumpAndSettle();
    await t.tap(find.byTooltip('أضف إلى السلة'));
    await t.pumpAndSettle();
    expect(app.cartCount, 1);
  });

  testWidgets('إتمام الطلب كزائر يحفظ الطلب ويفرغ السلة', (t) async {
    final s = FakeStore();
    final app = await start(t, s);
    app.setCart([item(1)]);
    await t.tap(find.text('السلة'));
    await t.pumpAndSettle();
    await t.tap(find.text('إتمام الطلب'));
    await t.pumpAndSettle();
    await t.tap(find.text('تأكيد الطلب'));
    await t.pumpAndSettle();
    expect(find.text('اكتب الاسم.'), findsOneWidget);
    expect(s.sent('order'), isEmpty);
    await t.enterText(find.byType(TextFormField).at(0), 'أحمد علي');
    await t.enterText(find.byType(TextFormField).at(1), '٧٧٧١١١٢٢٢');
    await t.tap(find.byType(DropdownButtonFormField<int>));
    await t.pumpAndSettle();
    await t.tap(find.textContaining('صنعاء').last);
    await t.pumpAndSettle();
    await t.enterText(find.byType(TextFormField).at(2), 'حي السنينة');
    await t.tap(find.textContaining('تأكيد الطلب •'));
    await t.pumpAndSettle();
    final o = s.sent('order').single;
    expect((o['phone'], o['expected_total'], o['zone_id']), ('777111222', 1500, 1));
    expect(find.text('شكراً لك!'), findsOneWidget);
    expect(app.cart, isEmpty);
    expect(app.guestOrders.single.number, 'BY-261227-1234');
  });

  test('إعادة إرسال السلة نفسها تستخدم المعرّف نفسه، والسلة المختلفة معرّفاً جديداً', () async {
    final app = await AppState.load(Api(client: FakeStore().client, base: 'https://test'));
    app.setCart([item(1)]);
    final id = app.orderRequestId();
    expect(app.orderRequestId(), id);
    expect(RegExp(r'^[a-f0-9]{32}$').hasMatch(id), isTrue);
    app.setCart([item(1, qty: 2)]);
    expect(app.orderRequestId(), isNot(id));
  });

  testWidgets('تغيّر السعر يوقف الطلب ويعرض السعر الجديد', (t) async {
    final s = FakeStore();
    s.overrides['order'] = (b) => (409, {'error': 'تغيّرت الأسعار', 'quote': {...s.quote(b), 'total': 9999}});
    SharedPreferences.setMockInitialValues({'intro_seen': true, 'device': 'x', 'customer': jsonEncode(customer)});
    FlutterSecureStorage.setMockInitialValues({'token': 'tok'});
    final app = await start(t, s);
    expect(app.signedIn, isTrue);
    app.setCart([item(1)]);
    await t.tap(find.text('السلة'));
    await t.pumpAndSettle();
    await t.tap(find.text('إتمام الطلب'));
    await t.pumpAndSettle();
    await t.tap(find.textContaining('تأكيد الطلب •'));
    await t.pumpAndSettle();
    expect(find.textContaining('9,999'), findsWidgets);
    expect(app.cart, isNotEmpty);
  });

  testWidgets('بدون إنترنت: رسالة وإعادة محاولة، ثم تعمل من النسخة المحفوظة', (t) async {
    final s = FakeStore()..offline = true;
    await start(t, s);
    expect(find.text('لا يوجد اتصال'), findsOneWidget);
    s.offline = false;
    await t.tap(find.text('إعادة المحاولة'));
    await t.pumpAndSettle();
    expect(find.text('بيتك أسهل'), findsOneWidget);
    s.offline = true;
    await t.pumpWidget(const SizedBox());
    await start(t, s);
    expect(find.text('بيتك أسهل'), findsOneWidget);
  });

  testWidgets('حذف الحساب من داخل التطبيق', (t) async {
    final s = FakeStore();
    SharedPreferences.setMockInitialValues({'intro_seen': true, 'device': 'x', 'customer': jsonEncode(customer)});
    FlutterSecureStorage.setMockInitialValues({'token': 'tok'});
    final app = await start(t, s);
    await t.tap(find.text('حسابي'));
    await t.pumpAndSettle();
    await t.scrollUntilVisible(find.text('حذف الحساب'), 200, scrollable: find.byType(Scrollable).last);
    await t.tap(find.text('حذف الحساب'));
    await t.pumpAndSettle();
    await t.enterText(find.byType(TextFormField), 'pass123');
    await t.tap(find.text('حذف الحساب نهائياً'));
    await t.pump(); // الزر يدور أثناء انتظار التأكيد
    await t.pump(const Duration(milliseconds: 400));
    await t.tap(find.text('حذف'));
    await t.pumpAndSettle();
    expect(s.sent('delete_account').single['password'], 'pass123');
    expect(app.signedIn, isFalse);
    expect(app.api.token, isEmpty);
  });

  test('انتهاء الدخول يرجع المستخدم زائراً', () async {
    final s = FakeStore();
    s.overrides['me'] = (_) => (401, {'error': 'سجّل الدخول من جديد.'});
    final app = await AppState.load(Api(client: s.client, base: 'https://test'));
    await app.signIn({'token': 'tok', 'customer': customer});
    await expectLater(app.refreshCustomer(), throwsA(isA<ApiException>()));
    expect(app.signedIn, isFalse);
  });

  test('الكمية لا تتجاوز المتاح، والعملة والأرقام صحيحة', () async {
    final app = await AppState.load(Api(client: FakeStore().client, base: 'https://test'));
    expect(app.addToCart(item(1, qty: 4)), isNull);
    expect(app.addToCart(item(1, qty: 4)), contains('5'));
    expect(app.cartCount, 5);
    expect(app.money(14000), '14,000 ر.ي');
    expect(app.money(14000, currency: 'SAR', rate: 140), '100.00 ر.س');
    expect(PhoneField.clean('٧٧٧ ١١١-٢٢٢'), '777111222');
    expect(fixModels('صحن 690-9'), 'صحن \u2066690-9\u2069');
  });

  testWidgets('أول تشغيل: الشرح يظهر مرة واحدة، ثم الشراء كزائر', (t) async {
    SharedPreferences.setMockInitialValues({});
    await start(t, FakeStore());
    expect(find.text('اختر منتجك'), findsOneWidget);
    for (final title in ['أرسل طلبك', 'تابع طلبك', 'بحساب أو كزائر']) {
      await t.tap(find.text('التالي'));
      await t.pumpAndSettle();
      expect(find.text(title), findsOneWidget);
    }
    await t.tap(find.text('تسوّق كزائر'));
    await t.pumpAndSettle();
    expect(find.text('بيتك أسهل'), findsOneWidget);
    await t.pumpWidget(const SizedBox());
    await start(t, FakeStore());
    expect(find.text('بيتك أسهل'), findsOneWidget);
  });

  testWidgets('إنشاء حساب من الشرح يفتح التسجيل، والرجوع يفتح المتجر', (t) async {
    SharedPreferences.setMockInitialValues({});
    await start(t, FakeStore());
    await t.fling(find.byType(PageView), const Offset(200, 0), 1500);
    await t.pumpAndSettle();
    expect(find.text('أرسل طلبك'), findsOneWidget);
    for (var i = 0; i < 2; i++) {
      await t.tap(find.text('التالي'));
      await t.pumpAndSettle();
    }
    await t.tap(find.text('إنشاء حساب'));
    await t.pumpAndSettle();
    expect(find.text('إنشاء الحساب'), findsOneWidget);
    await t.tap(find.byType(BackButton));
    await t.pumpAndSettle();
    expect(find.text('بيتك أسهل'), findsOneWidget);
  });

  testWidgets('اطلب مرة أخرى: يضيف المتوفر بسعر اليوم وينبّه لغيره، والتقييم يُرسل', (t) async {
    final s = FakeStore();
    Json order(bool review) => {
          ...(s.reply('order', {})['order'] as Json), 'status': 'delivered',
          'items': [
            {'name': 'قدر', 'options': '', 'qty': 2, 'total': 1600, 'pid': 1, 'vals': <int>[], 'can_review': review},
            {'name': 'صحن قديم', 'options': '', 'qty': 1, 'total': 500, 'pid': 9, 'vals': <int>[], 'can_review': false},
          ],
        };
    s.overrides['track'] = (_) => (200, {'order': order(true)});
    s.overrides['review'] = (_) => (200, {'order': order(false)});
    s.overrides['products'] = (_) => (200, {'items': [product(1, price: 900)]});
    final app = await start(t, s);
    push(t.element(find.byType(NavigationBar)), const OrderScreen('BY-1', phone: '777111222'));
    await t.pumpAndSettle();
    await t.scrollUntilVisible(find.text('قيّم'), 200, scrollable: find.byType(Scrollable).last);
    await t.tap(find.text('قيّم'));
    await t.pumpAndSettle();
    await t.tap(find.text('إرسال التقييم'));
    await t.pumpAndSettle();
    expect(find.text('اختر عدد النجوم.'), findsOneWidget);
    await t.tap(find.byTooltip('4 من 5'));
    await t.pump();
    await t.tap(find.text('إرسال التقييم'));
    await t.pumpAndSettle();
    expect((s.sent('review').single['rating'], s.sent('review').single['product_id']), (4, 1));
    expect(find.text('قيّم'), findsNothing);
    await t.pumpAndSettle(const Duration(seconds: 5));
    await t.scrollUntilVisible(find.text('اطلب مرة أخرى'), 200, scrollable: find.byType(Scrollable).last);
    await t.tap(find.text('اطلب مرة أخرى'));
    await t.pump();
    await t.pump(const Duration(milliseconds: 50));
    expect((app.cart.single.pid, app.cart.single.qty, app.cart.single.unit), (1, 2, 900));
    await t.pump(const Duration(milliseconds: 700));
    expect(find.textContaining('غير متوفر حالياً: صحن قديم'), findsOneWidget);
    await t.pumpAndSettle();
  });

  testWidgets('شاهدتها مؤخراً وسجل البحث يُحفظان', (t) async {
    final s = FakeStore();
    s.overrides['products'] = (b) => (200, {'items': [if (b['ids'] != null) product(7, name: 'خلاط')], 'page': 1, 'pages': 1, 'total': 0});
    final app = await start(t, s);
    app.markViewed(7);
    await t.pumpAndSettle();
    expect(find.text('شاهدتها مؤخراً'), findsOneWidget);
    await t.tap(find.byType(SearchPill));
    await t.pumpAndSettle();
    await t.enterText(find.byType(TextField), 'خلاط');
    await t.testTextInput.receiveAction(TextInputAction.search);
    await t.pumpAndSettle();
    expect(app.searches, ['خلاط']);
    await t.tap(find.byTooltip('مسح'));
    await t.pump(const Duration(milliseconds: 500));
    await t.pumpAndSettle();
    expect(find.text('بحثت مؤخراً عن'), findsOneWidget);
  });

  for (final (size, text) in [(const Size(320, 568), 1.0), (const Size(360, 740), 2.0), (const Size(820, 1180), 1.0)]) {
    testWidgets('الشرح لا يخرج عن الشاشة ${size.width.toInt()} بحجم خط $text', (t) async {
      SharedPreferences.setMockInitialValues({});
      await start(t, FakeStore(), size: size, text: text);
      for (var i = 0; i < 3; i++) {
        await t.tap(find.text('التالي'));
        await t.pumpAndSettle();
      }
      expect(t.takeException(), isNull);
    });
  }

  for (final (size, text) in [(const Size(320, 568), 1.0), (const Size(360, 740), 2.0), (const Size(820, 1180), 1.0)]) {
    testWidgets('لا تخرج العناصر عن الشاشة ${size.width.toInt()} بحجم خط $text', (t) async {
      final app = await start(t, FakeStore(), size: size, text: text);
      app.setCart([item(1), item(2, qty: 3)]);
      for (final tab in ['الأقسام', 'السلة', 'المفضلة', 'حسابي', 'الرئيسية']) {
        await t.tap(find.descendant(of: find.byType(NavigationBar), matching: find.text(tab)));
        await t.pumpAndSettle();
      }
      await t.drag(find.byType(CustomScrollView).first, const Offset(0, -600));
      await t.pumpAndSettle();
      await t.tap(find.descendant(of: find.byType(NavigationBar), matching: find.text('السلة')));
      await t.pumpAndSettle();
      await t.tap(find.text('إتمام الطلب'));
      await t.pumpAndSettle();
      expect(t.takeException(), isNull);
    });
  }

  testWidgets('إرشادات الوصول: حجم الأزرار والتباين والتسميات', (t) async {
    final h = t.ensureSemantics();
    await start(t, FakeStore());
    await expectLater(t, meetsGuideline(androidTapTargetGuideline));
    await expectLater(t, meetsGuideline(iOSTapTargetGuideline));
    await expectLater(t, meetsGuideline(labeledTapTargetGuideline));
    await expectLater(t, meetsGuideline(textContrastGuideline));
    h.dispose();
  });
}
