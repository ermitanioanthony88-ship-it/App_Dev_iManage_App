import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/dashboard_data.dart';
import '../models/user_profile.dart';

class ApiException implements Exception {
  const ApiException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

class ApiService {
  ApiService({http.Client? client, FlutterSecureStorage? secureStorage})
    : _client = client ?? http.Client(),
      _secureStorage = secureStorage ?? const FlutterSecureStorage();

  static const _tokenKey = 'imanage_api_token';
  static const _themeModeKey = 'imanage_theme_mode';
  static const _requestTimeout = Duration(seconds: 20);

  final http.Client _client;
  final FlutterSecureStorage _secureStorage;

  Future<String?> readToken() => _secureStorage.read(key: _tokenKey);

  Future<String?> readThemeMode() =>
      _secureStorage.read(key: _themeModeKey);

  Future<void> saveThemeMode(String themeMode) =>
      _secureStorage.write(key: _themeModeKey, value: themeMode);

  Future<void> clearToken() => _secureStorage.delete(key: _tokenKey);

  Future<void> login({required String login, required String password}) async {
    final response = await _request(
      'POST',
      '/api/auth/login',
      authenticated: false,
      body: {'login': login, 'password': password},
    );
    await _saveToken(response);
  }

  Future<void> register(Map<String, String> fields) async {
    final response = await _request(
      'POST',
      '/api/auth/register',
      authenticated: false,
      body: fields,
    );
    await _saveToken(response);
  }

  Future<void> _saveToken(Map<String, dynamic> response) async {
    final data = _asMap(response['data']);
    final token = data['token'];
    if (token is! String || token.isEmpty) {
      throw const ApiException('The server response did not include a token.');
    }
    await _secureStorage.write(key: _tokenKey, value: token);
  }

  Future<UserProfile> getCurrentUser() async {
    final response = await _request('GET', '/api/auth/me');
    return UserProfile.fromJson(_asMap(response['data']));
  }

  Future<UserProfile> updateProfile(
    Map<String, dynamic> fields, {
    String? photoPath,
    bool removeProfilePhoto = false,
  }) async {
    final token = await readToken();
    if (token == null || token.isEmpty) {
      throw const ApiException(
        'Your session has expired. Please sign in again.',
        statusCode: 401,
      );
    }

    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${ApiConfig.baseUrl}/api/profile'),
    )..headers.addAll({
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
    });
    fields.forEach((key, value) {
      request.fields[key] = '$value';
    });
    if (removeProfilePhoto) {
      request.fields['remove_profile_photo'] = '1';
    }
    if (photoPath != null) {
      request.files.add(
        await http.MultipartFile.fromPath('profile_photo', photoPath),
      );
    }

    late final http.Response response;
    try {
      final streamed = await _client.send(request).timeout(_requestTimeout);
      response = await http.Response.fromStream(streamed).timeout(
        _requestTimeout,
      );
    } on SocketException {
      throw const ApiException(
        'Could not connect to the server. Check the API URL and network.',
      );
    } on TimeoutException {
      throw const ApiException('The server took too long to respond.');
    } on http.ClientException {
      throw const ApiException(
        'Could not connect to the server. Check the API URL and network.',
      );
    }

    final decoded = _decodeResponse(response);
    return UserProfile.fromJson(_asMap(decoded['data']));
  }

  Future<Map<String, dynamic>> getSettings() async {
    final response = await _request('GET', '/api/settings');
    return _asMap(response['data']);
  }

  Future<void> updateSettings(Map<String, dynamic> fields) async {
    await _request('PUT', '/api/settings', body: fields);
  }

  Future<DashboardData> getDashboard() async {
    final response = await _request('GET', '/api/dashboard');
    return DashboardData.fromJson(_asMap(response['data']));
  }

  Future<List<Map<String, dynamic>>> getManagementList(String section) async {
    final endpoint = _managementEndpoint(section);
    final response = await _request('GET', '$endpoint?page=1&per_page=50');
    final data = response['data'];
    if (data is! List) {
      throw const ApiException(
        'The server returned data in an unexpected format.',
      );
    }
    return data.whereType<Map<String, dynamic>>().toList();
  }

  String _managementEndpoint(String section) {
    return switch (section) {
      'rooms' => '/api/rooms',
      'room-types' => '/api/room-types',
      'units' => '/api/units',
      'buildings' => '/api/buildings',
      'floors' => '/api/floors',
      'locations' => '/api/locations',
      'guests' => '/api/guests',
      'reservations' => '/api/reservations',
      'housekeeping' => '/api/housekeeping',
      'maintenance' => '/api/maintenance',
      'expenses' => '/api/expenses',
      'expense-categories' => '/api/expense-categories',
      _ => throw ArgumentError.value(section, 'section', 'Unknown section'),
    };
  }

