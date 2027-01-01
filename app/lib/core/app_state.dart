import 'dart:convert';
import 'dart:math';
import 'dart:typed_data';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';
import 'models.dart';

/// حالة التطبيق المشتركة: الإعدادات، والحساب، والسلة، والمفضلة. تُحفظ على الجهاز.
class AppState extends ChangeNotifier {
  AppState(this.api, this._prefs, [this._secure = const FlutterSecureStorage()]);

  final Api api;
  final SharedPreferences _prefs;
  final FlutterSecureStorage _secure;

  StoreConfig? config;
  Customer? customer;
  List<CartItem> cart = [];
  String coupon = '';
  List<int> favorites = [];

  /// آخر المنتجات التي فتحها الزبون، وكلمات بحثه. تبقى على الجهاز فقط.
  List<int> viewed = [];
  List<String> searches = [];

  /// طلبات تمت بدون حساب من هذا الجهاز، لمتابعتها لاحقاً.
  List<({String number, String phone})> guestOrders = [];
  ThemeMode themeMode = ThemeMode.system;

  /// محادثة «ست البيت»، تبقى حتى يُغلق التطبيق.
  List<SittMessage> sittLog = [];
  bool sittBusy = false;

  /// موافقة الزبون على إرسال كلامه وصوره إلى خدمة الذكاء. null قبل أن يختار.
  bool? sittConsent;
  String? _currency;

  static Future<AppState> load(Api api) async {
    final s = AppState(api, await SharedPreferences.getInstance());
    await s._restore();
    return s;
  }

  Future<void> _restore() async {
    var device = _prefs.getString('device');
    if (device == null) {
      device = randomHex(16);
      await _prefs.setString('device', device);
      // سلسلة مفاتيح iOS تبقى بعد حذف التطبيق، فنبدأ التثبيت الجديد بلا حساب قديم
      await _safe(() => _secure.deleteAll());
    }
    api.device = device;
    api.token = await _safe(() => _secure.read(key: 'token')) ?? '';
    cart = mapList(_json('cart'), CartItem.fromJson);
    coupon = _prefs.getString('coupon') ?? '';
    favorites = [for (final id in _json('favorites') as List? ?? const []) id as int];
    viewed = [for (final id in _json('viewed') as List? ?? const []) id as int];
    searches = _prefs.getStringList('searches') ?? [];
    guestOrders = mapList(_json('guest_orders'), (o) => (number: o['number'] as String, phone: o['phone'] as String));
    themeMode = ThemeMode.values.asNameMap()[_prefs.getString('theme')] ?? ThemeMode.system;
    _currency = _prefs.getString('currency');
    sittConsent = _prefs.getBool('sitt_ai');
    try {
      final c = _json('cache_config') as Json?;
      if (c != null) config = StoreConfig.fromJson(c);
      final u = _json('customer') as Json?;
      if (u != null && api.token.isNotEmpty) customer = Customer.fromJson(u);
    } catch (_) {
      // نسخة محفوظة من إصدار أقدم، وسيحمّلها التطبيق من جديد
    }
  }

  Object? _json(String key) {
    final s = _prefs.getString(key);
    if (s == null) return null;
    try {
      return jsonDecode(s);
    } on FormatException {
      return null;
    }
  }

  Future<T?> _safe<T>(Future<T?> Function() f) async {
    try {
      return await f();
    } catch (_) {
      return null; // التخزين الآمن غير متاح على بعض الأجهزة، فيبقى المستخدم زائراً
    }
  }

  static String randomHex(int bytes) {
    final r = Random.secure();
    return [for (var i = 0; i < bytes; i++) r.nextInt(256).toRadixString(16).padLeft(2, '0')].join();
  }

  /* ---------- البيانات العامة ---------- */

  Future<void> refreshConfig() async {
    final j = await api.get('config');
    config = StoreConfig.fromJson(j);
    await _prefs.setString('cache_config', jsonEncode(j));
    notifyListeners();
  }

  HomeData? get cachedHome {
    try {
      final j = _json('cache_home') as Json?;
      return j == null ? null : HomeData.fromJson(j);
    } catch (_) {
      return null;
    }
  }

  Future<HomeData> fetchHome() async {
    final j = await api.get('home');
    await _prefs.setString('cache_home', jsonEncode(j));
    return HomeData.fromJson(j);
  }

  /* ---------- العملة والمظهر ---------- */

  String get currency => _currency ?? config?.currency ?? 'YER';

  void setCurrency(String c) {
    _currency = c;
    _prefs.setString('currency', c);
    notifyListeners();
  }

  void setTheme(ThemeMode m) {
    themeMode = m;
    _prefs.setString('theme', m.name);
    notifyListeners();
  }

