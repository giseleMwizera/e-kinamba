import 'package:flutter/material.dart';

import '../app_state.dart';

import '../data/models.dart';
import '../data/sample.dart' show kSupportPhone;
import '../main.dart';
import '../ui/driver_avatar.dart';
import '../ui/reach_sheet.dart';
import '../ui/theme.dart';
import '../ui/trip_steps.dart';
import '../ui/widgets.dart';
import 'job_screen.dart';
import 'shell.dart';

/// Driver home, laid out like the customer home: a soft cyan wash at the top, the greeting and the
/// date, one banner with the jobs to do, the job under way, the jobs coming up as small tiles that run
/// to the screen edge, and a help banner. Customer, car and the full route are on the job screen.
class JobsScreen extends StatelessWidget {
  const JobsScreen({super.key});

  static const _side = 18.0;

  static void open(BuildContext context, Job j) => Navigator.of(context).push(MaterialPageRoute(builder: (_) => JobScreen(job: j)));

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final open = state.open;
    final current = open.isEmpty ? null : open.first;
    final rest = open.skip(1).toList();
    final now = state.now;
    final hour = DateTime.now().hour;
    final hello = hour < 12 ? 'Good morning' : (hour < 18 ? 'Good afternoon' : 'Good evening');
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
          physics: const AlwaysScrollableScrollPhysics(),
          children: [
            // ---------- Greeting and date ----------
            _Rise(
              from: -12,
              child: Padding(
                padding: pad,
                child: Row(
                  children: [
                    Pressable(onTap: () => Shell.go(context, 2), child: const DriverAvatar(size: 44)),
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
                    Container(
                      height: 44,
                      padding: const EdgeInsets.symmetric(horizontal: 14),
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(999),
                        boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.06), blurRadius: 12, offset: const Offset(0, 4))],
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const EkIcon('calendar', size: 16, color: Ek.accentDark),
                          const SizedBox(width: 6),
                          Text('${weekday(now)} ${dayMonth(now)}', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),

            // ---------- Available / Offline ----------
            Padding(
              padding: const EdgeInsets.fromLTRB(_side, 16, _side, 0),
              child: _Rise(delay: 30, child: _AvailabilityCard(state: state)),
            ),

            // ---------- Banner ----------
            Padding(
              padding: const EdgeInsets.fromLTRB(_side, 20, _side, 0),
              child: _Rise(
                delay: 60,
                child: _JobsBanner(
                  title: open.isEmpty ? 'No jobs right now' : '${open.length} ${open.length == 1 ? 'job' : 'jobs'} to do',
                  line: state.doneToday > 0
                      ? 'You delivered ${state.doneToday} today. Drive safe.'
                      : 'Drive safe, the customer is waiting.',
                  button: current == null ? 'My history' : 'Open my job',
                  onTap: current == null ? () => Shell.go(context, 1) : () => JobsScreen.open(context, current),
                ),
              ),
            ),

            // ---------- Now ----------
            if (current == null)
              Padding(
                padding: pad,
                child: _Empty(onHistory: () => Shell.go(context, 1)),
              )
            else
              _Section(
                delay: 100,
                child: Padding(
                  padding: pad,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      SectionHead(current.started ? 'Now' : 'Next job', action: 'Open', onAction: () => JobsScreen.open(context, current)),
                      _CurrentCard(job: current, now: now, onTap: () => JobsScreen.open(context, current)),
                    ],
                  ),
                ),
              ),

            // ---------- Coming up ----------
            if (rest.isNotEmpty)
              _Section(
                delay: 140,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Padding(
                      padding: pad,
                      child: SectionHead('Coming up', note: '${rest.length} ${rest.length == 1 ? 'job' : 'jobs'}'),
                    ),
                    SizedBox(
                      height: 122,
                      child: ListView.separated(
                        padding: pad,
                        clipBehavior: Clip.none,
                        scrollDirection: Axis.horizontal,
                        itemCount: rest.length,
                        separatorBuilder: (_, _) => const SizedBox(width: 12),
                        itemBuilder: (_, i) => _JobTile(job: rest[i], now: now, onTap: () => JobsScreen.open(context, rest[i])),
                      ),
                    ),
                  ],
                ),
              ),

            // ---------- Help ----------
            const _Section(
              delay: 180,
              child: Padding(padding: pad, child: _HelpBanner()),
            ),
          ],
        ),
      ),
    );
  }
}

/// The banner: jobs today and the button on the left, the foamy car on the right, on the photo's
/// own backdrop so there is no edge around it (same as the customer app).
class _JobsBanner extends StatelessWidget {
  const _JobsBanner({required this.title, required this.line, required this.button, required this.onTap});
  final String title, line, button;
  final VoidCallback onTap;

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
                Text(title, style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w800, height: 1.1, letterSpacing: -0.4)),
                const SizedBox(height: 6),
                Text(
                  line,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12.5, height: 1.35, color: Ek.text),
                ),
                const Spacer(),
                _PillArrow(button, onTap: onTap),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// A coming job as a small tile: time and day, customer, pickup area.
class _JobTile extends StatelessWidget {
  const _JobTile({required this.job, required this.now, required this.onTap});
  final Job job;
  final DateTime now;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final at = job.scheduledAt;
    return Pressable(
      onTap: onTap,
      child: Container(
        width: 160,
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
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(12)),
                  child: Text(at == null ? 'ASAP' : hm(at), style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                ),
                const SizedBox(width: 8),
                Text(
                  at == null || sameDay(at, now) ? 'Today' : dayMonth(at),
                  style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Ek.accentDark),
                ),
              ],
            ),
            const Spacer(),
            Text(
              job.customerName,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 2),
            Text(
              job.pickupAddress,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 12, color: Ek.muted),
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

