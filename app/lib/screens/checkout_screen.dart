import 'dart:async';

import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api.dart';
import '../core/app_state.dart';
import '../core/models.dart';
import '../core/theme.dart';
import '../widgets/common.dart';
import 'auth_screen.dart';
import 'order_screen.dart';
import 'page_screen.dart';

class CheckoutScreen extends StatefulWidget {
  const CheckoutScreen({super.key});

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _address = TextEditingController();
  final _notes = TextEditingController();
  final _otp = TextEditingController();

  bool _pickup = false;
  int? _zone;
  int? _branch;
  String? _payment;
  bool _usePoints = false;
  Uint8List? _receipt;
  Quote? _quote;
  Object? _quoteError;
  int _request = 0;
  bool _sending = false;
  int _otpWait = 0;
  Timer? _otpTimer;

  @override
  void initState() {
    super.initState();
    _fill();
    unawaited(_reprice());
    // قد تكون المناطق أو طرق الدفع تغيّرت منذ آخر فتح
    unawaited(AppScope.read(context).refreshConfig().then((_) => _fixChoices()).catchError((_) {}));
  }

  void _fill() {
    final app = AppScope.read(context);
    final c = app.customer;
    if (c != null) {
      if (_name.text.isEmpty) _name.text = c.name;
      if (_phone.text.isEmpty) _phone.text = c.phone;
      if (_address.text.isEmpty) _address.text = c.address;
      _zone ??= c.zoneId;
    }
    _fixChoices();
  }

  /// يبقي الاختيارات ضمن المتاح فعلاً في إعدادات المتجر.
  void _fixChoices() {
    if (!mounted) return;
    final cfg = AppScope.read(context).config;
    if (cfg == null) return;
    setState(() {
      if (!cfg.zones.any((z) => z.id == _zone)) _zone = null;
      if (!cfg.branches.any((b) => b.id == _branch)) _branch = cfg.branches.firstOrNull?.id;
      if (cfg.branches.isEmpty) _pickup = false;
      if (cfg.zones.isEmpty && cfg.branches.isNotEmpty) _pickup = true;
      if (!cfg.payments.any((p) => p.key == _payment)) _payment = cfg.payments.firstOrNull?.key;
    });
  }

  @override
  void dispose() {
    _otpTimer?.cancel();
    for (final c in [_name, _phone, _address, _notes, _otp]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _reprice() async {
    final req = ++_request;
    setState(() => _quoteError = null);
    try {
      final q = await AppScope.read(context).quote(zoneId: _zone, pickup: _pickup, usePoints: _usePoints);
      if (mounted && req == _request) _showQuote(q);
    } catch (e) {
      if (mounted && req == _request) setState(() => _quoteError = e);
    }
  }

  void _showQuote(Quote q) {
    setState(() => _quote = q);
    if (q.warnings.isNotEmpty) snack(context, q.warnings.join('\n'));
    AppScope.read(context).setCart(q.lines);
    if (q.lines.isEmpty) Navigator.pop(context);
  }

  Future<void> _pickReceipt() async {
    final src = await showModalBottomSheet<ImageSource>(
      context: context,
      builder: (context) => SafeArea(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          ListTile(leading: const Icon(Icons.photo_library_outlined), title: const Text('اختر من الصور'), onTap: () => Navigator.pop(context, ImageSource.gallery)),
          ListTile(leading: const Icon(Icons.photo_camera_outlined), title: const Text('التقط صورة'), onTap: () => Navigator.pop(context, ImageSource.camera)),
          const SizedBox(height: 8),
        ]),
      ),
    );
    if (src == null) return;
    try {
      final f = await ImagePicker().pickImage(source: src, maxWidth: 1600, maxHeight: 2400, imageQuality: 82, requestFullMetadata: false);
      final bytes = await f?.readAsBytes();
      if (bytes != null && mounted) setState(() => _receipt = bytes);
    } on PlatformException {
      if (mounted) snack(context, 'لم نتمكن من فتح الصور. اسمح بالوصول من إعدادات الجهاز ثم حاول مرة أخرى.');
    }
  }

