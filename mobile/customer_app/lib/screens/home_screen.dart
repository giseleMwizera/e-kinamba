import 'package:flutter/material.dart';

import '../data/models.dart';
import '../main.dart';
import '../ui/reach_sheet.dart';
import '../ui/theme.dart';
import '../ui/trip_steps.dart';
import 'book_screen.dart';
import 'notifications_sheet.dart';
import 'shell.dart';
import 'track_screen.dart';

/// Customer home: light top (the colour of the car photo's backdrop) with the greeting and the bell,
/// "Need a wash today?" beside the foamy car; then the booking in progress, packages, my cars, last washes.
class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final active = state.activeWithDriver;
    final past = state.bookings.where((b) => b.status == 'completed').toList();
    final hour = DateTime.now().hour;
    final hello = hour < 12 ? 'Good morning' : (hour < 18 ? 'Good afternoon' : 'Good evening');
    final unread = state.unread.length;
    final top = MediaQuery.paddingOf(context).top;

    return RefreshIndicator(
      color: Ek.accentDark,
      onRefresh: state.refresh,
      child: ListView(padding: EdgeInsets.zero, children: [
        // ---------- Top ----------
        _Rise(
          from: -16,
          child: Container(
            padding: EdgeInsets.fromLTRB(18, top + 16, 18, 20),
            decoration: BoxDecoration(
              color: Ek.carBg,
              borderRadius: const BorderRadius.vertical(bottom: Radius.circular(32)),
              boxShadow: [
                const BoxShadow(color: Ek.line, offset: Offset(0, 1)),
                BoxShadow(color: Ek.ink.withValues(alpha: 0.06), blurRadius: 24, offset: const Offset(0, 10)),
              ],
            ),
            clipBehavior: Clip.antiAlias,
            child: Column(children: [
              Row(children: [
                Container(
                  width: 44,
                  height: 44,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: Ek.accent,
                    boxShadow: [BoxShadow(color: Ek.accent.withValues(alpha: 0.18), spreadRadius: 3)],
                  ),
                  child: Text(initials(state.fullName), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text.rich(
                    TextSpan(children: [
                      TextSpan(text: '$hello, '),
                      TextSpan(
                        text: state.firstName,
                        style: const TextStyle(fontWeight: FontWeight.w800, fontStyle: FontStyle.normal, color: Ek.ink),
                      ),
                    ]),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 18, fontStyle: FontStyle.italic, color: Ek.muted),
                  ),
                ),
                Pressable(
                  onTap: () => showNotifications(context),
                  child: Stack(clipBehavior: Clip.none, children: [
                    Container(
                      width: 44,
                      height: 44,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: Colors.white,
                        border: Border.all(color: Ek.line),
                        boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.06), blurRadius: 12, offset: const Offset(0, 4))],
                      ),
                      child: const EkIcon('bell', size: 20),
                    ),
                    if (unread > 0)
                      Positioned(
                        top: -3,
                        right: -3,
                        child: Container(
                          constraints: const BoxConstraints(minWidth: 20),
                          height: 20,
                          padding: const EdgeInsets.symmetric(horizontal: 5),
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: Ek.accent,
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(color: Ek.carBg, width: 2),
                          ),
                          child: Text(unread > 9 ? '9+' : '$unread',
                              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, height: 1)),
                        ),
                      ),
                  ]),
                ),
              ]),
              // Need a wash today? — words on the left, the car on the right (never on top of each other)
              SizedBox(
                height: 196,
                child: Stack(clipBehavior: Clip.none, children: [
                  Positioned(
                    top: 18,
                    right: -44,
                    height: 172,
                    child: const _Rise(fromX: 24, delay: 150, child: Image(image: AssetImage('assets/img/car-wash.jpg'), height: 172)),
                  ),
                  Positioned(
                    top: 20,
                    left: 0,
                    width: 150,
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      const Text('Need a wash today?',
                          style: TextStyle(fontSize: 26, fontWeight: FontWeight.w800, height: 1.08, letterSpacing: -0.5)),
                      const SizedBox(height: 8),
                      const Text('We pick up, wash and bring it back.', style: TextStyle(fontSize: 13, height: 1.4, color: Ek.text)),
                      const SizedBox(height: 16),
                      PillArrowButton('Book a wash', onTap: () => _book(context)),
                    ]),
                  ),
                ]),
              ),
            ]),
          ),
        ),

        Padding(
          padding: const EdgeInsets.fromLTRB(18, 4, 18, 130),
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            // ---------- In progress ----------
            if (active != null)
              _Section(
                delay: 0,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  SectionHead('In progress', action: 'Track', onAction: () => _track(context, active)),
                  _TripCard(booking: active),
                ]),
              ),

            // ---------- Packages ----------
            _Section(
              delay: 80,
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                SectionHead('Packages', note: '+ ${rwf(kPickupFee)} RWF pickup'),
                SizedBox(
                  height: 132,
                  child: ListView.separated(
                    clipBehavior: Clip.none,
                    scrollDirection: Axis.horizontal,
                    itemCount: state.packages.length,
                    separatorBuilder: (_, _) => const SizedBox(width: 12),
                    itemBuilder: (_, i) => _PackageTile(p: state.packages[i], onTap: () => _book(context, package: state.packages[i])),
                  ),
                ),
              ]),
            ),

            // ---------- My cars ----------
            _Section(
              delay: 160,
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                SectionHead('My cars', action: 'Add', leadingIcon: true, onAction: () => Shell.go(context, 2, addCar: true)),
                for (final car in state.cars)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: Pressable(
                      scale: 0.98,
                      onTap: () => Shell.go(context, 2),
                      child: EkCard(
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                        child: Row(children: [
                          const IconTile('car', dark: true, iconSize: 26),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                              Text(car.name, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
                              Text('${car.color ?? ''}${car.color == null ? '' : ' · '}${car.type.toUpperCase()}',
                                  style: const TextStyle(fontSize: 12, color: Ek.muted)),
                            ]),
                          ),
                          Plate(car.plate),
                        ]),
                      ),
                    ),
                  ),
              ]),
            ),

            // ---------- Last washes ----------
            if (past.isNotEmpty)
              _Section(
                delay: 240,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  SectionHead('Last washes', action: 'See all', onAction: () => Shell.go(context, 1, past: true)),
                  EkCard(
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                    child: Column(children: [
                      for (var i = 0; i < past.length; i++)
                        Container(
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          decoration: BoxDecoration(border: i == 0 ? null : const Border(top: BorderSide(color: Ek.line))),
                          child: Row(children: [
                            Container(
                              width: 36,
                              height: 36,
                              alignment: Alignment.center,
                              decoration: BoxDecoration(shape: BoxShape.circle, color: Ek.accent.withValues(alpha: 0.14)),
                              child: const EkIcon('check', size: 18, color: Ek.accentDark, stroke: 2.2),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                                Text(past[i].packageName, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                                Text('${dayMonth(past[i].scheduledAt ?? past[i].createdAt)} · ${rwf(past[i].total)} RWF',
                                    style: const TextStyle(fontSize: 12, color: Ek.muted)),
                              ]),
                            ),
                            Pressable(
                              onTap: () => _book(context, packageName: past[i].packageName),
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(999)),
                                child: const Text('Book again',
                                    style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Ek.accentDark)),
                              ),
                            ),
                          ]),
                        ),
                    ]),
                  ),
                ]),
              ),
          ]),
        ),
      ]),
    );
  }

  static void _book(BuildContext context, {WashPackage? package, String? packageName}) {
    final state = AppScope.read(context);
    final p = package ?? state.packages.where((x) => x.name == packageName).firstOrNull;
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => BookScreen(package: p)));
  }

  static void _track(BuildContext context, Booking b) =>
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => TrackScreen(booking: b)));
}

