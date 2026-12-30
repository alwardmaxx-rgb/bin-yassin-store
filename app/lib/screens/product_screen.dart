import 'dart:math';

import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:share_plus/share_plus.dart';

import '../core/app_state.dart';
import '../core/models.dart';
import '../core/theme.dart';
import '../widgets/common.dart';
import '../widgets/product_card.dart';
import 'shell.dart';

class ProductScreen extends StatelessWidget {
  const ProductScreen(this.id, {super.key, this.preview});
  final int id;
  final ProductSummary? preview;

  @override
  Widget build(BuildContext context) => Loader<ProductDetail>(
        load: () async {
          final app = AppScope.read(context);
          final d = ProductDetail.fromJson(await app.api.get('product', {'id': '$id'}));
          app.markViewed(id);
          return d;
        },
        placeholder: _Placeholder(preview),
        builder: (_, d) => _ProductView(d),
      ).scaffolded(preview?.name);
}

extension on Loader<ProductDetail> {
  /// يضمن خلفية وزر رجوع أثناء التحميل وعند الخطأ.
  Widget scaffolded(String? title) => Scaffold(appBar: AppBar(title: Text(title ?? 'المنتج')), body: this);
}

class _Placeholder extends StatelessWidget {
  const _Placeholder(this.p);
  final ProductSummary? p;

  @override
  Widget build(BuildContext context) => p == null
      ? const Center(child: CircularProgressIndicator())
      : ListView(physics: const NeverScrollableScrollPhysics(), children: [
          AspectRatio(aspectRatio: 1.1, child: StoreImage(p!.image)),
          Padding(padding: const EdgeInsets.all(16), child: Text(p!.name, style: const TextStyle(fontSize: 21, height: 1.5, fontWeight: FontWeight.w700))),
          const LinearProgressIndicator(minHeight: 2),
        ]);
}

class _ProductView extends StatefulWidget {
  const _ProductView(this.d);
  final ProductDetail d;

  @override
  State<_ProductView> createState() => _ProductViewState();
}

class _ProductViewState extends State<_ProductView> {
  final _chosen = <int, OptionValue>{};
  int _qty = 1;
  int _image = 0;

  ProductDetail get d => widget.d;
  ProductSummary get p => d.summary;

  bool _available(OptionValue v) => v.stock == null || v.stock! > 0;

  int get _unit => p.price + _chosen.values.fold(0, (s, v) => s + v.diff);
  int get _avail => _chosen.values.fold(p.avail, (a, v) => v.stock == null ? a : min(a, v.stock!));

  Future<void> _add({bool buy = false}) async {
    for (var i = 0; i < d.options.length; i++) {
      if (!_chosen.containsKey(i)) {
        snack(context, 'اختر ${d.options[i].name} أولاً.', above: 84);
        return;
      }
    }
    final app = AppScope.read(context);
    HapticFeedback.lightImpact();
    final warn = app.addToCart(CartItem(
      pid: p.id,
      vals: [for (final v in _chosen.values) v.id]..sort(),
      qty: _qty,
      name: p.name,
      options: [for (var i = 0; i < d.options.length; i++) '${d.options[i].name}: ${_chosen[i]!.value}'].join('، '),
      image: p.image ?? d.images.firstOrNull,
      unit: _unit,
      avail: _avail,
    ));
    if (buy) {
      Shell.open(context, Shell.cart);
    } else {
      snack(context, warn ?? 'أُضيف إلى السلة', action: 'عرض السلة', onAction: () => Shell.open(context, Shell.cart), above: 84);
    }
  }

