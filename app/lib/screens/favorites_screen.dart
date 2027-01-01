import 'package:material_ui/material_ui.dart';

import '../core/app_state.dart';
import '../core/models.dart';
import '../widgets/common.dart';
import '../widgets/product_card.dart';
import 'shell.dart';

class FavoritesScreen extends StatelessWidget {
  const FavoritesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final favs = app.favorites;
    return Scaffold(
      appBar: AppBar(title: const Text('المفضلة')),
      body: favs.isEmpty
          ? Message(
              icon: Icons.favorite_border_rounded,
              title: 'لا توجد منتجات في المفضلة',
              text: 'اضغط القلب على أي منتج لتجده هنا.',
              action: 'تصفّح المنتجات',
              onAction: () => Shell.open(context, Shell.home),
            )
          : Loader<List<ProductSummary>>(
              // يُعاد التحميل عند إضافة منتج جديد، والحذف يظهر فوراً
              key: ValueKey(favs.reduce((a, b) => a > b ? a : b) * 1000 + favs.length),
              load: () async => mapList((await app.api.get('products', {'ids': favs.join(',')}))['items'], ProductSummary.fromJson),
              builder: (context, items) {
                final shown = [for (final id in favs) ...items.where((p) => p.id == id)];
                if (shown.isEmpty) return const Message(icon: Icons.favorite_border_rounded, title: 'منتجات المفضلة لم تعد متاحة');
                return GridView.builder(padding: const EdgeInsets.fromLTRB(16, 16, 16, 104), gridDelegate: productGrid(context), itemCount: shown.length, itemBuilder: (_, i) => ProductCard(shown[i]));
              },
            ),
    );
  }
}
