import 'package:material_ui/material_ui.dart';

import '../core/api.dart';
import '../core/app_state.dart';
import '../core/theme.dart';
import '../widgets/common.dart';

/// صفحة من صفحات المتجر (الخصوصية، الشروط، الاستبدال…) كما تُحرَّر في لوحة التحكم.
class PageScreen extends StatelessWidget {
  const PageScreen(this.slug, this.title, {super.key});
  final String slug;
  final String title;

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(title)),
        body: Loader<Json>(
          load: () => AppScope.read(context).api.get('page', {'s': slug}),
          builder: (context, j) => ListView(padding: const EdgeInsets.fromLTRB(20, 8, 20, 32), children: [
            for (final line in (j['body'] as String).split(RegExp(r'\r?\n')).map((l) => l.trim()))
              if (line.startsWith('## '))
                Padding(padding: const EdgeInsets.only(top: 20, bottom: 6), child: Semantics(header: true, child: Text(line.substring(3), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))))
              else if (line.startsWith('- '))
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 3),
                  child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    const Padding(padding: EdgeInsets.only(top: 12, left: 10), child: CircleAvatar(radius: 3, backgroundColor: orange)),
                    Expanded(child: Text(line.substring(2), style: const TextStyle(height: 1.8, fontSize: 15))),
                  ]),
                )
              else if (line.isNotEmpty)
                Padding(padding: const EdgeInsets.symmetric(vertical: 3), child: Text(line, style: const TextStyle(height: 1.8, fontSize: 15))),
          ]),
        ),
      );
}

/// سطر الموافقة مع روابط الشروط وسياسة الخصوصية.
class LegalLine extends StatelessWidget {
  const LegalLine(this.lead, {super.key});
  final String lead;

  @override
  Widget build(BuildContext context) => Wrap(alignment: WrapAlignment.center, crossAxisAlignment: WrapCrossAlignment.center, children: [
        Text(lead, style: TextStyle(color: Brand.of(context).muted, fontSize: 13)),
        TextButton(onPressed: () => push(context, const PageScreen('terms', 'الشروط والأحكام')), child: const Text('الشروط')),
        Text('و', style: TextStyle(color: Brand.of(context).muted, fontSize: 13)),
        TextButton(onPressed: () => push(context, const PageScreen('privacy', 'سياسة الخصوصية')), child: const Text('سياسة الخصوصية')),
      ]);
}
