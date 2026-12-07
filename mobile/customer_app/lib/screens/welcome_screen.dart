import 'dart:async';

import 'package:flutter/material.dart';

import '../main.dart';
import '../ui/logo.dart';
import '../ui/theme.dart';

/// First screen of the app: logo and Skip on the curved soft-cyan panel with the foamy car,
/// then a headline per step (changes by itself, by swiping or with the dots) and Get Started.
/// Skip and Get Started both open Login (which links to Create an account).
class WelcomeScreen extends StatefulWidget {
  const WelcomeScreen({super.key});

  @override
  State<WelcomeScreen> createState() => _WelcomeScreenState();
}

class _WelcomeScreenState extends State<WelcomeScreen> {
  static const _slides = [
    ('Car wash, ', 'at home', 'Book from your phone, we do the rest.'),
    ('We ', 'pick it up', 'A verified driver collects your car.'),
    ('Track it ', 'live', 'Picked up, washed, on its way back.'),
    ('Back, ', 'shining', 'Delivered clean. Pay by MoMo or card.'),
  ];
  int _i = 0;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _start();
  }

  void _start() {
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(milliseconds: 4500), (_) => setState(() => _i = (_i + 1) % _slides.length));
  }

  void _show(int i) {
    setState(() => _i = (i + _slides.length) % _slides.length);
    _start();
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.read(context);
    final pad = MediaQuery.paddingOf(context);
    final s = _slides[_i];
    return Scaffold(
      backgroundColor: Ek.surface,
      body: Column(children: [
        // Curved soft-cyan panel: logo, Skip and the car
        Expanded(
          child: ClipPath(
            clipper: _CurveClipper(),
            child: Container(
              decoration: const BoxDecoration(
                gradient: RadialGradient(
                  center: Alignment(0, 0.16),
                  radius: 0.9,
                  colors: [Colors.white, Color(0xFFF4FBFD), Color(0xFFD6F3FA), Color(0xFFC4EDF7)],
                  stops: [0, 0.38, 0.75, 1],
                ),
              ),
              padding: EdgeInsets.only(top: pad.top + 18),
              child: Column(children: [
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 22),
                  child: Row(children: [
                    const EkLogo(),
                    const Spacer(),
                    Pressable(
                      onTap: state.finishWelcome,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.75),
                          borderRadius: BorderRadius.circular(999),
                          boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.06), blurRadius: 10, offset: const Offset(0, 2))],
                        ),
                        child: const Text('Skip', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w600)),
                      ),
                    ),
                  ]),
                ),
                Expanded(
                  child: Padding(
                    padding: const EdgeInsets.only(bottom: 44, top: 6),
                    child: TweenAnimationBuilder<double>(
                      tween: Tween(begin: 0, end: 1),
                      duration: const Duration(milliseconds: 900),
                      curve: Ek.ease,
                      builder: (_, v, child) => Opacity(
                        opacity: v,
                        child: Transform.translate(offset: Offset(-24 * (1 - v), 0), child: Transform.scale(scale: 0.96 + 0.04 * v, child: child)),
                      ),
                      child: ShaderMask(
                        // soft edges, no box
                        shaderCallback: (r) => const RadialGradient(
                          radius: 0.62,
                          colors: [Colors.black, Colors.black, Colors.transparent],
                          stops: [0, 0.52, 1],
                        ).createShader(r),
                        blendMode: BlendMode.dstIn,
                        child: OverflowBox(
                          maxWidth: MediaQuery.sizeOf(context).width * 1.18,
                          child: Image.asset('assets/img/car-wash.jpg', fit: BoxFit.contain),
                        ),
                      ),
                    ),
                  ),
                ),
              ]),
            ),
          ),
        ),

        // Headline, dots, Get Started
        GestureDetector(
          onHorizontalDragEnd: (d) {
            final v = d.primaryVelocity ?? 0;
            if (v < -200) _show(_i + 1);
            if (v > 200) _show(_i - 1);
          },
          child: Padding(
            padding: EdgeInsets.fromLTRB(22, 4, 22, (pad.bottom > 22 ? pad.bottom : 22)),
            child: Column(children: [
              AnimatedSwitcher(
                duration: const Duration(milliseconds: 600),
                switchInCurve: Ek.ease,
                transitionBuilder: (child, a) => FadeTransition(
                  opacity: a,
                  child: SlideTransition(position: Tween(begin: const Offset(0, 0.2), end: Offset.zero).animate(a), child: child),
                ),
                child: Column(key: ValueKey(_i), children: [
                  FittedBox(
                    fit: BoxFit.scaleDown,
                    child: Text.rich(
                      TextSpan(children: [TextSpan(text: s.$1), TextSpan(text: s.$2, style: const TextStyle(color: Ek.accent))]),
                      style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w700, letterSpacing: -0.8, height: 1.2),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(s.$3, style: const TextStyle(fontSize: 15, color: Ek.text, height: 1.5)),
                ]),
              ),
              const SizedBox(height: 20),
              Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                for (var i = 0; i < _slides.length; i++)
                  GestureDetector(
                    onTap: () => _show(i),
                    child: SizedBox(
                      width: 26,
                      height: 22,
                      child: Center(
                        child: AnimatedContainer(
                          duration: const Duration(milliseconds: 250),
                          width: i == _i ? 10 : 8,
                          height: i == _i ? 10 : 8,
                          decoration: BoxDecoration(shape: BoxShape.circle, color: i == _i ? Ek.accent : Ek.ink.withValues(alpha: 0.18)),
                        ),
                      ),
                    ),
                  ),
              ]),
              const SizedBox(height: 20),
              Pressable(
                onTap: state.finishWelcome,
                scale: 0.98,
                child: Container(
                  height: 56,
                  decoration: BoxDecoration(color: Ek.accent, borderRadius: BorderRadius.circular(999)),
                  child: const Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                    Text('Get Started', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                    SizedBox(width: 10),
                    EkIcon('arrow-right', size: 18),
                  ]),
                ),
              ),
            ]),
          ),
        ),
      ]),
    );
  }
}

/// Curved bottom edge of the panel (higher on the right, like the website).
class _CurveClipper extends CustomClipper<Path> {
  @override
  Path getClip(Size s) => Path()
    ..lineTo(s.width, 0)
    ..lineTo(s.width, s.height * 0.74)
    ..quadraticBezierTo(s.width * 0.55, s.height * 1.0, 0, s.height * 0.90)
    ..close();

  @override
  bool shouldReclip(covariant CustomClipper<Path> oldClipper) => false;
}
