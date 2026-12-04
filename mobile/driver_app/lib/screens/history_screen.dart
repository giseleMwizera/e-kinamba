import 'package:flutter/material.dart';

import '../data/models.dart';
import '../main.dart';
import '../ui/theme.dart';
import '../ui/trip_steps.dart';
import 'jobs_screen.dart';

/// History: finished jobs, newest first, grouped by day.
class HistoryScreen extends StatelessWidget {
  const HistoryScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final done = state.done;
    final now = state.now;
    final groups = <String, List<Job>>{};
    for (final j in done) {
      final d = j.scheduledAt ?? j.createdAt;
      final diff = DateTime(now.year, now.month, now.day).difference(DateTime(d.year, d.month, d.day)).inDays;
      final key = diff == 0 ? 'Today' : (diff == 1 ? 'Yesterday' : '${weekday(d)} ${dayMonth(d)}');
      groups.putIfAbsent(key, () => []).add(j);
    }

    return RefreshIndicator(
      color: Ek.accentDark,
      onRefresh: state.refresh,
      child: ListView(
        padding: EdgeInsets.zero,
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          TealHeader(
            child: HeaderTitle(
              caption: '${done.where((j) => j.isDone).length} jobs delivered',
              title: 'History',
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 20, 16, 130),
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              if (done.isEmpty)
                const Padding(
                  padding: EdgeInsets.only(top: 30),
                  child: Column(children: [
                    IconTile('clock', size: 72, iconSize: 34, radius: 24),
                    SizedBox(height: 16),
                    Text('No finished jobs yet', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                    SizedBox(height: 6),
                    Text('Jobs you deliver show here.', style: TextStyle(fontSize: 13.5, color: Ek.text)),
                  ]),
                ),
              for (final e in groups.entries) ...[
                SectionHead(e.key, note: '${e.value.length} ${e.value.length == 1 ? 'job' : 'jobs'}'),
                for (final j in e.value)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: Pressable(
                      onTap: () => JobsScreen.open(context, j),
                      scale: 0.99,
                      child: EkCard(
                        padding: const EdgeInsets.all(14),
                        child: Row(children: [
                          IconTile(j.isDone ? 'check' : 'close', size: 44, iconSize: 22, radius: 14,
                              bg: j.isDone ? const Color(0xFFDDF4E4) : const Color(0xFFFDECEC), fg: j.isDone ? Ek.ok : Ek.error),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                              Text(j.customerName, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                              Text('${j.packageName} · ${j.car}', style: const TextStyle(fontSize: 12.5, color: Ek.muted)),
                              const SizedBox(height: 4),
                              Text(
                                j.isDone
                                    ? 'Delivered ${j.history['delivered'] ?? ''}'.trim()
                                    : 'Cancelled',
                                style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: j.isDone ? Ek.ok : Ek.error),
                              ),
                            ]),
                          ),
                          Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
                            Plate(j.plate, small: true),
                            const SizedBox(height: 6),
                            Text('#${j.shortRef}', style: const TextStyle(fontSize: 11.5, color: Ek.muted)),
                          ]),
                        ]),
                      ),
                    ),
                  ),
                const SizedBox(height: 10),
              ],
            ]),
          ),
        ],
      ),
    );
  }
}
