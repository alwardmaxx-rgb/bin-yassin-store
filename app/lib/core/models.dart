import 'dart:typed_data';

import 'api.dart';

List<T> mapList<T>(Object? v, T Function(Json) f) => [for (final e in (v as List? ?? const [])) f(e as Json)];

String _plain(String s) => s.replaceAll(RegExp('[\u2066\u2069]'), '');

/// أرقام الموديلات مثل 690-9 تنعكس داخل النص العربي، فنثبّت اتجاهها.
String fixModels(String s) => s.replaceAllMapped(RegExp(r'[0-9A-Za-z]+(?:[-/.*+][0-9A-Za-z]+)+'), (m) => _ltr(m[0]!));

String _ltr(String s) => '\u2066$s\u2069';

class ProductSummary {
  ProductSummary.fromJson(Json j)
      : id = j['id'] as int,
        name = fixModels(j['name'] as String),
        price = j['price'] as int,
        oldPrice = j['old_price'] as int?,
        off = j['off'] as int? ?? 0,
        image = j['image'] as String?,
        avail = j['avail'] as int? ?? 0,
        bundle = j['bundle'] == true,
        hasOptions = j['has_options'] == true;

  final int id;
  final String name;
  final int price;
  final int? oldPrice;
  final int off;
  final String? image;
  final int avail;
  final bool bundle;
  final bool hasOptions;

  bool get priced => price > 0;
}

class OptionValue {
  OptionValue.fromJson(Json j)
      : id = j['id'] as int,
        value = j['value'] as String,
        diff = j['diff'] as int,
        stock = j['stock'] as int?;
  final int id;
  final String value;
  final int diff;
  final int? stock;
}

class ProductOption {
  ProductOption.fromJson(Json j)
      : name = j['name'] as String,
        values = mapList(j['values'], OptionValue.fromJson);
  final String name;
  final List<OptionValue> values;
}

class Review {
  Review.fromJson(Json j)
      : id = j['id'] as int,
        name = j['name'] as String? ?? '',
        rating = j['rating'] as int,
        body = j['body'] as String? ?? '',
        photo = j['photo'] as String?,
        date = j['date'] as String? ?? '';
  final int id;
  final String name;
  final int rating;
  final String body;
  final String? photo;
  final String date;
}

class ProductDetail {
  ProductDetail.fromJson(Json j)
      : summary = ProductSummary.fromJson(j),
        images = [for (final i in j['images'] as List) i as String],
        description = j['description'] as String? ?? '',
        saleEnds = j['sale_ends'] == null ? null : _ltr(j['sale_ends'] as String),
        url = j['url'] as String,
        options = mapList(j['options'], ProductOption.fromJson),
        bundleItems = mapList(j['bundle_items'], (b) => (id: b['id'] as int, name: fixModels(b['name'] as String), qty: b['qty'] as int)),
        ratingAvg = ((j['rating'] as Json)['avg'] as num).toDouble(),
        ratingCount = (j['rating'] as Json)['count'] as int,
        reviews = mapList(j['reviews'], Review.fromJson),
        related = mapList(j['related'], ProductSummary.fromJson);

  final ProductSummary summary;
  final List<String> images;
  final String description;
  final String? saleEnds;
  final String url;
  final List<ProductOption> options;
  final List<({int id, String name, int qty})> bundleItems;
  final double ratingAvg;
  final int ratingCount;
  final List<Review> reviews;
  final List<ProductSummary> related;
}

class Category {
  Category.fromJson(Json j)
      : id = j['id'] as int,
        name = j['name'] as String,
        count = j['count'] as int;
  final int id;
  final String name;
  final int count;
}

class HomeData {
  HomeData.fromJson(Json j)
      : hero = j['hero'] as Json,
        promo = j['promo'] as Json?,
        categories = mapList(j['categories'], Category.fromJson),
        sale = mapList(j['sale'], ProductSummary.fromJson),
        bundles = mapList(j['bundles'], ProductSummary.fromJson),
        featured = mapList(j['featured'], ProductSummary.fromJson),
        latest = mapList(j['latest'], ProductSummary.fromJson),
        picks = mapList(j['picks'], (p) => (id: p['id'] as int, name: p['name'] as String, items: mapList(p['items'], ProductSummary.fromJson)));
  final Json hero;
  final Json? promo;
  final List<Category> categories;
  final List<ProductSummary> sale, bundles, featured, latest;

  /// منتجات مصوّرة ومتوفرة من كل قسم.
  final List<({int id, String name, List<ProductSummary> items})> picks;
}

/// رسالة في محادثة «ست البيت».
class SittMessage {
  const SittMessage(this.text, {this.mine = false, this.photo, this.items = const [], this.failed = false});
  final String text;
  final bool mine;
  final Uint8List? photo;
  final List<ProductSummary> items;

  /// تنبيه بأن الرسالة التي قبله لم يُرد عليها، ومعه زر إعادة المحاولة.
  final bool failed;
}

class StoreConfig {
  StoreConfig.fromJson(Json j)
      : store = j['store'] as String,
        whatsapp = j['whatsapp'] as String,
        phones = mapList(j['phones'], (p) => (label: p['label'] as String, number: p['number'] as String)),
        currency = j['currency'] as String,
        sarRate = (j['sar_rate'] as num).toDouble(),
        payments = mapList(j['payments'], (p) => (key: p['key'] as String, label: p['label'] as String, desc: p['desc'] as String)),
        wallets = j['wallets'] as String? ?? '',
        zones = mapList(j['zones'], (z) => (id: z['id'] as int, name: z['name'] as String, fee: z['fee'] as int)),
        branches = mapList(j['branches'], (b) => (id: b['id'] as int, name: b['name'] as String, address: b['address'] as String)),
        freeOver = j['free_over'] as int? ?? 0,
        otpRequired = j['otp_required'] == true,
        pointValue = (j['points'] as Json?)?['value'] as int?,
        sitt = j['assistant'] is Map,
        sittAi = (j['assistant'] as Map?)?['ai'] == true,
        pages = mapList(j['pages'], (p) => (slug: p['slug'] as String, title: p['title'] as String)),
        securityNote = j['security_note'] as String? ?? '';

