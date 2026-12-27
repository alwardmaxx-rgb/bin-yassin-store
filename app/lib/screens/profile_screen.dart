import 'package:material_ui/material_ui.dart';

import '../core/app_state.dart';
import '../core/theme.dart';
import '../widgets/common.dart';
import 'auth_screen.dart';
import 'page_screen.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  final _form = GlobalKey<FormState>();
  final _passForm = GlobalKey<FormState>();
  late final _app = AppScope.read(context);
  late final _name = TextEditingController(text: _app.customer?.name);
  late final _address = TextEditingController(text: _app.customer?.address);
  final _old = TextEditingController();
  final _new = TextEditingController();
  late int? _zone = _app.customer?.zoneId;

  @override
  void dispose() {
    for (final c in [_name, _address, _old, _new]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    await _app.saveProfile({'name': _name.text.trim(), 'address': _address.text.trim(), 'zone_id': _zone});
    if (mounted) snack(context, 'تم حفظ بياناتك.');
  }

  Future<void> _changePassword() async {
    if (!_passForm.currentState!.validate()) return;
    await _app.authed(() => _app.api.post('password', {'password': _old.text, 'new_password': _new.text}));
    _old.clear();
    _new.clear();
    if (mounted) snack(context, 'تم تغيير كلمة المرور.');
  }

  @override
  Widget build(BuildContext context) {
    final zones = AppScope.of(context).config?.zones ?? const [];
    return Scaffold(
      appBar: AppBar(title: const Text('بياناتي')),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        Panel(
          child: Form(
            key: _form,
            autovalidateMode: AutovalidateMode.onUserInteractionIfError,
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Field(label: 'الاسم', child: TextFormField(controller: _name, validator: (v) => (v ?? '').trim().length < 2 ? 'اكتب الاسم.' : null)),
              if (zones.isNotEmpty)
                Field(
                  label: 'منطقة التوصيل',
                  child: DropdownButtonFormField<int>(
                    initialValue: zones.any((z) => z.id == _zone) ? _zone : null,
                    isExpanded: true,
                    hint: const Text('اختر المنطقة'),
                    items: [for (final z in zones) DropdownMenuItem(value: z.id, child: Text(z.name, overflow: TextOverflow.ellipsis))],
                    onChanged: (v) => _zone = v,
                  ),
                ),
              Field(label: 'العنوان', child: TextFormField(controller: _address, minLines: 2, maxLines: 4)),
              BusyButton(label: 'حفظ', onPressed: _save),
            ]),
          ),
        ),
        const SizedBox(height: 14),
        Panel(
          title: 'تغيير كلمة المرور',
          child: Form(
            key: _passForm,
            autovalidateMode: AutovalidateMode.onUserInteractionIfError,
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Field(label: 'كلمة المرور الحالية', child: PasswordField(_old)),
              Field(label: 'كلمة المرور الجديدة', child: PasswordField(_new, isNew: true)),
              BusyButton(label: 'تغيير', onPressed: _changePassword),
            ]),
          ),
        ),
      ]),
    );
  }
}

/// حذف الحساب من داخل التطبيق، وهو شرط في آبل وجوجل بلاي.
class DeleteAccountScreen extends StatefulWidget {
  const DeleteAccountScreen({super.key});

  @override
  State<DeleteAccountScreen> createState() => _DeleteAccountScreenState();
}

class _DeleteAccountScreenState extends State<DeleteAccountScreen> {
  final _form = GlobalKey<FormState>();
  final _pass = TextEditingController();

  @override
  void dispose() {
    _pass.dispose();
    super.dispose();
  }

  Future<void> _delete() async {
    if (!_form.currentState!.validate()) return;
    final sure = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('حذف الحساب نهائياً؟'),
        content: const Text('لا يمكن التراجع بعد الحذف.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('إلغاء')),
          TextButton(style: TextButton.styleFrom(foregroundColor: Theme.of(context).colorScheme.error), onPressed: () => Navigator.pop(context, true), child: const Text('حذف')),
        ],
      ),
    );
    if (sure != true || !mounted) return;
    await AppScope.read(context).deleteAccount(_pass.text);
    if (!mounted) return;
    snack(context, 'تم حذف حسابك وبياناتك.');
    Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Scaffold(
      appBar: AppBar(title: const Text('حذف الحساب')),
      body: Form(
        key: _form,
        autovalidateMode: AutovalidateMode.onUserInteractionIfError,
        child: ListView(padding: const EdgeInsets.all(20), children: [
          const Text(
            'عند الحذف نمحو فوراً اسمك ورقمك وعنوانك وكلمة المرور والنقاط والتقييمات.\n\n'
            'الطلبات الجارية تكتمل كالمعتاد. نحتفظ ببيانات التواصل فيها 30 يوماً بعد انتهائها لخدمة الاستبدال، ثم تُمحى تلقائياً.',
            style: TextStyle(height: 1.9, fontSize: 15),
          ),
          Align(alignment: AlignmentDirectional.centerStart, child: TextButton(onPressed: () => push(context, const PageScreen('privacy', 'سياسة الخصوصية')), child: const Text('سياسة الخصوصية'))),
          const SizedBox(height: 12),
          Field(label: 'أدخل كلمة المرور للتأكيد', child: PasswordField(_pass)),
          BusyButton(label: 'حذف الحساب نهائياً', style: FilledButton.styleFrom(backgroundColor: scheme.error, foregroundColor: Theme.of(context).brightness == Brightness.dark ? navy : Colors.white), onPressed: _delete),
          TextButton(onPressed: () => openWhatsApp(context, 'أريد حذف حسابي وبياناتي، ونسيت كلمة المرور.'), child: const Text('نسيت كلمة المرور؟ اطلب الحذف بالواتساب')),
        ]),
      ),
    );
  }
}
