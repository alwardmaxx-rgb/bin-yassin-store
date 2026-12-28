import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../core/app_state.dart';
import '../core/models.dart';
import '../core/theme.dart';
import '../widgets/common.dart';
import 'checkout_screen.dart';
import 'product_screen.dart';
import 'shell.dart';

class CartScreen extends StatefulWidget {
  const CartScreen({super.key});

  @override
  State<CartScreen> createState() => _CartScreenState();
}

class _CartScreenState extends State<CartScreen> {
  final _coupon = TextEditingController();
  Timer? _debounce;
  Quote? _quote;
  Object? _error;
  String? _couponError;
  List<String> _warnings = const [];
  String? _seen;
  int _request = 0;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final app = AppScope.of(context);
    final sign = [for (final i in app.cart) '${i.key}x${i.qty}', app.coupon, app.customer?.phone].join('|');
    if (sign == _seen) return;
    _seen = sign;
    if (app.coupon.isNotEmpty) _coupon.text = app.coupon;
    _debounce?.cancel();
    if (app.cart.isNotEmpty) _debounce = Timer(const Duration(milliseconds: 350), _refresh);
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _coupon.dispose();
    super.dispose();
  }

  /// المتجر هو من يحسب الأسعار والكميات، والتطبيق يعرضها فقط.
  Future<void> _refresh() async {
    final app = AppScope.read(context);
    final req = ++_request;
    try {
      final q = await app.quote();
      if (!mounted || req != _request) return;
      _error = null;
      _couponError = q.couponError;
      if (q.couponError != null) app.setCoupon('');
      if (q.warnings.isNotEmpty) _warnings = q.warnings;
      _quote = q;
      _seen = [for (final i in q.lines) '${i.key}x${i.qty}', app.coupon, app.customer?.phone].join('|');
      app.setCart(q.lines);
      setState(() {});
    } catch (e) {
      if (mounted && req == _request) setState(() => _error = e);
    }
  }

  void _applyCoupon() {
    FocusScope.of(context).unfocus();
    AppScope.read(context).setCoupon(_coupon.text.trim().toUpperCase());
    setState(() => _couponError = null);
    _refresh();
  }

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final brand = Brand.of(context);
    if (app.cart.isEmpty) {
      return Scaffold(
        appBar: AppBar(title: const Text('السلة')),
        body: Column(children: [
          if (_warnings.isNotEmpty) Padding(padding: const EdgeInsets.all(16), child: _Warnings(_warnings, () => setState(() => _warnings = const []))),
          Expanded(child: Message(icon: Icons.shopping_cart_outlined, title: 'سلتك فارغة', text: 'أضف ما يحتاجه بيتك وارجع لإتمام الطلب.', action: 'تصفّح المنتجات', onAction: () => Shell.open(context, Shell.home))),
        ]),
      );
    }
    final q = _quote;
    final subtotal = app.cart.fold(0, (s, i) => s + i.unit * i.qty);
    // الخصم من آخر تسعير، ويُحدَّث بعد لحظة من أي تعديل
    final fresh = q != null && q.subtotal == subtotal;
    final discount = fresh ? q.discount : 0;
    final free = app.config?.freeOver ?? 0;
    final left = free - (subtotal - discount);
    return Scaffold(
      appBar: AppBar(title: Text('السلة (${app.cartCount})')),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 24), children: [
          if (_warnings.isNotEmpty) Padding(padding: const EdgeInsets.only(bottom: 12), child: _Warnings(_warnings, () => setState(() => _warnings = const []))),
          if (free > 0)
            Padding(
              padding: const EdgeInsets.only(bottom: 14),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(left > 0 ? 'أضف بقيمة ${app.money(left)} ليصبح التوصيل مجانياً' : 'التوصيل مجاني لهذا الطلب', style: const TextStyle(fontWeight: FontWeight.w600)),
                const SizedBox(height: 8),
                LinearProgressIndicator(value: ((free - left) / free).clamp(0, 1), color: left > 0 ? orange : brand.ok, backgroundColor: brand.soft, minHeight: 8, borderRadius: BorderRadius.circular(8)),
              ]),
            ),
          for (final i in app.cart) Padding(padding: const EdgeInsets.only(bottom: 10), child: _Line(i)),
          const SizedBox(height: 6),
          Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Expanded(
              child: TextField(
                controller: _coupon,
                textCapitalization: TextCapitalization.characters,
                autocorrect: false,
                textInputAction: TextInputAction.done,
                onSubmitted: (_) => _applyCoupon(),
                decoration: InputDecoration(hintText: 'كود الخصم', errorText: _couponError, prefixIcon: const Icon(Icons.local_offer_outlined)),
              ),
            ),
            const SizedBox(width: 10),
            OutlinedButton(onPressed: _applyCoupon, child: const Text('تطبيق')),
          ]),
          const SizedBox(height: 16),
          Panel(
            child: Column(children: [
              SumRow('المجموع', app.money(subtotal)),
              if (discount > 0) SumRow('الخصم${q!.coupon == null ? '' : ' (${q.coupon})'}', '− ${app.money(discount)}', color: brand.ok),
              const Divider(height: 18),
              SumRow('الإجمالي قبل التوصيل', app.money(subtotal - discount), strong: true),
            ]),
          ),
          if (_error != null) Padding(padding: const EdgeInsets.only(top: 12), child: Text(errorText(_error!), textAlign: TextAlign.center, style: TextStyle(color: Theme.of(context).colorScheme.error))),
        ]),
      ),
      bottomNavigationBar: DecoratedBox(
        decoration: BoxDecoration(border: Border(top: BorderSide(color: brand.line))),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
          child: FilledButton(style: ctaStyle, onPressed: () => push(context, const CheckoutScreen()), child: const Text('إتمام الطلب')),
        ),
      ),
    );
  }
}

