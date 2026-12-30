import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../core/app_state.dart';
import '../core/models.dart';
import '../core/theme.dart';
import '../widgets/common.dart';
import '../widgets/product_card.dart';

const _sorts = {'': 'الأحدث', 'price_asc': 'السعر: من الأقل', 'price_desc': 'السعر: من الأعلى', 'name': 'الاسم'};

class ProductsScreen extends StatefulWidget {
  const ProductsScreen({super.key, required this.title, this.filter = const {}});
  final String title;
  final Map<String, String> filter;

  @override
  State<ProductsScreen> createState() => _ProductsScreenState();
}

class _ProductsScreenState extends State<ProductsScreen> {
  String _sort = '';

  Future<void> _pickSort() async {
    final s = await showModalBottomSheet<String>(
      context: context,
      builder: (context) => SafeArea(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          for (final e in _sorts.entries)
            ListTile(
              title: Text(e.value, style: TextStyle(fontWeight: e.key == _sort ? FontWeight.w700 : FontWeight.w400)),
              trailing: e.key == _sort ? Icon(Icons.check_rounded, color: Brand.of(context).accentText) : null,
              onTap: () => Navigator.pop(context, e.key),
            ),
          const SizedBox(height: 8),
        ]),
      ),
    );
    if (s != null && mounted) setState(() => _sort = s);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(widget.title), actions: [
          IconButton(tooltip: 'ترتيب', onPressed: _pickSort, icon: Badge(isLabelVisible: _sort.isNotEmpty, smallSize: 8, backgroundColor: orange, child: const Icon(Icons.swap_vert_rounded))),
          IconButton(tooltip: 'بحث', onPressed: () => push(context, const SearchScreen()), icon: const Icon(Icons.search_rounded)),
        ]),
        body: ProductList(key: ValueKey(_sort), filter: {...widget.filter, if (_sort.isNotEmpty) 'sort': _sort}),
      );
}

/// قائمة منتجات تحمّل الصفحات تلقائياً أثناء النزول.
class ProductList extends StatefulWidget {
  const ProductList({super.key, required this.filter});
  final Map<String, String> filter;

  @override
  State<ProductList> createState() => _ProductListState();
}

class _ProductListState extends State<ProductList> {
  final _items = <ProductSummary>[];
  final _ids = <int>{};
  int _page = 0, _pages = 1, _total = 0;
  bool _loading = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _next();
  }

  Future<void> _next() async {
    if (_loading || _page >= _pages) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final j = await AppScope.read(context).api.get('products', {...widget.filter, 'page': '${_page + 1}'});
      if (!mounted) return;
      setState(() {
        // قد يتكرر منتج بين صفحتين إذا أُضيف منتج جديد أثناء التصفح
        _items.addAll(mapList(j['items'], ProductSummary.fromJson).where((p) => _ids.add(p.id)));
        _page = j['page'] as int;
        _pages = j['pages'] as int;
        _total = j['total'] as int;
      });
    } catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _refresh() async {
    _items.clear();
    _ids.clear();
    _page = 0;
    _pages = 1;
    await _next();
  }

  @override
  Widget build(BuildContext context) {
    if (_items.isEmpty) {
      if (_error != null) return Message.error(_error!, _next);
      if (_loading) return const Center(child: CircularProgressIndicator());
      return Message(
        icon: Icons.search_off_rounded,
        title: 'لا توجد منتجات',
        text: widget.filter.containsKey('q') ? 'جرّب كلمة أقصر، أو اسألنا عنه مباشرة.' : 'لا توجد منتجات هنا حالياً.',
        action: widget.filter.containsKey('q') ? 'اسأل على الواتساب' : null,
        onAction: () => openWhatsApp(context, 'السلام عليكم، أبحث عن: ${widget.filter['q']}'),
      );
    }
    return RefreshIndicator(
      onRefresh: _refresh,
      child: NotificationListener<ScrollNotification>(
        onNotification: (n) {
          if (n.metrics.axis == Axis.vertical && n.metrics.extentAfter < 900 && _error == null) _next();
          return false;
        },
        child: CustomScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
          slivers: [
            SliverToBoxAdapter(child: Padding(padding: const EdgeInsets.fromLTRB(16, 4, 16, 10), child: Text('$_total منتج', style: TextStyle(color: Brand.of(context).muted)))),
            SliverPadding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              sliver: SliverGrid.builder(gridDelegate: productGrid(context), itemCount: _items.length, itemBuilder: (_, i) => ProductCard(_items[i])),
            ),
            SliverToBoxAdapter(
              child: SizedBox(
                height: 96,
                child: Center(
                  child: _error != null
                      ? TextButton.icon(onPressed: _next, icon: const Icon(Icons.refresh_rounded), label: const Text('تعذّر تحميل المزيد، أعد المحاولة'))
                      : _loading
                          ? const CircularProgressIndicator()
                          : null,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class SearchScreen extends StatefulWidget {
  const SearchScreen({super.key});

  @override
  State<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends State<SearchScreen> {
  final _c = TextEditingController();
  Timer? _debounce;
  String _q = '';

  @override
  void dispose() {
    _debounce?.cancel();
    _c.dispose();
    super.dispose();
  }

  void _changed(String v) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 450), () => _search(v));
    setState(() {}); // لإظهار زر المسح
  }

  void _search(String v) {
    _debounce?.cancel();
    if (mounted && v.trim() != _q) setState(() => _q = v.trim());
  }

  /// نحفظ الكلمة عند تأكيد البحث فقط، لا كل حرف يُكتب.
  void _submit(String v) {
    _search(v);
    if (v.trim().length >= 2) AppScope.read(context).addSearch(v.trim());
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          titleSpacing: 0,
          title: Padding(
            padding: const EdgeInsetsDirectional.only(end: 16),
            child: TextField(
              controller: _c,
              autofocus: true,
              textInputAction: TextInputAction.search,
              onChanged: _changed,
              onSubmitted: _submit,
              decoration: InputDecoration(
                hintText: 'ابحث باسم المنتج أو الموديل',
                prefixIcon: const Icon(Icons.search_rounded),
                suffixIcon: _c.text.isEmpty
                    ? null
                    : IconButton(
                        tooltip: 'مسح',
                        icon: const Icon(Icons.close_rounded),
                        onPressed: () {
                          _c.clear();
                          _changed('');
                        },
                      ),
              ),
            ),
          ),
        ),
        body: _q.length < 2
            ? _Recent(onPick: (q) {
                _c.text = q;
                _search(q);
              })
            : ProductList(key: ValueKey(_q), filter: {'q': _q}),
      );
}

/// كلمات البحث السابقة على هذا الجهاز.
class _Recent extends StatelessWidget {
  const _Recent({required this.onPick});
  final ValueChanged<String> onPick;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    if (app.searches.isEmpty) return const Message(icon: Icons.search_rounded, title: 'ماذا يحتاج بيتك؟', text: 'اكتب اسم المنتج أو رقم الموديل.');
    return ListView(padding: const EdgeInsets.symmetric(vertical: 8), children: [
      Padding(
        padding: const EdgeInsetsDirectional.only(start: 16, end: 8),
        child: Row(children: [
          const Expanded(child: Text('بحثت مؤخراً عن', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700))),
          TextButton(onPressed: app.clearSearches, child: const Text('مسح')),
        ]),
      ),
      for (final q in app.searches) ListTile(leading: const Icon(Icons.history_rounded), title: Text(q), onTap: () => onPick(q)),
    ]);
  }
}