  void _notifyMe() => showModalBottomSheet<void>(context: context, isScrollControlled: true, builder: (_) => _NotifySheet(p.id));

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final brand = Brand.of(context);
    final fav = app.isFavorite(p.id);
    final avail = _avail;
    return Column(children: [
      Expanded(
        child: ListView(padding: const EdgeInsets.only(bottom: 24), children: [
          Stack(children: [
            AspectRatio(
              aspectRatio: 1.1,
              child: d.images.isEmpty
                  ? const StoreImage(null)
                  : PageView.builder(
                      itemCount: d.images.length,
                      onPageChanged: (i) => setState(() => _image = i),
                      itemBuilder: (_, i) => GestureDetector(
                        onTap: () => push(context, _Gallery(d.images, i)),
                        child: Semantics(label: 'صورة ${i + 1} من ${d.images.length}، اضغط للتكبير', image: true, child: StoreImage(d.images[i], cacheWidth: 1100)),
                      ),
                    ),
            ),
            PositionedDirectional(
              top: 10,
              end: 10,
              child: Column(children: [
                IconButton.filledTonal(
                  style: IconButton.styleFrom(backgroundColor: Theme.of(context).colorScheme.surface, foregroundColor: fav ? orange : null),
                  tooltip: fav ? 'إزالة من المفضلة' : 'أضف إلى المفضلة',
                  onPressed: () => app.toggleFavorite(p.id),
                  icon: Icon(fav ? Icons.favorite_rounded : Icons.favorite_border_rounded),
                ),
                Builder(
                  builder: (btn) => IconButton.filledTonal(
                    style: IconButton.styleFrom(backgroundColor: Theme.of(context).colorScheme.surface),
                    tooltip: 'مشاركة المنتج',
                    onPressed: () {
                      final box = btn.findRenderObject()! as RenderBox;
                      SharePlus.instance.share(ShareParams(text: '${p.name}\n${d.url}', sharePositionOrigin: box.localToGlobal(Offset.zero) & box.size));
                    },
                    icon: const Icon(Icons.share_outlined),
                  ),
                ),
              ]),
            ),
            if (d.images.length > 1)
              Positioned(
                bottom: 12,
                left: 0,
                right: 0,
                child: Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                  for (var i = 0; i < d.images.length; i++)
                    AnimatedContainer(
                      duration: const Duration(milliseconds: 200),
                      margin: const EdgeInsets.symmetric(horizontal: 3),
                      width: i == _image ? 20 : 7,
                      height: 7,
                      decoration: BoxDecoration(color: i == _image ? orange : Colors.white, borderRadius: BorderRadius.circular(4), boxShadow: const [BoxShadow(color: Colors.black26, blurRadius: 3)]),
                    ),
                ]),
              ),
          ]),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 18, 16, 0),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(p.name, style: const TextStyle(fontSize: 21, height: 1.5, fontWeight: FontWeight.w700)),
              if (d.ratingCount > 0)
                Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Row(children: [Stars(d.ratingAvg), const SizedBox(width: 6), Text('${d.ratingAvg} (${d.ratingCount} تقييم)', style: TextStyle(color: brand.muted, fontSize: 13))]),
                ),
              const SizedBox(height: 8),
              Wrap(crossAxisAlignment: WrapCrossAlignment.center, spacing: 10, children: [
                Text(p.priced ? app.money(_unit) : 'اسأل عن السعر', style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w900)),
                if (p.oldPrice != null) ...[
                  Text(app.money(p.oldPrice! + _unit - p.price), style: TextStyle(color: brand.muted, decoration: TextDecoration.lineThrough)),
                  Text('وفّر ${p.off}%', style: TextStyle(color: brand.accentText, fontWeight: FontWeight.w700)),
                ],
              ]),
              if (d.saleEnds != null) Text('العرض ينتهي في ${d.saleEnds}', style: TextStyle(color: brand.muted, fontSize: 13)),
              const SizedBox(height: 6),
              if (p.priced)
                Row(children: [
                  Icon(avail > 0 ? Icons.check_circle_rounded : Icons.remove_circle_outline_rounded, size: 18, color: avail > 5 ? brand.ok : brand.accentText),
                  const SizedBox(width: 6),
                  Text(avail < 1 ? 'نفدت الكمية' : (avail <= 5 ? 'باقي $avail فقط' : 'متوفر'), style: TextStyle(fontWeight: FontWeight.w600, color: avail > 5 ? brand.ok : brand.accentText)),
                ]),
              for (var i = 0; i < d.options.length; i++) ...[
                Padding(padding: const EdgeInsets.only(top: 20, bottom: 8), child: Text(d.options[i].name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16))),
                Wrap(spacing: 8, runSpacing: 8, children: [
                  for (final v in d.options[i].values)
                    ChoiceBox(
                      selected: _chosen[i]?.id == v.id,
                      onTap: _available(v)
                          ? () => setState(() {
                                _chosen[i] = v;
                                _qty = _qty.clamp(1, max(1, _avail));
                              })
                          : null,
                      child: Text(v.diff == 0 ? v.value : '${v.value} (${v.diff > 0 ? '+' : '−'}${app.money(v.diff.abs())})', style: const TextStyle(fontWeight: FontWeight.w600)),
                    ),
                ]),
              ],
              if (d.bundleItems.isNotEmpty) ...[
                const SizedBox(height: 20),
                Panel(
                  title: 'محتويات الباقة',
                  child: Column(children: [
                    for (final b in d.bundleItems)
                      InkWell(
                        onTap: () => push(context, ProductScreen(b.id)),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          child: Row(children: [
                            Expanded(child: Text(b.name)),
                            Text('× ${b.qty}', style: const TextStyle(fontWeight: FontWeight.w700)),
                            Icon(Icons.chevron_right_rounded, color: brand.muted),
                          ]),
                        ),
                      ),
                  ]),
                ),
              ],
              if (d.description.isNotEmpty) ...[
                const Padding(padding: EdgeInsets.only(top: 24, bottom: 6), child: Text('الوصف', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 17))),
                SelectableText(d.description, style: const TextStyle(height: 1.8, fontSize: 15)),
              ],
              const SizedBox(height: 20),
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(50)),
                onPressed: () => openWhatsApp(context, 'السلام عليكم، أستفسر عن: ${p.name}\n${d.url}'),
                icon: const Icon(Icons.chat_outlined),
                label: const Text('اسأل عن المنتج على الواتساب'),
              ),
            ]),
          ),
          if (d.reviews.isNotEmpty) ...[
            const SectionTitle('آراء العملاء'),
            for (final r in d.reviews) Padding(padding: const EdgeInsets.fromLTRB(16, 0, 16, 10), child: _ReviewTile(r, p.name)),
          ],
          if (d.related.isNotEmpty) ...[const SectionTitle('منتجات مشابهة'), ProductStrip(d.related)],
        ]),
      ),
      DecoratedBox(
        decoration: BoxDecoration(color: Theme.of(context).colorScheme.surface, border: Border(top: BorderSide(color: brand.line))),
        child: SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
            child: !p.priced
                ? SizedBox(width: double.infinity, child: FilledButton.icon(style: ctaStyle, onPressed: () => openWhatsApp(context, 'السلام عليكم، كم سعر: ${p.name}\n${d.url}'), icon: const Icon(Icons.chat_outlined), label: const Text('اسأل عن السعر')))
                : avail < 1
                    ? SizedBox(width: double.infinity, child: FilledButton.icon(onPressed: _notifyMe, icon: const Icon(Icons.notifications_active_outlined), label: const Text('أعلمني عند التوفر')))
                    : Row(children: [
                        QtyStepper(qty: _qty, max: avail, onChanged: (q) => setState(() => _qty = q)),
                        const SizedBox(width: 10),
                        Expanded(child: FilledButton(style: ctaStyle, onPressed: _add, child: const FittedBox(child: Text('أضف للسلة')))),
                        const SizedBox(width: 8),
                        IconButton.filled(
                          tooltip: 'اشترِ الآن',
                          style: IconButton.styleFrom(minimumSize: const Size(52, 52), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))),
                          onPressed: () => _add(buy: true),
                          icon: const Icon(Icons.shopping_cart_checkout_rounded),
                        ),
                      ]),
          ),
        ),
      ),
    ]);
  }
}

