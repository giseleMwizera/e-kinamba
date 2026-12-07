import 'package:flutter/material.dart';

import '../app_state.dart';
import '../data/models.dart';
import '../main.dart';
import '../ui/theme.dart';
import 'shell.dart';
import 'track_screen.dart';

/// Notifications: one per booking update, unread only, newest first.
/// Tapping one opens that booking and marks it read; "Mark all as read" slides them away.
Future<void> showNotifications(BuildContext context) {
  final shellContext = context;
  return showEkSheet(context, tall: true, builder: (ctx) => _NotesBody(shellContext: shellContext));
}

class _NotesBody extends StatefulWidget {
  const _NotesBody({required this.shellContext});
  final BuildContext shellContext;

  @override
  State<_NotesBody> createState() => _NotesBodyState();
}

class _NotesBodyState extends State<_NotesBody> {
  final Set<String> _leaving = {};

  Future<void> _markAll(AppState state, List<Note> list) async {
    for (var i = 0; i < list.length; i++) {
      Future.delayed(Duration(milliseconds: 50 * i), () {
        if (mounted) setState(() => _leaving.add(list[i].id));
      });
    }
    await Future.delayed(Duration(milliseconds: 260 + 50 * list.length));
    await state.markRead(list);
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final list = state.unread;
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Padding(
        padding: const EdgeInsets.only(bottom: 14),
        child: Row(children: [
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const Text('Notifications', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
              if (list.isNotEmpty)
                Text('${list.length} new', style: const TextStyle(fontSize: 12.5, color: Ek.accentDark, fontWeight: FontWeight.w600)),
            ]),
          ),
          if (list.isNotEmpty)
            Pressable(
              onTap: () => _markAll(state, list),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(999)),
                child: const Text('Mark all as read', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Ek.accentDark)),
              ),
            ),
          const SizedBox(width: 10),
          const CloseCircle(),
        ]),
      ),
      if (list.isEmpty)
        Padding(
          padding: const EdgeInsets.fromLTRB(10, 30, 10, 20),
          child: Column(children: [
            Container(
              width: 64,
              height: 64,
              alignment: Alignment.center,
              decoration: BoxDecoration(color: Ek.accent, borderRadius: BorderRadius.circular(22)),
              child: const EkIcon('check', size: 30, stroke: 2.6),
            ),
            const SizedBox(height: 14),
            const Text("You're all caught up", style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            const SizedBox(height: 6),
            const SizedBox(
              width: 250,
              child: Text("We'll tell you here when your booking moves on.",
                  textAlign: TextAlign.center, style: TextStyle(fontSize: 13.5, color: Ek.muted)),
            ),
            const SizedBox(height: 16),
            Pressable(
              onTap: () {
                Navigator.of(context).pop();
                Shell.go(widget.shellContext, 1);
              },
              child: const Row(mainAxisSize: MainAxisSize.min, children: [
                Text('See my bookings', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Ek.accentDark)),
                EkIcon('chevron-right', size: 16, color: Ek.accentDark),
              ]),
            ),
          ]),
        )
      else
        for (final n in list)
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: AnimatedSlide(
              offset: _leaving.contains(n.id) ? const Offset(0.15, 0) : Offset.zero,
              duration: const Duration(milliseconds: 250),
              curve: Ek.ease,
              child: AnimatedOpacity(
                opacity: _leaving.contains(n.id) ? 0 : 1,
                duration: const Duration(milliseconds: 250),
                child: _NoteTile(
                  note: n,
                  now: state.now,
                  onTap: () {
                    state.markRead([n]);
                    Navigator.of(context).pop();
                    Navigator.of(widget.shellContext).push(MaterialPageRoute(builder: (_) => TrackScreen(booking: n.booking)));
                  },
                ),
              ),
            ),
          ),
    ]);
  }
}

class _NoteTile extends StatelessWidget {
  const _NoteTile({required this.note, required this.now, required this.onTap});
  final Note note;
  final DateTime now;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final (bg, fg) = switch (note.tone) {
      'done' => (Ek.accent.withValues(alpha: 0.15), Ek.accentDark),
      'off' => (const Color(0xFFFDE8E8), Ek.error),
      _ => (Ek.ink, Ek.accent),
    };
    return Pressable(
      scale: 0.98,
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18), border: Border.all(color: Ek.line)),
        child: Stack(clipBehavior: Clip.none, children: [
          Row(children: [
            IconTile(note.icon, size: 40, iconSize: 20, radius: 14, bg: bg, fg: fg),
            const SizedBox(width: 12),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(note.title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                Text(note.text, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, color: Ek.muted)),
              ]),
            ),
            const SizedBox(width: 8),
            Padding(
              padding: const EdgeInsets.only(top: 18),
              child: Text(agoText(note.at, now), style: const TextStyle(fontSize: 11.5, color: Ek.muted)),
            ),
          ]),
          const Positioned(top: 0, right: -2, child: CircleAvatar(radius: 4, backgroundColor: Ek.accent)),
        ]),
      ),
    );
  }
}
