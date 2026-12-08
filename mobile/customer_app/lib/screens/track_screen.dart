import 'dart:async';

import 'package:flutter/material.dart';

import '../data/models.dart';
import '../main.dart';
import '../ui/theme.dart';
import '../ui/trip_steps.dart';
import 'book_screen.dart';
import 'home_screen.dart' show DriverRow;

/// One booking: the trip drawn as a map, where the car is now, the five steps, the driver,
/// photos at pickup, every update with its time, the details and the bill.
/// GET /api/bookings/{id} (status, history, driver, car wash, payment).
class TrackScreen extends StatefulWidget {
  const TrackScreen({super.key, required this.booking});
  final Booking booking;

  @override
  State<TrackScreen> createState() => _TrackScreenState();
}

/// Live: re-reads this booking now and every 10 s while the screen is open, so steps the driver
/// taps show up on their own. Stops once the booking is finished (completed or cancelled).
class _TrackScreenState extends State<TrackScreen> {
  static const _every = Duration(seconds: 10);
  Timer? _timer;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_timer != null) return;
    final state = AppScope.of(context);
    state.refreshBooking(widget.booking.id);
    _timer = Timer.periodic(_every, (_) {
      if (!mounted) return;
      final b = state.bookings.where((x) => x.id == widget.booking.id).firstOrNull;
      if (b != null && (b.status == 'completed' || b.status == 'cancelled')) {
        _timer?.cancel();
        return;
      }
      state.refreshBooking(widget.booking.id);
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  static const _flow = [
    'requested',
    'payment_confirmed',
    'driver_assigned',
    'driver_en_route',
    'collected',
    'in_transit',
    'washing',
    'inspected',
    'ready_for_delivery',
    'returning',
    'delivered',
    'completed',
  ];

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    // Read the live copy (status may have changed since the screen opened)
    final b = state.bookings.firstWhere((x) => x.id == widget.booking.id, orElse: () => widget.booking);
    final cancelled = b.status == 'cancelled';
    final active = b.isActive;
    final step = stepIndex(b.status);
    final onRoad = active && b.driver != null && b.status != 'driver_assigned';

    var nowAt = _flow.indexOf(b.status);
    if (!active && !cancelled) nowAt = _flow.length;

    final String headline;
    String sub;
    if (cancelled) {
      headline = 'Booking cancelled';
      sub = b.paymentStatus == 'refunded' ? '${rwf(b.total)} RWF refunded to ${payMethod(b.paymentMethod).label}' : 'No payment was taken';
    } else if (!active) {
      headline = 'Washed and delivered';
      sub = 'Thank you for washing with E-KINAMBA';
    } else {
      headline = kStatusText[b.status]?.$1 ?? b.status;
      final since = b.history[b.status];
      if (['washing', 'inspected', 'ready_for_delivery'].contains(b.status)) {
        sub = 'At ${b.carWash ?? 'the car wash'}${since != null ? ' · since $since' : ''}';
      } else if (b.status == 'payment_confirmed' && b.scheduledAt != null) {
        sub = 'Pickup ${whenText(b.scheduledAt, state.now)}. We assign a driver before then.';
      } else {
        sub = since != null ? 'Updated at $since' : '';
      }
    }

    WashPackage? pkg;
    for (final p in state.packages) {
      if (p.name == b.packageName) pkg = p;
    }

    return Scaffold(
      backgroundColor: Ek.bg,
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          TealHeader(
            child: HeaderTitle(
              caption: b.packageName,
              title: 'Booking ${b.reference}',
              onBack: () => Navigator.of(context).maybePop(),
              trailing: onRoad ? const LiveTag() : null,
            ),
          ),
          Padding(
            padding: EdgeInsets.fromLTRB(18, 24, 18, 28 + MediaQuery.paddingOf(context).bottom),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _TripMap(step: step, cancelled: cancelled, active: active, showCar: onRoad, carWash: b.carWash ?? 'Car wash'),
                const SizedBox(height: 14),

                // Where it is now
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: cancelled ? const Color(0xFFFDECEC) : (active ? Colors.white : const Color(0xFFE6F8EC)),
                    borderRadius: BorderRadius.circular(22),
                    border: Border.all(color: cancelled ? const Color(0xFFF5C9C9) : (active ? Ek.line : const Color(0xFFBDE8CB))),
                    boxShadow: Ek.cardShadow,
                  ),
                  child: Row(
                    children: [
                      Container(
                        width: 48,
                        height: 48,
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(16),
                          color: cancelled ? Ek.error : (active ? null : const Color(0xFF2E7D4F)),
                          gradient: active && !cancelled ? Ek.tealGradient : null,
                        ),
                        child: EkIcon(
                          cancelled ? 'close' : (!active ? 'check' : kSteps[step < 0 ? 0 : step].icon),
                          size: 24,
                          color: cancelled || !active ? Colors.white : Ek.accent,
                        ),
                      ),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(headline, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                            if (sub.isNotEmpty) ...[
                              const SizedBox(height: 3),
                              Text(sub, style: const TextStyle(fontSize: 13, height: 1.35, color: Ek.text)),
                            ],
                          ],
                        ),
                      ),
                    ],
                  ),
                ),

                if (!cancelled) ...[const SizedBox(height: 18), TripSteps(now: active ? step : kSteps.length)],

                if (b.driver != null) ...[
                  const SizedBox(height: 18),
                  EkCard(
                    padding: const EdgeInsets.all(5),
                    radius: 22,
                    // Call and message only while the booking is open
                    child: DriverRow(
                      driver: active ? b.driver! : Driver(name: b.driver!.name, phone: '', rating: b.driver!.rating),
                      message: true,
                    ),
                  ),
                ],

                if (b.photosBefore.isNotEmpty) ...[
                  const SizedBox(height: 24),
                  const SectionHead('Photos at pickup', note: 'Taken by your driver'),
                  SizedBox(
                    height: 116,
                    child: ListView.separated(
                      scrollDirection: Axis.horizontal,
                      itemCount: b.photosBefore.length,
                      separatorBuilder: (_, _) => const SizedBox(width: 10),
                      itemBuilder: (_, i) => ClipRRect(borderRadius: BorderRadius.circular(18), child: _photo(b.photosBefore[i])),
                    ),
                  ),
                ],

                if (!cancelled && b.history.isNotEmpty) ...[
                  const SizedBox(height: 24),
                  const SectionHead('Updates'),
                  EkCard(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 6),
                    child: Column(
                      children: [
                        for (var i = 0; i < _flow.length && i <= nowAt + 1; i++)
                          _LogRow(
                            text: kStatusText[_flow[i]]!.$2,
                            time: b.history[_flow[i]] ?? (i == nowAt + 1 ? 'Next' : ''),
                            done: i < nowAt,
                            now: i == nowAt,
                            last: i == _flow.length - 1 || i == nowAt + 1,
                          ),
                      ],
                    ),
                  ),
                ],

                const SizedBox(height: 24),
                const SectionHead('Details'),
                EkCard(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
                  child: Column(
                    children: [
                      _Detail('car', 'Car', '${b.car.name} · ${b.car.plate}'),
                      _Detail(
                        'calendar',
                        'Pickup time',
                        b.scheduledAt != null
                            ? whenText(b.scheduledAt, state.now)
                            : 'As soon as possible · booked ${dayMonth(b.createdAt)}, ${hm(b.createdAt)}',
                      ),
                      _Detail('map-pin', 'Pickup', b.pickupAddress),
                      _Detail('map-pin-home', 'Return', b.deliveryAddress == b.pickupAddress ? 'Same as pickup' : b.deliveryAddress),
                      if (b.carWash != null) _Detail('car-wash', 'Car wash', b.carWash!),
                      if (b.notes != null && b.notes!.isNotEmpty) _Detail('chat', 'Note for the driver', b.notes!, last: true),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                Bill(
                  lines: [(b.packageName, b.packagePrice), ('Pickup and delivery', b.collectionFee)],
                  total: b.total,
                  footer: Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Row(
                      children: [
                        EkIcon(payMethod(b.paymentMethod).icon, size: 18, color: Ek.accentDark),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            payMethod(b.paymentMethod).label,
                            style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600),
                          ),
                        ),
                        _PayTag(b.paymentStatus),
                      ],
                    ),
                  ),
                ),

                if (!active) ...[
                  const SizedBox(height: 20),
                  CyanButton(
                    'Book this wash again',
                    icon: 'plus',
                    full: true,
                    upper: false,
                    onTap: () => Navigator.of(context).pushReplacement(
                      MaterialPageRoute(
                        builder: (_) => BookScreen(package: pkg, car: b.car),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _photo(String src) {
    final img = src.startsWith('http')
        ? Image.network(src, width: 150, height: 116, fit: BoxFit.cover)
        : Image.asset(src, width: 150, height: 116, fit: BoxFit.cover);
    return img;
  }
}

/// The trip drawn: grid, roads, green spots, the route home → car wash, the part done in cyan.
class _TripMap extends StatelessWidget {
  const _TripMap({required this.step, required this.cancelled, required this.active, required this.showCar, required this.carWash});
  final int step;
  final bool cancelled, active, showCar;
  final String carWash;

  static const _w = 344.0, _h = 196.0;
  static const _spots = [Offset(104, 140), Offset(172, 98), null, Offset(172, 98), null];
  static const _progress = [0.0, 0.5, 1.0, 1.0, 1.0];

  @override
  Widget build(BuildContext context) {
    final s = step < 0 ? 0 : step;
    final done = cancelled ? 0.0 : (active ? _progress[s] : 1.0);
    final spot = _spots[s];
    return ClipRRect(
      borderRadius: BorderRadius.circular(24),
      child: AspectRatio(
        aspectRatio: _w / _h,
        child: LayoutBuilder(
          builder: (context, c) {
            final k = c.maxWidth / _w;
            Widget at(Offset o, Widget child) => Positioned(
              left: o.dx * k,
              top: o.dy * k,
              child: FractionalTranslation(translation: const Offset(-0.5, -0.5), child: child),
            );
            return Container(
              decoration: BoxDecoration(
                color: const Color(0xFFE9F8FB),
                border: Border.all(color: Ek.line),
              ),
              child: Opacity(
                opacity: cancelled ? 0.55 : 1,
                child: Stack(
                  clipBehavior: Clip.none,
                  children: [
                    Positioned.fill(
                      child: TweenAnimationBuilder<double>(
                        tween: Tween(begin: 0, end: done),
                        duration: const Duration(milliseconds: 1100),
                        curve: Ek.ease,
                        builder: (_, v, _) => CustomPaint(painter: _MapPainter(k, v)),
                      ),
                    ),
                    at(const Offset(44, 150), const _Pin(icon: 'map-pin-home', dark: true)),
                    at(const Offset(300, 48), const _Pin(icon: 'car-wash')),
                    // Labels under the pins, kept inside the map
                    Positioned(left: 44 * k - 18, top: 150 * k + 20, child: const _Label('You')),
                    Positioned(right: 8, top: 48 * k + 20, child: _Label(carWash)),
                    if (showCar && spot != null)
                      at(
                        spot,
                        Container(
                          width: 38,
                          height: 38,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: Ek.accent,
                            border: Border.all(color: Colors.white, width: 3),
                            boxShadow: [BoxShadow(color: Ek.accent.withValues(alpha: 0.4), blurRadius: 14, spreadRadius: 2)],
                          ),
                          child: const EkIcon('car-solid', size: 18, color: Ek.ink),
                        ),
                      ),
                  ],
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}

class _Pin extends StatelessWidget {
  const _Pin({required this.icon, this.dark = false});
  final String icon;
  final bool dark;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 36,
      height: 36,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: dark ? Ek.ink : Colors.white,
        border: Border.all(color: dark ? Colors.white : Ek.ink, width: 2.5),
        boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.2), blurRadius: 10, offset: const Offset(0, 4))],
      ),
      child: EkIcon(icon, size: 18, color: dark ? Ek.accent : Ek.accentDark),
    );
  }
}

class _Label extends StatelessWidget {
  const _Label(this.text);
  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      constraints: const BoxConstraints(maxWidth: 150),
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(999), boxShadow: Ek.cardShadow),
      child: Text(
        text,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700),
      ),
    );
  }
}

