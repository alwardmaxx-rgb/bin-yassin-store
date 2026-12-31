// جولة في التطبيق على جهاز أو محاكي بمنتجات المتجر الحقيقية، لالتقاط الصور والفيديو.
// تتصفح فقط وتتوقف قبل تأكيد الطلب، فلا تصل أي طلبات إلى المتجر.
import 'package:binyasin/main.dart' as app;
import 'package:binyasin/screens/categories_screen.dart';
import 'package:binyasin/widgets/product_card.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:material_ui/material_ui.dart';

void main() {
  final binding = IntegrationTestWidgetsFlutterBinding.ensureInitialized();
  binding.framePolicy = LiveTestWidgetsFlutterBindingFramePolicy.fullyLive;

  testWidgets('جولة في التطبيق', (t) async {
    Future<void> hold(int seconds) async {
      final end = DateTime.now().add(Duration(seconds: seconds));
      while (DateTime.now().isBefore(end)) {
        await t.pump(const Duration(milliseconds: 50));
      }
    }

    Future<void> waitFor(Finder f, String what) async {
      for (var i = 0; i < 60; i++) {
        await hold(1);
        if (f.evaluate().isNotEmpty) return;
      }
      fail('لم يظهر: $what');
    }

    Future<void> tab(String label) async {
      await t.tap(find.descendant(of: find.byType(NavigationBar), matching: find.text(label)));
      await hold(4);
    }

    await app.main();
    await waitFor(find.byType(ProductCard), 'منتجات الرئيسية');
    // ignore: avoid_print
    print('TOUR-START');
    await hold(4);
    await t.fling(find.byType(CustomScrollView).first, const Offset(0, -420), 900);
    await hold(4);

    await tab('الأقسام');
    final pots = find.descendant(of: find.byType(CategoriesScreen), matching: find.text('القدور'));
    await waitFor(find.byType(ListTile), 'قائمة الأقسام');
    await t.scrollUntilVisible(pots, 200, scrollable: find.descendant(of: find.byType(CategoriesScreen), matching: find.byType(Scrollable)).first);
    await hold(2);
    await t.tap(pots);
    await waitFor(find.byType(ProductCard), 'منتجات القسم');
    await hold(5);

    // منتج متوفر بلا خيارات، ليُضاف إلى السلة مباشرة
    await t.tap(find.ancestor(of: find.byTooltip('أضف إلى السلة').hitTestable(), matching: find.byType(ProductCard)).first);
    await waitFor(find.text('أضف للسلة'), 'صفحة المنتج');
    await hold(5);
    await t.tap(find.text('أضف للسلة'));
    await hold(4);
    await t.tap(find.byType(BackButton).hitTestable());
    await hold(2);
    await t.tap(find.byType(BackButton).hitTestable());
    await hold(2);

    await tab('السلة');
    await hold(2);
    await waitFor(find.text('إتمام الطلب'), 'زر إتمام الطلب');
    await t.tap(find.text('إتمام الطلب'));
    await hold(6);
    await t.tap(find.byType(BackButton).hitTestable());
    await hold(2);
    await tab('حسابي');
    await hold(2);
    // ignore: avoid_print
    print('TOUR-END');
    await hold(3);
  }, timeout: const Timeout(Duration(minutes: 8)));
}
