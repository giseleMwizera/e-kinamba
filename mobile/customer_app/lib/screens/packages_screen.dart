import 'package:flutter/material.dart';

import '../data/models.dart';
import '../data/sample.dart' show kHowSteps;
import '../main.dart';
import '../ui/theme.dart';
import 'book_screen.dart';

/// Packages and prices (GET /api/packages) and How it works, on one page with two tabs.
class PackagesScreen extends StatefulWidget {
  const PackagesScreen({super.key, this.showHow = false});
  final bool showHow;

  @override
  State<PackagesScreen> createState() => _PackagesScreenState();
}

class _PackagesScreenState extends State<PackagesScreen> {
  final _howKey = GlobalKey();
  final _scroll = ScrollController();
  late int _tab = widget.showHow ? 1 : 0;

  @override
  void initState() {
    super.initState();
    if (widget.showHow) WidgetsBinding.instance.addPostFrameCallback((_) => _goTo(1, animate: false));
    _scroll.addListener(() {
      final ctx = _howKey.currentContext;
      if (ctx == null) return;
      final box = ctx.findRenderObject() as RenderBox;
      final y = box.localToGlobal(Offset.zero).dy;
      final t = y < MediaQuery.sizeOf(context).height * 0.5 ? 1 : 0;
      if (t != _tab) setState(() => _tab = t);
    });
  }

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  void _goTo(int i, {bool animate = true}) {
    setState(() => _tab = i);
    if (i == 0) {
      _scroll.animateTo(0, duration: const Duration(milliseconds: 450), curve: Ek.ease);
    } else if (_howKey.currentContext != null) {
      Scrollable.ensureVisible(
        _howKey.currentContext!,
        duration: animate ? const Duration(milliseconds: 450) : Duration.zero,
        curve: Ek.ease,
        alignment: 0.02,
      );
    }
  }

