import 'package:flutter/material.dart';

import '../ui/theme.dart';
import 'bookings_screen.dart';
import 'cars_screen.dart';
import 'home_screen.dart';
import 'profile_screen.dart';

/// The four tabs with the floating tab bar. The open tab rises in a cyan circle on a white bump;
/// switching glides the circle across and slides the page in from that side.
class Shell extends StatefulWidget {
  const Shell({super.key});

  /// Switch tab from anywhere inside the shell (e.g. Home → "See all" → Bookings, Past).
  static void go(BuildContext context, int tab, {bool past = false, bool addCar = false}) =>
      context.findAncestorStateOfType<_ShellState>()?._go(tab, past: past, addCar: addCar);

  @override
  State<Shell> createState() => _ShellState();
}

class _ShellState extends State<Shell> {
  int _tab = 0, _from = 0;
  bool _past = false, _addCar = false;

  void _go(int i, {bool past = false, bool addCar = false}) {
    setState(() {
      _from = _tab;
      _tab = i;
      _past = past;
      _addCar = addCar;
    });
  }

  Widget _page(int i) => switch (i) {
        0 => const HomeScreen(),
        1 => BookingsScreen(startPast: _past),
        2 => CarsScreen(openAdd: _addCar),
        _ => const ProfileScreen(),
      };

  @override
  Widget build(BuildContext context) {
    final right = _tab >= _from;
    return PopScope(
      canPop: _tab == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _go(0);
      },
      child: Scaffold(
        backgroundColor: Ek.bg,
        extendBody: true,
        body: AnimatedSwitcher(
          duration: const Duration(milliseconds: 380),
          switchInCurve: Ek.ease,
          switchOutCurve: Ek.ease,
          layoutBuilder: (current, previous) => Stack(children: [...previous, ?current]),
          transitionBuilder: (child, anim) {
            final incoming = child.key == ValueKey(_tab);
            final dx = (incoming ? 1 : -1) * (right ? 0.12 : -0.12);
            return FadeTransition(
              opacity: anim,
              child: SlideTransition(
                position: Tween(begin: Offset(dx, 0), end: Offset.zero).animate(anim),
                child: child,
              ),
            );
          },
          child: KeyedSubtree(key: ValueKey(_tab), child: _page(_tab)),
        ),
        bottomNavigationBar: TabBarFloating(index: _tab, onTap: (i) => i == _tab ? null : _go(i)),
      ),
    );
  }
}

class TabBarFloating extends StatelessWidget {
  const TabBarFloating({super.key, required this.index, required this.onTap});
  final int index;
  final ValueChanged<int> onTap;

  static const _tabs = [('Home', 'home'), ('Bookings', 'calendar'), ('My cars', 'car'), ('Profile', 'user')];

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.paddingOf(context).bottom;
    return Padding(
      padding: EdgeInsets.fromLTRB(14, 0, 14, 14 + bottom),
      child: Center(
        heightFactor: 1,
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 452),
          child: SizedBox(
            height: 66 + 40,
            child: LayoutBuilder(builder: (context, c) {
              final w = (c.maxWidth - 12) / 4;
              return TweenAnimationBuilder<double>(
                tween: Tween(end: 6 + w * (index + 0.5)),
                duration: const Duration(milliseconds: 420),
                curve: Ek.ease,
                builder: (context, cx, _) => Stack(clipBehavior: Clip.none, children: [
                  // The white bar with its bump, one shape with one shadow
                  Positioned.fill(child: CustomPaint(painter: _BarPainter(cx))),
                  // Tabs
                  Positioned(
                    left: 6,
                    right: 6,
                    bottom: 9,
                    child: Row(children: [
                      for (var i = 0; i < 4; i++)
                        Expanded(
                          child: GestureDetector(
                            behavior: HitTestBehavior.opaque,
                            onTap: () => onTap(i),
                            child: SizedBox(
                              height: 60,
                              child: Column(mainAxisAlignment: MainAxisAlignment.end, children: [
                                AnimatedOpacity(
                                  opacity: i == index ? 0 : 1,
                                  duration: const Duration(milliseconds: 200),
                                  child: EkIcon(_tabs[i].$2, size: 22, color: const Color(0xFF8FA3A9)),
                                ),
                                const SizedBox(height: 4),
                                Text(_tabs[i].$1,
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: i == index ? FontWeight.w700 : FontWeight.w600,
                                      color: i == index ? Ek.ink : const Color(0xFF8FA3A9),
                                    )),
                              ]),
                            ),
                          ),
                        ),
                    ]),
                  ),
                  // The raised cyan circle
                  Positioned(
                    left: cx - 26,
                    top: 39 - 26, // same centre as the bump
                    child: IgnorePointer(
                      child: Container(
                        width: 52,
                        height: 52,
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: Ek.accent,
                          boxShadow: [BoxShadow(color: Ek.accent.withValues(alpha: 0.4), blurRadius: 12, offset: const Offset(0, 6))],
                        ),
                        child: AnimatedSwitcher(
                          duration: const Duration(milliseconds: 250),
                          transitionBuilder: (child, a) => ScaleTransition(scale: a, child: FadeTransition(opacity: a, child: child)),
                          child: EkIcon(_tabs[index].$2, key: ValueKey(index), size: 22, color: Ek.ink, stroke: 2),
                        ),
                      ),
                    ),
                  ),
                ]),
              );
            }),
          ),
        ),
      ),
    );
  }
}

class _BarPainter extends CustomPainter {
  _BarPainter(this.cx);
  final double cx;

  @override
  void paint(Canvas canvas, Size size) {
    final bar = Path()..addRRect(RRect.fromLTRBR(0, 40, size.width, size.height, const Radius.circular(24)));
    final bump = Path()..addOval(Rect.fromCircle(center: Offset(cx, 40 - 40 + 35 + 4), radius: 35));
    final shape = Path.combine(PathOperation.union, bar, bump);
    canvas.drawShadow(shape.shift(const Offset(0, 2)), Ek.ink.withValues(alpha: 0.5), 10, false);
    canvas.drawPath(shape, Paint()..color = Colors.white);
  }

  @override
  bool shouldRepaint(_BarPainter old) => old.cx != cx;
}