class _MapPainter extends CustomPainter {
  _MapPainter(this.k, this.done);
  final double k, done;

  @override
  void paint(Canvas canvas, Size size) {
    canvas.scale(k);
    final grid = Paint()
      ..color = const Color(0xFFD3EEF5)
      ..strokeWidth = 1 / k;
    for (double x = 0; x <= 344; x += 28) {
      canvas.drawLine(Offset(x, 0), Offset(x, 196), grid);
    }
    for (double y = 0; y <= 196; y += 28) {
      canvas.drawLine(Offset(0, y), Offset(344, y), grid);
    }
    Paint road(double w) => Paint()
      ..color = Colors.white
      ..style = PaintingStyle.stroke
      ..strokeWidth = w
      ..strokeCap = StrokeCap.round;
    canvas.drawPath(
      Path()
        ..moveTo(-10, 120)
        ..cubicTo(60, 100, 90, 170, 180, 150)
        ..cubicTo(270, 130, 300, 170, 360, 130),
      road(14),
    );
    canvas.drawPath(
      Path()
        ..moveTo(120, -10)
        ..cubicTo(130, 60, 220, 70, 230, 206),
      road(12),
    );
    canvas.drawPath(
      Path()
        ..moveTo(250, -10)
        ..cubicTo(250, 40, 330, 70, 360, 60),
      road(10),
    );
    final green = Paint()..color = const Color(0xCCD6F2DC);
    canvas.drawCircle(const Offset(300, 150), 22, green);
    canvas.drawCircle(const Offset(70, 40), 18, green);

    final route = Path()
      ..moveTo(44, 150)
      ..cubicTo(104, 150, 120, 96, 172, 98)
      ..cubicTo(224, 100, 250, 50, 300, 48);
    // Dotted whole route
    final dots = Paint()
      ..color = const Color(0xFF9FD9E6)
      ..strokeWidth = 4
      ..strokeCap = StrokeCap.round
      ..style = PaintingStyle.stroke;
    for (final m in route.computeMetrics()) {
      for (double d = 0; d < m.length; d += 9) {
        canvas.drawPath(m.extractPath(d, d + 1), dots);
      }
      if (done > 0) {
        canvas.drawPath(
          m.extractPath(0, m.length * done),
          Paint()
            ..color = Ek.accent
            ..strokeWidth = 4
            ..strokeCap = StrokeCap.round
            ..style = PaintingStyle.stroke,
        );
      }
    }
  }

