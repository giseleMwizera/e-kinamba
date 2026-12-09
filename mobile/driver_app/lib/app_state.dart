import 'dart:typed_data';

import 'package:ekinamba_shared/ekinamba_shared.dart' as api;
import 'package:flutter/widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'config.dart';
import 'data/models.dart';
import 'data/sample.dart';

/// The signed-in driver and their jobs.
///
/// Two modes (see AppConfig.useApi):
///  - API mode (--dart-define=API_BASE_URL=...): sign in, jobs and status changes go to the API.
///    Only accounts with role "driver" may sign in.
///  - Design mode (no API_BASE_URL): sample jobs, and any sign in works.
class AppState extends ChangeNotifier {
  final api.ApiClient client = api.ApiClient(baseUrl: AppConfig.apiBaseUrl);

  bool loading = true;
  bool signedIn = false;
  String fullName = '', phone = '';
  String? email;
  List<Job> jobs = [];

  /// Documents and status the admin saved (GET /api/me "driver"); null in design mode before sign in.
  api.DriverProfile? profile;

  /// Passport photo from E-KINAMBA (GET /api/me/photo), or null: the app then shows initials.
  Uint8List? photo;
  String? _photoVersion;

  /// Available for new jobs: signing in turns it on, logging out off (set by the API).
  bool available = true;

  static const _tokenKey = 'ek_driver_token', _designKey = 'ek_driver_design';

  DateTime get now => AppConfig.useApi ? DateTime.now() : SampleData.now;
  String get firstName => fullName.split(' ').first;

  /// Open jobs: the one under way first, then by pickup time.
  List<Job> get open {
    final list = jobs.where((j) => j.isOpen).toList();
    list.sort((a, b) {
      if (a.started != b.started) return a.started ? -1 : 1;
      return (a.scheduledAt ?? a.createdAt).compareTo(b.scheduledAt ?? b.createdAt);
    });
    return list;
  }

  /// Finished jobs, newest first.
  List<Job> get done {
    final list = jobs.where((j) => !j.isOpen).toList();
    list.sort((a, b) => (b.scheduledAt ?? b.createdAt).compareTo(a.scheduledAt ?? a.createdAt));
    return list;
  }

  int get doneToday => jobs.where((j) => j.isDone && sameDay(j.scheduledAt ?? j.createdAt, now)).length;

  Future<void> bootstrap() async {
    final prefs = await SharedPreferences.getInstance();
    if (AppConfig.useApi) {
      final token = prefs.getString(_tokenKey);
      if (token != null) {
        client.setToken(token);
        try {
          final u = await client.me();
          if (u.role != 'driver') throw StateError('not a driver');
          _setUser(u);
          await refresh();
          signedIn = true;
        } catch (_) {
          await prefs.remove(_tokenKey);
          client.setToken(null);
        }
      }
    } else if (prefs.getBool(_designKey) ?? false) {
      _signInDesign();
    }
    loading = false;
    notifyListeners();
  }

