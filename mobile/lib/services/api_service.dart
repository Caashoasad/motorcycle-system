import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../config.dart';

class ApiService {
  Future<String?> getToken() async {
    final preferences = await SharedPreferences.getInstance();
    return preferences.getString('mdms_token');
  }

  Future<void> saveToken(String token) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString('mdms_token', token);
  }

  Future<void> clearToken() async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.remove('mdms_token');
  }

  Future<Map<String, dynamic>> login(String email, String password) async {
    final response = await http.post(
      Uri.parse('$apiBaseUrl/auth/login'),
      headers: {'Accept': 'application/json'},
      body: {'email': email, 'password': password},
    );
    final data = _decode(response);
    if (response.statusCode != 200) {
      throw Exception(_message(data));
    }
    await saveToken(data['token'] as String);
    return data;
  }

  Future<void> logout() async {
    final token = await getToken();
    if (token != null) {
      await http.post(
        Uri.parse('$apiBaseUrl/auth/logout'),
        headers: _headers(token),
      );
    }
    await clearToken();
  }

  Future<Map<String, dynamic>> me() async {
    final token = await _requiredToken();
    final response = await http.get(
      Uri.parse('$apiBaseUrl/auth/me'),
      headers: _headers(token),
    );
    return _decode(response);
  }

  Future<List<dynamic>> merchants() async {
    final token = await _requiredToken();
    final response = await http.get(
      Uri.parse('$apiBaseUrl/catalog/merchants'),
      headers: _headers(token),
    );
    return (_decode(response) as List<dynamic>);
  }

  Future<List<dynamic>> orders() async {
    final token = await _requiredToken();
    final response = await http.get(
      Uri.parse('$apiBaseUrl/customer/orders'),
      headers: _headers(token),
    );
    final data = _decode(response) as Map<String, dynamic>;
    return data['data'] as List<dynamic>;
  }

  Future<List<dynamic>> deliveries() async {
    final token = await _requiredToken();
    final response = await http.get(
      Uri.parse('$apiBaseUrl/driver/deliveries'),
      headers: _headers(token),
    );
    final data = _decode(response) as Map<String, dynamic>;
    return data['deliveries'] as List<dynamic>;
  }

  Future<Map<String, dynamic>> transitionDelivery(
    int deliveryId,
    String action,
  ) async {
    final token = await _requiredToken();
    final response = await http.patch(
      Uri.parse('$apiBaseUrl/driver/deliveries/$deliveryId/$action'),
      headers: _headers(token),
    );
    return _decode(response) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> reportLocation({
    required double latitude,
    required double longitude,
  }) async {
    final token = await _requiredToken();
    final response = await http.post(
      Uri.parse('$apiBaseUrl/driver/location'),
      headers: _headers(token),
      body: jsonEncode({'latitude': latitude, 'longitude': longitude}),
    );
    return _decode(response) as Map<String, dynamic>;
  }

  Future<String> _requiredToken() async {
    final token = await getToken();
    if (token == null || token.isEmpty) {
      throw Exception('Please sign in again.');
    }
    return token;
  }

  Map<String, String> _headers(String token) {
    return {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'Authorization': 'Bearer $token',
    };
  }

  dynamic _decode(http.Response response) {
    return jsonDecode(response.body.isEmpty ? '{}' : response.body);
  }

  String _message(Map<String, dynamic> data) {
    if (data['message'] is String) return data['message'] as String;
    final errors = data['errors'];
    if (errors is Map && errors.isNotEmpty) {
      final first = errors.values.first;
      if (first is List && first.isNotEmpty) return first.first.toString();
    }
    return 'Request failed';
  }
}