class Stars extends StatelessWidget {
  const Stars(this.value, {super.key});
  final double value;

  @override
  Widget build(BuildContext context) => Semantics(
        label: '$value من 5',
        child: Row(mainAxisSize: MainAxisSize.min, children: [
          for (var i = 1; i <= 5; i++) Icon(value >= i - .25 ? Icons.star_rounded : (value >= i - .75 ? Icons.star_half_rounded : Icons.star_outline_rounded), size: 18, color: orange),
        ]),
      );
}

class _ReviewTile extends StatelessWidget {
  const _ReviewTile(this.r, this.product);
  final Review r;
  final String product;

  @override
  Widget build(BuildContext context) => Panel(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Expanded(child: Text(r.name, style: const TextStyle(fontWeight: FontWeight.w700))),
            Stars(r.rating.toDouble()),
          ]),
          if (r.body.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 6), child: Text(r.body, style: const TextStyle(height: 1.7))),
          if (r.photo != null)
            Padding(
              padding: const EdgeInsets.only(top: 10),
              child: ClipRRect(borderRadius: BorderRadius.circular(12), child: SizedBox(width: 120, height: 120, child: StoreImage(r.photo, cacheWidth: 360))),
            ),
          Row(children: [
            Expanded(child: Text(r.date, style: TextStyle(color: Brand.of(context).muted, fontSize: 12))),
            TextButton(onPressed: () => openWhatsApp(context, 'أبلّغ عن تقييم غير لائق رقم ${r.id} على المنتج: $product'), child: const Text('إبلاغ')),
          ]),
        ]),
      );
}

