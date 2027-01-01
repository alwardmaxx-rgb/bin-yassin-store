import 'package:speech_to_text/speech_to_text.dart';

/// يحوّل كلام الزبون إلى نص بخدمة التعرف على الكلام في الجهاز نفسه.
class Voice {
  final _stt = SpeechToText();
  void Function(String text, bool done)? _on;
  String _text = '';

  /// يرجع false إذا لم تكن الخدمة متاحة أو لم يسمح الزبون بالمايك.
  Future<bool> start(void Function(String text, bool done) on) async {
    _on = on;
    _text = '';
    try {
      if (!await _stt.initialize(onError: (_) => _finish(), onStatus: (s) => s == SpeechToText.doneStatus ? _finish() : null)) return false;
      final lang = await _arabic();
      if (_on == null) return true; // خرج الزبون أثناء التجهيز
      await _stt.listen(
        onResult: (r) {
          _text = r.recognizedWords;
          r.finalResult ? _finish() : _on?.call(_text, false);
        },
        listenOptions: SpeechListenOptions(localeId: lang, listenMode: ListenMode.search, cancelOnError: true, pauseFor: const Duration(seconds: 3), listenFor: const Duration(seconds: 30)),
      );
      return true;
    } catch (_) {
      return false; // جهاز بلا خدمة تعرّف على الكلام
    }
  }

  /// اللهجة اليمنية إن دعمها الجهاز، ثم السعودية، ثم أي عربية.
  Future<String> _arabic() async {
    final ids = [for (final l in await _stt.locales()) l.localeId];
    for (final want in ['ar-ye', 'ar-sa', 'ar']) {
      for (final id in ids) {
        if (id.toLowerCase().replaceAll('_', '-').startsWith(want)) return id;
      }
    }
    return 'ar-SA';
  }

  void _finish() {
    final on = _on;
    _on = null;
    on?.call(_text.trim(), true);
  }

  Future<void> stop() => _stt.stop();

  void cancel() {
    _on = null;
    _stt.cancel();
  }
}
