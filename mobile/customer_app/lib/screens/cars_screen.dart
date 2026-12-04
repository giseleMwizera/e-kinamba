import 'package:ekinamba_shared/ekinamba_shared.dart' show ApiException;
import 'package:flutter/material.dart';

import '../data/models.dart';
import '../main.dart';
import '../ui/theme.dart';
import '../ui/trip_steps.dart';
import 'book_screen.dart';
import 'track_screen.dart';

/// My cars (GET /api/vehicles) and Add a car (POST /api/vehicles).
/// The API has no edit or delete for cars, so neither is offered here.
class CarsScreen extends StatefulWidget {
  const CarsScreen({super.key, this.openAdd = false});
  final bool openAdd;

  @override
  State<CarsScreen> createState() => _CarsScreenState();
}

class _CarsScreenState extends State<CarsScreen> {
  @override
  void initState() {
    super.initState();
    if (widget.openAdd) WidgetsBinding.instance.addPostFrameCallback((_) => _add());
  }

  @override
  void didUpdateWidget(CarsScreen old) {
    super.didUpdateWidget(old);
    if (widget.openAdd && !old.openAdd) WidgetsBinding.instance.addPostFrameCallback((_) => _add());
  }

  Future<void> _add() async {
    if (!mounted) return;
    final car = await showEkSheet<Car>(context, builder: (_) => const AddCarSheet());
    if (car != null && mounted) showToast(context, 'Car saved');
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    return ListView(
      padding: EdgeInsets.zero,
      children: [
        TealHeader(
          child: HeaderTitle(
            caption: '${state.cars.length} ${state.cars.length == 1 ? 'car' : 'cars'}',
            title: 'My cars',
            trailing: Pressable(
              onTap: _add,
              child: Container(
                width: 44,
                height: 44,
                alignment: Alignment.center,
                decoration: BoxDecoration(shape: BoxShape.circle, color: Ek.accent, boxShadow: Ek.accentShadow),
                child: const EkIcon('plus', size: 20, color: Ek.ink, stroke: 2.4),
              ),
            ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(18, 24, 18, 130),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (state.cars.isEmpty)
                const Padding(
                  padding: EdgeInsets.only(top: 30, bottom: 20),
                  child: Column(
                    children: [
                      IconTile('car', size: 72, iconSize: 34, radius: 24),
                      SizedBox(height: 16),
                      Text('No cars yet', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                      SizedBox(height: 6),
                      Text(
                        'Add your car once and booking a wash takes a few taps.',
                        textAlign: TextAlign.center,
                        style: TextStyle(fontSize: 13.5, height: 1.4, color: Ek.text),
                      ),
                    ],
                  ),
                ),
              for (final c in state.cars)
                Padding(
                  padding: const EdgeInsets.only(bottom: 14),
                  child: _CarCard(car: c, bookings: state.bookings.where((b) => b.car.id == c.id).toList()),
                ),
              Pressable(
                onTap: _add,
                child: Container(
                  padding: const EdgeInsets.symmetric(vertical: 16),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: const Color(0xFF9FD9E6), width: 1.5),
                    color: Colors.white.withValues(alpha: 0.5),
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const EkIcon('plus', size: 18, color: Ek.accentDark),
                      const SizedBox(width: 8),
                      Text(
                        state.cars.isEmpty ? 'Add a car' : 'Add another car',
                        style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700, color: Ek.accentDark),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _CarCard extends StatelessWidget {
  const _CarCard({required this.car, required this.bookings});
  final Car car;
  final List<Booking> bookings;

  @override
  Widget build(BuildContext context) {
    final done = bookings.where((b) => b.status == 'delivered' || b.status == 'completed').toList()
      ..sort((a, b) => b.createdAt.compareTo(a.createdAt));
    final live = bookings.where((b) => b.isActive).firstOrNull;
    final spent = done.fold<int>(0, (s, b) => s + b.total);
    final meta = [if ((car.color ?? '').isNotEmpty) car.color!, kVehicleTypes[car.type] ?? car.type].join(' · ');

    return EkCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              const IconTile('car-solid', size: 50, iconSize: 28, dark: true),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(car.name, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                    const SizedBox(height: 3),
                    Row(
                      children: [
                        Container(
                          width: 12,
                          height: 12,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: Color(colorSwatch(car.color)),
                            border: Border.all(color: Ek.line),
                          ),
                        ),
                        const SizedBox(width: 6),
                        Flexible(
                          child: Text(meta, style: const TextStyle(fontSize: 12.5, color: Ek.muted)),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              Plate(car.plate, small: true),
            ],
          ),
          if (live != null) ...[
            const SizedBox(height: 12),
            Pressable(
              onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => TrackScreen(booking: live))),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                decoration: BoxDecoration(color: Ek.bg, borderRadius: BorderRadius.circular(14)),
                child: Row(
                  children: [
                    const LiveTag(),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(kStatusText[live.status]?.$1 ?? '', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                    ),
                    const EkIcon('chevron-right', size: 16, color: Ek.accentDark),
                  ],
                ),
              ),
            ),
          ],
          const SizedBox(height: 14),
          Row(
            children: [
              _Stat('Washes', '${done.length}'),
              _Stat('Last wash', done.isEmpty ? '—' : dayMonth(done.first.createdAt)),
              _Stat('Spent', spent == 0 ? '0' : rwf(spent), unit: 'RWF'),
            ],
          ),
          const SizedBox(height: 14),
          CyanButton(
            'Book a wash for this car',
            icon: 'sparkle-car',
            full: true,
            upper: false,
            height: 48,
            onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => BookScreen(car: car))),
          ),
        ],
      ),
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat(this.label, this.value, {this.unit});
  final String label, value;
  final String? unit;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        margin: const EdgeInsets.symmetric(horizontal: 3),
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(color: Ek.bg, borderRadius: BorderRadius.circular(14)),
        child: Column(
          children: [
            Text(label, style: const TextStyle(fontSize: 11, color: Ek.muted)),
            const SizedBox(height: 2),
            Text.rich(
              TextSpan(
                children: [
                  TextSpan(text: value),
                  if (unit != null)
                    TextSpan(
                      text: ' $unit',
                      style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Ek.muted),
                    ),
                ],
              ),
              style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
            ),
          ],
        ),
      ),
    );
  }
}