  static final _whole = NumberFormat('#,##0', 'en');
  static final _cents = NumberFormat('#,##0.00', 'en');

  /// الأسعار محفوظة بالريال اليمني، وتُعرض بالعملة المختارة كما في الموقع.
  String money(int yer, {String? currency, double? rate}) => (currency ?? this.currency) == 'SAR'
      ? '${_cents.format(yer / (rate ?? config?.sarRate ?? 140))} ر.س'
      : '${_whole.format(yer)} ر.ي';

  /* ---------- ست البيت ---------- */

  void setSittConsent(bool v) {
    sittConsent = v;
    _prefs.setBool('sitt_ai', v);
    notifyListeners();
  }

  void clearSitt() {
    if (sittBusy) return;
    sittLog = [];
    notifyListeners();
  }

  /// يسأل «ست البيت» عن نص أو صورة ويضيف ردها إلى المحادثة، حتى لو خرج الزبون من الشاشة أثناء الانتظار.
  Future<void> askSitt(String text, [Uint8List? photo]) async {
    if (sittBusy || (text.isEmpty && photo == null)) return;
    final ai = (config?.sittAi ?? false) && sittConsent == true;
    final said = [for (final m in sittLog) if (!m.failed && m.text.isNotEmpty) {'r': m.mine ? 'me' : 'her', 't': m.text}];
    final body = {'q': text, 'ai': ai, 'h': ai ? said.skip(max(0, said.length - 6)).toList() : <Json>[]};
    sittBusy = true;
    _sittAdd(SittMessage(text, mine: true, photo: photo));
    try {
      final j = photo == null ? await api.post('assistant', body, const Duration(seconds: 45)) : await api.postWithImage('assistant', body, 'photo', photo);
      sittBusy = false;
      _sittAdd(SittMessage(j['reply'] as String, items: mapList(j['items'], ProductSummary.fromJson)));
    } on ApiException catch (e) {
      sittBusy = false;
      _sittAdd(SittMessage(e.message, failed: true));
    }
  }

  void _sittAdd(SittMessage m) {
    sittLog = [...sittLog, m];
    notifyListeners();
  }

  /// يعيد إرسال آخر رسالة لم تصل.
  Future<void> retrySitt() async {
    if (sittBusy || sittLog.length < 2 || !sittLog.last.failed) return;
    final m = sittLog[sittLog.length - 2];
    sittLog = sittLog.sublist(0, sittLog.length - 2);
    await askSitt(m.text, m.photo);
  }

  /* ---------- الحساب ---------- */

  bool get signedIn => customer != null;

  Future<void> signIn(Json response) async {
    api.token = response['token'] as String;
    await _safe(() => _secure.write(key: 'token', value: api.token));
    await _setCustomer(response['customer'] as Json);
  }

  Future<void> _setCustomer(Json j) async {
    customer = Customer.fromJson(j);
    await _prefs.setString('customer', jsonEncode(j));
    notifyListeners();
  }

  Future<void> refreshCustomer() async => _setCustomer((await authed(() => api.get('me')))['customer'] as Json);

  Future<void> saveProfile(Json data) async => _setCustomer((await authed(() => api.post('profile', data)))['customer'] as Json);

  /// ينفّذ طلباً يحتاج حساباً، وإذا انتهى الدخول يرجع المستخدم زائراً.
  Future<Json> authed(Future<Json> Function() call) async {
    try {
      return await call();
    } on ApiException catch (e) {
      if (e.code == 401) await _forgetAccount();
      rethrow;
    }
  }

  Future<void> signOut() async {
    try {
      await api.post('logout');
    } on ApiException {
      // الخروج من الجهاز يتم حتى بدون إنترنت
    }
    await _forgetAccount();
  }

  Future<void> deleteAccount(String password) async {
    await authed(() => api.post('delete_account', {'password': password}));
    await _forgetAccount();
  }

  Future<void> _forgetAccount() async {
    api.token = '';
    customer = null;
    await _safe(() => _secure.delete(key: 'token'));
    await _prefs.remove('customer');
    notifyListeners();
  }

  void addGuestOrder(String number, String phone) {
    guestOrders = [
      (number: number, phone: phone),
      ...guestOrders.where((o) => o.number != number),
    ].take(30).toList();
    _prefs.setString('guest_orders', jsonEncode([for (final o in guestOrders) {'number': o.number, 'phone': o.phone}]));
    notifyListeners();
  }

  /* ---------- المفضلة ---------- */

  bool isFavorite(int id) => favorites.contains(id);

