import 'package:flutter/material.dart';

import '../data/models.dart';
import '../data/sample.dart' show kHowSteps;
import '../main.dart';
import '../ui/reach_sheet.dart';
import '../ui/theme.dart';
import '../ui/trip_steps.dart';
import 'book_screen.dart';
import 'notifications_sheet.dart';
import 'packages_screen.dart';
import 'track_screen.dart';

/// Customer home, laid out like a simple services app: a soft cyan wash at the top, the greeting and
/// the bell, one "Need a wash today?" banner, the booking in progress, the packages as small tiles and
/// How it works as photo cards. Lists that scroll sideways run to the screen edge.
class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key});

  static const _side = 18.0;

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final active = state.activeWithDriver;
    final hour = DateTime.now().hour;
    final hello = hour < 12 ? 'Good morning' : (hour < 18 ? 'Good afternoon' : 'Good evening');
    final unread = state.unread.length;
    final top = MediaQuery.paddingOf(context).top;
    const pad = EdgeInsets.symmetric(horizontal: _side);

    return DecoratedBox(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [Color(0xFFCFF3FA), Ek.bg],
          stops: [0, 0.32],
        ),
      ),
      child: RefreshIndicator(
        color: Ek.accentDark,
        onRefresh: state.refresh,
        child: ListView(
          padding: EdgeInsets.only(top: top + 14, bottom: 130),
          children: [
            // ---------- Greeting and bell ----------
            _Rise(
              from: -12,
              child: Padding(
                padding: pad,
                child: Row(
                  children: [
                    Container(
                      width: 44,
                      height: 44,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: Ek.accent,
                        boxShadow: [BoxShadow(color: Colors.white.withValues(alpha: 0.7), spreadRadius: 3)],
                      ),
                      child: Text(initials(state.fullName), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(hello, style: const TextStyle(fontSize: 12, color: Ek.muted)),
                          const SizedBox(height: 1),
                          Text(
                            state.firstName,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                          ),
                        ],
                      ),
                    ),
                    _Bell(unread: unread),
                  ],
                ),
              ),
            ),

            // ---------- Banner ----------
            Padding(
              padding: const EdgeInsets.fromLTRB(_side, 20, _side, 0),
              child: _Rise(delay: 60, child: _WashBanner(onBook: () => _book(context))),
            ),

            // ---------- In progress ----------
            if (active != null)
              _Section(
                delay: 100,
                child: Padding(
                  padding: pad,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      SectionHead('In progress', action: 'Track', onAction: () => _track(context, active)),
                      _TripCard(booking: active, onTap: () => _track(context, active)),
                    ],
                  ),
                ),
              ),

            // ---------- Packages ----------
            _Section(
              delay: 140,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Padding(
                    padding: pad,
                    child: SectionHead('Our packages', action: 'See all', onAction: () => _packages(context)),
                  ),
                  SizedBox(
                    height: 112,
                    child: ListView.separated(
                      padding: pad,
                      clipBehavior: Clip.none,
                      scrollDirection: Axis.horizontal,
                      itemCount: state.packages.length,
                      separatorBuilder: (_, _) => const SizedBox(width: 12),
                      itemBuilder: (_, i) => _PackageTile(
                        p: state.packages[i],
                        onTap: () => _book(context, package: state.packages[i]),
                      ),
                    ),
                  ),
                ],
              ),
            ),

            // ---------- How it works ----------
            _Section(
              delay: 180,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Padding(
                    padding: pad,
                    child: SectionHead('How it works', action: 'See all', onAction: () => _packages(context, how: true)),
                  ),
                  SizedBox(
                    height: 214,
                    child: ListView.separated(
                      padding: pad,
                      clipBehavior: Clip.none,
                      scrollDirection: Axis.horizontal,
                      itemCount: kHowSteps.length,
                      separatorBuilder: (_, _) => const SizedBox(width: 12),
                      itemBuilder: (_, i) => _StepCard(n: i + 1, photo: _stepPhotos[i], onTap: () => _packages(context, how: true)),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  static const _stepPhotos = ['1-book-sm.jpg', '2-pick-sm.jpg', '3-wash-sm.jpg', '4-deliver-sm.jpg'];

  static void _book(BuildContext context, {WashPackage? package, String? packageName}) {
    final state = AppScope.read(context);
    final p = package ?? state.packages.where((x) => x.name == packageName).firstOrNull;
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => BookScreen(package: p)));
  }

  static void _packages(BuildContext context, {bool how = false}) =>
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => PackagesScreen(showHow: how)));

  static void _track(BuildContext context, Booking b) =>
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => TrackScreen(booking: b)));
}

