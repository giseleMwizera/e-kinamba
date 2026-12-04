import 'package:flutter/material.dart';

import '../data/models.dart';
import '../main.dart';
import '../ui/theme.dart';
import '../app_state.dart';
import '../ui/trip_steps.dart' show Plate;
import 'card_pay_screen.dart';
import 'map_picker.dart';
import 'track_screen.dart';

/// Book a wash in four steps — package, car, pickup (address from my location or a pin on the map,
/// return address, when, note), check and pay — with the running total in the bottom bar.
/// POST /api/bookings { vehicle_id, package_id, pickup_address, delivery_address, scheduled_at, customer_notes }.
class BookScreen extends StatefulWidget {
  const BookScreen({super.key, this.package, this.car});
  final WashPackage? package;
  final Car? car;

  @override
  State<BookScreen> createState() => _BookScreenState();
}

class _BookScreenState extends State<BookScreen> {
  static const _titles = ['Choose a package', 'Which car?', 'Where and when?', 'Check and pay'];
  static const _times = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];

  int _step = 0;
  bool _forward = true, _busy = false;
  late WashPackage _pkg;
  Car? _car;

  // New car
  bool _addingCar = false, _carErr = false, _savingCar = false;
  final _make = TextEditingController(), _model = TextEditingController();
  final _plate = TextEditingController(), _color = TextEditingController();
  String _type = 'sedan';

  // Pickup
  final _pickup = TextEditingController(), _delivery = TextEditingController(), _notes = TextEditingController();
  double? _lat, _lng; // bookings.pickup_lat / pickup_lng
  bool _addrErr = false, _same = true, _locating = false;
  String? _whereMsg, _whereTone;
  bool _later = false;
  late DateTime _day;
  String _time = '09:00';

  String _pay = 'momo';

  @override
  void initState() {
    super.initState();
    final state = AppScope.read(context);
    _pkg = widget.package ?? state.packages.firstWhere((p) => p.popular, orElse: () => state.packages.first);
    _car = widget.car ?? (state.cars.isEmpty ? null : state.cars.first);
    final n = state.now;
    _day = DateTime(n.year, n.month, n.day).add(const Duration(days: 1));
  }

  @override
  void dispose() {
    for (final c in [_make, _model, _plate, _color, _pickup, _delivery, _notes]) {
      c.dispose();
    }
    super.dispose();
  }

  DateTime? get _scheduled {
    if (!_later) return null;
    final p = _time.split(':');
    return DateTime(_day.year, _day.month, _day.day, int.parse(p[0]), int.parse(p[1]));
  }

  void _go(int i) => setState(() {
    _forward = i > _step;
    _step = i;
  });

  bool _ok() {
    if (_step == 1 && _car == null) {
      setState(() => _addingCar = true);
      return false;
    }
    if (_step == 2 && _pickup.text.trim().isEmpty) {
      setState(() => _addrErr = true);
      return false;
    }
    return true;
  }

  Future<void> _next() async {
    if (!_ok()) return;
    if (_step < 3) return _go(_step + 1);
    if (_pay == 'card') {
      final card = await Navigator.of(context).push<PaidCard>(
        MaterialPageRoute(
          fullscreenDialog: true,
          builder: (_) => CardPayScreen(amount: _pkg.price + kPickupFee, label: '${_pkg.name} + pickup and delivery'),
        ),
      );
      if (card == null) return;
      await _finish(paidWith: card);
    } else {
      await _finish();
    }
  }

  Future<void> _finish({PaidCard? paidWith}) async {
    setState(() => _busy = true);
    final state = AppScope.read(context);
    try {
      final b = await state.book(
        package: _pkg,
        car: _car!,
        pickup: _pickup.text.trim(),
        delivery: _same || _delivery.text.trim().isEmpty ? null : _delivery.text.trim(),
        scheduledAt: _scheduled,
        notes: _notes.text.trim().isEmpty ? null : _notes.text.trim(),
        paymentMethod: _pay,
        paid: paidWith != null,
      );
      if (!mounted) return;
      setState(() => _busy = false);
      _showDone(b, paidWith);
    } catch (e) {
      if (!mounted) return;
      setState(() => _busy = false);
      showToast(context, 'Could not book. Try again.', icon: 'close');
    }
  }

  void _showDone(Booking b, PaidCard? card) {
    final total = '${rwf(b.total)} RWF';
    final text = card != null
        ? 'Paid $total with ${card.brand} •••• ${card.last4}. We are finding you a driver. You will see them here as soon as they are on the way.'
        : switch (_pay) {
            'momo' || 'airtel' => 'Approve the payment on your phone. Then we find you a driver and you can follow them here.',
            'cash' => 'Pay the driver when your car is back. We are finding you a driver now.',
            _ => 'We are finding you a driver. You will see them here as soon as they are on the way.',
          };
    showGeneralDialog(
      context: context,
      barrierDismissible: false,
      barrierColor: Ek.ink.withValues(alpha: 0.55),
      transitionDuration: const Duration(milliseconds: 450),
      transitionBuilder: (_, a, _, child) => SlideTransition(
        position: Tween(begin: const Offset(0, 0.3), end: Offset.zero).animate(CurvedAnimation(parent: a, curve: Ek.ease)),
        child: FadeTransition(opacity: a, child: child),
      ),
      pageBuilder: (ctx, _, _) => Align(
        alignment: Alignment.bottomCenter,
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Material(
            color: Colors.white,
            borderRadius: BorderRadius.circular(30),
            child: Padding(
              padding: EdgeInsets.fromLTRB(22, 30, 22, 22 + MediaQuery.paddingOf(ctx).bottom),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Transform.translate(
                    offset: const Offset(0, -68),
                    child: Container(
                      width: 76,
                      height: 76,
                      margin: const EdgeInsets.only(bottom: -54),
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: Ek.accent,
                        border: Border.all(color: Colors.white, width: 6),
                        boxShadow: [BoxShadow(color: Ek.accent.withValues(alpha: 0.45), blurRadius: 26, offset: const Offset(0, 10))],
                      ),
                      child: const EkIcon('check', size: 34, stroke: 2.6),
                    ),
                  ),
                  Text(
                    card != null ? 'Paid and booked' : 'Booking requested',
                    style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '#${b.shortRef}',
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Ek.accentDark, letterSpacing: 0.5),
                  ),
                  const SizedBox(height: 12),
                  ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 320),
                    child: Text(
                      text,
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontSize: 14, height: 1.5, color: Ek.text),
                    ),
                  ),
                  const SizedBox(height: 20),
                  CyanButton(
                    'See my booking',
                    iconRight: 'arrow-right',
                    full: true,
                    onTap: () {
                      Navigator.of(ctx).pop();
                      Navigator.of(context).pushReplacement(MaterialPageRoute(builder: (_) => TrackScreen(booking: b)));
                    },
                  ),
                  const SizedBox(height: 12),
                  GestureDetector(
                    onTap: () {
                      Navigator.of(ctx).pop();
                      Navigator.of(context).pop();
                    },
                    child: const Padding(
                      padding: EdgeInsets.all(8),
                      child: Text(
                        'Back to home',
                        style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Ek.accentDark),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  // ---------------- Pickup helpers ----------------

  void _fill(Picked p, String msg) {
    setState(() {
      _pickup.text = p.address;
      _lat = p.lat;
      _lng = p.lng;
      _addrErr = false;
      _whereMsg = msg;
      _whereTone = 'ok';
    });
  }

  Future<void> _useMyLocation() async {
    setState(() {
      _locating = true;
      _whereMsg = 'Finding you…';
      _whereTone = null;
    });
    try {
      final pos = await locateMe();
      setState(() => _whereMsg = 'Getting the street name…');
      final address = await addressAt(pos.$1, pos.$2);
      _fill(Picked(pos.$1, pos.$2, address), 'Pickup set to where you are now.');
    } on LocateError catch (e) {
      setState(() {
        _whereMsg = e.message;
        _whereTone = 'warn';
      });
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  Future<void> _pickOnMap() async {
    final p = await Navigator.of(
      context,
    ).push<Picked>(MaterialPageRoute(fullscreenDialog: true, builder: (_) => MapPicker(start: _lat == null ? null : (_lat!, _lng!))));
    if (p != null) _fill(p, 'Pickup set from the map.');
  }

  Future<void> _saveCar() async {
    final bad = _make.text.trim().isEmpty || _model.text.trim().isEmpty || _plate.text.trim().isEmpty;
    setState(() => _carErr = bad);
    if (bad) return;
    setState(() => _savingCar = true);
    try {
      final car = await AppScope.read(context).addCar(
        make: _make.text.trim(),
        model: _model.text.trim(),
        plate: _plate.text.trim().toUpperCase(),
        type: _type,
        color: _color.text.trim().isEmpty ? null : _color.text.trim(),
      );
      setState(() {
        _car = car;
        _addingCar = false;
        for (final c in [_make, _model, _plate, _color]) {
          c.clear();
        }
      });
    } finally {
      if (mounted) setState(() => _savingCar = false);
    }
  }

  // ---------------- Build ----------------

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final total = _pkg.price + kPickupFee;
    return PopScope(
      canPop: _step == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _go(_step - 1);
      },
      child: Scaffold(
        backgroundColor: Ek.bg,
        body: Column(
          children: [
            TealHeader(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  HeaderTitle(
                    caption: 'Step ${_step + 1} of 4',
                    title: _titles[_step],
                    onBack: () => _step == 0 ? Navigator.of(context).pop() : _go(_step - 1),
                  ),
                  const SizedBox(height: 14),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(5),
                    child: Container(
                      height: 5,
                      color: Colors.white.withValues(alpha: 0.14),
                      alignment: Alignment.centerLeft,
                      child: AnimatedFractionallySizedBox(
                        duration: const Duration(milliseconds: 400),
                        curve: Ek.ease,
                        widthFactor: (_step + 1) / 4,
                        child: Container(
                          decoration: BoxDecoration(color: Ek.accent, borderRadius: BorderRadius.circular(5)),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            Expanded(
              child: AnimatedSwitcher(
                duration: const Duration(milliseconds: 380),
                switchInCurve: Ek.ease,
                layoutBuilder: (cur, prev) => Stack(alignment: Alignment.topCenter, children: [?cur]),
                transitionBuilder: (child, a) => FadeTransition(
                  opacity: a,
                  child: SlideTransition(
                    position: Tween(begin: Offset(_forward ? 0.06 : -0.06, 0), end: Offset.zero).animate(a),
                    child: child,
                  ),
                ),
                child: ListView(
                  key: ValueKey(_step),
                  padding: const EdgeInsets.fromLTRB(18, 18, 18, 120),
                  children: switch (_step) {
                    0 => _stepPackage(state),
                    1 => _stepCar(state),
                    2 => _stepPickup(state),
                    _ => _stepPay(state),
                  },
                ),
              ),
            ),
          ],
        ),
        bottomNavigationBar: SafeArea(
          minimum: const EdgeInsets.fromLTRB(14, 0, 14, 14),
          child: Container(
            padding: const EdgeInsets.fromLTRB(18, 10, 10, 10),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(24),
              boxShadow: [
                BoxShadow(color: Ek.ink.withValues(alpha: 0.16), blurRadius: 24, offset: const Offset(0, 10)),
                BoxShadow(color: Ek.ink.withValues(alpha: 0.2), blurRadius: 1),
              ],
            ),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('Total', style: TextStyle(fontSize: 11.5, color: Ek.muted)),
                      Text('${rwf(total)} RWF', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                    ],
                  ),
                ),
                CyanButton(
                  _step < 3 ? 'Continue' : (_pay == 'card' ? 'Pay by card' : (_busy ? 'Booking…' : 'Confirm booking')),
                  iconRight: _busy ? null : 'arrow-right',
                  busy: _busy,
                  onTap: _next,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _lead(String t) => Padding(
    padding: const EdgeInsets.only(bottom: 14),
    child: Text(t, style: const TextStyle(fontSize: 13.5, color: Ek.muted)),
  );

  Widget _label(String t, {double top = 20}) => Padding(
    padding: EdgeInsets.only(top: top, bottom: 10),
    child: Text(t, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
  );

  // ---------- 1 Package ----------
  List<Widget> _stepPackage(AppState state) => [
    _lead('Every wash includes pickup and delivery (${rwf(kPickupFee)} RWF).'),
    for (final p in state.packages)
      Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: ChoiceCard(
          selected: p.id == _pkg.id,
          onTap: () => setState(() => _pkg = p),
          alignTop: true,
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              IconTile(
                p.icon,
                size: 44,
                iconSize: 23,
                radius: 15,
                bg: p.id == _pkg.id ? Ek.ink : null,
                fg: p.id == _pkg.id ? Ek.accent : null,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Flexible(
                          child: Text(p.name, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
                        ),
                        if (p.popular) ...[
                          const SizedBox(width: 6),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                            decoration: BoxDecoration(color: Ek.accent, borderRadius: BorderRadius.circular(999)),
                            child: const Text('POPULAR', style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, letterSpacing: 0.4)),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 2),
                    Text(p.description, style: const TextStyle(fontSize: 12.5, color: Ek.muted)),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 4,
                      runSpacing: 4,
                      children: [
                        for (final f in p.features)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(color: Ek.bg, borderRadius: BorderRadius.circular(999)),
                            child: Text(f, style: const TextStyle(fontSize: 11, color: Ek.text)),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(rwf(p.price), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                  const Text(
                    'RWF',
                    style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Ek.muted),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
  ];

  // ---------- 2 Car ----------
  List<Widget> _stepCar(AppState state) => [
    _lead('Pick the car we should collect.'),
    for (final c in state.cars)
      Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: ChoiceCard(
          selected: _car?.id == c.id,
          onTap: () => setState(() => _car = c),
          child: Row(
            children: [
              const IconTile('car', size: 44, iconSize: 26, radius: 15, dark: true),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(c.name, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
                    Text(
                      '${c.color == null ? '' : '${c.color} · '}${kVehicleTypes[c.type] ?? c.type}',
                      style: const TextStyle(fontSize: 12, color: Ek.muted),
                    ),
                  ],
                ),
              ),
              Plate(c.plate),
            ],
          ),
        ),
      ),
    if (!_addingCar)
      Pressable(
        onTap: () => setState(() => _addingCar = true),
        child: Container(
          margin: const EdgeInsets.only(top: 2),
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFF9FD9E6), width: 1.5),
          ),
          child: const Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              EkIcon('plus', size: 18, color: Ek.accentDark),
              SizedBox(width: 8),
              Text(
                'Add another car',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Ek.accentDark),
              ),
            ],
          ),
        ),
      )
    else
      EkCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Padding(
              padding: EdgeInsets.only(bottom: 12),
              child: Text('New car', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
            ),
            CarFields(make: _make, model: _model, plate: _plate, color: _color, type: _type, onType: (t) => setState(() => _type = t)),
            if (_carErr)
              const Padding(
                padding: EdgeInsets.only(top: 10),
                child: Text('Add the make, model and plate number.', style: TextStyle(fontSize: 12.5, color: Ek.error)),
              ),
            const SizedBox(height: 14),
            Row(
              children: [
                if (state.cars.isNotEmpty) ...[
                  SoftPill(
                    'Cancel',
                    onTap: () => setState(() {
                      _addingCar = false;
                      _carErr = false;
                    }),
                  ),
                  const SizedBox(width: 10),
                ],
                Expanded(child: DarkPill(_savingCar ? 'Saving…' : 'Save car', onTap: _savingCar ? null : _saveCar)),
              ],
            ),
          ],
        ),
      ),
  ];

  // ---------- 3 Pickup ----------
  List<Widget> _stepPickup(AppState state) {
    final last = state.bookings.isEmpty ? null : state.bookings.first.pickupAddress;
    final days = List.generate(7, (i) {
      final n = state.now;
      return DateTime(n.year, n.month, n.day).add(Duration(days: i));
    });
    return [
      EkField(
        label: 'Pickup address',
        controller: _pickup,
        hint: 'Street, area or landmark',
        icon: 'map-pin',
        error: _addrErr ? 'Tell us where to collect your car.' : null,
        autofill: const [AutofillHints.fullStreetAddress],
        onChanged: (_) => setState(() {
          _addrErr = false;
          _lat = _lng = null; // typed by hand: no pin
        }),
      ),
      Row(
        children: [
          Expanded(
            child: _WhereButton(icon: 'target', title: 'My location', note: 'Where I am now', busy: _locating, onTap: _useMyLocation),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: _WhereButton(icon: 'map-pin', title: 'Pick on map', note: 'Move the pin', onTap: _pickOnMap),
          ),
        ],
      ),
      const SizedBox(height: 10),
      if (_whereMsg != null)
        Container(
          margin: const EdgeInsets.only(bottom: 12),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
          decoration: BoxDecoration(
            color: _whereTone == 'warn' ? const Color(0xFFFFF4C2) : (_whereTone == 'ok' ? Ek.accent.withValues(alpha: 0.14) : Ek.sunken),
            borderRadius: BorderRadius.circular(12),
          ),
          child: Text(_whereMsg!, style: TextStyle(fontSize: 12.5, color: _whereTone == 'warn' ? const Color(0xFF8A6A00) : Ek.accentDark)),
        ),
      if (last != null && last.isNotEmpty && _pickup.text.isEmpty)
        Align(
          alignment: Alignment.centerLeft,
          child: Pressable(
            onTap: () => setState(() {
              _pickup.text = last;
              _addrErr = false;
            }),
            child: Container(
              margin: const EdgeInsets.only(bottom: 14),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(999)),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const EkIcon('map-pin-home', size: 16, color: Ek.accentDark),
                  const SizedBox(width: 6),
                  Flexible(
                    child: Text(
                      'Use $last',
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Ek.accentDark),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      // Same place switch
      GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () => setState(() => _same = !_same),
        child: Padding(
          padding: const EdgeInsets.only(top: 4, bottom: 14),
          child: Row(
            children: [
              EkSwitch(on: _same),
              const SizedBox(width: 12),
              const Text('Bring it back to the same place', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w600)),
            ],
          ),
        ),
      ),
      if (!_same) EkField(label: 'Return address', controller: _delivery, hint: 'Where should we bring it?', icon: 'map-pin-home'),

      _label('When', top: 6),
      Row(
        children: [
          Expanded(
            child: _Opt(
              icon: 'steering-wheel',
              title: 'As soon as possible',
              note: 'A driver comes next',
              on: !_later,
              onTap: () => setState(() => _later = false),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: _Opt(
              icon: 'calendar',
              title: 'Choose a time',
              note: 'Today or later',
              on: _later,
              onTap: () => setState(() => _later = true),
            ),
          ),
        ],
      ),
      if (_later) ...[
        const SizedBox(height: 12),
        SizedBox(
          height: 66,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            clipBehavior: Clip.none,
            itemCount: days.length,
            separatorBuilder: (_, _) => const SizedBox(width: 8),
            itemBuilder: (_, i) {
              final d = days[i];
              final on = d == _day;
              return GestureDetector(
                onTap: () => setState(() => _day = d),
                child: AnimatedContainer(
                  duration: const Duration(milliseconds: 200),
                  width: 54,
                  decoration: BoxDecoration(
                    color: on ? Ek.ink : Colors.white,
                    borderRadius: BorderRadius.circular(18),
                    border: Border.all(color: on ? Ek.ink : Ek.line, width: 1.5),
                  ),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        i == 0 ? 'Today' : (i == 1 ? 'Tmrw' : weekday(d)),
                        style: TextStyle(fontSize: 11, color: on ? Ek.accent : Ek.muted),
                      ),
                      Text(
                        '${d.day}',
                        style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: on ? Colors.white : Ek.ink),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
        ),
        const SizedBox(height: 10),
        // Fixed row height: a width-based ratio made the chips too short on phones and cut the times
        GridView(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 5,
            mainAxisSpacing: 8,
            crossAxisSpacing: 8,
            mainAxisExtent: 40,
          ),
          children: [for (final t in _times) Chip2(t, on: t == _time, onTap: () => setState(() => _time = t), tight: true)],
        ),
      ],
      const SizedBox(height: 18),
      EkField(
        label: 'Note for the driver',
        optional: true,
        controller: _notes,
        hint: 'Gate code, parking spot, keys with the guard…',
        maxLines: 2,
        maxLength: 500,
      ),
    ];
  }

  // ---------- 4 Check and pay ----------
  List<Widget> _stepPay(AppState state) {
    final now = state.now;
    Widget row(String icon, String label, String value, {int? goto}) => Container(
      padding: const EdgeInsets.symmetric(vertical: 11),
      child: Row(
        children: [
          IconTile(icon, size: 36, iconSize: 19, radius: 12),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(label.toUpperCase(), style: const TextStyle(fontSize: 11, color: Ek.muted, letterSpacing: 0.5)),
                Text(value, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
              ],
            ),
          ),
          if (goto != null)
            GestureDetector(
              onTap: () => _go(goto),
              child: const Text(
                'Change',
                style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Ek.accentDark),
              ),
            ),
        ],
      ),
    );
    final rows = [
      row('sparkle-car', 'Package', _pkg.name, goto: 0),
      row('car', 'Car', _car == null ? '' : '${_car!.name} · ${_car!.plate}', goto: 1),
      row('map-pin', 'Pickup', _pickup.text.trim(), goto: 2),
      row('map-pin-home', 'Return', _same || _delivery.text.trim().isEmpty ? 'Same as pickup' : _delivery.text.trim()),
      row('calendar', 'When', _later ? whenText(_scheduled, now) : 'As soon as possible'),
    ];
    return [
      Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: Ek.line),
        ),
        child: Column(
          children: [
            for (var i = 0; i < rows.length; i++)
              Container(
                decoration: BoxDecoration(
                  border: i == 0 ? null : const Border(top: BorderSide(color: Ek.line)),
                ),
                child: rows[i],
              ),
          ],
        ),
      ),
      const SizedBox(height: 12),
      Bill(lines: [(_pkg.name, _pkg.price), ('Pickup and delivery', kPickupFee)], total: _pkg.price + kPickupFee),
      _label('Pay with'),
      for (final m in kPayMethods)
        Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: ChoiceCard(
            selected: _pay == m.key,
            tick: false,
            onTap: () => setState(() => _pay = m.key),
            child: Row(
              children: [
                IconTile(
                  m.icon,
                  size: 44,
                  iconSize: 23,
                  radius: 15,
                  bg: m.key == 'momo' ? const Color(0xFFFFF4C2) : (m.key == 'airtel' ? const Color(0xFFFFE1E1) : null),
                  fg: m.key == 'momo' ? const Color(0xFF8A6A00) : (m.key == 'airtel' ? const Color(0xFFB3261E) : null),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(m.label, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
                      Text(m.hint, style: const TextStyle(fontSize: 12, color: Ek.muted)),
                    ],
                  ),
                ),
                AnimatedContainer(
                  duration: const Duration(milliseconds: 200),
                  width: 22,
                  height: 22,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    border: Border.all(color: _pay == m.key ? Ek.accent : const Color(0xFFB5D3DA), width: _pay == m.key ? 7 : 2),
                  ),
                ),
              ],
            ),
          ),
        ),
    ];
  }
}

