import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

typedef Json = Map<String, dynamic>;

/// عنوان المتجر. للتجربة على خادم محلي:
/// flutter run --dart-define=API_BASE=http://10.0.2.2:8000
const apiBase = String.fromEnvironment('API_BASE', defaultValue: 'https://binyasinhome.com');

class ApiException implements Exception {
  const ApiException(this.message, {this.code = 0, this.data = const {}});
  final String message;

  /// صفر عندما لا يصل رد من الخادم (انقطاع الإنترنت).
  final int code;
  final Json data;

  bool get offline => code == 0;

  @override
  String toString() => message;
}

class Api {
  Api({http.Client? client, this.base = apiBase}) : _client = client ?? http.Client();

  final http.Client _client;
  final String base;
  String token = '';
  String device = '';

  static const _timeout = Duration(seconds: 25);

  Uri _uri(String route, [Map<String, String> query = const {}]) =>
      Uri.parse('$base/app-api.php').replace(queryParameters: {'r': route, ...query});

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        if (token.isNotEmpty) 'X-App-Token': token,
        if (device.isNotEmpty) 'X-Device': device,
      };

  /// القراءة آمنة التكرار، فنعيد المحاولة مرة عند ضعف الشبكة.
  Future<Json> get(String route, [Map<String, String> query = const {}]) async {
    try {
      return await _send(() => _client.get(_uri(route, query), headers: _headers));
    } on ApiException catch (e) {
      if (!e.offline) rethrow;
      return _send(() => _client.get(_uri(route, query), headers: _headers));
    }
  }

  Future<Json> post(String route, [Json body = const {}, Duration timeout = _timeout]) => _send(() => _client.post(
        _uri(route),
        headers: {..._headers, 'Content-Type': 'application/json; charset=utf-8'},
        body: jsonEncode(body),
      ), timeout);

  Future<Json> postWithImage(String route, Json body, String field, List<int> bytes) => _send(() async {
        final req = http.MultipartRequest('POST', _uri(route))
          ..headers.addAll(_headers)
          ..fields['data'] = jsonEncode(body)
          ..files.add(http.MultipartFile.fromBytes(field, bytes, filename: 'photo.jpg'));
        return http.Response.fromStream(await _client.send(req));
      }, const Duration(seconds: 90));

  Future<Json> _send(Future<http.Response> Function() call, [Duration timeout = _timeout]) async {
    final http.Response res;
    try {
      res = await call().timeout(timeout);
    } catch (_) {
      throw const ApiException('تعذّر الاتصال بالمتجر. تأكد من الإنترنت ثم حاول مرة أخرى.');
    }
    Json data;
    try {
      data = jsonDecode(utf8.decode(res.bodyBytes)) as Json;
    } catch (_) {
      throw ApiException('المتجر غير متاح حالياً، حاول بعد قليل.', code: res.statusCode);
    }
    if (data['ok'] == true) return data;
    throw ApiException(data['error'] as String? ?? 'حدث خطأ، حاول مرة أخرى.', code: res.statusCode, data: data);
  }
}
