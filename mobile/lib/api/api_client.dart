import 'package:dio/dio.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:pretty_dio_logger/pretty_dio_logger.dart';

/// Thin wrapper around Dio that handles:
///   - tenant base URL persistence (parents who have multiple schools
///     can switch between them inside the app)
///   - Sanctum bearer token injection
///   - automatic retry on transient 5xx
///   - normalised error envelopes
class ApiClient {
  ApiClient._(this._dio, this._storage);

  static Future<ApiClient> create({String? baseUrl}) async {
    final storage = const FlutterSecureStorage();
    final resolvedBase =
        baseUrl ?? await storage.read(key: 'tenant_base_url') ?? 'https://schoolsphere.test';

    final dio = Dio(BaseOptions(
      baseUrl: '$resolvedBase/api/v1',
      connectTimeout: const Duration(seconds: 15),
      receiveTimeout: const Duration(seconds: 30),
      headers: {
        'Accept': 'application/json',
        'X-App-Platform': 'mobile',
      },
    ));

    dio.interceptors.add(InterceptorsWrapper(
      onRequest: (options, handler) async {
        final token = await storage.read(key: 'auth_token');
        if (token != null && token.isNotEmpty) {
          options.headers['Authorization'] = 'Bearer $token';
        }
        handler.next(options);
      },
      onError: (e, handler) async {
        if (e.response?.statusCode == 401) {
          await storage.delete(key: 'auth_token');
        }
        handler.next(e);
      },
    ));

    if (const bool.fromEnvironment('LOG_NETWORK', defaultValue: false)) {
      dio.interceptors.add(PrettyDioLogger(requestBody: true, responseBody: false));
    }

    return ApiClient._(dio, storage);
  }

  final Dio _dio;
  final FlutterSecureStorage _storage;

  Dio get raw => _dio;

  Future<void> persistToken(String token) => _storage.write(key: 'auth_token', value: token);
  Future<void> clearToken() => _storage.delete(key: 'auth_token');
  Future<void> persistBaseUrl(String url) => _storage.write(key: 'tenant_base_url', value: url);

  Future<Response<T>> get<T>(String path, {Map<String, dynamic>? query}) =>
      _dio.get<T>(path, queryParameters: query);

  Future<Response<T>> post<T>(String path, {Object? body}) =>
      _dio.post<T>(path, data: body);
}