  @override
  bool shouldRepaint(_MapPainter old) => old.k != k || old.done != done;
}

class _LogRow extends StatelessWidget {
  const _LogRow({required this.text, required this.time, required this.done, required this.now, required this.last});
  final String text, time;
  final bool done, now, last;

  @override
  Widget build(BuildContext context) {
    final dot = done ? Ek.accent : (now ? Ek.ink : const Color(0xFFC7DFE5));
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SizedBox(
            width: 22,
            child: Column(
              children: [
                Container(
                  width: 14,
                  height: 14,
                  margin: const EdgeInsets.only(top: 2),
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: dot,
                    border: now ? Border.all(color: Ek.accent, width: 3) : null,
                  ),
                ),
                if (!last) Expanded(child: Container(width: 2, color: done ? Ek.accent : Ek.line)),
              ],
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(bottom: 14),
              child: Text(
                text,
                style: TextStyle(fontSize: 14, fontWeight: now ? FontWeight.w800 : FontWeight.w600, color: done || now ? Ek.ink : Ek.muted),
              ),
            ),
          ),
          Text(
            time,
            style: TextStyle(fontSize: 12.5, color: now ? Ek.accentDark : Ek.muted, fontWeight: FontWeight.w600),
          ),
        ],
      ),
    );
  }
}

class _Detail extends StatelessWidget {
  const _Detail(this.icon, this.label, this.value, {this.last = false});
  final String icon, label, value;
  final bool last;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 11),
      decoration: BoxDecoration(
        border: last ? null : const Border(bottom: BorderSide(color: Ek.line)),
      ),
      child: Row(
        children: [
          IconTile(icon, size: 38, iconSize: 19, radius: 12),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(label, style: const TextStyle(fontSize: 11.5, color: Ek.muted)),
                Text(value, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, height: 1.3)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _PayTag extends StatelessWidget {
  const _PayTag(this.status);
  final String status;

  @override
  Widget build(BuildContext context) {
    final (bg, fg) = switch (status) {
      'paid' => (const Color(0xFFDDF4E4), const Color(0xFF1E6B3E)),
      'refunded' => (const Color(0xFFFDECEC), Ek.error),
      _ => (const Color(0xFFFFF1D6), const Color(0xFF8A5A00)),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(999)),
      child: Text(
        status[0].toUpperCase() + status.substring(1),
        style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: fg),
      ),
    );
  }
}