  void _book(WashPackage? p) => Navigator.of(context).push(MaterialPageRoute(builder: (_) => BookScreen(package: p)));

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    return Scaffold(
      backgroundColor: Ek.bg,
      body: Column(
        children: [
          TealHeader(
            child: Column(
              children: [
                HeaderTitle(caption: 'E-KINAMBA', title: 'Packages and prices', onBack: () => Navigator.of(context).maybePop()),
                HeaderTabs(labels: const ['Prices', 'How it works'], index: _tab, onChanged: _goTo),
              ],
            ),
          ),
          Expanded(
            // Built all at once (not lazily) so "How it works" can be scrolled to
            child: SingleChildScrollView(
              controller: _scroll,
              padding: EdgeInsets.fromLTRB(18, 24, 18, 28 + MediaQuery.paddingOf(context).bottom),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(16)),
                    child: Row(
                      children: [
                        const EkIcon('steering-wheel', size: 20, color: Ek.accentDark),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            'Every wash adds ${rwf(kPickupFee)} RWF for pickup and delivery. We bring the car back to you.',
                            style: const TextStyle(fontSize: 13, height: 1.4, color: Ek.text),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),
                  for (final p in state.packages)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 14),
                      child: _PackageCard(p: p, onBook: () => _book(p)),
                    ),
                  const SizedBox(height: 10),
                  Text(
                    'How it works',
                    key: _howKey,
                    style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 4),
                  const Text('Four steps, and you never leave home.', style: TextStyle(fontSize: 13.5, color: Ek.muted)),
                  const SizedBox(height: 16),
                  for (var i = 0; i < kHowSteps.length; i++) _HowStep(n: i + 1, step: kHowSteps[i], last: i == kHowSteps.length - 1),
                  const SizedBox(height: 10),
                  CyanButton('Book a wash', icon: 'plus', full: true, upper: false, onTap: () => _book(null)),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _PackageCard extends StatelessWidget {
  const _PackageCard({required this.p, required this.onBook});
  final WashPackage p;
  final VoidCallback onBook;

  @override
  Widget build(BuildContext context) {
    final dark = p.popular;
    final ink = dark ? Colors.white : Ek.ink;
    final soft = dark ? Colors.white.withValues(alpha: 0.7) : Ek.muted;
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: dark ? null : Colors.white,
        gradient: dark ? Ek.tealGradient : null,
        borderRadius: BorderRadius.circular(26),
        border: dark ? null : Border.all(color: Ek.line),
        boxShadow: dark ? [BoxShadow(color: Ek.ink.withValues(alpha: 0.25), blurRadius: 24, offset: const Offset(0, 12))] : Ek.cardShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              IconTile(p.icon, size: 48, iconSize: 26, bg: dark ? Colors.white.withValues(alpha: 0.1) : null, fg: dark ? Ek.accent : null),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Flexible(
                          child: Text(
                            p.name,
                            style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: ink),
                          ),
                        ),
                        if (dark) ...[
                          const SizedBox(width: 8),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(color: Ek.accent, borderRadius: BorderRadius.circular(999)),
                            child: const Text(
                              'Popular',
                              style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Ek.ink),
                            ),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 3),
                    Text(p.description, style: TextStyle(fontSize: 12.5, height: 1.4, color: soft)),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          for (final f in p.features)
            Padding(
              padding: const EdgeInsets.only(bottom: 7),
              child: Row(
                children: [
                  Container(
                    width: 18,
                    height: 18,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(shape: BoxShape.circle, color: dark ? Ek.accent : Ek.sunken),
                    child: EkIcon('check', size: 11, stroke: 3, color: dark ? Ek.ink : Ek.accentDark),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(f, style: TextStyle(fontSize: 13.5, color: dark ? Colors.white : Ek.text)),
                  ),
                ],
              ),
            ),
          const SizedBox(height: 4),
          Row(
            children: [
              EkIcon('clock', size: 15, color: soft),
              const SizedBox(width: 5),
              Text(p.washTime, style: TextStyle(fontSize: 12.5, color: soft)),
              const SizedBox(width: 12),
              EkIcon('steering-wheel', size: 15, color: soft),
              const SizedBox(width: 5),
              Text('+ ${rwf(kPickupFee)} pickup', style: TextStyle(fontSize: 12.5, color: soft)),
            ],
          ),
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 14),
            child: DashedLine(color: dark ? Colors.white.withValues(alpha: 0.2) : Ek.line),
          ),
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text.rich(
                      TextSpan(
                        children: [
                          TextSpan(text: rwf(p.price)),
                          TextSpan(
                            text: ' RWF',
                            style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: soft),
                          ),
                        ],
                      ),
                      style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: ink),
                    ),
                    Text('${rwf(p.price + kPickupFee)} RWF with pickup', style: TextStyle(fontSize: 11.5, color: soft)),
                  ],
                ),
              ),
              CyanButton('Book', iconRight: 'arrow-right', upper: false, height: 46, onTap: onBook),
            ],
          ),
        ],
      ),
    );
  }
}

class _HowStep extends StatelessWidget {
  const _HowStep({required this.n, required this.step, required this.last});
  final int n;
  final (String, String, String) step;
  final bool last;

  @override
  Widget build(BuildContext context) {
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Column(
            children: [
              Stack(
                clipBehavior: Clip.none,
                children: [
                  IconTile(step.$3, size: 50, iconSize: 26, dark: true),
                  Positioned(
                    right: -6,
                    top: -6,
                    child: Container(
                      width: 22,
                      height: 22,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: Ek.accent,
                        border: Border.all(color: Ek.bg, width: 2),
                      ),
                      child: Text(
                        '$n',
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Ek.ink),
                      ),
                    ),
                  ),
                ],
              ),
              if (!last)
                Expanded(
                  child: Container(width: 2, margin: const EdgeInsets.symmetric(vertical: 6), color: Ek.line),
                ),
            ],
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(top: 4, bottom: 20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(step.$1, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 3),
                  Text(step.$2, style: const TextStyle(fontSize: 13.5, height: 1.45, color: Ek.text)),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