/// Cyan pill with a dark circle and an arrow ("Book a wash →").
class PillArrowButton extends StatelessWidget {
  const PillArrowButton(this.label, {super.key, this.onTap});
  final String label;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Pressable(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.fromLTRB(16, 5, 5, 5),
        decoration: BoxDecoration(
          color: Ek.accent,
          borderRadius: BorderRadius.circular(999),
          boxShadow: [BoxShadow(color: Ek.accent.withValues(alpha: 0.35), blurRadius: 22, offset: const Offset(0, 10))],
        ),
        child: Row(mainAxisSize: MainAxisSize.min, children: [
          Text(label, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
          const SizedBox(width: 10),
          Container(
            width: 32,
            height: 32,
            alignment: Alignment.center,
            decoration: const BoxDecoration(shape: BoxShape.circle, color: Ek.ink),
            child: const EkIcon('arrow-right', size: 16, color: Ek.accent, stroke: 2.4),
          ),
        ]),
      ),
    );
  }
}

class _TripCard extends StatelessWidget {
  const _TripCard({required this.booking});
  final Booking booking;

  @override
  Widget build(BuildContext context) {
    final d = booking.driver!;
    final step = stepIndex(booking.status);
    return EkCard(
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(children: [
          IconTile(kSteps[step < 0 ? 0 : step].icon),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(kStatusText[booking.status]!.$1, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, height: 1.25)),
              const SizedBox(height: 2),
              Text('${booking.packageName} · #${booking.shortRef}',
                  maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, color: Ek.muted)),
            ]),
          ),
          const LiveTag(),
        ]),
        const SizedBox(height: 18),
        TripSteps(now: step),
        const SizedBox(height: 16),
        DriverRow(driver: d),
        const SizedBox(height: 12),
        Row(children: [
          Expanded(child: _Fact(icon: 'car-wash', label: 'Car wash', value: booking.carWash ?? 'Choosing one')),
          const SizedBox(width: 10),
          Expanded(
            child: _Fact(
              icon: 'cash',
              label: booking.paymentStatus == 'paid' ? 'Paid' : 'To pay',
              value: '${rwf(booking.total)} RWF',
              note: payMethod(booking.paymentMethod).label,
            ),
          ),
        ]),
      ]),
    );
  }
}