/// Add a car: make, model, plate, type and colour (quick swatches or typed).
class AddCarSheet extends StatefulWidget {
  const AddCarSheet({super.key});

  @override
  State<AddCarSheet> createState() => _AddCarSheetState();
}

class _AddCarSheetState extends State<AddCarSheet> {
  static const _colors = ['White', 'Black', 'Silver', 'Grey', 'Blue', 'Red'];
  final _make = TextEditingController(),
      _model = TextEditingController(),
      _plate = TextEditingController(),
      _color = TextEditingController();
  String _type = 'sedan';
  String? _error;
  bool _busy = false;

  @override
  void dispose() {
    for (final c in [_make, _model, _plate, _color]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _save() async {
    final make = _make.text.trim(), model = _model.text.trim(), plate = _plate.text.trim().toUpperCase();
    if (make.isEmpty || model.isEmpty || plate.isEmpty) {
      setState(() => _error = 'Add the make, model and plate number.');
      return;
    }
    setState(() {
      _error = null;
      _busy = true;
    });
    try {
      final car = await AppScope.read(
        context,
      ).addCar(make: make, model: model, plate: plate, type: _type, color: _color.text.trim().isEmpty ? null : _color.text.trim());
      if (mounted) Navigator.of(context).pop(car);
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'We couldn’t save the car. Check your connection and try again.');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const SheetHead(icon: 'car', title: 'Add a car', sub: 'So the driver finds the right one'),
        CarFields(
          make: _make,
          model: _model,
          plate: _plate,
          color: _color,
          type: _type,
          onType: (t) => setState(() => _type = t),
          withColor: false,
        ),
        const Padding(
          padding: EdgeInsets.only(top: 16, bottom: 10),
          child: Text('Colour', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
        ),
        Row(
          children: [
            for (final c in _colors)
              Expanded(
                child: GestureDetector(
                  onTap: () => setState(() => _color.text = c),
                  child: Column(
                    children: [
                      AnimatedContainer(
                        duration: const Duration(milliseconds: 180),
                        width: 36,
                        height: 36,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: Color(colorSwatch(c)),
                          border: Border.all(color: _color.text == c ? Ek.accent : Ek.line, width: _color.text == c ? 3 : 1.5),
                          boxShadow: _color.text == c ? [BoxShadow(color: Ek.accent.withValues(alpha: 0.25), spreadRadius: 3)] : null,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        c,
                        style: TextStyle(fontSize: 11, color: _color.text == c ? Ek.ink : Ek.muted, fontWeight: FontWeight.w600),
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ),
        const SizedBox(height: 12),
        EkField(
          label: 'Or type the colour',
          controller: _color,
          hint: 'e.g. Green',
          caps: TextCapitalization.words,
          optional: true,
          onChanged: (_) => setState(() {}),
        ),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Text(_error!, style: const TextStyle(fontSize: 13, color: Ek.error)),
          ),
        CyanButton('Save car', icon: 'check', full: true, busy: _busy, onTap: _busy ? null : _save),
      ],
    );
  }
}