class _Warnings extends StatelessWidget {
  const _Warnings(this.items, this.onClose);
  final List<String> items;
  final VoidCallback onClose;

  @override
  Widget build(BuildContext context) => Semantics(
        liveRegion: true,
        child: Container(
          padding: const EdgeInsetsDirectional.only(start: 14),
          decoration: BoxDecoration(color: Brand.of(context).accentSoft, borderRadius: BorderRadius.circular(14)),
          child: Row(children: [
            Expanded(child: Padding(padding: const EdgeInsets.symmetric(vertical: 10), child: Text(items.join('\n'), style: const TextStyle(height: 1.7, fontWeight: FontWeight.w600)))),
            IconButton(tooltip: 'إخفاء', onPressed: onClose, icon: const Icon(Icons.close_rounded, size: 20)),
          ]),
        ),
      );
}

class _Line extends StatelessWidget {
  const _Line(this.i);
  final CartItem i;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.read(context);
    final brand = Brand.of(context);
    void remove() {
      final before = app.cart;
      app.setQty(i, 0);
      snack(context, 'أُزيل المنتج من السلة', action: 'تراجع', onAction: () => app.setCart(before));
    }

    return Dismissible(
      key: ValueKey(i.key),
      direction: DismissDirection.endToStart,
      onDismissed: (_) => remove(),
      background: Container(
        alignment: AlignmentDirectional.centerEnd,
        padding: const EdgeInsets.symmetric(horizontal: 24),
        decoration: BoxDecoration(color: Theme.of(context).colorScheme.error, borderRadius: BorderRadius.circular(18)),
        child: const Icon(Icons.delete_outline_rounded, color: Colors.white),
      ),
      child: Panel(
        padding: const EdgeInsets.all(10),
        child: Row(children: [
          GestureDetector(
            onTap: () => push(context, ProductScreen(i.pid)),
            child: ClipRRect(borderRadius: BorderRadius.circular(12), child: SizedBox(width: 84, height: 84, child: StoreImage(i.image, cacheWidth: 260))),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(i.name, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600, height: 1.5)),
              if (i.options.isNotEmpty) Text(i.options, style: TextStyle(color: brand.muted, fontSize: 13)),
              const SizedBox(height: 4),
              Row(children: [
                Expanded(child: FittedBox(fit: BoxFit.scaleDown, alignment: AlignmentDirectional.centerStart, child: Text(app.money(i.unit * i.qty), style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 16)))),
                QtyStepper(qty: i.qty, min: 0, max: i.avail, onChanged: (n) => n == 0 ? remove() : app.setQty(i, n)),
              ]),
            ]),
          ),
        ]),
      ),
    );
  }
}