/// Driver: avatar, name, rating, cyan call button (asks phone call or WhatsApp).
class DriverRow extends StatelessWidget {
  const DriverRow({super.key, required this.driver, this.message = false, this.note = 'Your driver'});
  final Driver driver;
  final bool message;
  final String note;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(color: Ek.bg, borderRadius: BorderRadius.circular(18)),
      child: Row(children: [
        Container(
          width: 42,
          height: 42,
          alignment: Alignment.center,
          decoration: const BoxDecoration(shape: BoxShape.circle, gradient: Ek.tealGradient),
          child: Text(initials(driver.name), style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.w700)),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(driver.name, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
            Row(children: [
              const EkIcon('star', size: 13, color: Color(0xFFF5B301)),
              const SizedBox(width: 4),
              Text('${driver.rating.toStringAsFixed(1)} · $note', style: const TextStyle(fontSize: 12, color: Ek.muted)),
            ]),
          ]),
        ),
        if (driver.phone.isNotEmpty) ...[
          if (message) ...[
            RoundAction(
              icon: 'chat',
              soft: true,
              onTap: () => showReachSheet(context, call: false, phone: driver.phone, name: driver.firstName),
            ),
            const SizedBox(width: 8),
          ],
          RoundAction(icon: 'phone', onTap: () => showReachSheet(context, call: true, phone: driver.phone, name: driver.firstName)),
        ],
      ]),
    );
  }
}

class RoundAction extends StatelessWidget {
  const RoundAction({super.key, required this.icon, this.onTap, this.soft = false});
  final String icon;
  final VoidCallback? onTap;
  final bool soft;

