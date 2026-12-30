import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import 'core/api.dart';
import 'core/app_state.dart';
import 'core/theme.dart';
import 'screens/intro_screen.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await SystemChrome.setPreferredOrientations([DeviceOrientation.portraitUp, DeviceOrientation.portraitDown]);
  final state = await AppState.load(Api());
  runApp(BinYasinApp(state));
}

class BinYasinApp extends StatelessWidget {
  const BinYasinApp(this.state, {super.key});
  final AppState state;

  @override
  Widget build(BuildContext context) => AppScope(
        state: state,
        child: Builder(
          builder: (context) => MaterialApp(
            title: 'بن ياسين',
            debugShowCheckedModeBanner: false,
            theme: buildTheme(Brightness.light),
            darkTheme: buildTheme(Brightness.dark),
            themeMode: AppScope.of(context).themeMode,
            locale: const Locale('ar'),
            supportedLocales: const [Locale('ar')],
            localizationsDelegates: GlobalMaterialLocalizations.delegates,
            home: const StartScreen(),
          ),
        ),
      );
}
