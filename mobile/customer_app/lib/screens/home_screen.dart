import 'package:flutter/material.dart';
import 'package:ekinamba_shared/ekinamba_shared.dart';

import '../app_state.dart';
import '../main.dart' show kBrand, kBrandDark;
import 'new_booking_screen.dart';

class HomeScreen extends StatefulWidget {
  final AppState state;
  const HomeScreen({super.key, required this.state});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  late Future<List<Booking>> _bookings;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  void _reload() {
    _bookings = widget.state.api.bookings();
  }

  Future<void> _refresh() async {
    setState(_reload);
    await _bookings;
  }

  Future<void> _newBooking() async {
    final created = await Navigator.of(context).push<bool>(
      MaterialPageRoute(builder: (_) => NewBookingScreen(state: widget.state)),
    );
    if (created == true) _refresh();
  }

  Color _statusColor(String s) {
    if (s == 'completed') return Colors.green;
    if (s == 'cancelled') return Colors.red;
    if (s == 'requested') return Colors.orange;
    return kBrand;
  }

  @override
  Widget build(BuildContext context) {
    final name = widget.state.user?.fullName ?? '';
    return Scaffold(
      appBar: AppBar(
        backgroundColor: kBrandDark,
        foregroundColor: Colors.white,
        title: const Text('E-KINAMBA'),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            tooltip: 'Logout',
            onPressed: () => widget.state.logout(),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: kBrand,
        onPressed: _newBooking,
        icon: const Icon(Icons.add),
        label: const Text('Book a wash'),
      ),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text('Hello, ${name.split(' ').first} 👋',
                style: Theme.of(context).textTheme.titleLarge
                    ?.copyWith(fontWeight: FontWeight.bold)),
            const SizedBox(height: 4),
            Text('Your bookings', style: TextStyle(color: Colors.grey.shade600)),
            const SizedBox(height: 12),
            FutureBuilder<List<Booking>>(
              future: _bookings,
              builder: (context, snap) {
                if (snap.connectionState == ConnectionState.waiting) {
                  return const Padding(
                    padding: EdgeInsets.all(40),
                    child: Center(child: CircularProgressIndicator()),
                  );
                }
                if (snap.hasError) {
                  return _InfoCard(
                    icon: Icons.error_outline,
                    title: 'Could not load bookings',
                    subtitle: '${snap.error}',
                  );
                }
                final items = snap.data ?? [];
                if (items.isEmpty) {
                  return const _InfoCard(
                    icon: Icons.local_car_wash,
                    title: 'No bookings yet',
                    subtitle: 'Tap "Book a wash" to schedule your first pickup.',
                  );
                }
                return Column(
                  children: items.map((b) => Card(
                    margin: const EdgeInsets.only(bottom: 10),
                    child: ListTile(
                      leading: CircleAvatar(
                        backgroundColor: _statusColor(b.status).withValues(alpha: 0.15),
                        child: Icon(Icons.directions_car, color: _statusColor(b.status)),
                      ),
                      title: Text('${b.packageName ?? 'Wash'} · ${b.reference}'),
                      subtitle: Text(
                        '${b.vehicleLabel}\n${prettyStatus(b.status)}',
                      ),
                      isThreeLine: true,
                      trailing: Text('${b.totalAmount.toStringAsFixed(0)}\nRWF',
                          textAlign: TextAlign.right,
                          style: const TextStyle(fontWeight: FontWeight.bold)),
                    ),
                  )).toList(),
                );
              },
            ),
          ],
        ),
      ),
    );
  }
}

class _InfoCard extends StatelessWidget {
  final IconData icon;
  final String title;
  final String subtitle;
  const _InfoCard({required this.icon, required this.title, required this.subtitle});

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          children: [
            Icon(icon, size: 42, color: Colors.grey.shade400),
            const SizedBox(height: 12),
            Text(title, style: const TextStyle(fontWeight: FontWeight.bold)),
            const SizedBox(height: 4),
            Text(subtitle, textAlign: TextAlign.center,
                style: TextStyle(color: Colors.grey.shade600)),
          ],
        ),
      ),
    );
  }
}