  Future<Map<String, dynamic>> getExpenseSummary() async {
    final response = await _request('GET', '/api/expenses/summary');
    return _asMap(response['data']);
  }

  Future<List<Map<String, dynamic>>> getLocations() async {
    final response = await _request('GET', '/api/locations');
    final data = response['data'];
    if (data is! List) {
      throw const ApiException(
        'The server returned data in an unexpected format.',
      );
    }
    return data.whereType<Map<String, dynamic>>().toList();
  }

  Future<List<Map<String, dynamic>>> getStaff() async {
    final response = await _request('GET', '/api/staff');
    final data = response['data'];
    if (data is! List) {
      throw const ApiException(
        'The server returned data in an unexpected format.',
      );
    }
    return data.whereType<Map<String, dynamic>>().toList();
  }

  Future<void> createManagementRecord(
    String section,
    Map<String, dynamic> fields,
  ) async {
    await _request('POST', _managementEndpoint(section), body: fields);
  }

  Future<void> updateManagementRecord(
    String section,
    int id,
    Map<String, dynamic> fields,
  ) async {
    await _request('PUT', '${_managementEndpoint(section)}/$id', body: fields);
  }

  Future<void> deleteManagementRecord(String section, int id) async {
    await _request('DELETE', '${_managementEndpoint(section)}/$id');
  }

  Future<void> reservationAction(int id, String action) async {
    if (!const {'cancel', 'check-in', 'check-out'}.contains(action)) {
      throw ArgumentError.value(action, 'action', 'Unknown reservation action');
    }
    await _request('POST', '/api/reservations/$id/$action');
  }

  Future<void> recordReservationPayment(
    int id, {
    required String amount,
    required String paymentMethod,
  }) async {
    await _request(
      'POST',
      '/api/reservations/$id/payments',
      body: {'amount': amount, 'payment_method': paymentMethod},
    );
  }

  Future<void> logout() async {
    try {
      final token = await readToken();
      if (token != null) {
        await _request('POST', '/api/auth/logout');
      }
    } finally {
      await clearToken();
    }
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, {
    bool authenticated = true,
    Map<String, dynamic>? body,
  }) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };

    if (authenticated) {
      final token = await readToken();
      if (token == null || token.isEmpty) {
        throw const ApiException(
          'Your session has expired. Please sign in again.',
          statusCode: 401,
        );
      }
      headers['Authorization'] = 'Bearer $token';
    }

    final uri = Uri.parse('${ApiConfig.baseUrl}$path');
    late final http.Response response;
    try {
      switch (method) {
        case 'GET':
          response = await _client
              .get(uri, headers: headers)
              .timeout(_requestTimeout);
        case 'POST':
          response = await _client
              .post(uri, headers: headers, body: jsonEncode(body ?? {}))
              .timeout(_requestTimeout);
        case 'PUT':
          response = await _client
              .put(uri, headers: headers, body: jsonEncode(body ?? {}))
              .timeout(_requestTimeout);
        case 'DELETE':
          response = await _client
              .delete(uri, headers: headers)
              .timeout(_requestTimeout);
        default:
          throw ArgumentError.value(
            method,
            'method',
            'Unsupported HTTP method',
          );
      }
    } on SocketException {
      throw const ApiException(
        'Could not connect to the server. Check the API URL and network.',
      );
    } on TimeoutException {
      throw const ApiException('The server took too long to respond.');
    } on http.ClientException {
      throw const ApiException(
        'Could not connect to the server. Check the API URL and network.',
      );
    }

    return _decodeResponse(response);
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    late final Map<String, dynamic> decoded;
    try {
      final json = jsonDecode(response.body);
      if (json is! Map<String, dynamic>) {
        throw const FormatException('Expected a JSON object.');
      }
      decoded = json;
    } on FormatException {
      throw ApiException(
        'The server returned an invalid response (${response.statusCode}).',
        statusCode: response.statusCode,
      );
    }

    if (response.statusCode < 200 ||
        response.statusCode >= 300 ||
        decoded['success'] != true) {
      final error = _asMap(decoded['error']);
      final message = error['message'];
      throw ApiException(
        message is String ? message : 'The request could not be completed.',
        statusCode: response.statusCode,
      );
    }
    return decoded;
  }

  Map<String, dynamic> _asMap(dynamic value) {
    if (value is Map<String, dynamic>) return value;
    throw const ApiException(
      'The server returned data in an unexpected format.',
    );
  }
}
