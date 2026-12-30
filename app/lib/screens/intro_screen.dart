import 'package:material_ui/material_ui.dart';

import '../core/app_state.dart';
import '../core/theme.dart';
import 'auth_screen.dart';
import 'shell.dart';

/// أول شاشة في التطبيق: الشرح عند أول تشغيل، ثم المتجر مباشرة بعد ذلك.
class StartScreen extends StatelessWidget {
  const StartScreen({super.key});

  @override
  Widget build(BuildContext context) => AppScope.of(context).introSeen ? const Shell() : const IntroScreen();
}

typedef _Step = ({String title, String picture, Widget art, List<String> lines});

/// شرح مصوّر لطريقة الطلب والتتبع والحساب. الأرقام في الصورة هي أرقام الخطوات تحتها.
class IntroScreen extends StatefulWidget {
  const IntroScreen({super.key, this.replay = false});

  /// فُتح من «حسابي» للمراجعة، فيرجع إليها عند الانتهاء.
  final bool replay;

  @override
  State<IntroScreen> createState() => _IntroScreenState();
}

class _IntroScreenState extends State<IntroScreen> {
  final _pages = PageController();
  int _at = 0;

  static const _steps = <_Step>[
    (
      title: 'اختر منتجك',
      picture: 'صورة صفحة المنتج: الخيارات وزر أضف للسلة',
      art: _ProductArt(),
      lines: ['افتح المنتج واختر اللون أو المقاس إن وُجد.', 'اضغط «أضف للسلة»، وأكمل التسوق كما تحب.'],
    ),
    (
      title: 'أرسل طلبك',
      picture: 'صورة صفحة إتمام الطلب: العنوان والدفع وزر تأكيد الطلب',
      art: _CheckoutArt(),
      lines: ['من «السلة» اضغط «إتمام الطلب» واكتب اسمك ورقمك وعنوانك.', 'اختر طريقة الدفع.', 'راجع الإجمالي ثم اضغط «تأكيد الطلب».'],
    ),
    (
      title: 'تابع طلبك',
      picture: 'صورة صفحة الطلب: مراحل الطلب من الاستلام حتى التسليم',
      art: _TrackArt(),
      lines: ['افتح «حسابي» ثم «طلباتي» لترى كل طلباتك.', 'اضغط الطلب لتعرف أين وصل. ومن جوال آخر استخدم «تتبع طلب» برقم الطلب ورقم جوالك.'],
    ),
    (
      title: 'بحساب أو كزائر',
      picture: 'صورة خيارين: حساب جديد، أو الشراء كزائر',
      art: _AccountArt(),
      lines: ['الحساب يحفظ عنوانك ويجمع طلباتك. يكفيه اسمك ورقم جوالك وكلمة مرور.', 'أو اطلب كزائر مباشرة، ويمكنك إنشاء حساب في أي وقت.'],
    ),
  ];

  bool get _last => _at == _steps.length - 1;

  @override
  void dispose() {
    _pages.dispose();
    super.dispose();
  }

  void _finish() => widget.replay ? Navigator.pop(context) : AppScope.read(context).finishIntro();

  void _register() {
    final nav = Navigator.of(context);
    _finish();
    nav.push(MaterialPageRoute<void>(builder: (_) => const AuthScreen(register: true)));
  }

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    final guest = AppScope.of(context).customer == null;
    return Scaffold(
      body: SafeArea(
        child: Column(children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 8),
            child: Row(children: [
              const SizedBox(width: 12),
              Expanded(
                child: Semantics(
                  label: 'الخطوة ${_at + 1} من ${_steps.length}',
                  child: Row(children: [
                    for (var i = 0; i < _steps.length; i++)
                      AnimatedContainer(
                        duration: const Duration(milliseconds: 220),
                        margin: const EdgeInsetsDirectional.only(end: 6),
                        width: i == _at ? 28 : 8,
                        height: 8,
                        decoration: BoxDecoration(color: i == _at ? orange : brand.line, borderRadius: BorderRadius.circular(4)),
                      ),
                  ]),
                ),
              ),
              Visibility.maintain(visible: !_last, child: TextButton(onPressed: _last ? null : _finish, child: Text(widget.replay ? 'إغلاق' : 'تخطي'))),
            ]),
          ),
          Expanded(
            child: PageView(controller: _pages, onPageChanged: (i) => setState(() => _at = i), children: [for (final s in _steps) _IntroPage(s)]),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 8, 20, 16),
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              if (!_last)
                FilledButton(style: ctaStyle, onPressed: () => _pages.nextPage(duration: const Duration(milliseconds: 320), curve: Curves.easeOutCubic), child: const Text('التالي'))
              else ...[
                FilledButton(style: ctaStyle, onPressed: _finish, child: Text(widget.replay ? 'فهمت' : (guest ? 'تسوّق كزائر' : 'ابدأ التسوق'))),
                if (guest) ...[const SizedBox(height: 8), OutlinedButton(onPressed: _register, child: const Text('إنشاء حساب'))],
              ],
            ]),
          ),
        ]),
      ),
    );
  }
}