  final String store;
  final String whatsapp;
  final List<({String label, String number})> phones;
  final String currency;
  final double sarRate;
  final List<({String key, String label, String desc})> payments;
  final String wallets;
  final List<({int id, String name, int fee})> zones;
  final List<({int id, String name, String address})> branches;
  final int freeOver;
  final bool otpRequired;

  /// null عندما تكون نقاط الولاء متوقفة.
  final int? pointValue;

  /// «ست البيت» مفعّلة في المتجر، وهل تعمل بالذكاء والصور.
  final bool sitt;
  final bool sittAi;
  final List<({String slug, String title})> pages;
  final String securityNote;
}

class Customer {
  Customer.fromJson(Json j)
      : name = j['name'] as String,
        phone = j['phone'] as String,
        address = j['address'] as String? ?? '',
        zoneId = j['zone_id'] as int?,
        points = j['points'] as int?;
  final String name;
  final String phone;
  final String address;
  final int? zoneId;
  final int? points;
}

class CartItem {
  CartItem({required this.pid, required this.vals, required this.qty, required this.name, required this.options, required this.image, required this.unit, required this.avail});

  CartItem.fromJson(Json j)
      : pid = j['pid'] as int,
        vals = [for (final v in j['vals'] as List) v as int]..sort(),
        qty = j['qty'] as int,
        name = fixModels(_plain(j['name'] as String)),
        options = j['options'] as String? ?? '',
        image = j['image'] as String?,
        unit = j['unit'] as int,
        avail = j['avail'] as int;

  final int pid;
  final List<int> vals;
  final int qty;
  final String name;
  final String options;
  final String? image;
  final int unit;
  final int avail;

  String get key => '$pid:${vals.join('-')}';

  CartItem withQty(int q) => CartItem(pid: pid, vals: vals, qty: q, name: name, options: options, image: image, unit: unit, avail: avail);

  Json toJson() => {'pid': pid, 'vals': vals, 'qty': qty, 'name': name, 'options': options, 'image': image, 'unit': unit, 'avail': avail};
  Json toRequest() => {'pid': pid, 'vals': vals, 'qty': qty};
}

/// تسعير السلة كما حسبه المتجر.
class Quote {
  Quote.fromJson(Json j)
      : lines = mapList(j['lines'], CartItem.fromJson),
        subtotal = j['subtotal'] as int,
        discount = j['discount'] as int,
        coupon = j['coupon'] as String?,
        couponError = j['coupon_error'] as String?,
        fee = j['fee'] as int,
        zone = j['zone'] as String?,
        freeOver = j['free_over'] as int? ?? 0,
        pointsAvail = j['points_avail'] as int? ?? 0,
        pointsValue = j['points_value'] as int? ?? 0,
        pointsDiscount = j['points_discount'] as int? ?? 0,
        total = j['total'] as int,
        warnings = [for (final w in j['warnings'] as List? ?? const []) w as String];
  final List<CartItem> lines;
  final int subtotal, discount, fee, freeOver, pointsAvail, pointsValue, pointsDiscount, total;
  final String? coupon, couponError, zone;
  final List<String> warnings;
}

class OrderBrief {
  OrderBrief.fromJson(Json j)
      : number = j['number'] as String,
        status = j['status'] as String,
        statusLabel = j['status_label'] as String,
        createdAt = _ltr(j['created_at'] as String),
        total = j['total'] as int,
        currency = j['currency'] as String,
        rate = (j['rate'] as num).toDouble();
  final String number, status, statusLabel, createdAt, currency;
  final int total;
  final double rate;
}

class OrderItem {
  OrderItem.fromJson(Json j)
      : name = fixModels(j['name'] as String),
        options = j['options'] as String,
        qty = j['qty'] as int,
        total = j['total'] as int,
        pid = j['pid'] as int?,
        vals = [for (final v in j['vals'] as List? ?? const []) v as int],
        canReview = j['can_review'] == true;
  final String name, options;
  final int qty, total;

  /// null إذا حُذف المنتج من المتجر.
  final int? pid;
  final List<int> vals;
  final bool canReview;
}

class OrderDetail extends OrderBrief {
  OrderDetail.fromJson(super.j)
      : subtotal = j['subtotal'] as int,
        discount = j['discount'] as int,
        pointsDiscount = j['points_discount'] as int,
        fee = j['delivery_fee'] as int,
        payment = j['payment'] as String,
        paymentLabel = j['payment_label'] as String,
        paymentStatus = j['payment_status_label'] as String,
        name = j['name'] as String,
        phone = j['phone'] as String,
        zone = j['zone'] as String,
        address = j['address'] as String,
        items = mapList(j['items'], OrderItem.fromJson),
        whatsappUrl = j['whatsapp_url'] as String?,
        super.fromJson();
  final int subtotal, discount, pointsDiscount, fee;
  final String payment, paymentLabel, paymentStatus, name, phone, zone, address;
  final List<OrderItem> items;
  final String? whatsappUrl;
}
