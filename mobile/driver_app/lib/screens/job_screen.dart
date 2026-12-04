import 'package:ekinamba_shared/ekinamba_shared.dart' show ApiException;
import 'package:flutter/material.dart';

import '../data/models.dart';
import '../main.dart';
import '../ui/theme.dart';
import '../ui/trip_steps.dart';
import '../ui/widgets.dart';

/// One job: where to go now, the customer, the car, the route, every update, and one big button
/// for the next step (PATCH /api/bookings/{id}/status). Opening it loads GET /api/bookings/{id}
/// for the customer phone, car wash, note and history.
class JobScreen extends StatefulWidget {
  const JobScreen({super.key, required this.job});
  final Job job;

  @override
  State<JobScreen> createState() => _JobScreenState();
}

class _JobScreenState extends State<JobScreen> {
  bool _loading = false, _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await AppScope.read(context).details(widget.job);
    } catch (_) {
      if (mounted) setState(() => _error = 'Could not load the customer phone and updates. Pull down to try again.');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _move(Job j) async {
    final next = kNext[j.status];
    if (next == null) return;
    final (ok, note) = await confirmMove(context, next);
    if (!ok || !mounted) return;
    setState(() => _busy = true);
    try {
      final done = await AppScope.read(context).advance(j, note: note);
      if (mounted) showToast(context, done.isDone ? 'Job done. Well driven!' : kJobText[done.status]!.$1);
    } on ApiException catch (e) {
      if (mounted) showToast(context, e.message, icon: 'close');
    } catch (_) {
      if (mounted) showToast(context, 'No connection. Try again.', icon: 'close');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final j = state.jobs.firstWhere((x) => x.id == widget.job.id, orElse: () => widget.job);
    final step = driveStep(j.status);
    final next = kNext[j.status];
    final (label, address) = whereTo(j);
    final since = j.history[j.status];
    final bottom = MediaQuery.paddingOf(context).bottom;

    return Scaffold(
      backgroundColor: Ek.bg,
      body: WashPage(
        child: RefreshIndicator(
          color: Ek.accentDark,
          onRefresh: _load,
          child: ListView(
            padding: EdgeInsets.only(top: MediaQuery.paddingOf(context).top + 14),
            children: [
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 18),
                child: PageTitle(
                  caption: j.packageName,
                  title: 'Job #${j.shortRef}',
                  onBack: () => Navigator.of(context).maybePop(),
                  trailing: j.started && j.isOpen ? const LiveTag() : null,
                ),
              ),
              Padding(
                padding: EdgeInsets.fromLTRB(18, 24, 18, (next != null ? 110 : 28) + bottom),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Where it is now
                    Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: j.isDone ? const Color(0xFFE6F8EC) : (j.status == 'cancelled' ? const Color(0xFFFDECEC) : Colors.white),
                        borderRadius: BorderRadius.circular(22),
                        border: j.isDone ? Border.all(color: const Color(0xFFBDE8CB)) : null,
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
                              color: j.isDone ? Ek.ok : (j.status == 'cancelled' ? Ek.error : null),
                              gradient: j.isOpen ? Ek.tealGradient : null,
                            ),
                            child: EkIcon(
                              j.isDone ? 'check' : (j.status == 'cancelled' ? 'close' : kDriveSteps[step < 0 ? 0 : step].icon),
                              size: 24,
                              color: j.isOpen ? Ek.accent : Colors.white,
                            ),
                          ),
                          const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(kJobText[j.status]?.$1 ?? j.status, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                                const SizedBox(height: 3),
                                Text(
                                  j.status == 'driver_assigned'
                                      ? 'Pick up ${whenText(j.scheduledAt, state.now).toLowerCase()}'
                                      : (since != null ? 'Since $since' : whenText(j.scheduledAt, state.now)),
                                  style: const TextStyle(fontSize: 13, color: Ek.text),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    if (j.status != 'cancelled') ...[const SizedBox(height: 18), TripSteps(now: j.isDone ? kDriveSteps.length : step)],

                    if (_error != null) ...[
                      const SizedBox(height: 14),
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(color: const Color(0xFFFDECEC), borderRadius: BorderRadius.circular(14)),
                        child: Text(_error!, style: const TextStyle(fontSize: 13, color: Ek.error)),
                      ),
                    ],

                    // Go to
                    if (j.isOpen) ...[
                      const SizedBox(height: 24),
                      SectionHead(label == 'Car wash' ? 'At the car wash' : 'Go to'),
                      EkCard(
                        child: Row(
                          children: [
                            IconTile(address == null ? 'car-wash' : (label == 'Return to' ? 'map-pin-home' : 'map-pin'), dark: true),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(label, style: const TextStyle(fontSize: 11.5, color: Ek.muted)),
                                  Text(
                                    address ?? (j.carWash ?? 'Car wash'),
                                    style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, height: 1.3),
                                  ),
                                ],
                              ),
                            ),
                            if (address != null) RoundAction(icon: 'route', onTap: () => openMaps(address)),
                          ],
                        ),
                      ),
                    ],

                    const SizedBox(height: 24),
                    const SectionHead('Customer'),
                    EkCard(
                      padding: const EdgeInsets.all(14),
                      child: CustomerRow(job: j),
                    ),
                    if (_loading && j.customerPhone == null)
                      const Padding(
                        padding: EdgeInsets.only(top: 8),
                        child: LinearProgressIndicator(minHeight: 2, color: Ek.accent, backgroundColor: Ek.sunken),
                      ),
                    if (j.notes != null && j.notes!.isNotEmpty) ...[
                      const SizedBox(height: 10),
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(18)),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const EkIcon('chat', size: 18, color: Ek.accentDark),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'Note from the customer',
                                    style: TextStyle(fontSize: 11.5, color: Ek.accentDark, fontWeight: FontWeight.w700),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(j.notes!, style: const TextStyle(fontSize: 14, height: 1.4)),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],

                    const SizedBox(height: 24),
                    const SectionHead('Car'),
                    EkCard(
                      child: Row(
                        children: [
                          const IconTile('car-solid', size: 46, iconSize: 26),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(j.car, style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                                const SizedBox(height: 3),
                                Row(
                                  children: [
                                    Container(
                                      width: 12,
                                      height: 12,
                                      decoration: BoxDecoration(
                                        shape: BoxShape.circle,
                                        color: Color(colorSwatch(j.color)),
                                        border: Border.all(color: Ek.line),
                                      ),
                                    ),
                                    const SizedBox(width: 6),
                                    Text(j.color ?? 'Colour not given', style: const TextStyle(fontSize: 12.5, color: Ek.muted)),
                                  ],
                                ),
                              ],
                            ),
                          ),
                          Plate(j.plate),
                        ],
                      ),
                    ),

                    const SizedBox(height: 24),
                    const SectionHead('Route'),
                    EkCard(
                      padding: const EdgeInsets.fromLTRB(16, 16, 16, 4),
                      child: Column(
                        children: [
                          _Stop(
                            icon: 'map-pin',
                            label: 'Pick up',
                            value: j.pickupAddress,
                            sub: whenText(j.scheduledAt, state.now),
                            done: step > 0 || j.isDone,
                          ),
                          _Stop(icon: 'car-wash', label: 'Car wash', value: j.carWash ?? 'Given by E-KINAMBA', done: step > 2 || j.isDone),
                          _Stop(
                            icon: 'map-pin-home',
                            label: 'Return',
                            value: j.sameReturn ? 'Same as pickup' : j.deliveryAddress,
                            done: j.isDone,
                            last: true,
                          ),
                        ],
                      ),
                    ),

                    if (j.history.isNotEmpty) ...[
                      const SizedBox(height: 24),
                      const SectionHead('Updates'),
                      EkCard(
                        padding: const EdgeInsets.fromLTRB(16, 16, 16, 4),
                        child: Column(
                          children: [
                            for (final st in kJobFlow)
                              if (j.history.containsKey(st))
                                _Stop(
                                  icon: '',
                                  label: '',
                                  value: kJobText[st]!.$2,
                                  time: j.history[st],
                                  done: true,
                                  now: st == j.status && j.isOpen,
                                  last: st == j.status || st == kJobFlow.last,
                                  dot: true,
                                ),
                          ],
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
      bottomSheet: next == null
          ? null
          : Container(
              padding: EdgeInsets.fromLTRB(18, 12, 18, 12 + bottom),
              decoration: BoxDecoration(
                color: Colors.white,
                border: const Border(top: BorderSide(color: Ek.line)),
                boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.08), blurRadius: 20, offset: const Offset(0, -6))],
              ),
              child: CyanButton(
                next.button,
                icon: next.icon,
                full: true,
                upper: false,
                height: 56,
                busy: _busy,
                onTap: _busy ? null : () => _move(j),
              ),
            ),
    );
  }
}

