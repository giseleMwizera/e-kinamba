import 'package:flutter/material.dart';
import 'package:ekinamba_shared/ekinamba_shared.dart';

import '../app_state.dart';
import '../main.dart' show kBrand, kBrandDark;

class NewBookingScreen extends StatefulWidget {
  final AppState state;
  const NewBookingScreen({super.key, required this.state});

  @override
  State<NewBookingScreen> createState() => _NewBookingScreenState();
}

class _NewBookingScreenState extends State<NewBookingScreen> {
  final _pickup = TextEditingController();
  final _delivery = TextEditingController();

  late Future<_BookingOptions> _options;
  Vehicle? _vehicle;
  Package? _package;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _options = _load();
  }

  Future<_BookingOptions> _load() async {
    final vehicles = await widget.state.api.vehicles();
    final packages = await widget.state.api.packages();
    return _BookingOptions(vehicles, packages);
  }

  @override
  void dispose() {
    _pickup.dispose();
    _delivery.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_vehicle == null || _package == null || _pickup.text.trim().isEmpty) {
      setState(() => _error = 'Pick a vehicle, a package and a pickup address.');
      return;
    }
    setState(() { _busy = true; _error = null; });
    try {
      await widget.state.api.createBooking(
        vehicleId: _vehicle!.id,
        packageId: _package!.id,
        pickupAddress: _pickup.text.trim(),
        deliveryAddress:
            _delivery.text.trim().isEmpty ? null : _delivery.text.trim(),
      );
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    const fee = 3000; // mirrors backend default_collection_fee
    return Scaffold(
      appBar: AppBar(
        backgroundColor: kBrandDark,
        foregroundColor: Colors.white,
        title: const Text('Book a wash'),
      ),
      body: FutureBuilder<_BookingOptions>(
        future: _options,
        builder: (context, snap) {
          if (snap.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snap.hasError) {
            return Center(child: Text('Could not load options: ${snap.error}'));
          }
          final opts = snap.data!;
          if (opts.vehicles.isEmpty) {
            return const Center(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Text(
                  'You have no saved vehicles yet.\nAdd one from your profile before booking.',
                  textAlign: TextAlign.center,
                ),
              ),
            );
          }
          final total =
              (_package?.price ?? 0) + (_package != null ? fee : 0);
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (_error != null)
                Container(
                  padding: const EdgeInsets.all(12),
                  margin: const EdgeInsets.only(bottom: 14),
                  decoration: BoxDecoration(
                    color: Colors.red.shade50,
                    borderRadius: BorderRadius.circular(8)),
                  child: Text(_error!, style: TextStyle(color: Colors.red.shade700)),
                ),
              const Text('Vehicle', style: TextStyle(fontWeight: FontWeight.bold)),
              const SizedBox(height: 8),
              DropdownButtonFormField<Vehicle>(
                initialValue: _vehicle,
                items: opts.vehicles
                    .map((v) => DropdownMenuItem(value: v, child: Text(v.label)))
                    .toList(),
                onChanged: (v) => setState(() => _vehicle = v),
                hint: const Text('Select vehicle'),
              ),
              const SizedBox(height: 18),
              const Text('Package', style: TextStyle(fontWeight: FontWeight.bold)),
              const SizedBox(height: 8),
              ...opts.packages.map((p) => RadioListTile<Package>(
                    value: p,
                    groupValue: _package,
                    activeColor: kBrand,
                    onChanged: (v) => setState(() => _package = v),
                    title: Text(p.name),
                    subtitle: Text(p.description ?? ''),
                    secondary: Text('${p.price.toStringAsFixed(0)} RWF',
                        style: const TextStyle(fontWeight: FontWeight.bold)),
                  )),
              const SizedBox(height: 12),
              TextField(
                controller: _pickup,
                decoration: const InputDecoration(
                  labelText: 'Pickup address',
                  prefixIcon: Icon(Icons.my_location),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _delivery,
                decoration: const InputDecoration(
                  labelText: 'Delivery address (optional — defaults to pickup)',
                  prefixIcon: Icon(Icons.place_outlined),
                ),
              ),
              const SizedBox(height: 20),
              Card(
                color: const Color(0xFFE6F6F8),
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    children: [
                      _row('Package', '${(_package?.price ?? 0).toStringAsFixed(0)} RWF'),
                      _row('Collection & delivery', '$fee RWF'),
                      const Divider(),
                      _row('Total', '${total.toStringAsFixed(0)} RWF', bold: true),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: _busy ? null : _submit,
                child: _busy
                    ? const SizedBox(height: 22, width: 22,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Text('Confirm booking'),
              ),
            ],
          );
        },
      ),
    );
  }

  Widget _row(String l, String r, {bool bold = false}) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 3),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(l, style: TextStyle(fontWeight: bold ? FontWeight.bold : FontWeight.normal)),
            Text(r, style: TextStyle(fontWeight: bold ? FontWeight.bold : FontWeight.normal)),
          ],
        ),
      );
}

class _BookingOptions {
  final List<Vehicle> vehicles;
  final List<Package> packages;
  _BookingOptions(this.vehicles, this.packages);
}
