import 'package:material_ui/material_ui.dart';
import 'package:package_info_plus/package_info_plus.dart';

import '../core/app_state.dart';
import '../core/models.dart';
import '../core/theme.dart';
import '../widgets/common.dart';
import 'auth_screen.dart';
import 'intro_screen.dart';
import 'order_screen.dart';
import 'page_screen.dart';
import 'profile_screen.dart';

class AccountScreen extends StatelessWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final brand = Brand.of(context);
    final c = app.customer;
    final cfg = app.config;
    return Scaffold(
      appBar: AppBar(title: const Text('حسابي')),
      body: ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 28), children: [
        if (c == null)
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(color: navy, borderRadius: BorderRadius.circular(22)),
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              const Text('أهلاً بك في بن ياسين', style: TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w900)),
              const Text('الحساب اختياري. يحفظ عنوانك ويجمع طلباتك في مكان واحد.', style: TextStyle(color: Color(0xFFD5DCEE), height: 1.7)),
              const SizedBox(height: 14),
              Row(children: [
                Expanded(child: FilledButton(style: ctaStyle, onPressed: () => push(context, const AuthScreen()), child: const Text('دخول'))),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton(
                    style: OutlinedButton.styleFrom(foregroundColor: Colors.white, side: const BorderSide(color: Color(0xFF5A6EA3))),
                    onPressed: () => push(context, const AuthScreen(register: true)),
                    child: const Text('حساب جديد'),
                  ),
                ),
              ]),
            ]),
          )
        else ...[
          Panel(
            child: Row(children: [
              CircleAvatar(radius: 26, backgroundColor: brand.accentSoft, child: Icon(Icons.person_rounded, color: brand.accentText)),
              const SizedBox(width: 14),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(c.name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                  Text(c.phone, textDirection: TextDirection.ltr, style: TextStyle(color: brand.muted)),
                ]),
              ),
              if (c.points != null)
                Column(children: [
                  Text('${c.points}', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w900, color: brand.accentText)),
                  Text('نقطة', style: TextStyle(color: brand.muted, fontSize: 12)),
                ]),
            ]),
          ),
        ],
        const SizedBox(height: 14),
        _Group([
          _Item(Icons.receipt_long_outlined, 'طلباتي', () => push(context, const OrdersScreen())),
          _Item(Icons.local_shipping_outlined, 'تتبع طلب', () => push(context, const TrackScreen())),
          if (c != null) _Item(Icons.edit_outlined, 'بياناتي وكلمة المرور', () => push(context, const ProfileScreen())),
        ]),
        const SizedBox(height: 14),
        Panel(
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            const Text('العملة', style: TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            SegmentedButton<String>(
              showSelectedIcon: false,
              segments: const [ButtonSegment(value: 'YER', label: Text('ريال يمني')), ButtonSegment(value: 'SAR', label: Text('ريال سعودي'))],
              selected: {app.currency},
              onSelectionChanged: (s) => app.setCurrency(s.first),
            ),
            const SizedBox(height: 16),
            const Text('المظهر', style: TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            SegmentedButton<ThemeMode>(
              showSelectedIcon: false,
              segments: const [ButtonSegment(value: ThemeMode.system, label: Text('تلقائي')), ButtonSegment(value: ThemeMode.light, label: Text('فاتح')), ButtonSegment(value: ThemeMode.dark, label: Text('داكن'))],
              selected: {app.themeMode},
              onSelectionChanged: (s) => app.setTheme(s.first),
            ),
          ]),
        ),
        const SizedBox(height: 14),
        _Group([
          _Item(Icons.help_outline_rounded, 'طريقة استخدام التطبيق', () => push(context, const IntroScreen(replay: true))),
          _Item(Icons.chat_outlined, 'راسلنا على الواتساب', () => openWhatsApp(context)),
          for (final p in cfg?.phones ?? const <({String label, String number})>[]) _Item(Icons.call_outlined, p.label, () => callPhone(context, p.number), value: p.number),
        ]),
        const SizedBox(height: 14),
        _Group([
          // الخصوصية والشروط ظاهرتان دائماً حتى قبل تحميل الإعدادات
          for (final p in cfg?.pages ?? const [(slug: 'privacy', title: 'سياسة الخصوصية'), (slug: 'terms', title: 'الشروط والأحكام')])
            _Item(Icons.article_outlined, p.title, () => push(context, PageScreen(p.slug, p.title))),
        ]),
        if (c != null) ...[
          const SizedBox(height: 14),
          _Group([
            _Item(Icons.logout_rounded, 'تسجيل الخروج', app.signOut),
            _Item(Icons.delete_forever_outlined, 'حذف الحساب', () => push(context, const DeleteAccountScreen()), danger: true),
          ]),
        ],
        const SizedBox(height: 20),
        const _Version(),
      ]),
    );
  }
}

class _Item {
  const _Item(this.icon, this.title, this.onTap, {this.value, this.danger = false});
  final IconData icon;
  final String title;
  final VoidCallback onTap;
  final String? value;
  final bool danger;
}