/// A stop on the route, or a line in the updates (dot = true).
class _Stop extends StatelessWidget {
  const _Stop({
    required this.icon,
    required this.label,
    required this.value,
    this.sub,
    this.time,
    this.done = false,
    this.now = false,
    this.last = false,
    this.dot = false,
  });
  final String icon, label, value;
  final String? sub, time;
  final bool done, now, last, dot;

  @override
  Widget build(BuildContext context) {
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SizedBox(
            width: dot ? 22 : 38,
            child: Column(
              children: [
                if (dot)
                  Container(
                    width: 14,
                    height: 14,
                    margin: const EdgeInsets.only(top: 2),
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      color: now ? Ek.ink : Ek.accent,
                      border: now ? Border.all(color: Ek.accent, width: 3) : null,
                    ),
                  )
                else
                  Container(
                    width: 34,
                    height: 34,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(shape: BoxShape.circle, color: done ? Ek.accent : Ek.sunken),
                    child: EkIcon(done ? 'check' : icon, size: 16, stroke: done ? 2.6 : null, color: done ? Ek.ink : Ek.accentDark),
                  ),
                if (!last)
                  Expanded(
                    child: Container(width: 2, margin: const EdgeInsets.symmetric(vertical: 3), color: done ? Ek.accent : Ek.line),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Padding(
              padding: EdgeInsets.only(bottom: dot ? 14 : 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (label.isNotEmpty) Text(label, style: const TextStyle(fontSize: 11.5, color: Ek.muted)),
                  Text(
                    value,
                    style: TextStyle(fontSize: dot ? 14 : 14.5, fontWeight: now || !dot ? FontWeight.w700 : FontWeight.w600),
                  ),
                  if (sub != null)
                    Text(
                      sub!,
                      style: const TextStyle(fontSize: 12, color: Ek.accentDark, fontWeight: FontWeight.w600),
                    ),
                ],
              ),
            ),
          ),
          if (time != null)
            Text(
              time!,
              style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: now ? Ek.accentDark : Ek.muted),
            ),
        ],
      ),
    );
  }
}
