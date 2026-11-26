import 'package:flutter/material.dart';
import 'package:ekinamba_shared/ekinamba_shared.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'config.dart';

const kBrand = Color(0xFFF59E0B); // amber — distinct from the customer app
const kBrandDark = Color(0xFF3A2A05);

void main() => runApp(const DriverApp());

/// Minimal shared session state for the driver app.
class DriverState extends ChangeNotifier {
  final ApiClient api = ApiClient(baseUrl: AppConfig.apiBaseUrl);
  ApiUser? user;
  bool loading = true;
  static const _tokenKey = 'ek_driver_token';

  Future<void> bootstrap() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString(_tokenKey);
    if (token != null) {
      api.setToken(token);
      try {
        user = await api.me();
      } catch (_) {
        await prefs.remove(_tokenKey);
        api.setToken(null);
      }
    }
    loading = false;
    notifyListeners();
  }

  Future<void> login(String id, String pass) async {
    user = await api.login(id, pass);
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, api.token!);
    notifyListeners();
  }

  Future<void> logout() async {
    try { await api.logout(); } catch (_) {}
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
    api.setToken(null);
    user = null;
    notifyListeners();
  }
}

class DriverApp extends StatefulWidget {
  const DriverApp({super.key});
  @override
  State<DriverApp> createState() => _DriverAppState();
}

class _DriverAppState extends State<DriverApp> {
  final DriverState _state = DriverState();

  @override
  void initState() {
    super.initState();
    _state.bootstrap();
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: AppConfig.brandName,
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(seedColor: kBrand, primary: kBrand),
        scaffoldBackgroundColor: const Color(0xFFF7F6F2),
        filledButtonTheme: FilledButtonThemeData(
          style: FilledButton.styleFrom(
            minimumSize: const Size.fromHeight(50), backgroundColor: kBrand),
        ),
        inputDecorationTheme: const InputDecorationTheme(
          border: OutlineInputBorder(), filled: true, fillColor: Colors.white),
      ),
      home: ListenableBuilder(
        listenable: _state,
        builder: (_, __) {
          if (_state.loading) {
            return const Scaffold(body: Center(child: CircularProgressIndicator()));
          }
          return _state.user == null
              ? LoginScreen(state: _state)
              : JobsScreen(state: _state);
        },
      ),
    );
  }
}

class LoginScreen extends StatefulWidget {
  final DriverState state;
  const LoginScreen({super.key, required this.state});
  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _id = TextEditingController(text: 'driver@example.rw');
  final _pass = TextEditingController(text: 'password');
  bool _busy = false;
  String? _error;

  Future<void> _submit() async {
    setState(() { _busy = true; _error = null; });
    try {
      await widget.state.login(_id.text.trim(), _pass.text);
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Container(
                  width: 64, height: 64,
                  decoration: BoxDecoration(color: kBrand, borderRadius: BorderRadius.circular(16)),
                  child: const Icon(Icons.badge, color: Colors.white, size: 34),
                ),
                const SizedBox(height: 16),
                Text(AppConfig.brandName,
                    style: Theme.of(context).textTheme.headlineSmall
                        ?.copyWith(fontWeight: FontWeight.bold)),
                const SizedBox(height: 24),
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: Text(_error!, style: TextStyle(color: Colors.red.shade700)),
                  ),
                TextField(controller: _id,
                    decoration: const InputDecoration(labelText: 'Email or phone')),
                const SizedBox(height: 12),
                TextField(controller: _pass, obscureText: true,
                    decoration: const InputDecoration(labelText: 'Password')),
                const SizedBox(height: 20),
                FilledButton(
                  onPressed: _busy ? null : _submit,
                  child: _busy
                      ? const SizedBox(height: 22, width: 22,
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('Sign in'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class JobsScreen extends StatefulWidget {
  final DriverState state;
  const JobsScreen({super.key, required this.state});
  @override
  State<JobsScreen> createState() => _JobsScreenState();
}

class _JobsScreenState extends State<JobsScreen> {
  late Future<List<Booking>> _jobs;

  // Forward transitions a driver performs on the physical journey.
  static const _next = {
    'driver_assigned': 'driver_en_route',
    'driver_en_route': 'collected',
    'collected': 'in_transit',
    'in_transit': 'washing',
    'washing': 'inspected',
    'inspected': 'ready_for_delivery',
    'ready_for_delivery': 'returning',
    'returning': 'delivered',
  };

  @override
  void initState() {
    super.initState();
    _reload();
  }

  void _reload() => _jobs = widget.state.api.bookings();

  Future<void> _advance(Booking b) async {
    final target = _next[b.status];
    if (target == null) return;
    try {
      await widget.state.api.updateBookingStatus(b.id, target);
      setState(_reload);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: kBrandDark,
        foregroundColor: Colors.white,
        title: const Text('My jobs'),
        actions: [
          IconButton(icon: const Icon(Icons.logout), onPressed: widget.state.logout),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async => setState(_reload),
        child: FutureBuilder<List<Booking>>(
          future: _jobs,
          builder: (context, snap) {
            if (snap.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snap.hasError) {
              return ListView(children: [Padding(
                padding: const EdgeInsets.all(24),
                child: Text('Could not load jobs: ${snap.error}'))]);
            }
            final jobs = snap.data ?? [];
            if (jobs.isEmpty) {
              return ListView(children: const [Padding(
                padding: EdgeInsets.all(40),
                child: Center(child: Text('No jobs assigned to you yet.')))]);
            }
            return ListView(
              padding: const EdgeInsets.all(16),
              children: jobs.map((b) {
                final next = _next[b.status];
                return Card(
                  margin: const EdgeInsets.only(bottom: 12),
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(b.reference, style: const TextStyle(fontWeight: FontWeight.bold)),
                            Chip(
                              label: Text(prettyStatus(b.status)),
                              backgroundColor: kBrand.withValues(alpha: 0.15),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(b.vehicleLabel),
                        if (b.customerName != null) Text('Customer: ${b.customerName}'),
                        const SizedBox(height: 8),
                        _line(Icons.my_location, 'Pickup', b.pickupAddress),
                        _line(Icons.place_outlined, 'Deliver', b.deliveryAddress),
                        const SizedBox(height: 10),
                        if (next != null)
                          FilledButton.icon(
                            onPressed: () => _advance(b),
                            icon: const Icon(Icons.arrow_forward),
                            label: Text('Mark: ${prettyStatus(next)}'),
                          )
                        else
                          Text(prettyStatus(b.status),
                              style: TextStyle(color: Colors.grey.shade600)),
                      ],
                    ),
                  ),
                );
              }).toList(),
            );
          },
        ),
      ),
    );
  }

  Widget _line(IconData i, String label, String? value) {
    if (value == null || value.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(i, size: 18, color: Colors.grey.shade600),
          const SizedBox(width: 6),
          Expanded(child: Text('$label: $value')),
        ],
      ),
    );
  }
}
