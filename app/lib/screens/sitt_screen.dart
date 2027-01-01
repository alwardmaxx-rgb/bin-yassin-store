import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';

import '../core/app_state.dart';
import '../core/models.dart';
import '../core/theme.dart';
import '../core/voice.dart';
import '../widgets/common.dart';
import '../widgets/product_card.dart';
import 'page_screen.dart';

const _face = AssetImage('assets/img/sitt.png');

/// أيقونة «ست البيت» العائمة.
class SittButton extends StatelessWidget {
  const SittButton({super.key});

  @override
  Widget build(BuildContext context) => Semantics(
        button: true,
        label: 'ست البيت، مساعدة التسوق',
        excludeSemantics: true,
        onTap: () => push(context, const SittScreen()),
        child: GestureDetector(
          onTap: () => push(context, const SittScreen()),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Container(
              width: 62,
              height: 62,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                border: Border.all(color: Colors.white, width: 3),
                boxShadow: const [BoxShadow(color: Color(0x40001745), blurRadius: 14, offset: Offset(0, 5))],
                image: const DecorationImage(image: _face),
              ),
            ),
            Transform.translate(
              offset: const Offset(0, -8),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 1),
                decoration: BoxDecoration(color: navy, borderRadius: BorderRadius.circular(20), border: Border.all(color: Colors.white, width: 1.5)),
                child: const Text('ست البيت', textScaler: TextScaler.noScaling, style: TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w700)),
              ),
            ),
          ]),
        ),
      );
}

/// محادثة «ست البيت»: تبحث في منتجات المتجر بالكتابة والصوت والصورة.
class SittScreen extends StatefulWidget {
  const SittScreen({super.key, this.voice});

  /// بديل وهمي للاختبارات.
  final Voice? voice;

  @override
  State<SittScreen> createState() => _SittScreenState();
}

class _SittScreenState extends State<SittScreen> {
  final _q = TextEditingController();
  late final _voice = widget.voice ?? Voice();
  bool _listening = false;

  @override
  void dispose() {
    _voice.cancel();
    _q.dispose();
    super.dispose();
  }

  void _send(String text, [Uint8List? photo]) {
    final app = AppScope.read(context);
    if (app.sittBusy) return;
    _q.clear();
    app.askSitt(text.trim(), photo);
  }

  Future<void> _mic() async {
    if (_listening) return _voice.stop();
    FocusScope.of(context).unfocus();
    setState(() => _listening = true);
    final ok = await _voice.start((text, done) {
      if (!mounted) return;
      if (!done) {
        _q.text = text;
        return;
      }
      setState(() => _listening = false);
      text.isEmpty ? snack(context, 'لم أسمعك جيداً. اضغط المايك وتكلم مرة أخرى.', above: 150) : _send(text);
    });
    if (ok || !mounted) return;
    setState(() => _listening = false);
    snack(context, 'المايك غير متاح. اسمح به وبالتعرف على الكلام من إعدادات الجهاز، أو اكتب طلبك.', above: 150);
  }