/// The job under way, short: what is happening, the steps as bars, where to go, and the next step.
class _CurrentCard extends StatelessWidget {
  const _CurrentCard({required this.job, required this.now, required this.onTap});
  final Job job;
  final DateTime now;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final (label, address) = whereTo(job);
    final next = kNext[job.status];
    return Pressable(
      onTap: onTap,
      scale: 0.99,
      child: Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          gradient: Ek.tealGradient,
          borderRadius: BorderRadius.circular(26),
          boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.28), blurRadius: 26, offset: const Offset(0, 12))],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        job.started ? kJobText[job.status]!.$1 : 'Pick up ${whenText(job.scheduledAt, now).toLowerCase()}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.white),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${job.customerName} · ${job.plate}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(fontSize: 12.5, color: Colors.white.withValues(alpha: 0.65)),
                      ),
                    ],
                  ),
                ),
                if (job.started) const LiveTag(onDark: true),
              ],
            ),
            const SizedBox(height: 14),
            StepBars(step: driveStep(job.status), onDark: true),
            const SizedBox(height: 14),
            Row(
              children: [
                EkIcon(address == null ? 'car-wash' : (label == 'Return to' ? 'map-pin-home' : 'map-pin'), size: 18, color: Ek.accent),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    address ?? (job.carWash ?? 'Car wash'),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Colors.white),
                  ),
                ),
                if (address != null)
                  Pressable(
                    onTap: () => openMaps(address),
                    child: Container(
                      width: 34,
                      height: 34,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(shape: BoxShape.circle, color: Colors.white.withValues(alpha: 0.12)),
                      child: const EkIcon('route', size: 16, color: Ek.accent),
                    ),
                  ),
              ],
            ),
            if (next != null) ...[
              const SizedBox(height: 16),
              Container(
                padding: const EdgeInsets.fromLTRB(18, 6, 6, 6),
                decoration: BoxDecoration(color: Ek.accent, borderRadius: BorderRadius.circular(999)),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        next.button,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: Ek.ink),
                      ),
                    ),
                    Container(
                      width: 36,
                      height: 36,
                      alignment: Alignment.center,
                      decoration: const BoxDecoration(shape: BoxShape.circle, color: Ek.ink),
                      child: const EkIcon('arrow-right', size: 17, color: Ek.accent, stroke: 2.4),
                    ),
                  ],
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// One dark banner: help from E-KINAMBA (call or message).
class _HelpBanner extends StatelessWidget {
  const _HelpBanner();

  @override
  Widget build(BuildContext context) {
    return Pressable(
      onTap: () => showReachSheet(context, call: true, phone: kSupportPhone, name: 'E-KINAMBA'),
      scale: 0.99,
      child: Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          gradient: Ek.tealGradient,
          borderRadius: BorderRadius.circular(24),
          boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.2), blurRadius: 24, offset: const Offset(0, 10))],
        ),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'NEED HELP?',
                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Ek.accent, letterSpacing: 1),
                  ),
                  const SizedBox(height: 6),
                  const Text(
                    'Problem on a job? Call E-KINAMBA',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Colors.white, height: 1.25),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'A late customer, a wrong address, the car wash is full…',
                    style: TextStyle(fontSize: 12.5, height: 1.35, color: Colors.white.withValues(alpha: 0.65)),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 12),
            Container(
              width: 52,
              height: 52,
              alignment: Alignment.center,
              decoration: BoxDecoration(shape: BoxShape.circle, color: Ek.accent, boxShadow: Ek.accentShadow),
              child: const EkIcon('phone', size: 22, color: Ek.ink),
            ),
          ],
        ),
      ),
    );
  }
}

class _Empty extends StatelessWidget {
  const _Empty({required this.onHistory});
  final VoidCallback onHistory;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 30),
      child: Column(
        children: [
          const IconTile('steering-wheel', size: 72, iconSize: 34, radius: 24),
          const SizedBox(height: 16),
          const Text(
            'When E-KINAMBA gives you a job it shows here.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 14, height: 1.4, color: Ek.text),
          ),
          const SizedBox(height: 4),
          const Text('Pull down to check again.', style: TextStyle(fontSize: 12.5, color: Ek.muted)),
          const SizedBox(height: 18),
          CyanButton('See my history', icon: 'clock', upper: false, onTap: onHistory),
        ],
      ),
    );
  }
}

/// Cyan pill with a dark circle and an arrow ("Open my job →"), same as the customer app's.
class _PillArrow extends StatelessWidget {
  const _PillArrow(this.label, {this.onTap});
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

/// Whether E-KINAMBA can give this driver jobs. Signing in makes a driver available and logging out
/// takes them offline, so there is no switch: this only says when something stops the jobs.
class _AvailabilityCard extends StatelessWidget {
  const _AvailabilityCard({required this.state});
  final AppState state;

  @override
  Widget build(BuildContext context) {
    final p = state.profile;
    final expired = p?.licenseExpired ?? false;
    final checking = p != null && !p.isVerified;
    final (title, line, colour) = expired
        ? ('Licence expired', 'You get no jobs until E-KINAMBA has your new driving licence.', Ek.error)
        : checking
            ? ('Waiting for verification', 'E-KINAMBA is checking your details. Jobs come after that.', Ek.accentDark)
            : ('Available for jobs', 'E-KINAMBA can give you new jobs. Log out to stop.', const Color(0xFF1C9A4E));

    return EkCard(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
      child: Row(
        children: [
          Container(width: 12, height: 12, decoration: BoxDecoration(shape: BoxShape.circle, color: colour)),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: expired ? Ek.error : Ek.ink)),
                const SizedBox(height: 2),
                Text(line, style: const TextStyle(fontSize: 12.5, color: Ek.muted)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