class _NotifySheet extends StatefulWidget {
  const _NotifySheet(this.productId);
  final int productId;

  @override
  State<_NotifySheet> createState() => _NotifySheetState();
}

class _NotifySheetState extends State<_NotifySheet> {
  final _form = GlobalKey<FormState>();
  late final _phone = TextEditingController(text: AppScope.read(context).customer?.phone);

  @override
  void dispose() {
    _phone.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    if (!_form.currentState!.validate()) return;
    final messenger = ScaffoldMessenger.of(context);
    try {
      await AppScope.read(context).api.post('notify_me', {'product_id': widget.productId, 'phone': PhoneField.clean(_phone.text)});
      messenger.showSnackBar(const SnackBar(content: Text('تمام! سنرسل لك رسالة عند توفر المنتج.')));
    } catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(errorText(e))));
    }
    if (mounted) Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) => SafeArea(
        child: Padding(
          padding: EdgeInsets.fromLTRB(20, 0, 20, 20 + MediaQuery.viewInsetsOf(context).bottom),
          child: Form(
            key: _form,
            autovalidateMode: AutovalidateMode.onUserInteractionIfError,
            child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              const Text('أعلمني عند التوفر', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
              Text('اكتب رقمك ونرسل لك رسالة عند رجوع المنتج.', style: TextStyle(color: Brand.of(context).muted)),
              const SizedBox(height: 16),
              PhoneField(_phone, action: TextInputAction.done),
              const SizedBox(height: 16),
              BusyButton(label: 'أعلمني', style: ctaStyle, onPressed: _send),
            ]),
          ),
        ),
      );
}

class _Gallery extends StatefulWidget {
  const _Gallery(this.images, this.initial);
  final List<String> images;
  final int initial;

  @override
  State<_Gallery> createState() => _GalleryState();
}

class _GalleryState extends State<_Gallery> {
  late final _pages = PageController(initialPage: widget.initial);

  @override
  void dispose() {
    _pages.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: Colors.black,
        appBar: AppBar(backgroundColor: Colors.black, foregroundColor: Colors.white),
        body: PageView.builder(
          controller: _pages,
          itemCount: widget.images.length,
          itemBuilder: (_, i) => InteractiveViewer(maxScale: 4, child: Center(child: StoreImage(widget.images[i], fit: BoxFit.contain, cacheWidth: 1600))),
        ),
      );
}
