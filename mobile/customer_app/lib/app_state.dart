import 'package:ekinamba_shared/ekinamba_shared.dart' as api;
import 'package:flutter/widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'config.dart';
import 'data/models.dart';
import 'data/sample.dart';

/// The signed-in customer, their cars and bookings, and what they have read.
///
/// Two modes (see AppConfig.useApi):
///  - API mode (run with --dart-define=API_BASE_URL=...): sign in, packages, cars and bookings come
///    from the E-KINAMBA API; new cars and bookings are sent to it.
///  - Design mode (no API_BASE_URL): sample data, and any sign in works — for trying the screens.
class AppState extends ChangeNotifier {
  final api.ApiClient client = api.ApiClient(baseUrl: AppConfig.apiBaseUrl);

  bool _loading = true;
  bool get loading => _loading;

  bool welcomed = false; // has seen the welcome screen
  bool signedIn = false;

  String fullName = '';
  String phone = '';
  String? email;
  String memberSince = '';
  bool phoneVerified = true, emailVerified = false;

  List<WashPackage> packages = List.of(kPackages);
  List<Car> cars = [];
  List<Booking> bookings = [];
  final Set<String> _read = {};

  static const _tokenKey = 'ek_token', _welcomeKey = 'ek_welcomed', _readKey = 'ek_read', _designKey = 'ek_design_user';

  DateTime get now => AppConfig.useApi ? DateTime.now() : SampleData.now;
  String get firstName => fullName.split(' ').first;

  Future<void> bootstrap() async {
    final prefs = await SharedPreferences.getInstance();
    welcomed = prefs.getBool(_welcomeKey) ?? false;
    _read.addAll(prefs.getStringList(_readKey) ?? const []);
    if (AppConfig.useApi) {
      final token = prefs.getString(_tokenKey);
      if (token != null) {
        client.setToken(token);
        try {
          final u = await client.me();
          if (u.role != 'customer') throw StateError('not a customer');
          _setUser(u);
          await _loadFromApi();
          signedIn = true;
        } catch (_) {
          await prefs.remove(_tokenKey);
          client.setToken(null);
        }
      }
    } else {
      final name = prefs.getString(_designKey);
      if (name != null) _signInDesign(name);
    }
    _loading = false;
    notifyListeners();
  }

  Future<void> finishWelcome() async {
    welcomed = true;
    notifyListeners();
    (await SharedPreferences.getInstance()).setBool(_welcomeKey, true);
  }

  /// Back from Login to the welcome screen (for this run only).
  void backToWelcome() {
    welcomed = false;
    notifyListeners();
  }

  // ---------------- Sign in / up / out ----------------

  Future<void> login(String identifier, String password) async {
    if (AppConfig.useApi) {
      final u = await client.login(identifier, password);
      // Only customers use this app: other accounts are signed out again at once and get the
      // SAME error as a wrong password (401), so the app never reveals that the account exists
      // or which role it has.
      if (u.role != 'customer') {
        try {
          await client.logout();
        } catch (_) {}
        client.setToken(null);
        throw api.ApiException(401, 'Invalid credentials.');
      }
      _setUser(u);
      await _afterApiSignIn();
    } else {
      await Future.delayed(const Duration(milliseconds: 600));
      _signInDesign(SampleData.me.fullName);
      (await SharedPreferences.getInstance()).setString(_designKey, fullName);
    }
    notifyListeners();
  }

  Future<void> register({required String fullName, required String phone, required String password, String? email}) async {
    if (AppConfig.useApi) {
      _setUser(await client.register(fullName: fullName, phone: phone, password: password, email: email));
      await _afterApiSignIn();
    } else {
      await Future.delayed(const Duration(milliseconds: 600));
      _signInDesign(fullName);
      this.phone = phone;
      this.email = (email == null || email.isEmpty) ? null : email;
      (await SharedPreferences.getInstance()).setString(_designKey, fullName);
    }
    notifyListeners();
  }

  Future<void> logout() async {
    final prefs = await SharedPreferences.getInstance();
    if (AppConfig.useApi) {
      try {
        await client.logout();
      } catch (_) {}
      await prefs.remove(_tokenKey);
    } else {
      await prefs.remove(_designKey);
    }
    signedIn = false;
    cars = [];
    bookings = [];
    notifyListeners();
  }

  void _signInDesign(String name) {
    fullName = name;
    phone = SampleData.me.phone;
    email = SampleData.me.email;
    memberSince = SampleData.me.memberSince;
    phoneVerified = SampleData.me.phoneVerified;
    emailVerified = SampleData.me.emailVerified;
    cars = SampleData.cars();
    bookings = SampleData.bookings(cars);
    signedIn = true;
  }