class _IntroPage extends StatelessWidget {
  const _IntroPage(this.s);
  final _Step s;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
        builder: (context, box) => SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(24, 4, 24, 12),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 520),
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                Semantics(
                  image: true,
                  label: s.picture,
                  child: ExcludeSemantics(child: SizedBox(height: (box.maxHeight * .56).clamp(190, 520), child: _Phone(s.art))),
                ),
                const SizedBox(height: 18),
                Text(s.title, textAlign: TextAlign.center, style: const TextStyle(fontSize: 26, height: 1.4, fontWeight: FontWeight.w900)),
                const SizedBox(height: 10),
                for (final (i, l) in s.lines.indexed)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      _Num(i + 1),
                      const SizedBox(width: 12),
                      Expanded(child: Text(l, style: const TextStyle(fontSize: 16, height: 1.6))),
                    ]),
                  ),
              ]),
            ),
          ),
        ),
      );
}

class _Num extends StatelessWidget {
  const _Num(this.n);
  final int n;

  @override
  Widget build(BuildContext context) => Container(
        width: 26,
        height: 26,
        alignment: Alignment.center,
        decoration: BoxDecoration(color: orange, shape: BoxShape.circle, border: Border.all(color: Colors.white, width: 2)),
        child: Text('$n', textScaler: TextScaler.noScaling, style: const TextStyle(color: navy, fontSize: 13, height: 1.1, fontWeight: FontWeight.w900)),
      );
}

/* ---------- الصور: نسخ مصغّرة من شاشات التطبيق نفسها ---------- */

const _w = 280.0, _h = 380.0;

class _Phone extends StatelessWidget {
  const _Phone(this.screen);
  final Widget screen;

  @override
  Widget build(BuildContext context) => FittedBox(
        child: MediaQuery.withNoTextScaling(
          child: Container(
            width: _w + 16,
            height: _h + 16,
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(color: navy, borderRadius: BorderRadius.circular(38), border: Border.all(color: Brand.of(context).line)),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(30),
              child: ColoredBox(color: Theme.of(context).scaffoldBackgroundColor, child: Padding(padding: const EdgeInsets.all(16), child: screen)),
            ),
          ),
        ),
      );
}

/// يضع رقم الخطوة على زاوية العنصر المقصود.
class _Mark extends StatelessWidget {
  const _Mark(this.n, this.child);
  final int n;
  final Widget child;

  @override
  Widget build(BuildContext context) => Stack(clipBehavior: Clip.none, children: [child, PositionedDirectional(top: -9, start: -9, child: _Num(n))]);
}

class _Btn extends StatelessWidget {
  const _Btn(this.text);
  final String text;

  @override
  Widget build(BuildContext context) => Container(
        height: 44,
        alignment: Alignment.center,
        decoration: BoxDecoration(color: orange, borderRadius: BorderRadius.circular(12)),
        child: Text(text, style: const TextStyle(color: navy, fontSize: 15, fontWeight: FontWeight.w900)),
      );
}

class _Box extends StatelessWidget {
  const _Box({required this.child, this.selected = false});
  final Widget child;
  final bool selected;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: selected ? Brand.of(context).accentSoft : Theme.of(context).colorScheme.surface,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: selected ? orange : Brand.of(context).line, width: selected ? 2 : 1),
        ),
        child: child,
      );
}

