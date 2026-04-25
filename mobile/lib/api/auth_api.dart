import 'api_client.dart';

class AuthApi {
  AuthApi(this._client);

  final ApiClient _client;

  Future<Map<String, dynamic>> login({
    required String email,
    required String password,
    required String deviceName,
    String platform = 'flutter',
    String? appVersion,
  }) async {
    final response = await _client.post<Map<String, dynamic>>(
      '/auth/login',
      body: {
        'email': email,
        'password': password,
        'device_name': deviceName,
        'platform': platform,
        if (appVersion != null) 'app_version': appVersion,
      },
    );

    final data = response.data!;
    final token = data['token'] as String;

    await _client.persistToken(token);
    return data;
  }

  Future<void> logout() async {
    await _client.post('/auth/logout');
    await _client.clearToken();
  }

  Future<Map<String, dynamic>> me() async {
    final response = await _client.get<Map<String, dynamic>>('/auth/me');
    return response.data!;
  }
}
