import 'package:cached_network_image/cached_network_image.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../core/api.dart';
import '../core/app_state.dart';
import '../core/theme.dart';

void snack(BuildContext context, String msg, {String? action, VoidCallback? onAction, double above = 0}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(
      content: Text(msg),
      persist: false,
      // فوق شريط الشراء حتى لا يغطيه
      margin: above == 0 ? null : EdgeInsets.fromLTRB(16, 0, 16, above),
      action: action == null ? null : SnackBarAction(label: action, onPressed: onAction!),
    ));
}

String errorText(Object e) => e is ApiException ? e.message : 'حدث خطأ، حاول مرة أخرى.';

Future<void> openUrl(BuildContext context, String url) async {
  var ok = false;
  try {
    ok = await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
  } catch (_) {
    // لا يوجد تطبيق يفتح الرابط
  }
  if (!ok && context.mounted) snack(context, 'تعذّر فتح الرابط على هذا الجهاز.');
}

Future<void> openWhatsApp(BuildContext context, [String text = '']) {
  final n = AppScope.read(context).config?.whatsapp ?? '967785566941';
  return openUrl(context, 'https://wa.me/$n${text.isEmpty ? '' : '?text=${Uri.encodeComponent(text)}'}');
}

Future<void> callPhone(BuildContext context, String number) => openUrl(context, 'tel:$number');

Future<T?> push<T>(BuildContext context, Widget page) => Navigator.of(context).push<T>(MaterialPageRoute(builder: (_) => page));

/// صورة المنتج، أو شعار المتجر الخفيف عندما لا توجد صورة.
class StoreImage extends StatelessWidget {
  const StoreImage(this.url, {super.key, this.fit = BoxFit.cover, this.cacheWidth = 600});
  final String? url;
  final BoxFit fit;
  final int cacheWidth;

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final placeholder = ColoredBox(
      color: Brand.of(context).soft,
      child: Center(
        child: FractionallySizedBox(
          widthFactor: .46,
          child: Opacity(opacity: .22, child: Image.asset(dark ? 'assets/img/mark_dark.png' : 'assets/img/mark_light.png', excludeFromSemantics: true)),
        ),
      ),
    );
    if (url == null) return placeholder;
    return CachedNetworkImage(
      imageUrl: url!,
      fit: fit,
      memCacheWidth: cacheWidth,
      fadeInDuration: const Duration(milliseconds: 180),
      placeholder: (_, _) => ColoredBox(color: Brand.of(context).soft),
      errorWidget: (_, _, _) => placeholder,
    );
  }
}

/// رسالة وسط الشاشة: فارغ، أو خطأ مع إعادة المحاولة.
class Message extends StatelessWidget {
  const Message({super.key, required this.icon, required this.title, this.text, this.action, this.onAction});

  factory Message.error(Object e, VoidCallback retry) => Message(
        icon: e is ApiException && e.offline ? Icons.wifi_off_rounded : Icons.error_outline_rounded,
        title: e is ApiException && e.offline ? 'لا يوجد اتصال' : 'تعذّر التحميل',
        text: errorText(e),
        action: 'إعادة المحاولة',
        onAction: retry,
      );

  final IconData icon;
  final String title;
  final String? text;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(32),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Container(
            width: 88,
            height: 88,
            decoration: BoxDecoration(color: brand.accentSoft, shape: BoxShape.circle),
            child: Icon(icon, size: 40, color: brand.accentText),
          ),
          const SizedBox(height: 18),
          Text(title, textAlign: TextAlign.center, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
          if (text != null) Padding(padding: const EdgeInsets.only(top: 6), child: Text(text!, textAlign: TextAlign.center, style: TextStyle(color: brand.muted))),
          if (action != null) Padding(padding: const EdgeInsets.only(top: 20), child: FilledButton(onPressed: onAction, child: Text(action!))),
        ]),
      ),
    );
  }
}

/// تحميل ثم عرض، مع حالة الخطأ وإعادة المحاولة والسحب للتحديث.
class Loader<T> extends StatefulWidget {
  const Loader({super.key, required this.load, required this.builder, this.initial, this.placeholder});
  final Future<T> Function() load;
  final Widget Function(BuildContext, T) builder;
  final T? initial;
  final Widget? placeholder;

  @override
  State<Loader<T>> createState() => LoaderState<T>();
}

class LoaderState<T> extends State<Loader<T>> {
  late T? _data = widget.initial;
  Object? _error;

  @override
  void initState() {
    super.initState();
    reload();
  }