/// White bell with the count of unread updates.
class _Bell extends StatelessWidget {
  const _Bell({required this.unread});
  final int unread;

  @override
  Widget build(BuildContext context) {
    return Pressable(
      onTap: () => showNotifications(context),
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          Container(
            width: 44,
            height: 44,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: Colors.white,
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
                  border: Border.all(color: Colors.white, width: 2),
                ),
                child: Text(unread > 9 ? '9+' : '$unread', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, height: 1)),
              ),
            ),
        ],
      ),
    );
  }
}

/// The banner: "Need a wash today?" and Book a wash on the left, the foamy car on the right,
/// on the car photo's own backdrop so there is no edge around it.
class _WashBanner extends StatelessWidget {
  const _WashBanner({required this.onBook});
  final VoidCallback onBook;

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 172,
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: Ek.carBg,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: Colors.white, width: 1.5),
        boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.08), blurRadius: 24, offset: const Offset(0, 10))],
      ),
      child: Stack(
        children: [
          // Equal margins: the words start 20 px from the left edge and the car itself (not the photo's
          // empty backdrop around it) ends 20 px from the right edge, centred top to bottom.
          // In the photo the car spans 13.5%-88.1% across and 20.3%-84.5% down.
          Positioned.fill(
            child: LayoutBuilder(
              builder: (_, c) {
                const edge = 20.0;
                final w = ((c.maxWidth - edge - 150 - 12 - edge) / 0.746).clamp(120.0, 196.0);
                final h = w / 1.5;
                return Stack(
                  children: [
                    Positioned(
                      right: edge - 0.119 * w,
                      top: c.maxHeight / 2 - 0.524 * h,
                      child: _Rise(
                        fromX: 24,
                        delay: 200,
                        child: Image(image: const AssetImage('assets/img/car-wash.jpg'), width: w, height: h, fit: BoxFit.contain),
                      ),
                    ),
                  ],
                );
              },
            ),
          ),
          Positioned(
            left: 20,
            top: 20,
            bottom: 20,
            width: 150,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Need a wash today?',
                  style: TextStyle(fontSize: 21, fontWeight: FontWeight.w800, height: 1.1, letterSpacing: -0.4),
                ),
                const SizedBox(height: 6),
                const Text('We pick up, wash and bring it back.', style: TextStyle(fontSize: 12.5, height: 1.35, color: Ek.text)),
                const Spacer(),
                PillArrowButton('Book a wash', onTap: onBook),
              ],
            ),
          ),
        ],
      ),
    );
  }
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
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(label, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
            const SizedBox(width: 10),
            Container(
              width: 32,
              height: 32,
              alignment: Alignment.center,
              decoration: const BoxDecoration(shape: BoxShape.circle, color: Ek.ink),
              child: const EkIcon('arrow-right', size: 16, color: Ek.accent, stroke: 2.4),
            ),
          ],
        ),
      ),
    );
  }
}

