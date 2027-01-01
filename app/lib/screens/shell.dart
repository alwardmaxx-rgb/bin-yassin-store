import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../core/api.dart';
import '../core/app_state.dart';
import '../core/theme.dart';
import 'account_screen.dart';
import 'cart_screen.dart';
import 'categories_screen.dart';
import 'favorites_screen.dart';
import 'home_screen.dart';
import 'sitt_screen.dart';

/// الهيكل الرئيسي بخمسة تبويبات. كل تبويب يُبنى عند فتحه أول مرة ويحتفظ بمكانه.
class Shell extends StatefulWidget {
  const Shell({super.key});

  static const home = 0, categories = 1, cart = 2, favorites = 3, account = 4;

  /// يرجع إلى الهيكل ويفتح تبويباً من أي شاشة.
  static void open(BuildContext context, int tab) {
    Navigator.of(context).popUntil((r) => r.isFirst);
    _current?._select(tab);
  }

  static _ShellState? _current;

  @override
  State<Shell> createState() => _ShellState();
}

class _ShellState extends State<Shell> with WidgetsBindingObserver {
  int _tab = Shell.home;
  final _opened = {Shell.home};
  DateTime _refreshed = DateTime.fromMillisecondsSinceEpoch(0);

  @override
  void initState() {
    super.initState();
    Shell._current = this;
    WidgetsBinding.instance.addObserver(this);
    unawaited(_refresh());
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    if (Shell._current == this) Shell._current = null;
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && DateTime.now().difference(_refreshed).inMinutes >= 10) unawaited(_refresh());
  }

  /// يحدّث المناطق وطرق الدفع وسعر الصرف وبيانات الحساب بصمت.
  Future<void> _refresh() async {
    _refreshed = DateTime.now();
    final app = AppScope.read(context);
    try {
      await app.refreshConfig();
      if (app.signedIn) await app.refreshCustomer();
    } on ApiException {
      _refreshed = DateTime.fromMillisecondsSinceEpoch(0);
    }
  }

  void _select(int i) => setState(() {
        _tab = i;
        _opened.add(i);
      });

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final count = app.cartCount;
    Widget cartIcon(IconData i) => Badge(isLabelVisible: count > 0, label: Text(count > 99 ? '99+' : '$count'), backgroundColor: orange, textColor: navy, child: Icon(i));
    const pages = [HomeScreen(), CategoriesScreen(), CartScreen(), FavoritesScreen(), AccountScreen()];
    return PopScope(
      canPop: _tab == Shell.home,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _select(Shell.home);
      },
      child: Scaffold(
        body: IndexedStack(index: _tab, children: [
          for (var i = 0; i < pages.length; i++) _opened.contains(i) ? TickerMode(enabled: i == _tab, child: pages[i]) : const SizedBox.shrink(),
        ]),
        // تختفي في السلة والحساب حتى لا تغطي أزرار الشراء
        floatingActionButton: (app.config?.sitt ?? false) && const {Shell.home, Shell.categories, Shell.favorites}.contains(_tab) ? const SittButton() : null,
        bottomNavigationBar: DecoratedBox(
          decoration: BoxDecoration(border: Border(top: BorderSide(color: Brand.of(context).line))),
          child: NavigationBar(
            selectedIndex: _tab,
            onDestinationSelected: _select,
            destinations: [
              const NavigationDestination(icon: Icon(Icons.home_outlined), selectedIcon: Icon(Icons.home_rounded), label: 'الرئيسية'),
              const NavigationDestination(icon: Icon(Icons.grid_view_outlined), selectedIcon: Icon(Icons.grid_view_rounded), label: 'الأقسام'),
              NavigationDestination(icon: cartIcon(Icons.shopping_cart_outlined), selectedIcon: cartIcon(Icons.shopping_cart_rounded), label: 'السلة'),
              const NavigationDestination(icon: Icon(Icons.favorite_border_rounded), selectedIcon: Icon(Icons.favorite_rounded), label: 'المفضلة'),
              const NavigationDestination(icon: Icon(Icons.person_outline_rounded), selectedIcon: Icon(Icons.person_rounded), label: 'حسابي'),
            ],
          ),
        ),
      ),
    );
  }
}