  Future<void> reload() async {
    if (_error != null) setState(() => _error = null);
    try {
      final d = await widget.load();
      if (mounted) setState(() => _data = d);
    } catch (e) {
      if (!mounted) return;
      // نبقي آخر نسخة محفوظة على الشاشة عند انقطاع الإنترنت
      if (_data != null) {
        snack(context, errorText(e));
      } else {
        setState(() => _error = e);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final data = _data;
    if (data != null) return RefreshIndicator(onRefresh: reload, child: widget.builder(context, data));
    if (_error != null) return Message.error(_error!, reload);
    return widget.placeholder ?? const Center(child: CircularProgressIndicator());
  }
}

/// زر يعرض مؤشر الانتظار ويمنع الضغط المتكرر.
class BusyButton extends StatefulWidget {
  const BusyButton({super.key, required this.label, required this.onPressed, this.style, this.icon});
  final String label;
  final Future<void> Function()? onPressed;
  final ButtonStyle? style;
  final IconData? icon;

  @override
  State<BusyButton> createState() => _BusyButtonState();
}

class _BusyButtonState extends State<BusyButton> {
  bool _busy = false;

  Future<void> _run() async {
    setState(() => _busy = true);
    try {
      await widget.onPressed!();
    } catch (e) {
      if (mounted) snack(context, errorText(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => FilledButton(
        style: widget.style,
        onPressed: _busy || widget.onPressed == null ? null : _run,
        child: _busy
            ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.6, semanticsLabel: 'جارٍ التنفيذ'))
            : Row(mainAxisSize: MainAxisSize.min, children: [
                if (widget.icon != null) Padding(padding: const EdgeInsetsDirectional.only(end: 8), child: Icon(widget.icon, size: 20)),
                Flexible(child: Text(widget.label, overflow: TextOverflow.ellipsis)),
              ]),
      );
}

/// لوحة بإطار خفيف تجمع محتوى واحداً.
class Panel extends StatelessWidget {
  const Panel({super.key, this.title, required this.child, this.padding = const EdgeInsets.all(16)});
  final String? title;
  final Widget child;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) => Material(
        color: Theme.of(context).colorScheme.surface,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18), side: BorderSide(color: Brand.of(context).line)),
        clipBehavior: Clip.antiAlias,
        child: Padding(
          padding: padding,
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            if (title != null) Padding(padding: const EdgeInsets.only(bottom: 12), child: Text(title!, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700))),
            child,
          ]),
        ),
      );
}

/// سطر في ملخص المبالغ.
class SumRow extends StatelessWidget {
  const SumRow(this.label, this.value, {super.key, this.strong = false, this.color});
  final String label;
  final String value;
  final bool strong;
  final Color? color;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 5),
        child: LayoutBuilder(
          builder: (context, box) => Row(children: [
            Expanded(child: Text(label, style: TextStyle(fontSize: strong ? 17 : 15, fontWeight: strong ? FontWeight.w700 : FontWeight.w400, color: strong ? null : Brand.of(context).muted))),
            const SizedBox(width: 8),
            // مع الخط الكبير يلتف المبلغ بدل أن يخرج عن الشاشة
            ConstrainedBox(
              constraints: BoxConstraints(maxWidth: box.maxWidth * .62),
              child: Text(value, textAlign: TextAlign.end, style: TextStyle(fontSize: strong ? 19 : 15, fontWeight: strong ? FontWeight.w900 : FontWeight.w700, color: color)),
            ),
          ]),
        ),
      );
}

/// خيار واحد من مجموعة (طريقة الدفع، الاستلام، المقاس).
class ChoiceBox extends StatelessWidget {
  const ChoiceBox({super.key, required this.selected, required this.onTap, required this.child, this.padding = const EdgeInsets.symmetric(horizontal: 14, vertical: 12)});
  final bool selected;
  final VoidCallback? onTap;
  final Widget child;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    return Semantics(
      inMutuallyExclusiveGroup: true,
      checked: selected,
      enabled: onTap != null,
      child: Material(
        color: selected ? brand.accentSoft : Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: BorderSide(color: selected ? orange : brand.line, width: selected ? 1.8 : 1)),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Opacity(opacity: onTap == null ? .45 : 1, child: Padding(padding: padding, child: child)),
        ),
      ),
    );
  }
}

/// زر الكمية.
class QtyStepper extends StatelessWidget {
  const QtyStepper({super.key, required this.qty, required this.max, required this.onChanged, this.min = 1});
  final int qty;
  final int min;
  final int max;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    Widget btn(IconData i, String tip, bool on, int to) => IconButton(onPressed: on ? () => onChanged(to) : null, icon: Icon(i, size: 20), tooltip: tip, constraints: const BoxConstraints.tightFor(width: 48, height: 48));
    return DecoratedBox(
      decoration: BoxDecoration(color: brand.soft, borderRadius: BorderRadius.circular(14)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        btn(Icons.add_rounded, 'زيادة الكمية', qty < max, qty + 1),
        ConstrainedBox(
          constraints: const BoxConstraints(minWidth: 28),
          child: Text('$qty', textAlign: TextAlign.center, semanticsLabel: 'الكمية $qty', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
        ),
        btn(qty <= 1 && min == 0 ? Icons.delete_outline_rounded : Icons.remove_rounded, qty <= 1 && min == 0 ? 'حذف من السلة' : 'إنقاص الكمية', qty > min, qty - 1),
      ]),
    );
  }
}

/// حقل نموذج بعنوان ظاهر فوقه.
class Field extends StatelessWidget {
  const Field({super.key, required this.label, required this.child});
  final String label;
  final Widget child;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Padding(padding: const EdgeInsets.only(bottom: 6), child: Text(label, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14))),
          child,
        ]),
      );
}

/// أرقام الجوال من اليسار لليمين، وتقبل الأرقام العربية.
class PhoneField extends StatelessWidget {
  const PhoneField(this.controller, {super.key, this.action = TextInputAction.next});
  final TextEditingController controller;
  final TextInputAction action;

  static String clean(String s) {
    const ar = '٠١٢٣٤٥٦٧٨٩';
    return s.split('').map((c) => ar.contains(c) ? '${ar.indexOf(c)}' : c).join().replaceAll(RegExp(r'[^\d+]'), '');
  }

  static String? validate(String? v) => RegExp(r'^\+?\d{7,15}$').hasMatch(clean(v ?? '')) ? null : 'اكتب رقم جوال صحيح.';

  @override
  Widget build(BuildContext context) => TextFormField(
        controller: controller,
        keyboardType: TextInputType.phone,
        textDirection: TextDirection.ltr,
        textAlign: TextAlign.right,
        autofillHints: const [AutofillHints.telephoneNumber],
        textInputAction: action,
        decoration: const InputDecoration(hintText: '7XXXXXXXX', hintTextDirection: TextDirection.ltr),
        validator: validate,
      );
}