  void _setUser(api.ApiUser u) {
    fullName = u.fullName;
    phone = u.phone;
    email = u.email;
    memberSince = '';
  }

  Future<void> _afterApiSignIn() async {
    final prefs = await SharedPreferences.getInstance();
    if (client.token != null) await prefs.setString(_tokenKey, client.token!);
    await _loadFromApi();
    signedIn = true;
  }

  Future<void> refresh() async {
    if (AppConfig.useApi && signedIn) {
      await _loadFromApi();
      notifyListeners();
    }
  }

  /// Re-read one booking (GET /api/bookings/{id}, the same endpoint the driver app and the admin use).
  /// The list endpoint has no history, so this is what fills the timeline. Only notifies when something
  /// changed (status or a new step), so an open screen does not redraw for nothing. Errors are ignored:
  /// the caller simply tries again on its next tick.
  Future<void> refreshBooking(int id) async {
    if (!AppConfig.useApi || !signedIn) return;
    try {
      final fresh = _fromApi(await client.booking(id));
      final i = bookings.indexWhere((b) => b.id == id);
      if (i >= 0) {
        final old = bookings[i];
        if (old.status == fresh.status && old.history.length == fresh.history.length &&
            old.driver?.name == fresh.driver?.name && old.paymentStatus == fresh.paymentStatus) {
          return;
        }
      }
      bookings = [
        for (final b in bookings) b.id == id ? fresh : b,
        if (i < 0) fresh,
      ];
      notifyListeners();
    } catch (_) {}
  }

  Future<void> _loadFromApi() async {
    final results = await Future.wait([client.packages(), client.vehicles(), client.bookings()]);
    final apiPackages = results[0] as List<api.Package>;
    packages = [
      for (final p in apiPackages)
        _withLocalContent(WashPackage(
          id: p.id,
          name: p.name,
          short: p.name.split(' ').first,
          description: p.description ?? '',
          price: p.price.round(),
          durationMinutes: p.durationMinutes,
          icon: 'car',
        )),
    ];
    cars = [
      for (final v in results[1] as List<api.Vehicle>)
        Car(id: v.id, make: v.make, model: v.model, plate: v.plateNumber, type: v.vehicleType, color: v.color),
    ];
    bookings = [for (final b in results[2] as List<api.Booking>) _fromApi(b)];
  }

  /// The API has no icons, feature lists or "Popular": take them from the app's own copy by name.
  WashPackage _withLocalContent(WashPackage p) {
    final local = kPackages.where((k) => k.name.toLowerCase() == p.name.toLowerCase()).firstOrNull;
    if (local == null) return p;
    return WashPackage(
      id: p.id, name: p.name, short: local.short, description: p.description.isEmpty ? local.description : p.description,
      price: p.price, durationMinutes: p.durationMinutes, icon: local.icon, features: local.features, popular: local.popular,
    );
  }

  Booking _fromApi(api.Booking b) {
    final car = Car(id: 0, make: b.make ?? '', model: b.model ?? '', plate: b.plateNumber ?? '', type: 'other');
    return Booking(
      id: b.id,
      reference: b.reference,
      status: b.status,
      paymentStatus: b.paymentStatus ?? 'pending',
      packageName: b.packageName ?? 'Wash',
      packagePrice: b.totalAmount.round() - kPickupFee,
      createdAt: DateTime.now(),
      pickupAddress: b.pickupAddress ?? '',
      deliveryAddress: b.deliveryAddress,
      car: car,
      paymentMethod: 'momo',
      driver: b.driverName == null ? null : Driver(name: b.driverName!, phone: ''),
      history: {for (final h in b.history) h.status: h.createdAt.length >= 16 ? h.createdAt.substring(11, 16) : h.createdAt},
    );
  }

  // ---------------- Cars ----------------

  Future<Car> addCar({required String make, required String model, required String plate, required String type, String? color}) async {
    Car car;
    if (AppConfig.useApi) {
      final v = await client.addVehicle(make: make, model: model, plateNumber: plate, vehicleType: type, color: color);
      car = Car(id: v.id, make: v.make, model: v.model, plate: v.plateNumber, type: v.vehicleType, color: v.color);
    } else {
      await Future.delayed(const Duration(milliseconds: 400));
      final id = cars.isEmpty ? 1 : cars.map((c) => c.id).reduce((a, b) => a > b ? a : b) + 1;
      car = Car(id: id, make: make, model: model, plate: plate, type: type, color: color);
    }
    cars = [...cars, car];
    notifyListeners();
    return car;
  }

  // ---------------- Bookings ----------------

