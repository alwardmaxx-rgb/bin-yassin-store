import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../core/app_state.dart';
import '../core/models.dart';
import '../core/theme.dart';
import '../screens/product_screen.dart';
import 'common.dart';

class ProductCard extends StatelessWidget {
  const ProductCard(this.p, {super.key});
  final ProductSummary p;

  /// ارتفاع النص تحت الصورة، ويكبر مع حجم خط الجهاز.
  static double textHeight(BuildContext context) => MediaQuery.textScalerOf(context).scale(86) + 26;

  void _add(BuildContext context) {
    if (p.hasOptions) {
      push(context, ProductScreen(p.id, preview: p));
      return;
    }
    final app = AppScope.read(context);
    HapticFeedback.lightImpact();
    final warn = app.addToCart(CartItem(pid: p.id, vals: const [], qty: 1, name: p.name, options: '', image: p.image, unit: p.price, avail: p.avail));
    snack(context, warn ?? 'أُضيف إلى السلة');
  }

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final brand = Brand.of(context);
    final out = p.avail < 1;
    final fav = app.isFavorite(p.id);
    return Material(
      color: Theme.of(context).colorScheme.surface,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18), side: BorderSide(color: brand.line)),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => push(context, ProductScreen(p.id, preview: p)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Expanded(
            child: Stack(fit: StackFit.expand, children: [
              Opacity(opacity: out ? .55 : 1, child: StoreImage(p.image)),
              PositionedDirectional(
                top: 10,
                start: 10,
                child: out && p.priced
                    ? const _Tag('نفدت الكمية', navy, Colors.white)
                    : p.off > 0
                        ? _Tag('خصم ${p.off}%', orange, navy)
                        : p.bundle
                            ? const _Tag('باقة', navy, Colors.white)
                            : const SizedBox.shrink(),
              ),
              PositionedDirectional(
                top: 0,
                end: 0,
                child: IconButton(
                  tooltip: fav ? 'إزالة من المفضلة' : 'أضف إلى المفضلة',
                  onPressed: () => app.toggleFavorite(p.id),
                  icon: Container(
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(color: Theme.of(context).colorScheme.surface.withValues(alpha: .9), shape: BoxShape.circle),
                    child: Icon(fav ? Icons.favorite_rounded : Icons.favorite_border_rounded, size: 18, color: fav ? orange : brand.muted),
                  ),
                ),
              ),
            ]),
          ),
          SizedBox(
            height: textHeight(context),
            child: Padding(
              padding: const EdgeInsetsDirectional.fromSTEB(12, 8, 8, 8),
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                Expanded(child: Text(p.name, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, height: 1.45, fontWeight: FontWeight.w600))),
                Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
                      if (p.oldPrice != null) Text(app.money(p.oldPrice!), style: TextStyle(fontSize: 12, height: 1.3, color: brand.muted, decoration: TextDecoration.lineThrough)),
                      FittedBox(
                        fit: BoxFit.scaleDown,
                        child: Text(p.priced ? app.money(p.price) : 'اسأل عن السعر', style: TextStyle(fontSize: p.priced ? 16 : 13, height: 1.5, fontWeight: FontWeight.w900, color: p.oldPrice != null ? brand.accentText : null)),
                      ),
                    ]),
                  ),
                  if (!out)
                    IconButton.filled(
                      tooltip: p.hasOptions ? 'اختر المواصفات' : 'أضف إلى السلة',
                      onPressed: () => _add(context),
                      icon: Icon(p.hasOptions ? Icons.tune_rounded : Icons.add_shopping_cart_rounded, size: 20),
                    ),
                ]),
              ]),
            ),
          ),
        ]),
      ),
    );
  }
}

class _Tag extends StatelessWidget {
  const _Tag(this.text, this.bg, this.fg);
  final String text;
  final Color bg;
  final Color fg;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 2),
        decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
        child: Text(text, style: TextStyle(color: fg, fontSize: 12, fontWeight: FontWeight.w700)),
      );
}

/// شبكة تتكيف مع عرض الشاشة.
SliverGridDelegate productGrid(BuildContext context) {
  final w = MediaQuery.sizeOf(context).width - 32;
  final cols = (w / 210).ceil().clamp(2, 6);
  final cell = (w - (cols - 1) * 12) / cols;
  return SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: cols, crossAxisSpacing: 12, mainAxisSpacing: 12, mainAxisExtent: cell * .92 + ProductCard.textHeight(context));
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.title, {super.key, this.onMore});
  final String title;
  final VoidCallback? onMore;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsetsDirectional.fromSTEB(16, 24, 8, 8),
        child: Row(children: [
          Expanded(child: Text(title, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900))),
          if (onMore != null) TextButton(onPressed: onMore, child: const Text('عرض الكل')) else const SizedBox(height: 48),
        ]),
      );
}

/// صف منتجات أفقي.
class ProductStrip extends StatelessWidget {
  const ProductStrip(this.items, {super.key});
  final List<ProductSummary> items;

  @override
  Widget build(BuildContext context) => SizedBox(
        height: 156 + ProductCard.textHeight(context),
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 16),
          itemCount: items.length,
          separatorBuilder: (_, _) => const SizedBox(width: 12),
          itemBuilder: (_, i) => SizedBox(width: 170, child: ProductCard(items[i])),
        ),
      );
}
