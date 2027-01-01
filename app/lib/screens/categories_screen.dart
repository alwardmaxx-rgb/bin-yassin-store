import 'package:material_ui/material_ui.dart';

import '../core/app_state.dart';
import '../core/models.dart';
import '../core/theme.dart';
import '../widgets/common.dart';
import 'home_screen.dart';
import 'products_screen.dart';

/// أيقونة مناسبة حسب كلمات اسم القسم، لأن الأقسام تُدار من لوحة التحكم.
IconData categoryIcon(String name) {
  const map = {
    'كهرب': Icons.blender_outlined,
    'ثلاج': Icons.kitchen_outlined,
    'براد': Icons.kitchen_outlined,
    'نظاف': Icons.cleaning_services_outlined,
    'نظيف': Icons.cleaning_services_outlined,
    'زجاج': Icons.wine_bar_outlined,
    'خشب': Icons.table_restaurant_outlined,
    'بلاستيك': Icons.inventory_2_outlined,
    'تخزين': Icons.inventory_2_outlined,
    'ميلامين': Icons.dinner_dining_outlined,
    'تقديم': Icons.room_service_outlined,
    'ستانلس': Icons.flatware_outlined,
    'استيل': Icons.flatware_outlined,
    'رخام': Icons.countertops_outlined,
    'جرانيت': Icons.countertops_outlined,
    'قدور': Icons.soup_kitchen_outlined,
    'ضغاط': Icons.soup_kitchen_outlined,
    'كبس': Icons.compress_outlined,
    'مطبخ': Icons.soup_kitchen_outlined,
    'عدد': Icons.handyman_outlined,
    'خرد': Icons.handyman_outlined,
    'حديد': Icons.hardware_outlined,
    'معدن': Icons.hardware_outlined,
  };
  for (final e in map.entries) {
    if (name.contains(e.key)) return e.value;
  }
  return Icons.category_outlined;
}

class CategoriesScreen extends StatelessWidget {
  const CategoriesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final app = AppScope.read(context);
    final brand = Brand.of(context);
    return Scaffold(
      appBar: AppBar(title: const Text('الأقسام'), bottom: const PreferredSize(preferredSize: Size.fromHeight(64), child: SearchPill())),
      body: Loader<HomeData>(
        load: app.fetchHome,
        initial: app.cachedHome,
        builder: (context, d) {
          final entries = [
            (icon: Icons.apps_rounded, title: 'كل المنتجات', count: null as int?, page: const ProductsScreen(title: 'كل المنتجات')),
            if (d.sale.isNotEmpty) (icon: Icons.local_offer_outlined, title: 'العروض', count: null, page: const ProductsScreen(title: 'العروض', filter: {'sale': '1'})),
            if (d.bundles.isNotEmpty) (icon: Icons.card_giftcard_rounded, title: 'الباقات', count: null, page: const ProductsScreen(title: 'الباقات', filter: {'bundle': '1'})),
            for (final c in d.categories) (icon: categoryIcon(c.name), title: c.name, count: c.count, page: ProductsScreen(title: c.name, filter: {'c': '${c.id}'})),
          ];
          return ListView.separated(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 104),
            itemCount: entries.length,
            separatorBuilder: (_, _) => const SizedBox(height: 10),
            itemBuilder: (context, i) {
              final e = entries[i];
              return Panel(
                padding: EdgeInsets.zero,
                child: ListTile(
                  minTileHeight: 72,
                  onTap: () => push(context, e.page),
                  leading: Container(
                    width: 48,
                    height: 48,
                    decoration: BoxDecoration(color: brand.accentSoft, borderRadius: BorderRadius.circular(14)),
                    child: Icon(e.icon, color: brand.accentText),
                  ),
                  title: Text(e.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: e.count == null ? null : Text('${e.count} منتج', style: TextStyle(color: brand.muted)),
                  trailing: Icon(Icons.chevron_right_rounded, color: brand.muted),
                ),
              );
            },
          );
        },
      ),
    );
  }
}
