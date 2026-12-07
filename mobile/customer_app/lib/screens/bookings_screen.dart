import 'package:flutter/material.dart';

import '../data/models.dart';
import '../main.dart';
import '../ui/theme.dart';
import 'book_screen.dart';
import 'track_screen.dart';

/// My bookings: Active and Past (GET /api/bookings). Each card opens the booking.
class BookingsScreen extends StatefulWidget {
  const BookingsScreen({super.key, this.startPast = false});
  final bool startPast;

  @override
  State<BookingsScreen> createState() => _BookingsScreenState();
}

class _BookingsScreenState extends State<BookingsScreen> {
  late int _tab = widget.startPast ? 1 : 0;

  @override
  void didUpdateWidget(BookingsScreen old) {
    super.didUpdateWidget(old);
    if (old.startPast != widget.startPast) _tab = widget.startPast ? 1 : 0;
  }

  void _book() => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const BookScreen()));

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final active = state.bookings.where((b) => b.isActive).toList();
    final past = state.bookings.where((b) => !b.isActive).toList();
    final list = _tab == 0 ? active : past;
    final icons = {for (final p in state.packages) p.name: p.icon};

    return RefreshIndicator(
      color: Ek.accentDark,
      onRefresh: state.refresh,
      child: ListView(
        padding: EdgeInsets.zero,
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          TealHeader(
            child: Column(
              children: [
                HeaderTitle(
                  caption: '${state.bookings.length} bookings',
                  title: 'My bookings',
                  trailing: Pressable(
                    onTap: _book,
                    child: Container(
                      width: 44,
                      height: 44,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(shape: BoxShape.circle, color: Ek.accent, boxShadow: Ek.accentShadow),
                      child: const EkIcon('plus', size: 20, color: Ek.ink, stroke: 2.4),
                    ),
                  ),
                ),
                HeaderTabs(
                  labels: const ['Active', 'Past'],
                  counts: [active.length, past.length],
                  index: _tab,
                  onChanged: (i) => setState(() => _tab = i),
                ),
              ],
            ),
          ),
          AnimatedSwitcher(
            duration: const Duration(milliseconds: 260),
            child: Padding(
              key: ValueKey(_tab),
              padding: const EdgeInsets.fromLTRB(18, 24, 18, 130),
              child: list.isEmpty
                  ? _Empty(past: _tab == 1, onBook: _book)
                  : Column(
                      children: [
                        for (final b in list)
                          Padding(
                            padding: const EdgeInsets.only(bottom: 12),
                            child: _BookingCard(
                              b: b,
                              icon: icons[b.packageName] ?? 'car',
                              now: state.now,
                              onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => TrackScreen(booking: b))),
                            ),
                          ),
                      ],
                    ),
            ),
          ),
        ],
      ),
    );
  }
}

class _BookingCard extends StatelessWidget {
  const _BookingCard({required this.b, required this.icon, required this.now, required this.onTap});
  final Booking b;
  final String icon;
  final DateTime now;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final (pill, tone) = switch (b) {
      _ when b.status == 'cancelled' => ('Cancelled', 'off'),
      _ when !b.isActive => ('Completed', 'done'),
      _ when b.driver == null => (b.scheduledAt != null ? 'Booked' : 'Finding driver', 'wait'),
      _ => ('In progress', 'live'),
    };
    final step = stepIndex(b.status);
    final live = tone == 'live' || tone == 'wait';
    return Pressable(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(24),
          border: Border.all(color: tone == 'live' ? Ek.accent.withValues(alpha: 0.5) : Ek.line),
          boxShadow: Ek.cardShadow,
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                IconTile(icon, size: 44, iconSize: 22, radius: 14, dark: tone == 'live'),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(b.packageName, style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                      Text('#${b.shortRef}', style: const TextStyle(fontSize: 12, color: Ek.muted)),
                    ],
                  ),
                ),
                _Pill(pill, tone),
              ],
            ),
            if (live) ...[
              const SizedBox(height: 14),
              Row(
                children: [
                  for (var i = 0; i < kSteps.length; i++) ...[
                    if (i > 0) const SizedBox(width: 4),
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
              Text(kStatusText[b.status]?.$1 ?? '', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
            ],
            const SizedBox(height: 12),
            Row(
              children: [
                const EkIcon('calendar', size: 16, color: Ek.accentDark),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    b.scheduledAt != null ? whenText(b.scheduledAt, now) : '${dayMonth(b.createdAt)}, ${hm(b.createdAt)}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 12.5, color: Ek.text),
                  ),
                ),
                const SizedBox(width: 10),
                const EkIcon('car', size: 16, color: Ek.accentDark),
                const SizedBox(width: 6),
                Flexible(
                  child: Text(
                    '${b.car.model} · ${b.car.plate}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 12.5, color: Ek.text),
                  ),
                ),
              ],
            ),
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 12),
              child: DashedLine(color: Ek.line),
            ),
            Row(
              children: [
                Text('${rwf(b.total)} RWF', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                if (b.paymentStatus == 'refunded') ...[
                  const SizedBox(width: 8),
                  const Text(
                    'Refunded',
                    style: TextStyle(fontSize: 12, fontStyle: FontStyle.italic, color: Ek.muted),
                  ),
                ],
                const Spacer(),
                Text(
                  tone == 'live' ? 'Track' : 'Details',
                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Ek.accentDark),
                ),
                const EkIcon('chevron-right', size: 16, color: Ek.accentDark),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _Pill extends StatelessWidget {
  const _Pill(this.text, this.tone);
  final String text, tone;

  @override
  Widget build(BuildContext context) {
    final (bg, fg) = switch (tone) {
      'live' => (Ek.accent.withValues(alpha: 0.14), Ek.accentDark),
      'wait' => (const Color(0xFFFFF1D6), const Color(0xFF8A5A00)),
      'done' => (const Color(0xFFDDF4E4), const Color(0xFF1E6B3E)),
      _ => (const Color(0xFFFDECEC), Ek.error),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(999)),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (tone == 'live') ...[const CircleAvatar(radius: 3.5, backgroundColor: Ek.accent), const SizedBox(width: 6)],
          Text(
            text,
            style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: fg),
          ),
        ],
      ),
    );
  }
}

class _Empty extends StatelessWidget {
  const _Empty({required this.past, required this.onBook});
  final bool past;
  final VoidCallback onBook;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 40),
      child: Column(
        children: [
          const IconTile('calendar', size: 72, iconSize: 34, radius: 24),
          const SizedBox(height: 16),
          Text(past ? 'No washes yet' : 'Nothing booked right now', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
          const SizedBox(height: 6),
          const Text(
            'Book a wash and we pick up your car, wash it and bring it back.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 13.5, height: 1.4, color: Ek.text),
          ),
          const SizedBox(height: 18),
          CyanButton('Book a wash', icon: 'plus', upper: false, onTap: onBook),
        ],
      ),
    );
  }
}
