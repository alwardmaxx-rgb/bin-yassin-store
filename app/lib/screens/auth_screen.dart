import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../core/app_state.dart';
import '../widgets/common.dart';
import 'page_screen.dart';

class AuthScreen extends StatefulWidget {
  const AuthScreen({super.key, this.register = false});
  final bool register;

  @override
  State<AuthScreen> createState() => _AuthScreenState();
}

class _AuthScreenState extends State<AuthScreen> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _pass = TextEditingController();
  late bool _reg = widget.register;

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    _pass.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    final app = AppScope.read(context);
    final j = await app.api.post(_reg ? 'register' : 'login', {if (_reg) 'name': _name.text.trim(), 'phone': PhoneField.clean(_phone.text), 'password': _pass.text});
    await app.signIn(j);
    TextInput.finishAutofillContext();
    if (mounted) Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(_reg ? 'حساب جديد' : 'تسجيل الدخول')),
        body: AutofillGroup(
          child: Form(
            key: _form,
            autovalidateMode: AutovalidateMode.onUserInteractionIfError,
            child: ListView(padding: const EdgeInsets.all(20), children: [
              Text(_reg ? 'تابع طلباتك واحفظ عنوانك لطلبات أسرع.' : 'أهلاً بعودتك. استخدم حسابك نفسه في موقع المتجر.', style: const TextStyle(fontSize: 16, height: 1.7)),
              const SizedBox(height: 20),
              if (_reg)
                Field(
                  label: 'الاسم',
                  child: TextFormField(controller: _name, autofillHints: const [AutofillHints.name], textInputAction: TextInputAction.next, validator: (v) => (v ?? '').trim().length < 2 ? 'اكتب الاسم.' : null),
                ),
              Field(label: 'رقم الجوال', child: PhoneField(_phone)),
              Field(label: 'كلمة المرور', child: PasswordField(_pass, isNew: _reg)),
              const SizedBox(height: 6),
              BusyButton(label: _reg ? 'إنشاء الحساب' : 'دخول', onPressed: _submit),
              const SizedBox(height: 8),
              TextButton(onPressed: () => setState(() => _reg = !_reg), child: Text(_reg ? 'عندك حساب؟ سجّل الدخول' : 'ما عندك حساب؟ أنشئ حساباً')),
              if (_reg)
                const LegalLine('بإنشاء الحساب فأنت توافق على')
              else
                TextButton(onPressed: () => openWhatsApp(context, 'نسيت كلمة مرور حسابي في التطبيق.'), child: const Text('نسيت كلمة المرور؟ راسلنا')),
            ]),
          ),
        ),
      );
}

class PasswordField extends StatefulWidget {
  const PasswordField(this.controller, {super.key, this.isNew = false});
  final TextEditingController controller;
  final bool isNew;

  @override
  State<PasswordField> createState() => _PasswordFieldState();
}

class _PasswordFieldState extends State<PasswordField> {
  bool _hidden = true;

  @override
  Widget build(BuildContext context) => TextFormField(
        controller: widget.controller,
        obscureText: _hidden,
        autofillHints: [widget.isNew ? AutofillHints.newPassword : AutofillHints.password],
        decoration: InputDecoration(
          suffixIcon: IconButton(tooltip: _hidden ? 'إظهار كلمة المرور' : 'إخفاء كلمة المرور', onPressed: () => setState(() => _hidden = !_hidden), icon: Icon(_hidden ? Icons.visibility_outlined : Icons.visibility_off_outlined)),
        ),
        validator: (v) => (v ?? '').isEmpty ? 'اكتب كلمة المرور.' : (widget.isNew && v!.length < 6 ? 'كلمة المرور 6 أحرف على الأقل.' : null),
      );
}