// ======================= Shared pieces =======================

/// A choice card: white, cyan edge and a tick when chosen.
class ChoiceCard extends StatelessWidget {
  const ChoiceCard({super.key, required this.selected, required this.onTap, required this.child, this.tick = true, this.alignTop = false});
  final bool selected, tick, alignTop;
  final VoidCallback onTap;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            curve: Ek.ease,
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: selected ? Ek.accent : Ek.line, width: 1.5),
              boxShadow: selected
                  ? [
                      BoxShadow(color: Ek.accent.withValues(alpha: 0.16), spreadRadius: 3),
                      BoxShadow(color: Ek.ink.withValues(alpha: 0.06), blurRadius: 20, offset: const Offset(0, 8)),
                    ]
                  : null,
            ),
            child: child,
          ),
          if (tick)
            Positioned(
              top: -8,
              right: -6,
              child: AnimatedScale(
                scale: selected ? 1 : 0,
                duration: const Duration(milliseconds: 220),
                curve: Ek.ease,
                child: Container(
                  width: 24,
                  height: 24,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: Ek.accent,
                    border: Border.all(color: Ek.bg, width: 2),
                  ),
                  child: const EkIcon('check', size: 13, stroke: 3),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// Make, model, plate, colour and the type chips (Book a wash and My cars).
class CarFields extends StatelessWidget {
  const CarFields({
    super.key,
    required this.make,
    required this.model,
    required this.plate,
    required this.color,
    required this.type,
    required this.onType,
    this.withColor = true,
  });
  final TextEditingController make, model, plate, color;
  final String type;
  final ValueChanged<String> onType;
  final bool withColor;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            Expanded(
              child: EkField(label: 'Make', controller: make, hint: 'Toyota', caps: TextCapitalization.words),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: EkField(label: 'Model', controller: model, hint: 'Corolla', caps: TextCapitalization.words),
            ),
          ],
        ),
        Row(
          children: [
            Expanded(
              child: EkField(
                label: 'Plate number',
                controller: plate,
                hint: 'RAB 456 C',
                caps: TextCapitalization.characters,
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, letterSpacing: 0.8, color: Ek.ink),
              ),
            ),
            if (withColor) ...[
              const SizedBox(width: 10),
              Expanded(
                child: EkField(label: 'Colour', controller: color, hint: 'Silver', caps: TextCapitalization.words),
              ),
            ],
          ],
        ),
        const Padding(
          padding: EdgeInsets.only(top: 6, bottom: 10),
          child: Text('Type', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
        ),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [for (final e in kVehicleTypes.entries) Chip2(e.value, on: e.key == type, onTap: () => onType(e.key))],
        ),
      ],
    );
  }
}