  void toggleFavorite(int id) {
    favorites = isFavorite(id) ? favorites.where((f) => f != id).toList() : [id, ...favorites].take(200).toList();
    _prefs.setString('favorites', jsonEncode(favorites));
    notifyListeners();
  }

  /* ---------- شوهد مؤخراً والبحث ---------- */

  void markViewed(int id) {
    if (viewed.firstOrNull == id) return;
    viewed = [id, ...viewed.where((v) => v != id)].take(12).toList();
    _prefs.setString('viewed', jsonEncode(viewed));
    notifyListeners();
  }

  void addSearch(String q) => _saveSearches([q, ...searches.where((s) => s != q)].take(8).toList());

  void clearSearches() => _saveSearches([]);

  void _saveSearches(List<String> list) {
    searches = list;
    _prefs.setStringList('searches', list);
    notifyListeners();
  }

  /// منتجات بأرقامها، بنفس ترتيبها.
  Future<List<ProductSummary>> fetchProducts(List<int> ids) async {
    if (ids.isEmpty) return [];
    final items = mapList((await api.get('products', {'ids': ids.join(',')}))['items'], ProductSummary.fromJson);
    return [
      for (final id in ids) ...items.where((p) => p.id == id),
    ];
  }

  /* ---------- السلة ---------- */

  /// يضيف أصناف طلب سابق بأسعار اليوم، ويرجع أسماء ما لم يعد متاحاً.
  Future<List<String>> reorder(OrderDetail o) async {
    final now = await fetchProducts({for (final i in o.items) ?i.pid}.toList());
    final missing = <String>[];
    for (final i in o.items) {
      final p = now.where((p) => p.id == i.pid).firstOrNull;
      // منتج صارت له خيارات بعد الطلب يحتاج اختياراً جديداً
      if (p == null || p.avail < 1 || p.hasOptions != i.vals.isNotEmpty) {
        missing.add(i.name);
        continue;
      }
      addToCart(CartItem(pid: p.id, vals: [...i.vals]..sort(), qty: i.qty, name: p.name, options: i.options, image: p.image, unit: p.price, avail: p.avail));
    }
    return missing;
  }

  int get cartCount => cart.fold(0, (n, i) => n + i.qty);

  /// يرجع تنبيهاً إذا كانت الكمية المتاحة أقل من المطلوب.
  String? addToCart(CartItem item) {
    final old = cart.where((i) => i.key == item.key).firstOrNull;
    final want = (old?.qty ?? 0) + item.qty;
    final qty = min(want, item.avail);
    setCart([for (final i in cart) if (i.key != item.key) i, item.withQty(qty)]);
    return qty < want ? 'المتاح من هذا المنتج ${item.avail} فقط، فأضفنا الكمية المتاحة.' : null;
  }

  void setQty(CartItem item, int qty) => setCart([
        for (final i in cart)
          if (i.key != item.key) i else if (qty > 0) i.withQty(qty),
      ]);

  void setCart(List<CartItem> items) {
    cart = items;
    _prefs.setString('cart', jsonEncode(cart));
    if (items.isEmpty) setCoupon('');
    notifyListeners();
  }

  void setCoupon(String c) {
    coupon = c;
    _prefs.setString('coupon', c);
  }

  Future<Quote> quote({int? zoneId, bool pickup = false, bool usePoints = false}) async => Quote.fromJson(await api.post('quote', {
        'items': [for (final i in cart) i.toRequest()],
        'coupon': coupon,
        'zone_id': zoneId,
        'delivery_type': pickup ? 'pickup' : 'delivery',
        'use_points': usePoints,
      }));

  /// معرّف ثابت للسلة نفسها، فإعادة المحاولة بعد انقطاع الإنترنت لا تكرر الطلب.
  String orderRequestId() {
    final sign = jsonEncode([for (final i in cart) i.toRequest()]);
    if (_prefs.getString('order_sign') != sign) {
      _prefs.setString('order_sign', sign);
      _prefs.setString('order_id', randomHex(16));
    }
    return _prefs.getString('order_id')!;
  }

  void orderPlaced(OrderDetail o) {
    _prefs.remove('order_sign');
    if (!signedIn) addGuestOrder(o.number, o.phone);
    setCart([]);
  }
}

class AppScope extends InheritedNotifier<AppState> {
  const AppScope({super.key, required AppState state, required super.child}) : super(notifier: state);

  /// يعيد بناء الواجهة عند تغيّر الحالة.
  static AppState of(BuildContext context) => context.dependOnInheritedWidgetOfExactType<AppScope>()!.notifier!;

  /// للقراءة داخل الأحداث و initState.
  static AppState read(BuildContext context) => context.getInheritedWidgetOfExactType<AppScope>()!.notifier!;
}