  Future<Booking> book({
    required WashPackage package,
    required Car car,
    required String pickup,
    String? delivery,
    DateTime? scheduledAt,
    String? notes,
    required String paymentMethod,
    bool paid = false,
  }) async {
    Booking booking;
    if (AppConfig.useApi) {
      final b = await client.createBooking(
        vehicleId: car.id,
        packageId: package.id,
        pickupAddress: pickup,
        deliveryAddress: delivery,
        scheduledAt: scheduledAt == null ? null : '${scheduledAt.toIso8601String().substring(0, 16).replaceFirst('T', ' ')}:00',
        notes: notes,
      );
      booking = _fromApi(b);
    } else {
      await Future.delayed(const Duration(milliseconds: 700));
      final id = bookings.map((b) => b.id).fold(151, (a, b) => a > b ? a : b) + 1;
      booking = Booking(
        id: id,
        reference: 'EK-${_two(now.year % 100)}${_two(now.month)}${_two(now.day)}-${_two(id % 100)}', // like the API: EK-YYMMDD-NN
        status: paid || paymentMethod == 'cash' ? 'payment_confirmed' : 'requested',
        paymentStatus: paid ? 'paid' : 'pending',
        packageName: package.name,
        packagePrice: package.price,
        createdAt: now,
        scheduledAt: scheduledAt,
        pickupAddress: pickup,
        deliveryAddress: delivery,
        car: car,
        paymentMethod: paymentMethod,
        notes: notes,
        history: {'requested': hm(now), if (paid || paymentMethod == 'cash') 'payment_confirmed': hm(now)},
      );
    }
    bookings = [booking, ...bookings];
    notifyListeners();
    return booking;
  }

  Booking? get activeWithDriver => bookings.where((b) => b.isActive && b.driver != null).firstOrNull;

  // ---------------- Notifications ----------------

  /// One per booking update (booking_status_history), newest first.
  List<Note> get notes {
    final items = <Note>[];
    for (final b in bookings) {
      var history = Map.of(b.history);
      var day = b.createdAt;
      if (history.isEmpty && b.status == 'completed') {
        final at = (b.scheduledAt ?? b.createdAt).add(const Duration(hours: 2));
        history = {'delivered': hm(at)};
        day = at;
      }
      if (history.isEmpty && b.status == 'cancelled') {
        history = {'cancelled': hm(b.createdAt.add(const Duration(minutes: 20)))};
      }
      history.forEach((status, time) {
        final p = time.split(':');
        final at = DateTime(day.year, day.month, day.day, int.tryParse(p[0]) ?? 0, int.tryParse(p.length > 1 ? p[1] : '0') ?? 0);
        final text = switch (status) {
          'driver_assigned' || 'driver_en_route' => '${b.driver?.name ?? 'Your driver'} · ${b.packageName}',
          'washing' || 'inspected' => '${b.carWash ?? 'Car wash'} · ${b.packageName}',
          'cancelled' => b.paymentStatus == 'refunded' ? '${rwfText(b.total)} RWF refunded' : b.packageName,
          'requested' => '${b.packageName} · pickup ${_lowerFirst(whenText(b.scheduledAt, now))}',
          _ => '${b.packageName} · ${b.reference}',
        };
        items.add(Note(
          id: '${b.reference}-$status',
          icon: kStatusIcons[status] ?? 'bell',
          tone: status == 'cancelled' ? 'off' : (status == 'delivered' || status == 'completed' ? 'done' : 'live'),
          title: kStatusText[status]?.$2 ?? status,
          text: text,
          at: at,
          booking: b,
        ));
      });
    }
    items.sort((a, b) => b.at.compareTo(a.at));
    return items;
  }

  /// Sample: updates before 08:30 today were already read.
  bool isRead(Note n) => _read.contains(n.id) || (!AppConfig.useApi && n.at.isBefore(DateTime(2026, 12, 3, 8, 30)));
  List<Note> get unread => notes.where((n) => !isRead(n)).toList();

  Future<void> markRead(Iterable<Note> list) async {
    _read.addAll(list.map((n) => n.id));
    notifyListeners();
    (await SharedPreferences.getInstance()).setStringList(_readKey, _read.toList());
  }

  static String _two(int n) => n.toString().padLeft(2, '0');
}

String _lowerFirst(String s) => s.startsWith(RegExp(r'(Today|Tomorrow|As soon)')) ? s[0].toLowerCase() + s.substring(1) : s;

String rwfText(num n) {
  final s = n.round().toString();
  final b = StringBuffer();
  for (var i = 0; i < s.length; i++) {
    if (i > 0 && (s.length - i) % 3 == 0) b.write(',');
    b.write(s[i]);
  }
  return b.toString();
}
