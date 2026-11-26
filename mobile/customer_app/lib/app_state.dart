import 'package:flutter/widgets.dart';
import 'package:ekinamba_shared/ekinamba_shared.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'config.dart';

/// Holds the API client + current user, persists the auth token.
class AppState extends ChangeNotifier {
  final ApiClient api = ApiClient(baseUrl: AppConfig.apiBaseUrl);
  ApiUser? user;
  bool _loading = true;

  bool get loading => _loading;
  bool get isLoggedIn => user != null;

  static const _tokenKey = 'ek_token';

  /// Restore a saved session on startup.
  Future<void> bootstrap() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString(_tokenKey);
    if (token != null) {
      api.setToken(token);
      try {
        user = await api.me();
      } catch (_) {
        await _clearToken();
      }
    }
    _loading = false;
    notifyListeners();
  }

  Future<void> _saveToken() async {
    final prefs = await SharedPreferences.getInstance();
    if (api.token != null) {
      await prefs.setString(_tokenKey, api.token!);
    }
  }

  Future<void> _clearToken() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
    api.setToken(null);
    user = null;
  }

  Future<void> login(String identifier, String password) async {
    user = await api.login(identifier, password);
    await _saveToken();
    notifyListeners();
  }

  Future<void> register({
    required String fullName,
    required String phone,
    required String password,
    String? email,
  }) async {
    user = await api.register(
      fullName: fullName,
      phone: phone,
      password: password,
      email: email,
    );
    await _saveToken();
    notifyListeners();
  }

  Future<void> logout() async {
    try {
      await api.logout();
    } catch (_) {}
    await _clearToken();
    notifyListeners();
  }
}