class Chip2 extends StatelessWidget {
  const Chip2(this.label, {super.key, required this.on, required this.onTap, this.tight = false});
  final String label;
  final bool on, tight;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: EdgeInsets.symmetric(horizontal: tight ? 2 : 12, vertical: tight ? 0 : 9),
        alignment: tight ? Alignment.center : null,
        decoration: BoxDecoration(
          color: on ? Ek.accent : Colors.white,
          borderRadius: BorderRadius.circular(999),
          border: Border.all(color: on ? Ek.accent : Ek.line, width: 1.5),
        ),
        child: Text(
          label,
          textAlign: TextAlign.center,
          maxLines: 1,
          softWrap: false,
          style: TextStyle(fontSize: 13, fontWeight: on ? FontWeight.w700 : FontWeight.w600, color: on ? Ek.ink : Ek.text),
        ),
      ),
    );
  }
}

class EkSwitch extends StatelessWidget {
  const EkSwitch({super.key, required this.on});
  final bool on;

  @override
  Widget build(BuildContext context) {
    return AnimatedContainer(
      duration: const Duration(milliseconds: 200),
      width: 46,
      height: 28,
      padding: const EdgeInsets.all(3),
      decoration: BoxDecoration(color: on ? Ek.accent : const Color(0xFFC7DFE5), borderRadius: BorderRadius.circular(999)),
      child: AnimatedAlign(
        duration: const Duration(milliseconds: 200),
        curve: Ek.ease,
        alignment: on ? Alignment.centerRight : Alignment.centerLeft,
        child: Container(
          width: 22,
          height: 22,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: Colors.white,
            boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.2), blurRadius: 6, offset: const Offset(0, 2))],
          ),
        ),
      ),
    );
  }
}