  Future<void> _pick(ImageSource src) async {
    try {
      final f = await ImagePicker().pickImage(source: src, maxWidth: 1024, maxHeight: 1024, imageQuality: 80, requestFullMetadata: false);
      final bytes = await f?.readAsBytes();
      if (bytes != null && mounted) _send(_q.text, bytes);
    } on PlatformException {
      if (mounted) snack(context, 'لم نتمكن من فتح الصور. اسمح بالوصول من إعدادات الجهاز ثم حاول مرة أخرى.', above: 150);
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final canAi = app.config?.sittAi ?? false;
    final ai = canAi && app.sittConsent == true;
    final ask = canAi && app.sittConsent == null;
    final log = app.sittLog;
    return Scaffold(
      appBar: AppBar(
        title: const Row(mainAxisSize: MainAxisSize.min, children: [
          CircleAvatar(radius: 18, backgroundImage: _face),
          SizedBox(width: 10),
          Flexible(child: Text('ست البيت', overflow: TextOverflow.ellipsis)),
        ]),
        actions: [
          PopupMenuButton<VoidCallback>(
            tooltip: 'خيارات المحادثة',
            onSelected: (f) => f(),
            itemBuilder: (_) => [
              PopupMenuItem(value: app.clearSitt, enabled: log.isNotEmpty && !app.sittBusy, child: const Text('مسح المحادثة')),
              if (canAi && !ask) PopupMenuItem(value: () => app.setSittConsent(!ai), child: Text(ai ? 'إيقاف الذكاء الاصطناعي' : 'تشغيل الذكاء الاصطناعي')),
              if (log.isNotEmpty && !log.last.mine)
                PopupMenuItem(value: () => openWhatsApp(context, 'بلاغ عن رد غير مناسب من ست البيت:\n${log.last.text}'), child: const Text('إبلاغ عن آخر رد')),
              PopupMenuItem(value: () => push(context, const PageScreen('privacy', 'سياسة الخصوصية')), child: const Text('سياسة الخصوصية')),
            ],
          ),
        ],
      ),
      body: SafeArea(
        child: Column(children: [
          Expanded(
            // الأحدث في الأسفل دائماً
            child: ListView(
              reverse: true,
              padding: const EdgeInsets.symmetric(vertical: 12),
              children: [
                if (ask) _Consent(app.setSittConsent),
                if (app.sittBusy) const _Typing(),
                for (var i = log.length - 1; i >= 0; i--) _Bubble(log[i], last: i == log.length - 1, onRetry: app.retrySitt),
                _Bubble(SittMessage('أهلاً بك في بيتك! أنا ست البيت. اكتب لي أو تكلم${ai ? ' أو أرسل صورة' : ''}، وأنا أطلّع لك المنتج المناسب من متجرنا.')),
              ],
            ),
          ),
          if (!ask) ...[
            if (log.isEmpty) _Chips(_send),
            _bar(ai, app.sittBusy),
          ],
        ]),
      ),
    );
  }

  Widget _bar(bool ai, bool busy) {
    final brand = Brand.of(context);
    Widget tool(IconData i, String label, VoidCallback f, {bool on = false}) => Expanded(
          child: TextButton(
            onPressed: busy ? null : f,
            style: TextButton.styleFrom(
              minimumSize: const Size(0, 48),
              padding: const EdgeInsets.symmetric(horizontal: 4),
              backgroundColor: on ? orange : null,
              foregroundColor: on ? navy : null,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
            ),
            child: Row(mainAxisSize: MainAxisSize.min, children: [Icon(i, size: 21), const SizedBox(width: 6), Flexible(child: Text(label, maxLines: 1, overflow: TextOverflow.ellipsis))]),
          ),
        );
    return DecoratedBox(
      decoration: BoxDecoration(border: Border(top: BorderSide(color: brand.line))),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(12, 10, 12, 4),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
            Expanded(
              child: TextField(
                controller: _q,
                minLines: 1,
                maxLines: 3,
                textInputAction: TextInputAction.send,
                inputFormatters: [LengthLimitingTextInputFormatter(400)],
                decoration: InputDecoration(hintText: _listening ? 'أسمعك، تكلم الآن…' : 'اكتب رسالتك هنا…'),
                onSubmitted: _send,
              ),
            ),
            const SizedBox(width: 8),
            IconButton.filled(
              tooltip: 'إرسال',
              constraints: const BoxConstraints.tightFor(width: 50, height: 50),
              onPressed: busy || _listening ? null : () => _send(_q.text),
              icon: const Icon(Icons.send_rounded, size: 22),
            ),
          ]),
          const SizedBox(height: 4),
          Row(children: [
            tool(_listening ? Icons.stop_rounded : Icons.mic_none_rounded, _listening ? 'إيقاف' : 'تكلم', _mic, on: _listening),
            if (ai) ...[
              tool(Icons.photo_camera_outlined, 'كاميرا', () => _pick(ImageSource.camera)),
              tool(Icons.photo_library_outlined, 'المعرض', () => _pick(ImageSource.gallery)),
            ],
          ]),
        ]),
      ),
    );
  }
}