  @override
  Widget build(BuildContext context) {
    return Pressable(
      onTap: onTap,
      child: Container(
        width: 44,
        height: 44,
        alignment: Alignment.center,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: soft ? Colors.white : Ek.accent,
          border: soft ? Border.all(color: Ek.line) : null,
          boxShadow: soft ? null : Ek.accentShadow,
        ),
        child: EkIcon(icon, size: 20, color: soft ? Ek.accentDark : Ek.ink),
      ),
    );
  }
}

class _Fact extends StatelessWidget {
  const _Fact({required this.icon, required this.label, required this.value, this.note});
  final String icon, label, value;
  final String? note;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(borderRadius: BorderRadius.circular(16), border: Border.all(color: Ek.line)),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          EkIcon(icon, size: 15, color: Ek.accentDark),
          const SizedBox(width: 6),
          Text(label.toUpperCase(), style: const TextStyle(fontSize: 11, color: Ek.muted, letterSpacing: 0.5)),
        ]),
        const SizedBox(height: 4),
        Text(value, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, height: 1.3)),
        if (note != null) Text(note!, style: const TextStyle(fontSize: 11.5, color: Ek.muted)),
      ]),
    );
  }
}

class _PackageTile extends StatelessWidget {
  const _PackageTile({required this.p, required this.onTap});
  final WashPackage p;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final pop = p.popular;
    return Pressable(
      onTap: onTap,
      child: Container(
        width: 136,
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: pop ? null : Colors.white,
          gradient: pop ? Ek.tealGradient : null,
          borderRadius: BorderRadius.circular(22),
          border: pop ? null : Border.all(color: Ek.line),
          boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.05), blurRadius: 18, offset: const Offset(0, 6))],
        ),
        child: Stack(children: [
          Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            IconTile(p.icon, size: 40, iconSize: 22, radius: 14, bg: pop ? Colors.white.withValues(alpha: 0.12) : null, fg: pop ? Ek.accent : null),
            const SizedBox(height: 12),
            Text(p.name, style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, height: 1.2, color: pop ? Colors.white : Ek.ink)),
            const SizedBox(height: 4),
            Text.rich(
              TextSpan(children: [
                TextSpan(text: '${rwf(p.price)} '),
                TextSpan(
                  text: 'RWF',
                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: pop ? Colors.white.withValues(alpha: 0.65) : Ek.muted),
                ),
              ]),
              style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: pop ? Colors.white : Ek.ink),
            ),
          ]),
          if (pop)
            Positioned(
              top: 0,
              right: 0,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(color: Ek.accent, borderRadius: BorderRadius.circular(999)),
                child: const Text('POPULAR', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 0.4)),
              ),
            ),
        ]),
      ),
    );
  }
}

class _Section extends StatelessWidget {
  const _Section({required this.child, this.delay = 0});
  final Widget child;
  final int delay;

  @override
  Widget build(BuildContext context) =>
      Padding(padding: const EdgeInsets.only(top: 24), child: _Rise(delay: delay, child: child));
}

/// Comes in once: fades in while moving a little (up, down or sideways).
class _Rise extends StatefulWidget {
  const _Rise({required this.child, this.delay = 0, this.from = 16, this.fromX = 0});
  final Widget child;
  final int delay;
  final double from, fromX;

  @override
  State<_Rise> createState() => _RiseState();
}

class _RiseState extends State<_Rise> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 600));

  @override
  void initState() {
    super.initState();
    Future.delayed(Duration(milliseconds: widget.delay), () {
      if (mounted) _c.forward();
    });
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _c,
      builder: (_, child) {
        final v = Ek.ease.transform(_c.value);
        final dy = widget.fromX == 0 ? widget.from * (1 - v) : 0.0;
        return Opacity(opacity: v, child: Transform.translate(offset: Offset(widget.fromX * (1 - v), dy), child: child));
      },
      child: widget.child,
    );
  }
}