class _Group extends StatelessWidget {
  const _Group(this.items);
  final List<_Item> items;

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    return Panel(
      padding: EdgeInsets.zero,
      child: Column(children: [
        for (final (i, e) in items.indexed) ...[
          if (i > 0) const Divider(indent: 56),
          ListTile(
            minTileHeight: 56,
            leading: Icon(e.icon, color: e.danger ? Theme.of(context).colorScheme.error : brand.accentText),
            title: Text(e.title, style: TextStyle(fontWeight: FontWeight.w600, color: e.danger ? Theme.of(context).colorScheme.error : null)),
            trailing: e.value != null ? Text(e.value!, textDirection: TextDirection.ltr, style: TextStyle(color: brand.muted, fontSize: 14)) : Icon(Icons.chevron_right_rounded, color: brand.muted),
            onTap: e.onTap,
          ),
        ],
      ]),
    );
  }
}

class _Version extends StatefulWidget {
  const _Version();

  @override
  State<_Version> createState() => _VersionState();
}

class _VersionState extends State<_Version> {
  late final _info = PackageInfo.fromPlatform();

  @override
  Widget build(BuildContext context) => FutureBuilder(
        future: _info,
        builder: (context, s) => TextButton(
          style: TextButton.styleFrom(foregroundColor: Brand.of(context).muted),
          onPressed: () => showLicensePage(context: context, applicationName: 'بن ياسين', applicationVersion: s.data?.version),
          child: Text('الإصدار ${s.data?.version ?? ''} · التراخيص'),
        ),
      );
}

class OrdersScreen extends StatelessWidget {
  const OrdersScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final guests = app.guestOrders;
    Widget empty() => ListView(children: const [SizedBox(height: 90), Message(icon: Icons.receipt_long_outlined, title: 'لا توجد طلبات بعد', text: 'ستجد هنا كل طلباتك وحالتها.')]);
    return Scaffold(
      appBar: AppBar(title: const Text('طلباتي')),
      body: app.signedIn
          ? Loader<List<OrderBrief>>(
              load: () async => mapList((await app.authed(() => app.api.get('orders')))['orders'], OrderBrief.fromJson),
              builder: (context, list) => list.isEmpty && guests.isEmpty
                  ? empty()
                  : ListView(padding: const EdgeInsets.all(16), children: [
                      for (final o in list) _OrderTile(o.number, '${o.createdAt} · ${app.money(o.total, currency: o.currency, rate: o.rate)}', status: o),
                      for (final o in guests.where((g) => !list.any((l) => l.number == g.number))) _OrderTile(o.number, 'طلب كزائر', phone: o.phone),
                    ]),
            )
          : guests.isEmpty
              ? empty()
              : ListView(padding: const EdgeInsets.all(16), children: [for (final o in guests) _OrderTile(o.number, 'اضغط لمعرفة حالة الطلب', phone: o.phone)]),
    );
  }
}

class _OrderTile extends StatelessWidget {
  const _OrderTile(this.number, this.sub, {this.status, this.phone});
  final String number;
  final String sub;
  final OrderBrief? status;
  final String? phone;

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Panel(
        padding: EdgeInsets.zero,
        child: ListTile(
          minTileHeight: 72,
          onTap: () => push(context, OrderScreen(number, phone: phone)),
          title: Text(number, textDirection: TextDirection.ltr, textAlign: TextAlign.right, style: const TextStyle(fontWeight: FontWeight.w700)),
          subtitle: Text(sub, style: TextStyle(color: brand.muted, fontSize: 13)),
          trailing: status == null
              ? Icon(Icons.chevron_right_rounded, color: brand.muted)
              : Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                  decoration: BoxDecoration(color: brand.accentSoft, borderRadius: BorderRadius.circular(20)),
                  child: Text(status!.statusLabel, style: TextStyle(color: status!.status == 'delivered' ? brand.ok : brand.accentText, fontWeight: FontWeight.w700, fontSize: 13)),
                ),
        ),
      ),
    );
  }
}

class TrackScreen extends StatefulWidget {
  const TrackScreen({super.key});

  @override
  State<TrackScreen> createState() => _TrackScreenState();
}

class _TrackScreenState extends State<TrackScreen> {
  final _form = GlobalKey<FormState>();
  final _number = TextEditingController();
  late final _phone = TextEditingController(text: AppScope.read(context).customer?.phone);

  @override
  void dispose() {
    _number.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _find() async {
    if (!_form.currentState!.validate()) return;
    final app = AppScope.read(context);
    final phone = PhoneField.clean(_phone.text);
    final o = await OrderScreen.fetch(app, _number.text.trim(), phone);
    app.addGuestOrder(o.number, phone);
    if (mounted) await push<void>(context, OrderScreen(o.number, phone: phone));
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('تتبع طلب')),
        body: Form(
          key: _form,
          autovalidateMode: AutovalidateMode.onUserInteractionIfError,
          child: ListView(padding: const EdgeInsets.all(20), children: [
            Field(
              label: 'رقم الطلب',
              child: TextFormField(
                controller: _number,
                textDirection: TextDirection.ltr,
                textAlign: TextAlign.right,
                autocorrect: false,
                textCapitalization: TextCapitalization.characters,
                textInputAction: TextInputAction.next,
                decoration: const InputDecoration(hintText: 'BY-261227-1234', hintTextDirection: TextDirection.ltr),
                validator: (v) => (v ?? '').trim().length < 6 ? 'اكتب رقم الطلب كاملاً.' : null,
              ),
            ),
            Field(label: 'رقم الجوال المستخدم في الطلب', child: PhoneField(_phone, action: TextInputAction.done)),
            BusyButton(label: 'عرض الطلب', onPressed: _find),
          ]),
        ),
      );
}