class SoftPill extends StatelessWidget {
  const SoftPill(this.label, {super.key, this.onTap});
  final String label;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => Pressable(
    onTap: onTap,
    child: Container(
      padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 13),
      decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(999)),
      child: Text(
        label,
        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Ek.accentDark),
      ),
    ),
  );
}

class DarkPill extends StatelessWidget {
  const DarkPill(this.label, {super.key, this.onTap});
  final String label;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => Pressable(
    onTap: onTap,
    child: Container(
      padding: const EdgeInsets.symmetric(vertical: 13),
      alignment: Alignment.center,
      decoration: BoxDecoration(color: Ek.ink, borderRadius: BorderRadius.circular(999)),
      child: Text(
        label,
        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Colors.white),
      ),
    ),
  );
}

/// The bill: lines, then the total under a dashed line.
class Bill extends StatelessWidget {
  const Bill({super.key, required this.lines, required this.total, this.footer});
  final List<(String, int)> lines;
  final int total;
  final Widget? footer;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(20)),
      child: Column(
        children: [
          for (final l in lines)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Row(
                children: [
                  Expanded(
                    child: Text(l.$1, style: const TextStyle(fontSize: 13.5, color: Ek.text)),
                  ),
                  Text('${rwf(l.$2)} RWF', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                ],
              ),
            ),
          const DashedLine(),
          const SizedBox(height: 10),
          Row(
            children: [
              const Expanded(
                child: Text('Total', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              ),
              Text('${rwf(total)} RWF', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
            ],
          ),
          ?footer,
        ],
      ),
    );
  }
}

