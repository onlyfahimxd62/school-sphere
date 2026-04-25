import 'api_client.dart';

/// Read-only feeds for parent / student apps. Mirrors the backend
/// ParentController / AttendanceApiController / ResultApiController etc.
class StudentApi {
  StudentApi(this._client);

  final ApiClient _client;

  Future<List<dynamic>> children() async {
    final response = await _client.get<Map<String, dynamic>>('/me/children');
    return response.data?['data'] as List<dynamic>? ?? [];
  }

  Future<List<dynamic>> attendance({String? studentId, String? month}) async {
    final response = await _client.get<Map<String, dynamic>>('/me/attendance', query: {
      if (studentId != null) 'student_id': studentId,
      if (month != null) 'month': month,
    });
    return response.data?['data'] as List<dynamic>? ?? [];
  }

  Future<List<dynamic>> marks({String? studentId}) async {
    final response = await _client.get<Map<String, dynamic>>('/me/marks', query: {
      if (studentId != null) 'student_id': studentId,
    });
    return response.data?['data'] as List<dynamic>? ?? [];
  }

  Future<List<dynamic>> fees({String? studentId}) async {
    final response = await _client.get<Map<String, dynamic>>('/me/fees', query: {
      if (studentId != null) 'student_id': studentId,
    });
    return response.data?['data'] as List<dynamic>? ?? [];
  }

  Future<String> initiateFeePayment({required String billUlid, required String method, required double amount}) async {
    final response = await _client.post<Map<String, dynamic>>(
      '/fees/$billUlid/pay',
      body: {'method': method, 'amount': amount},
    );
    return response.data?['redirect_url'] as String? ?? '';
  }

  Future<List<dynamic>> routine() async {
    final response = await _client.get<Map<String, dynamic>>('/me/routine');
    return response.data?['data'] as List<dynamic>? ?? [];
  }

  Future<List<dynamic>> notices() async {
    final response = await _client.get<Map<String, dynamic>>('/notices');
    return response.data?['data'] as List<dynamic>? ?? [];
  }

  Future<List<dynamic>> events() async {
    final response = await _client.get<Map<String, dynamic>>('/events');
    return response.data?['data'] as List<dynamic>? ?? [];
  }
}