  Future<void> login(String identifier, String password) async {
    if (AppConfig.useApi) {
      final u = await client.login(identifier, password);
      // Only drivers use this app: other accounts are signed out again at once and get the
      // SAME error as a wrong password (401), so the app never reveals that the account exists
      // or which role it has.
      if (u.role != 'driver') {
        try {
          await client.logout();
        } catch (_) {}
        client.setToken(null);
        throw api.ApiException(401, 'Invalid credentials.');
      }
      _setUser(u);
      await refresh();
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_tokenKey, client.token!);
    } else {
      await Future.delayed(const Duration(milliseconds: 500));
      _signInDesign();
      final prefs = await SharedPreferences.getInstance();
      await prefs.setBool(_designKey, true);
    }
    signedIn = true;
    notifyListeners();
  }

  Future<void> logout() async {
    final prefs = await SharedPreferences.getInstance();
    if (AppConfig.useApi) {
      try {
        await client.logout();
      } catch (_) {}
      client.setToken(null);
      await prefs.remove(_tokenKey);
    } else {
      await prefs.remove(_designKey);
    }
    signedIn = false;
    jobs = [];
    profile = null;
    photo = null;
    _photoVersion = null;
    notifyListeners();
  }

  /// Change the password (POST /api/me/password). Design mode: pretends after a short wait.
  Future<void> changePassword(String current, String next) async {
    if (AppConfig.useApi) {
      await client.changePassword(current, next);
    } else {
      await Future.delayed(const Duration(milliseconds: 500));
    }
  }

  void _signInDesign() {
    fullName = SampleData.me.fullName;
    phone = SampleData.me.phone;
    email = SampleData.me.email;
    jobs = SampleData.jobs();
    profile = api.DriverProfile(
      licenseNumber: 'RW-DL-004521',
      licenseExpiry: DateTime(2028, 5, 1),
      nationalId: '1199080012345122',
      availability: 'available',
      isVerified: true,
      rating: 4.8,
      hasPhoto: false,
    );
    available = true;
    signedIn = true;
  }

  void _setUser(api.ApiUser u) {
    fullName = u.fullName;
    phone = u.phone;
    email = u.email;
    profile = u.driver;
    available = u.driver?.availability == 'available';
    _loadPhoto();
  }

  /// Fetch the photo when the admin added or changed it (its version changed).
  Future<void> _loadPhoto() async {
    final p = profile;
    final version = (p != null && p.hasPhoto) ? p.photoVersion : null;
    if (version == _photoVersion) return;
    _photoVersion = version;
    if (version == null) {
      photo = null;
      notifyListeners();
      return;
    }
    try {
      photo = await client.myPhoto();
      notifyListeners();
    } catch (_) {
      _photoVersion = null;   // try again on the next refresh
    }
  }

  /// GET /api/bookings (the driver's own jobs).
  Future<void> refresh() async {
    if (!AppConfig.useApi) {
      await Future.delayed(const Duration(milliseconds: 400));
      notifyListeners();
      return;
    }
    try {
      _setUser(await client.me());   // picks up changes the admin made (details, photo, verified)
    } catch (_) {}
    final list = await client.bookings();
    final old = {for (final j in jobs) j.id: j};
    jobs = [
      for (final b in list) _merge(_fromApi(b), old[b.id]),
    ];
    notifyListeners();
  }

  /// GET /api/bookings/{id}: adds the customer phone, car wash, notes and history.
  Future<Job> details(Job j) async {
    if (!AppConfig.useApi) return j;
    final b = await client.booking(j.id);
    final full = _fromApi(b);
    _replace(full);
    return full;
  }

  /// PATCH /api/bookings/{id}/status to the next status.
  Future<Job> advance(Job j, {String? note}) async {
    final next = kNext[j.status];
    if (next == null) return j;
    if (AppConfig.useApi) {
      final b = await client.updateBookingStatus(j.id, next.status, note: note);
      final full = _fromApi(b);
      _replace(full);
      return full;
    }
    await Future.delayed(const Duration(milliseconds: 500));
    j.status = next.status;
    final t = DateTime.now();
    j.history[next.status] = hm(t);
    notifyListeners();
    return j;
  }

  void _replace(Job full) {
    final i = jobs.indexWhere((x) => x.id == full.id);
    if (i >= 0) {
      jobs[i] = full;
    } else {
      jobs.add(full);
    }
    notifyListeners();
  }

  /// The list leaves out phone, car wash and notes; keep them from an earlier details call.
  Job _merge(Job fresh, Job? old) {
    if (old == null) return fresh;
    fresh.customerPhone ??= old.customerPhone;
    fresh.carWash ??= old.carWash;
    fresh.notes ??= old.notes;
    if (fresh.history.isEmpty) fresh.history.addAll(old.history);
    return fresh;
  }

  Job _fromApi(api.Booking b) {
    String time(String s) => s.length >= 16 ? s.substring(11, 16) : s;
    return Job(
      id: b.id,
      reference: b.reference,
      status: b.status,
      packageName: b.packageName ?? 'Wash',
      make: b.make ?? '',
      model: b.model ?? '',
      plate: b.plateNumber ?? '',
      customerName: b.customerName ?? 'Customer',
      customerPhone: b.customerPhone,
      pickupAddress: b.pickupAddress ?? '',
      deliveryAddress: b.deliveryAddress ?? b.pickupAddress ?? '',
      scheduledAt: parseApiDate(b.scheduledAt),
      createdAt: parseApiDate(b.createdAt) ?? DateTime.now(),
      carWash: b.carWashName,
      notes: b.customerNotes,
      history: {for (final h in b.history) h.status: time(h.createdAt)},
    );
  }
}