class DashedLine extends StatelessWidget {
  const DashedLine({super.key, this.color = const Color(0xFF9FD9E6)});
  final Color color;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
    builder: (_, c) => Row(
      children: List.generate(
        (c.maxWidth / 7).floor(),
        (_) => Container(width: 4, height: 1, margin: const EdgeInsets.only(right: 3), color: color),
      ),
    ),
  );
}

class _WhereButton extends StatelessWidget {
  const _WhereButton({required this.icon, required this.title, required this.note, required this.onTap, this.busy = false});
  final String icon, title, note;
  final VoidCallback onTap;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    return Pressable(
      onTap: busy ? null : onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: Ek.line, width: 1.5),
        ),
        child: Row(
          children: [
            Container(
              width: 34,
              height: 34,
              alignment: Alignment.center,
              decoration: BoxDecoration(color: Ek.ink, borderRadius: BorderRadius.circular(12)),
              child: busy
                  ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Ek.accent))
                  : EkIcon(icon, size: 20, color: Ek.accent),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
                  ),
                  Text(
                    note,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 11, color: Ek.muted),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Opt extends StatelessWidget {
  const _Opt({required this.icon, required this.title, required this.note, required this.on, required this.onTap});
  final String icon, title, note;
  final bool on;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        height: 104,
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: on ? Ek.accent : Ek.line, width: 1.5),
          boxShadow: on ? [BoxShadow(color: Ek.accent.withValues(alpha: 0.16), spreadRadius: 3)] : null,
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            EkIcon(icon, size: 22, color: Ek.accentDark),
            const SizedBox(height: 6),
            Text(title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, height: 1.2)),
            Text(note, style: const TextStyle(fontSize: 12, color: Ek.muted)),
          ],
        ),
      ),
    );
  }
}
