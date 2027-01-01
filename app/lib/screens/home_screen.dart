import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api.dart';
import '../core/app_state.dart';
import '../core/models.dart';
import '../core/theme.dart';
import '../widgets/common.dart';
import '../widgets/product_card.dart';
import 'categories_screen.dart';
import 'products_screen.dart';

class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final app = AppScope.read(context);
    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 64,
        title: Image.asset(dark ? 'assets/img/logo_dark.png' : 'assets/img/logo_light.png', height: 52, semanticLabel: 'بن ياسين'),
        bottom: const PreferredSize(preferredSize: Size.fromHeight(64), child: SearchPill()),
      ),
      body: Loader<HomeData>(
        load: app.fetchHome,
        initial: app.cachedHome,
        placeholder: const _HomeSkeleton(),
        builder: (context, d) => CustomScrollView(slivers: [
          SliverToBoxAdapter(child: _Hero(d)),
          if (d.categories.isNotEmpty) SliverToBoxAdapter(child: _Categories(d.categories)),
          if (d.promo != null) SliverToBoxAdapter(child: _Promo(d.promo!)),
          if (d.sale.isNotEmpty) ..._strip('عروض لفترة محدودة', d.sale, () => push(context, const ProductsScreen(title: 'العروض', filter: {'sale': '1'}))),
          if (d.bundles.isNotEmpty) ..._strip('باقات توفّر عليك', d.bundles, () => push(context, const ProductsScreen(title: 'الباقات', filter: {'bundle': '1'}))),
          if (d.featured.isNotEmpty) ..._strip('الأكثر طلباً', d.featured, null),
          const SliverToBoxAdapter(child: _Viewed()),
          for (final k in d.picks) ..._strip(k.name, k.items, () => push(context, ProductsScreen(title: k.name, filter: {'c': '${k.id}'}))),
          if (d.latest.isNotEmpty) ...[
            SliverToBoxAdapter(child: SectionTitle('وصل حديثاً', onMore: () => push(context, const ProductsScreen(title: 'كل المنتجات')))),
            SliverPadding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 104),
              sliver: SliverGrid.builder(gridDelegate: productGrid(context), itemCount: d.latest.length, itemBuilder: (_, i) => ProductCard(d.latest[i])),
            ),
          ] else
            const SliverFillRemaining(hasScrollBody: false, child: Message(icon: Icons.storefront_rounded, title: 'المنتجات في الطريق', text: 'نجهّز منتجاتنا، ارجع إلينا قريباً.')),
        ]),
      ),
    );
  }

  List<Widget> _strip(String title, List<ProductSummary> items, VoidCallback? more) => [
        SliverToBoxAdapter(child: SectionTitle(title, onMore: more)),
        SliverToBoxAdapter(child: ProductStrip(items)),
      ];
}

/// آخر ما شاهده الزبون، ليرجع إليه بضغطة.
class _Viewed extends StatefulWidget {
  const _Viewed();

  @override
  State<_Viewed> createState() => _ViewedState();
}

class _ViewedState extends State<_Viewed> {
  List<int> _ids = const [];
  List<ProductSummary> _items = const [];

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final app = AppScope.of(context);
    if (!identical(app.viewed, _ids)) {
      _ids = app.viewed;
      _load(app);
    }
  }

  Future<void> _load(AppState app) async {
    final ids = _ids;
    try {
      final items = await app.fetchProducts(ids);
      if (mounted && identical(ids, _ids)) setState(() => _items = items);
    } on ApiException {
      // صف إضافي، فلا نزعج الزبون إن لم يُحمَّل
    }
  }

  @override
  Widget build(BuildContext context) => _items.isEmpty ? const SizedBox.shrink() : Column(children: [const SectionTitle('شاهدتها مؤخراً'), ProductStrip(_items)]);
}

/// شريط بحث يفتح شاشة البحث.
class SearchPill extends StatelessWidget {
  const SearchPill({super.key});

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
      child: Material(
        color: brand.soft,
        borderRadius: BorderRadius.circular(16),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => push(context, const SearchScreen()),
          child: ConstrainedBox(
            constraints: const BoxConstraints(minHeight: 50),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: Row(children: [
                Icon(Icons.search_rounded, color: brand.accentText),
                const SizedBox(width: 10),
                Expanded(child: Text('ابحث عن قدر، علب تخزين، خلاط…', maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyle(color: brand.muted, fontSize: 15))),
              ]),
            ),
          ),
        ),
      ),
    );
  }
}

class _Hero extends StatelessWidget {
  const _Hero(this.d);
  final HomeData d;