/// The booking in progress, short: what is happening, the five steps as bars, the driver in one line.
/// Everything else (driver call, car wash, payment, updates) is on the Track screen.
class _TripCard extends StatelessWidget {
  const _TripCard({required this.booking, required this.onTap});
  final Booking booking;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final d = booking.driver;
    final step = stepIndex(booking.status);
    return Pressable(
      onTap: onTap,
      scale: 0.99,
      child: EkCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                IconTile(kSteps[step < 0 ? 0 : step].icon, dark: true),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        kStatusText[booking.status]!.$1,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${booking.packageName} · #${booking.shortRef}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 12, color: Ek.muted),
                      ),
                    ],
                  ),
                ),
                const LiveTag(),
              ],
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                for (var i = 0; i < kSteps.length; i++) ...[
                  if (i > 0) const SizedBox(width: 5),
                  Expanded(
                    child: Container(
                      height: 5,
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(5),
                        color: i < step ? Ek.accent : (i == step ? Ek.ink : Ek.sunken),
                      ),
                    ),
                  ),
                ],
              ],
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Text(
                  'Step ${step + 1} of ${kSteps.length} · ${kSteps[step < 0 ? 0 : step].label}',
                  style: const TextStyle(fontSize: 12, color: Ek.muted),
                ),
                const Spacer(),
                if (d != null) ...[
                  const EkIcon('steering-wheel', size: 14, color: Ek.accentDark),
                  const SizedBox(width: 5),
                  Text(
                    d.firstName,
                    style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Ek.accentDark),
                  ),
                ],
              ],
            ),
          ],
        ),
      ),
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
      child: Row(
        children: [
          Container(
            width: 42,
            height: 42,
            alignment: Alignment.center,
            decoration: const BoxDecoration(shape: BoxShape.circle, gradient: Ek.tealGradient),
            child: Text(
              initials(driver.name),
              style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.w700),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(driver.name, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                Row(
                  children: [
                    const EkIcon('star', size: 13, color: Color(0xFFF5B301)),
                    const SizedBox(width: 4),
                    Text('${driver.rating.toStringAsFixed(1)} · $note', style: const TextStyle(fontSize: 12, color: Ek.muted)),
                  ],
                ),
              ],
            ),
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
            RoundAction(
              icon: 'phone',
              onTap: () => showReachSheet(context, call: true, phone: driver.phone, name: driver.firstName),
            ),
          ],
        ],
      ),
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

/// Package tile, small like a category: icon, name and price. Tapping it books that package.
class _PackageTile extends StatelessWidget {
  const _PackageTile({required this.p, required this.onTap});
  final WashPackage p;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Pressable(
      onTap: onTap,
      child: Container(
        width: 140,
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(20),
          boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.05), blurRadius: 16, offset: const Offset(0, 6))],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                IconTile(p.icon, size: 38, iconSize: 20, radius: 12),
                const Spacer(),
                if (p.popular)
                  Container(
                    width: 8,
                    height: 8,
                    decoration: const BoxDecoration(shape: BoxShape.circle, color: Ek.accent),
                  ),
              ],
            ),
            const Spacer(),
            Text(
              p.name,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 2),
            Text('${rwf(p.price)} RWF', style: const TextStyle(fontSize: 12, color: Ek.muted)),
          ],
        ),
      ),
    );
  }
}

/// How it works step as a photo card: the photo on top, then step number, name and one line.
class _StepCard extends StatelessWidget {
  const _StepCard({required this.n, required this.photo, required this.onTap});
  final int n;
  final String photo;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final (title, text, _) = kHowSteps[n - 1];
    return Pressable(
      onTap: onTap,
      scale: 0.98,
      child: Container(
        width: 214,
        padding: const EdgeInsets.all(8),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(22),
          boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.05), blurRadius: 16, offset: const Offset(0, 6))],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(16),
              child: Image.asset('assets/img/$photo', height: 112, width: double.infinity, fit: BoxFit.cover),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(6, 10, 6, 0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'STEP $n',
                    style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, letterSpacing: 0.8, color: Ek.accentDark),
                  ),
                  const SizedBox(height: 2),
                  Text(title, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 2),
                  Text(
                    text,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 12, color: Ek.muted),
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

class _Section extends StatelessWidget {
  const _Section({required this.child, this.delay = 0});
  final Widget child;
  final int delay;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 24),
    child: _Rise(delay: delay, child: child),
  );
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
        return Opacity(
          opacity: v,
          child: Transform.translate(offset: Offset(widget.fromX * (1 - v), dy), child: child),
        );
      },
      child: widget.child,
    );
  }
}