/// الإفصاح والموافقة قبل إرسال أي شيء إلى خدمة ذكاء خارجية.
class _Consent extends StatelessWidget {
  const _Consent(this.onPick);
  final ValueChanged<bool> onPick;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
        child: Panel(
          title: 'قبل أن نبدأ',
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            const Text('لأفهم طلبك، تُرسل رسائلك والصور التي تختارها إلى خدمة الذكاء الاصطناعي Google Gemini، وقد تستخدمها Google لتحسين خدماتها.'),
            const SizedBox(height: 8),
            const Text('لا نرسل اسمك ولا رقمك ولا عنوانك. لا تكتب بيانات شخصية، ولا ترسل صوراً فيها أشخاص.'),
            const SizedBox(height: 16),
            FilledButton(onPressed: () => onPick(true), child: const Text('موافق')),
            const SizedBox(height: 8),
            OutlinedButton(onPressed: () => onPick(false), child: const Text('بحث بدون ذكاء اصطناعي', textAlign: TextAlign.center)),
            TextButton(onPressed: () => push(context, const PageScreen('privacy', 'سياسة الخصوصية')), child: const Text('سياسة الخصوصية')),
          ]),
        ),
      );
}

class _Chips extends StatelessWidget {
  const _Chips(this.onPick);
  final ValueChanged<String> onPick;

  @override
  Widget build(BuildContext context) {
    final cats = [...?AppScope.read(context).cachedHome?.categories]..sort((a, b) => b.count - a.count);
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.fromLTRB(12, 0, 12, 8),
      child: Row(children: [
        for (final s in ['فكرة هدية', 'العروض', for (final c in cats.take(5)) c.name])
          Padding(padding: const EdgeInsetsDirectional.only(end: 8), child: ActionChip(label: Text(s), onPressed: () => onPick(s))),
      ]),
    );
  }
}

class _Typing extends StatelessWidget {
  const _Typing();

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.fromLTRB(16, 6, 16, 6),
        child: Semantics(
          liveRegion: true,
          child: Row(children: [
            const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2.4)),
            const SizedBox(width: 10),
            Flexible(child: Text('أدوّر لك في المتجر…', style: TextStyle(color: Brand.of(context).muted))),
          ]),
        ),
      );
}

class _Bubble extends StatelessWidget {
  const _Bubble(this.m, {this.last = false, this.onRetry});
  final SittMessage m;
  final bool last;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    final box = Container(
      constraints: BoxConstraints(maxWidth: MediaQuery.sizeOf(context).width * .8),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
      decoration: BoxDecoration(
        color: m.mine ? navy : brand.soft,
        border: m.mine ? Border.all(color: brand.line) : null,
        borderRadius: BorderRadiusDirectional.only(
          topStart: const Radius.circular(18),
          topEnd: const Radius.circular(18),
          bottomStart: Radius.circular(m.mine ? 4 : 18),
          bottomEnd: Radius.circular(m.mine ? 18 : 4),
        ),
      ),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
        if (m.photo != null)
          ClipRRect(borderRadius: BorderRadius.circular(12), child: Image.memory(m.photo!, width: 180, height: 180, cacheWidth: 540, fit: BoxFit.cover, semanticLabel: 'الصورة التي أرسلتها')),
        if (m.photo != null && m.text.isNotEmpty) const SizedBox(height: 8),
        if (m.text.isNotEmpty) Text(fixModels(m.text), style: TextStyle(height: 1.6, color: m.mine ? Colors.white : null)),
        if (m.failed && last) TextButton.icon(onPressed: onRetry, icon: const Icon(Icons.refresh_rounded, size: 19), label: const Text('إعادة المحاولة')),
      ]),
    );
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Align(alignment: m.mine ? AlignmentDirectional.centerStart : AlignmentDirectional.centerEnd, child: Semantics(liveRegion: last && !m.mine, child: box)),
        ),
        if (m.items.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 10), child: ProductStrip(m.items)),
      ]),
    );
  }
}
