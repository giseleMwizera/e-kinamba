import 'package:flutter/material.dart';

import '../data/models.dart';
import 'theme.dart';

/// Five steps joined by a line: done steps amber with a tick, the current one dark with a pulsing ring.
class TripSteps extends StatefulWidget {
  const TripSteps({super.key, required this.now});
  final int now; // index of the current step (-1 = cancelled)

  @override
  State<TripSteps> createState() => _TripStepsState();
}

class _TripStepsState extends State<TripSteps> with SingleTickerProviderStateMixin {
  late final AnimationController _ring = AnimationController(vsync: this, duration: const Duration(seconds: 2))..repeat();

  @override
  void dispose() {
    _ring.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(builder: (context, c) {
      final w = c.maxWidth / kDriveSteps.length;
      return Stack(children: [
        // Track and filled part
        Positioned(
          left: w / 2,
          right: w / 2,
          top: 17,
          child: Container(height: 3, decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(3))),
        ),
        if (widget.now > 0)
          Positioned(
            left: w / 2,
            width: w * widget.now,
            top: 17,
            child: Container(height: 3, color: Ek.accent),
          ),
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          for (var i = 0; i < kDriveSteps.length; i++)
            SizedBox(
              width: w,
              child: Column(children: [
                AnimatedBuilder(
                  animation: _ring,
                  builder: (_, child) {
                    final t = (1 - (2 * _ring.value - 1).abs()); // 0 → 1 → 0
                    return Container(
                      width: 36,
                      height: 36,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: i < widget.now ? Ek.accent : (i == widget.now ? Ek.ink : Ek.sunken),
                        border: Border.all(color: Colors.white, width: 3),
                        boxShadow: i == widget.now
                            ? [BoxShadow(color: Ek.accent.withValues(alpha: 0.25 - 0.13 * t), spreadRadius: 4 + 3 * t)]
                            : null,
                      ),
                      child: child,
                    );
                  },
                  child: EkIcon(
                    i < widget.now ? 'check' : kDriveSteps[i].icon,
                    size: 17,
                    stroke: i < widget.now ? 2.4 : null,
                    color: i < widget.now ? Ek.ink : (i == widget.now ? Ek.accent : Ek.grey),
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  kDriveSteps[i].label,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 10.5,
                    height: 1.2,
                    color: i == widget.now ? Ek.ink : Ek.muted,
                    fontWeight: i == widget.now ? FontWeight.w700 : FontWeight.w400,
                  ),
                ),
              ]),
            ),
        ]),
      ]);
    });
  }
}

/// "● LIVE" tag with a blinking dot.
class LiveTag extends StatefulWidget {
  const LiveTag({super.key, this.onDark = false});
  final bool onDark;

  @override
  State<LiveTag> createState() => _LiveTagState();
}

class _LiveTagState extends State<LiveTag> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 1600))..repeat();

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(color: widget.onDark ? Colors.white.withValues(alpha: 0.12) : Ek.accent.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(999)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        AnimatedBuilder(
          animation: _c,
          builder: (_, _) => Opacity(
            opacity: 1 - 0.7 * (1 - (2 * _c.value - 1).abs()),
            child: const CircleAvatar(radius: 3.5, backgroundColor: Ek.accent),
          ),
        ),
        const SizedBox(width: 6),
        Text('LIVE', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: widget.onDark ? Ek.accent : Ek.accentDark, letterSpacing: 0.7)),
      ]),
    );
  }
}

/// Number plate look.
class Plate extends StatelessWidget {
  const Plate(this.text, {super.key, this.small = false});
  final String text;
  final bool small;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: small ? 8 : 10, vertical: small ? 4 : 6),
      decoration: BoxDecoration(color: Ek.bg, borderRadius: BorderRadius.circular(10), border: Border.all(color: Ek.ink, width: 2)),
      child: Text(text,
          style: TextStyle(fontSize: small ? 11.5 : 13, fontWeight: FontWeight.w800, letterSpacing: 0.8, color: Ek.ink)),
    );
  }
}