  Future<void> _sendOtp() async {
    if (PhoneField.validate(_phone.text) != null) {
      snack(context, 'اكتب رقم جوال صحيح أولاً.');
      return;
    }
    final j = await AppScope.read(context).api.post('otp', {'phone': PhoneField.clean(_phone.text)});
    if (!mounted) return;
    snack(context, j['msg'] as String);
    _otpTimer?.cancel();
    setState(() => _otpWait = 60);
    _otpTimer = Timer.periodic(const Duration(seconds: 1), (t) {
      setState(() => _otpWait--);
      if (_otpWait <= 0) t.cancel();
    });
  }

  Future<void> _submit() async {
    final app = AppScope.read(context);
    if (!_form.currentState!.validate()) {
      snack(context, 'أكمل البيانات المطلوبة.');
      return;
    }
    if (_payment == 'transfer' && _receipt == null) {
      snack(context, 'أرفق صورة إيصال التحويل.');
      return;
    }
    final q = _quote;
    if (q == null) return;
    setState(() => _sending = true);
    final body = <String, dynamic>{
      'request_id': app.orderRequestId(),
      'items': [for (final i in app.cart) i.toRequest()],
      'coupon': app.coupon,
      'use_points': _usePoints,
      'expected_total': q.total,
      'name': _name.text.trim(),
      'phone': PhoneField.clean(_phone.text),
      'address': _address.text.trim(),
      'notes': _notes.text.trim(),
      'delivery_type': _pickup ? 'pickup' : 'delivery',
      'zone_id': _zone,
      'branch_id': _branch,
      'payment': _payment,
      'otp_code': _otp.text.trim(),
      'currency': app.currency,
    };
    try {
      final j = _payment == 'transfer' ? await app.api.postWithImage('order', body, 'receipt', _receipt!) : await app.api.post('order', body);
      final o = OrderDetail.fromJson(j['order'] as Json);
      app.orderPlaced(o);
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(MaterialPageRoute<void>(builder: (_) => OrderScreen.placed(o)), (r) => r.isFirst);
    } on ApiException catch (e) {
      if (!mounted) return;
      final fresh = e.data['quote'];
      if (fresh != null) _showQuote(Quote.fromJson(fresh as Json));
      if (mounted) snack(context, e.offline ? 'انقطع الاتصال قبل وصول الرد. أعد المحاولة، ولن يتكرر طلبك.' : e.message);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final cfg = app.config;
    final brand = Brand.of(context);
    if (cfg == null) {
      return Scaffold(appBar: AppBar(title: const Text('إتمام الطلب')), body: Loader<bool>(load: () => app.refreshConfig().then((_) => true), builder: (_, _) => const SizedBox()));
    }
    if (cfg.payments.isEmpty || (cfg.zones.isEmpty && cfg.branches.isEmpty)) {
      return Scaffold(
        appBar: AppBar(title: const Text('إتمام الطلب')),
        body: Message(
          icon: Icons.chat_outlined,
          title: 'أكمل طلبك على الواتساب',
          text: 'أرسل محتويات سلتك ونتفق معك على التوصيل والدفع.',
          action: 'أرسل السلة على الواتساب',
          onAction: () => openWhatsApp(context, 'السلام عليكم، أريد طلب:\n${app.cart.map((i) => '• ${i.name}${i.options.isEmpty ? '' : ' (${i.options})'} × ${i.qty}').join('\n')}'),
        ),
      );
    }
    final q = _quote;
    final needZone = !_pickup && _zone == null;
    return Scaffold(
      appBar: AppBar(title: const Text('إتمام الطلب')),
      body: AbsorbPointer(
        absorbing: _sending,
        child: Form(
          key: _form,
          autovalidateMode: AutovalidateMode.onUserInteractionIfError,
          child: ListView(
            keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
            children: [
              if (!app.signedIn)
                Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: Row(children: [
                    Expanded(child: Text('أكمل كزائر، أو ادخل حسابك لتعبئة بياناتك.', style: TextStyle(color: brand.muted))),
                    TextButton(
                      onPressed: () async {
                        await push<void>(context, const AuthScreen());
                        if (mounted) {
                          _fill();
                          unawaited(_reprice());
                        }
                      },
                      child: const Text('دخول'),
                    ),
                  ]),
                ),
              Panel(
                title: 'بيانات الطلب',
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  if (cfg.branches.isNotEmpty && cfg.zones.isNotEmpty) ...[
                    Row(children: [
                      Expanded(child: _choice(!_pickup, 'توصيل للبيت', Icons.local_shipping_outlined, () => _setPickup(false))),
                      const SizedBox(width: 10),
                      Expanded(child: _choice(_pickup, 'استلام من الفرع', Icons.storefront_outlined, () => _setPickup(true))),
                    ]),
                    const SizedBox(height: 16),
                  ],
                  Field(
                    label: 'الاسم الكامل',
                    child: TextFormField(
                      controller: _name,
                      maxLength: 120,
                      autofillHints: const [AutofillHints.name],
                      textInputAction: TextInputAction.next,
                      decoration: const InputDecoration(counterText: ''),
                      validator: (v) => (v ?? '').trim().length < 2 ? 'اكتب الاسم.' : null,
                    ),
                  ),
                  Field(label: 'رقم الجوال', child: PhoneField(_phone)),
                  if (cfg.otpRequired)
                    Field(
                      label: 'رمز التحقق',
                      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Expanded(
                          child: TextFormField(
                            controller: _otp,
                            maxLength: 4,
                            keyboardType: TextInputType.number,
                            textAlign: TextAlign.center,
                            textDirection: TextDirection.ltr,
                            autofillHints: const [AutofillHints.oneTimeCode],
                            decoration: const InputDecoration(hintText: '----', counterText: ''),
                          ),
                        ),
                        const SizedBox(width: 10),
                        BusyButton(label: _otpWait > 0 ? 'إعادة بعد $_otpWait' : 'أرسل الرمز', onPressed: _otpWait > 0 ? null : _sendOtp),
                      ]),
                    ),
                  if (_pickup)
                    Field(
                      label: 'الفرع',
                      child: DropdownButtonFormField<int>(
                        key: ValueKey('b${cfg.branches.length}'),
                        initialValue: _branch,
                        isExpanded: true,
                        items: [for (final b in cfg.branches) DropdownMenuItem(value: b.id, child: Text(b.address.isEmpty ? b.name : '${b.name} (${b.address})', overflow: TextOverflow.ellipsis))],
                        onChanged: (v) => _branch = v,
                      ),
                    )
                  else ...[
                    Field(
                      label: 'منطقة التوصيل',
                      child: DropdownButtonFormField<int>(
                        key: ValueKey('z${cfg.zones.length}-${app.signedIn}'),
                        initialValue: _zone,
                        isExpanded: true,
                        hint: const Text('اختر المنطقة'),
                        items: [for (final z in cfg.zones) DropdownMenuItem(value: z.id, child: Text('${z.name} (${z.fee == 0 ? 'مجاني' : app.money(z.fee)})', overflow: TextOverflow.ellipsis))],
                        validator: (v) => v == null ? 'اختر منطقة التوصيل.' : null,
                        onChanged: (v) {
                          setState(() => _zone = v);
                          _reprice();
                        },
                      ),
                    ),
                    Field(
                      label: 'العنوان بالتفصيل',
                      child: TextFormField(
                        controller: _address,
                        minLines: 2,
                        maxLines: 4,
                        maxLength: 500,
                        decoration: const InputDecoration(hintText: 'الحي، الشارع، أقرب معلم', counterText: ''),
                        validator: (v) => (v ?? '').trim().length < 5 ? 'اكتب العنوان بالتفصيل.' : null,
                      ),
                    ),
                  ],
                  Field(
                    label: 'ملاحظات (اختياري)',
                    child: TextFormField(controller: _notes, minLines: 1, maxLines: 4, maxLength: 500, decoration: const InputDecoration(hintText: 'وقت مناسب للتوصيل، أو أي ملاحظة', counterText: '')),
                  ),
                ]),
              ),
              const SizedBox(height: 14),
              Panel(
                title: 'طريقة الدفع',
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  for (final m in cfg.payments)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: ChoiceBox(
                        selected: _payment == m.key,
                        onTap: () => setState(() => _payment = m.key),
                        child: Row(children: [
                          Icon(switch (m.key) { 'cod' => Icons.payments_outlined, 'transfer' => Icons.account_balance_wallet_outlined, _ => Icons.chat_outlined }),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                              Text(m.label, style: const TextStyle(fontWeight: FontWeight.w700)),
                              Text(m.desc, style: TextStyle(color: brand.muted, fontSize: 13)),
                            ]),
                          ),
                        ]),
                      ),
                    ),
                  if (_payment == 'transfer') ...[
                    const SizedBox(height: 8),
                    const Text('حسابات التحويل', style: TextStyle(fontWeight: FontWeight.w700)),
                    SelectableText(cfg.wallets, style: const TextStyle(height: 1.9)),
                    const SizedBox(height: 10),
                    if (_receipt != null)
                      Padding(padding: const EdgeInsets.only(bottom: 10), child: ClipRRect(borderRadius: BorderRadius.circular(14), child: Image.memory(_receipt!, height: 170, fit: BoxFit.cover, semanticLabel: 'صورة الإيصال'))),
                    OutlinedButton.icon(onPressed: _pickReceipt, icon: const Icon(Icons.add_a_photo_outlined), label: Text(_receipt == null ? 'أرفق صورة الإيصال' : 'تغيير الصورة')),
                  ],
                ]),
              ),
              const SizedBox(height: 14),
              Panel(
                title: 'ملخص الطلب',
                child: q == null
                    ? (_quoteError != null
                        ? Column(children: [Text(errorText(_quoteError!), textAlign: TextAlign.center), TextButton(onPressed: _reprice, child: const Text('إعادة المحاولة'))])
                        : const Center(child: Padding(padding: EdgeInsets.all(12), child: CircularProgressIndicator())))
                    : Column(children: [
                        for (final l in q.lines) SumRow('${l.name} × ${l.qty}', app.money(l.unit * l.qty)),
                        const Divider(height: 18),
                        SumRow('المجموع', app.money(q.subtotal)),
                        if (q.discount > 0) SumRow('الخصم (${q.coupon})', '− ${app.money(q.discount)}', color: brand.ok),
                        if (q.pointsAvail > 0)
                          SwitchListTile(
                            contentPadding: EdgeInsets.zero,
                            title: Text('استخدم ${q.pointsAvail} نقطة (خصم ${app.money(q.pointsValue)})', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600)),
                            value: _usePoints,
                            onChanged: (v) {
                              setState(() => _usePoints = v);
                              _reprice();
                            },
                          ),
                        SumRow('التوصيل', _pickup ? 'استلام من الفرع' : (q.zone == null ? 'اختر المنطقة' : (q.fee == 0 ? 'مجاني' : app.money(q.fee)))),
                        const Divider(height: 18),
                        SumRow('الإجمالي', app.money(q.total), strong: true),
                        if (app.currency == 'SAR') SumRow('بالريال اليمني', app.money(q.total, currency: 'YER')),
                      ]),
              ),
              const SizedBox(height: 12),
              const LegalLine('بتأكيد الطلب فأنت توافق على'),
              if (cfg.securityNote.isNotEmpty) Text(cfg.securityNote, textAlign: TextAlign.center, style: TextStyle(color: brand.muted, fontSize: 13)),
            ],
          ),
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
          child: FilledButton(
            style: ctaStyle,
            onPressed: _sending || q == null ? null : _submit,
            child: _sending ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.6, semanticsLabel: 'جارٍ إرسال الطلب')) : Text(q == null || needZone ? 'تأكيد الطلب' : 'تأكيد الطلب • ${app.money(q.total)}'),
          ),
        ),
      ),
    );
  }

  void _setPickup(bool v) {
    if (_pickup == v) return;
    setState(() => _pickup = v);
    _reprice();
  }

  Widget _choice(bool on, String label, IconData icon, VoidCallback tap) => ChoiceBox(
        selected: on,
        onTap: tap,
        child: Column(children: [Icon(icon), const SizedBox(height: 4), Text(label, textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5))]),
      );
}