  @override
  Widget build(BuildContext context) => Container(
        margin: const EdgeInsets.fromLTRB(16, 4, 16, 0),
        clipBehavior: Clip.antiAlias,
        decoration: BoxDecoration(color: navy, borderRadius: BorderRadius.circular(24)),
        child: CustomPaint(
          painter: _SlashPainter(),
          child: Padding(
            padding: const EdgeInsets.fromLTRB(22, 22, 22, 20),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(d.hero['title'] as String, style: const TextStyle(color: Colors.white, fontSize: 30, height: 1.3, fontWeight: FontWeight.w900)),
              Text(d.hero['title2'] as String, style: const TextStyle(color: orange, fontSize: 30, height: 1.3, fontWeight: FontWeight.w900)),
              const SizedBox(height: 8),
              FractionallySizedBox(
                widthFactor: .8,
                child: Text(d.hero['text'] as String, maxLines: 3, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Color(0xFFD5DCEE), fontSize: 14, height: 1.6)),
              ),
              const SizedBox(height: 16),
              FilledButton(
                style: ctaStyle.copyWith(minimumSize: const WidgetStatePropertyAll(Size(64, 48))),
                onPressed: () => push(context, d.sale.isNotEmpty ? const ProductsScreen(title: 'العروض', filter: {'sale': '1'}) : const ProductsScreen(title: 'كل المنتجات')),
                child: Text(d.sale.isNotEmpty ? 'شوف العروض' : 'تسوّق الآن'),
              ),
            ]),
          ),
        ),
      );
}

/// الشرطة المائلة من شعار بن ياسين.
class _SlashPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size s) {
    Path slash(double x, double y, double w, double h) => Path()
      ..moveTo(x, y + h)
      ..lineTo(x + w * .16, y + h * .42)
      ..lineTo(x + w, y)
      ..lineTo(x + w * .86, y + h * .56)
      ..close();
    canvas.drawPath(slash(-s.width * .04, s.height * .62, s.width * .42, s.height * .30), Paint()..color = orange);
    canvas.drawPath(slash(s.width * .02, s.height * .40, s.width * .30, s.height * .21), Paint()..color = const Color(0xFF16306F));
  }

  @override
  bool shouldRepaint(_SlashPainter old) => false;
}

class _Categories extends StatelessWidget {
  const _Categories(this.items);
  final List<Category> items;

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    return Column(children: [
      const SectionTitle('تسوّق حسب القسم'),
      SizedBox(
        height: 76 + MediaQuery.textScalerOf(context).scale(44),
        child: ListView.builder(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 10),
          itemCount: items.length,
          itemBuilder: (_, i) => InkWell(
            borderRadius: BorderRadius.circular(18),
            onTap: () => push(context, ProductsScreen(title: items[i].name, filter: {'c': '${items[i].id}'})),
            child: SizedBox(
              width: 88,
              child: Column(children: [
                Container(
                  width: 64,
                  height: 64,
                  decoration: BoxDecoration(color: brand.accentSoft, borderRadius: BorderRadius.circular(20)),
                  child: Icon(categoryIcon(items[i].name), color: brand.accentText, size: 28),
                ),
                const SizedBox(height: 6),
                Text(items[i].name, maxLines: 2, textAlign: TextAlign.center, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, height: 1.4, fontWeight: FontWeight.w600)),
              ]),
            ),
          ),
        ),
      ),
    ]);
  }
}

class _Promo extends StatelessWidget {
  const _Promo(this.promo);
  final Map<String, dynamic> promo;

  @override
  Widget build(BuildContext context) {
    final code = promo['code'] as String;
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 20, 16, 0),
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
      decoration: BoxDecoration(color: orange, borderRadius: BorderRadius.circular(20)),
      child: Row(children: [
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(promo['title'] as String, style: const TextStyle(color: navy, fontSize: 17, fontWeight: FontWeight.w900)),
            Text(promo['text'] as String, style: const TextStyle(color: navy, fontSize: 13, fontWeight: FontWeight.w600)),
          ]),
        ),
        const SizedBox(width: 12),
        FilledButton.icon(
          style: FilledButton.styleFrom(backgroundColor: navy, foregroundColor: Colors.white, minimumSize: const Size(48, 48)),
          onPressed: () {
            Clipboard.setData(ClipboardData(text: code));
            AppScope.read(context).setCoupon(code);
            snack(context, 'نُسخ الكود، وسيُطبّق على سلتك.');
          },
          icon: const Icon(Icons.copy_rounded, size: 18),
          label: Text(code),
        ),
      ]),
    );
  }
}

class _HomeSkeleton extends StatelessWidget {
  const _HomeSkeleton();

  @override
  Widget build(BuildContext context) {
    Widget box(double h, [double? w]) => Container(height: h, width: w, decoration: BoxDecoration(color: Brand.of(context).soft, borderRadius: BorderRadius.circular(20)));
    return Semantics(
      label: 'جارٍ التحميل',
      child: ListView(physics: const NeverScrollableScrollPhysics(), padding: const EdgeInsets.all(16), children: [
        box(210),
        const SizedBox(height: 28),
        Row(children: [for (var i = 0; i < 4; i++) Expanded(child: Padding(padding: const EdgeInsets.symmetric(horizontal: 6), child: box(70)))]),
        const SizedBox(height: 28),
        Row(children: [Expanded(child: box(260)), const SizedBox(width: 12), Expanded(child: box(260))]),
      ]),
    );
  }
}