class _ProductArt extends StatelessWidget {
  const _ProductArt();

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Expanded(
        child: DecoratedBox(
          decoration: BoxDecoration(color: brand.soft, borderRadius: BorderRadius.circular(18)),
          child: Icon(Icons.coffee_rounded, size: 92, color: brand.accentText),
        ),
      ),
      const SizedBox(height: 12),
      const Text('كوب سيراميك بغطاء', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
      const SizedBox(height: 14),
      _Mark(
        1,
        Row(children: [
          for (final (i, s) in const ['أبيض', 'أزرق', 'أخضر'].indexed) ...[
            if (i > 0) const SizedBox(width: 8),
            Expanded(child: _Box(selected: i == 1, child: Text(s, maxLines: 1, textAlign: TextAlign.center, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)))),
          ],
        ]),
      ),
      const SizedBox(height: 18),
      const _Mark(2, _Btn('أضف للسلة')),
    ]);
  }
}

class _CheckoutArt extends StatelessWidget {
  const _CheckoutArt();

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    Widget field(IconData i, String t) => Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: _Box(child: Row(children: [Icon(i, size: 18, color: brand.accentText), const SizedBox(width: 8), Text(t, style: TextStyle(fontSize: 13, color: brand.muted))])),
        );
    Widget pay(IconData i, String t, {bool on = false}) => Expanded(
          child: _Box(
            selected: on,
            child: Column(children: [
              Icon(i, size: 24, color: brand.accentText),
              const SizedBox(height: 4),
              Text(t, maxLines: 1, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
            ]),
          ),
        );
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const Text('إتمام الطلب', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w900)),
      const SizedBox(height: 14),
      _Mark(1, Column(children: [field(Icons.person_outline_rounded, 'الاسم'), field(Icons.phone_outlined, 'رقم الجوال'), field(Icons.location_on_outlined, 'العنوان')])),
      const SizedBox(height: 10),
      _Mark(2, Row(children: [pay(Icons.payments_outlined, 'عند الاستلام', on: true), const SizedBox(width: 8), pay(Icons.chat_outlined, 'واتساب')])),
      const Spacer(),
      const _Mark(3, _Btn('تأكيد الطلب')),
    ]);
  }
}

class _TrackArt extends StatelessWidget {
  const _TrackArt();

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    const flow = ['استلمنا طلبك', 'تم التأكيد', 'قيد التجهيز', 'مع المندوب', 'تم التسليم'];
    const at = 3;
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      _Mark(
        1,
        _Box(
          child: Row(children: [
            Icon(Icons.receipt_long_outlined, color: brand.accentText),
            const SizedBox(width: 10),
            const Expanded(child: Text('طلباتي', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700))),
            Icon(Icons.chevron_right_rounded, color: brand.muted),
          ]),
        ),
      ),
      const SizedBox(height: 22),
      Expanded(
        child: _Mark(
          2,
          SizedBox.expand(
            child: _Box(
              child: Column(mainAxisAlignment: MainAxisAlignment.spaceEvenly, children: [
                for (final (i, s) in flow.indexed)
                  Row(children: [
                    Icon(i <= at ? Icons.check_circle_rounded : Icons.radio_button_unchecked_rounded, size: 24, color: i <= at ? brand.ok : brand.line),
                    const SizedBox(width: 10),
                    Expanded(child: Text(s, style: TextStyle(fontSize: 15, fontWeight: i == at ? FontWeight.w900 : FontWeight.w400, color: i <= at ? null : brand.muted))),
                    if (i == at) Icon(Icons.local_shipping_rounded, size: 24, color: brand.accentText),
                  ]),
              ]),
            ),
          ),
        ),
      ),
    ]);
  }
}

class _AccountArt extends StatelessWidget {
  const _AccountArt();

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    Widget card(int n, IconData i, String t, String sub, {bool on = false}) => Expanded(
          child: _Mark(
            n,
            SizedBox.expand(
              child: _Box(
                selected: on,
                child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                  Icon(i, size: 50, color: brand.accentText),
                  const SizedBox(height: 8),
                  Text(t, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900)),
                  Text(sub, textAlign: TextAlign.center, style: TextStyle(fontSize: 13, color: brand.muted)),
                ]),
              ),
            ),
          ),
        );
    return Column(children: [
      card(1, Icons.account_circle_outlined, 'حساب جديد', 'عنوانك محفوظ وطلباتك في مكان واحد', on: true),
      const SizedBox(height: 18),
      card(2, Icons.shopping_bag_outlined, 'زائر', 'اطلب مباشرة بلا تسجيل'),
    ]);
  }
}
