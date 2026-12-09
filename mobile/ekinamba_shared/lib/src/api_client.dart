import 'dart:convert';
import 'dart:typed_data';
import 'package:http/http.dart' as http;

import 'models.dart';

/// Thrown when the API returns a non-2xx response.
class ApiException implements Exception {
  final int statusCode;
  final String message;
  final Map<String, dynamic>? errors;
  ApiException(this.statusCode, this.message, [this.errors]);
  @override
  String toString() => message;
}

/// Talks to the E-KINAMBA PHP API.
///
/// Pass the base URL of the backend's public/ directory, e.g.
///   http://10.0.2.2:8888/ekinamba/backend/public   (Android emulator)
///   http://localhost:8888/ekinamba/backend/public   (web / iOS sim)
class ApiClient {
  final String baseUrl;
  String? _token;

  ApiClient({required this.baseUrl, String? token}) : _token = token;

  String? get token => _token;
  void setToken(String? t) => _token = t;
  bool get isAuthenticated => _token != null;

  Map<String, String> get _headers => {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        if (_token != null) 'Authorization': 'Bearer $_token',
      };

  Uri _uri(String path) => Uri.parse('$baseUrl$path');

  Future<Map<String, dynamic>> _handle(http.Response res) async {
    Map<String, dynamic> body;
    try {
      body = jsonDecode(res.body) as Map<String, dynamic>;
    } catch (_) {
      throw ApiException(res.statusCode, 'Unexpected server response');
    }
    if (res.statusCode >= 200 && res.statusCode < 300) {
      return body;
    }
    throw ApiException(
      res.statusCode,
      (body['message'] as String?) ?? 'Request failed',
      body['errors'] as Map<String, dynamic>?,
    );
  }

  Future<Map<String, dynamic>> _get(String path) async =>
      _handle(await http.get(_uri(path), headers: _headers));

  Future<Map<String, dynamic>> _post(String path, Map<String, dynamic> data) async =>
      _handle(await http.post(_uri(path), headers: _headers, body: jsonEncode(data)));

  Future<Map<String, dynamic>> _patch(String path, Map<String, dynamic> data) async =>
      _handle(await http.patch(_uri(path), headers: _headers, body: jsonEncode(data)));

  // ---- Auth ----
  Future<ApiUser> login(String identifier, String password) async {
    final r = await _post('/api/auth/login', {
      'identifier': identifier,
      'password': password,
    });
    final data = r['data'] as Map<String, dynamic>;
    _token = data['token'] as String;
    return ApiUser.fromJson(data['user'] as Map<String, dynamic>);
  }

  Future<ApiUser> register({
    required String fullName,
    required String phone,
    required String password,
    String? email,
  }) async {
    final r = await _post('/api/auth/register', {
      'full_name': fullName,
      'phone': phone,
      'password': password,
      if (email != null && email.isNotEmpty) 'email': email,
    });
    final data = r['data'] as Map<String, dynamic>;
    _token = data['token'] as String;
    return ApiUser.fromJson(data['user'] as Map<String, dynamic>);
  }

  Future<ApiUser> me() async {
    final r = await _get('/api/me');
    return ApiUser.fromJson((r['data'] as Map<String, dynamic>)['user'] as Map<String, dynamic>);
  }

  /// POST /api/me/password. Field errors come back in ApiException.errors
  /// (current_password, new_password). The user's other devices are signed out.
  Future<void> changePassword(String currentPassword, String newPassword) async {
    await _post('/api/me/password', {
      'current_password': currentPassword,
      'new_password': newPassword,
    });
  }

  /// PATCH /api/me/availability (drivers): true = available for jobs, false = offline.
  Future<DriverProfile> setAvailability(bool available) async {
    final r = await _patch('/api/me/availability', {'availability': available ? 'available' : 'offline'});
    return DriverProfile.fromJson((r['data'] as Map<String, dynamic>)['driver'] as Map<String, dynamic>);
  }

  /// GET /api/me/photo (drivers): the passport photo's bytes, or null when there is none.
  Future<Uint8List?> myPhoto() async {
    final res = await http.get(_uri('/api/me/photo'), headers: {..._headers, 'Accept': 'image/*'});
    if (res.statusCode == 404) return null;
    if (res.statusCode != 200) await _handle(res);   // throws ApiException
    return res.bodyBytes;
  }

  Future<void> logout() async {
    try {
      await _post('/api/auth/logout', {});
    } finally {
      _token = null;
    }
  }

  // ---- Catalogue ----
  Future<List<Package>> packages() async {
    final r = await _get('/api/packages');
    final list = (r['data'] as Map<String, dynamic>)['packages'] as List;
    return list.map((e) => Package.fromJson(e as Map<String, dynamic>)).toList();
  }

  // ---- Vehicles ----
  Future<List<Vehicle>> vehicles() async {
    final r = await _get('/api/vehicles');
    final list = (r['data'] as Map<String, dynamic>)['vehicles'] as List;
    return list.map((e) => Vehicle.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<Vehicle> addVehicle({
    required String make,
    required String model,
    required String plateNumber,
    String vehicleType = 'sedan',
    String? color,
  }) async {
    final r = await _post('/api/vehicles', {
      'make': make,
      'model': model,
      'plate_number': plateNumber,
      'vehicle_type': vehicleType,
      if (color != null) 'color': color,
    });
    return Vehicle.fromJson((r['data'] as Map<String, dynamic>)['vehicle'] as Map<String, dynamic>);
  }

  // ---- Bookings ----
  Future<List<Booking>> bookings() async {
    final r = await _get('/api/bookings');
    final list = (r['data'] as Map<String, dynamic>)['bookings'] as List;
    return list.map((e) => Booking.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<Booking> booking(int id) async {
    final r = await _get('/api/bookings/$id');
    return Booking.fromJson((r['data'] as Map<String, dynamic>)['booking'] as Map<String, dynamic>);
  }

  Future<Booking> createBooking({
    required int vehicleId,
    required int packageId,
    required String pickupAddress,
    String? deliveryAddress,
    String? scheduledAt,
    String? notes,
  }) async {
    final r = await _post('/api/bookings', {
      'vehicle_id': vehicleId,
      'package_id': packageId,
      'pickup_address': pickupAddress,
      if (deliveryAddress != null) 'delivery_address': deliveryAddress,
      if (scheduledAt != null) 'scheduled_at': scheduledAt,
      if (notes != null) 'customer_notes': notes,
    });
    return Booking.fromJson((r['data'] as Map<String, dynamic>)['booking'] as Map<String, dynamic>);
  }

  Future<Booking> updateBookingStatus(int id, String status, {String? note}) async {
    final r = await _patch('/api/bookings/$id/status', {
      'status': status,
      if (note != null) 'note': note,
    });
    return Booking.fromJson((r['data'] as Map<String, dynamic>)['booking'] as Map<String, dynamic>);
  }
}
