import 'package:flutter/cupertino.dart' show CupertinoPageTransitionsBuilder;
import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:google_fonts/google_fonts.dart';

import 'icons.g.dart';

/// E-KINAMBA colours: the same cyan family as the customer app and the website
/// (web/assets/css/style.css :root). The driver app used cyan until 2026-12-07; the PM asked for one look.
class Ek {
  static const bg = Color(0xFFEFFBFE); // page
  static const surface = Color(0xFFF7FDFF);
  static const carBg = Color(0xFFF6FBFE); // the car photo's backdrop
  static const sunken = Color(0xFFDFF5FA); // soft tiles, tracks
  static const ink = Color(0xFF00262E); // headings, dark buttons
  static const text = Color(0xFF3F6169); // paragraphs
  static const muted = Color(0xFF6B8A92); // secondary text
  static const line = Color(0xFFCDEAF2); // hairlines, card borders
  static const accent = Color(0xFF00BFE0); // cyan
  static const accentDark = Color(0xFF007D93); // darker cyan (icons on soft tiles, links)
  static const teal = Color(0xFF0A5F70); // dark teal (header gradient)
  static const error = Color(0xFFC62828);
  static const ok = Color(0xFF1E6B3E);
  static const grey = Color(0xFF9BB3B9);

  static const ease = Cubic(0.4, 0, 0.2, 1);

  /// Dark teal with a cyan glow (headers, current job).
  static const tealGradient = LinearGradient(
    begin: Alignment(-0.6, -1),
    end: Alignment(0.6, 1),
    colors: [teal, ink],
    stops: [0, 0.75],
  );

  static List<BoxShadow> cardShadow = [
    BoxShadow(color: ink.withValues(alpha: 0.06), blurRadius: 24, offset: const Offset(0, 8)),
  ];
  static List<BoxShadow> accentShadow = [
    BoxShadow(color: accent.withValues(alpha: 0.35), blurRadius: 18, offset: const Offset(0, 8)),
  ];
}

ThemeData ekTheme() {
  final base = ThemeData(
    useMaterial3: true,
    // google_fonts 9 builds on package:material_ui, so take only the family name from it
    fontFamily: GoogleFonts.inter().fontFamily,
    colorScheme: ColorScheme.fromSeed(seedColor: Ek.accent, primary: Ek.accent, onPrimary: Ek.ink, surface: Ek.bg),
    scaffoldBackgroundColor: Ek.bg,
    splashFactory: InkSparkle.splashFactory,
  );
  return base.copyWith(
    textTheme: base.textTheme.apply(bodyColor: Ek.ink, displayColor: Ek.ink),
    textSelectionTheme: const TextSelectionThemeData(cursorColor: Ek.accentDark, selectionColor: Color(0x5500BFE0)),
    pageTransitionsTheme: const PageTransitionsTheme(builders: {
      TargetPlatform.android: CupertinoPageTransitionsBuilder(),
      TargetPlatform.iOS: CupertinoPageTransitionsBuilder(),
    }),
  );
}

/// One of the website's line icons, in [color].
class EkIcon extends StatelessWidget {
  const EkIcon(this.name, {super.key, this.size = 22, this.color, this.stroke});
  final String name;
  final double size;
  final Color? color;
  final double? stroke; // e.g. 2.2 for bolder ticks

  @override
  Widget build(BuildContext context) {
    var svg = kIconSvg[name] ?? kIconSvg['close']!;
    if (stroke != null) svg = svg.replaceFirst(RegExp(r'stroke-width="[\d.]+"'), 'stroke-width="$stroke"');
    final c = color ?? IconTheme.of(context).color ?? Ek.ink;
    return SvgPicture.string(svg, width: size, height: size, theme: SvgTheme(currentColor: c));
  }
}

/// 15000 → "15,000"
String rwf(num n) {
  final s = n.round().toString();
  final b = StringBuffer();
  for (var i = 0; i < s.length; i++) {
    if (i > 0 && (s.length - i) % 3 == 0) b.write(',');
    b.write(s[i]);
  }
  return b.toString();
}

String initials(String name) {
  final parts = name.trim().split(RegExp(r'\s+')).where((p) => p.isNotEmpty).toList();
  if (parts.isEmpty) return '?';
  return (parts.first[0] + (parts.length > 1 ? parts.last[0] : '')).toUpperCase();
}

/// Tap with a small press-down (the web's :active scale 0.97).
class Pressable extends StatefulWidget {
  const Pressable({super.key, required this.child, this.onTap, this.scale = 0.97});
  final Widget child;
  final VoidCallback? onTap;
  final double scale;

  @override
  State<Pressable> createState() => _PressableState();
}

class _PressableState extends State<Pressable> {
  bool _down = false;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTapDown: widget.onTap == null ? null : (_) => setState(() => _down = true),
      onTapCancel: () => setState(() => _down = false),
      onTapUp: (_) => setState(() => _down = false),
      onTap: widget.onTap,
      child: AnimatedScale(
        scale: _down ? widget.scale : 1,
        duration: const Duration(milliseconds: 150),
        curve: Ek.ease,
        child: widget.child,
      ),
    );
  }
}

/// White card with a hairline border and a soft shadow.
class EkCard extends StatelessWidget {
  const EkCard({super.key, required this.child, this.padding = const EdgeInsets.all(16), this.radius = 24, this.color = Colors.white});
  final Widget child;
  final EdgeInsetsGeometry padding;
  final double radius;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: padding,
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(radius),
        boxShadow: Ek.cardShadow,
      ),
      child: child,
    );
  }
}

/// Rounded square with an icon (soft cyan, or dark teal).
class IconTile extends StatelessWidget {
  const IconTile(this.icon, {super.key, this.size = 46, this.iconSize = 24, this.dark = false, this.radius = 16, this.bg, this.fg});
  final String icon;
  final double size, iconSize, radius;
  final bool dark;
  final Color? bg, fg;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: dark ? null : (bg ?? Ek.sunken),
        gradient: dark ? Ek.tealGradient : null,
        borderRadius: BorderRadius.circular(radius),
      ),
      child: EkIcon(icon, size: iconSize, color: fg ?? (dark ? Ek.accent : Ek.accentDark)),
    );
  }
}

/// "In progress ........ Track >"
class SectionHead extends StatelessWidget {
  const SectionHead(this.title, {super.key, this.action, this.actionIcon, this.onAction, this.note, this.leadingIcon = false});
  final String title;
  final String? action, note, actionIcon;
  final VoidCallback? onAction;
  final bool leadingIcon;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        children: [
          Expanded(child: Text(title, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700, color: Ek.ink))),
          if (note != null) Text(note!, style: const TextStyle(fontSize: 12, color: Ek.muted)),
          if (action != null)
            Pressable(
              onTap: onAction,
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                if (leadingIcon) EkIcon(actionIcon ?? 'plus', size: 16, color: Ek.accentDark),
                Text(action!, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Ek.accentDark)),
                if (!leadingIcon) const EkIcon('chevron-right', size: 16, color: Ek.accentDark),
              ]),
            ),
        ],
      ),
    );
  }
}

/// Big cyan button (uppercase), optional icon on the left or right.
class CyanButton extends StatelessWidget {
  const CyanButton(this.label, {super.key, this.onTap, this.icon, this.iconRight, this.full = false, this.busy = false, this.upper = true, this.height = 52});
  final String label;
  final VoidCallback? onTap;
  final String? icon, iconRight;
  final bool full, busy, upper;
  final double height;

  @override
  Widget build(BuildContext context) {
    final child = Container(
      height: height,
      width: full ? double.infinity : null,
      padding: const EdgeInsets.symmetric(horizontal: 20),
      decoration: BoxDecoration(color: Ek.accent, borderRadius: BorderRadius.circular(18), boxShadow: Ek.accentShadow),
      child: Row(
        mainAxisSize: full ? MainAxisSize.max : MainAxisSize.min,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          if (busy)
            const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2.4, color: Ek.ink))
          else if (icon != null)
            EkIcon(icon!, size: 18, color: Ek.ink, stroke: 2.2),
          if (busy || icon != null) const SizedBox(width: 8),
          Flexible(
            child: Text(
              upper ? label.toUpperCase() : label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, letterSpacing: upper ? 0.3 : 0, color: Ek.ink),
            ),
          ),
          if (iconRight != null) ...[const SizedBox(width: 8), EkIcon(iconRight!, size: 18, color: Ek.ink, stroke: 2.2)],
        ],
      ),
    );
    return Pressable(onTap: busy ? null : onTap, child: child);
  }
}

/// Dark header with an cyan glow and rounded bottom (Book a wash, Bookings, Track, ...).
class TealHeader extends StatelessWidget {
  const TealHeader({super.key, required this.child, this.radius = 28});
  final Widget child;
  final double radius;

  @override
  Widget build(BuildContext context) {
    final top = MediaQuery.paddingOf(context).top;
    return Container(
      padding: EdgeInsets.fromLTRB(18, top + 14, 18, 16),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(radius)),
        gradient: Ek.tealGradient,
        boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.18), blurRadius: 24, offset: const Offset(0, 10))],
      ),
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          Positioned(
            right: -60,
            top: -top - 40,
            child: IgnorePointer(
              child: Container(
                width: 220,
                height: 180,
                decoration: BoxDecoration(
                  gradient: RadialGradient(colors: [Ek.accent.withValues(alpha: 0.3), Ek.accent.withValues(alpha: 0)]),
                ),
              ),
            ),
          ),
          DefaultTextStyle.merge(style: const TextStyle(color: Colors.white), child: child),
        ],
      ),
    );
  }
}

/// Round glass back button used on dark headers.
class GlassButton extends StatelessWidget {
  const GlassButton({super.key, required this.icon, this.onTap, this.flip = false, this.size = 42});
  final String icon;
  final VoidCallback? onTap;
  final bool flip;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Pressable(
      onTap: onTap,
      child: Container(
        width: size,
        height: size,
        alignment: Alignment.center,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: Colors.white.withValues(alpha: 0.1),
          border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
        ),
        child: Transform.flip(flipX: flip, child: EkIcon(icon, size: 20, color: Colors.white)),
      ),
    );
  }
}

/// Header row: back button, small cyan caption, big title.
class HeaderTitle extends StatelessWidget {
  const HeaderTitle({super.key, required this.caption, required this.title, this.onBack, this.trailing});
  final String caption, title;
  final VoidCallback? onBack;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return Row(children: [
      if (onBack != null) ...[GlassButton(icon: 'chevron-right', flip: true, onTap: onBack), const SizedBox(width: 12)],
      Expanded(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(caption.toUpperCase(),
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Ek.accent, letterSpacing: 1)),
          const SizedBox(height: 2),
          Text(title, style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w800, color: Colors.white, height: 1.15)),
        ]),
      ),
      ?trailing,
    ]);
  }
}

/// Two-option pill switch on dark headers (Active / Past, Prices / How it works).
class HeaderTabs extends StatelessWidget {
  const HeaderTabs({super.key, required this.labels, required this.index, required this.onChanged, this.counts});
  final List<String> labels;
  final List<int>? counts;
  final int index;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(top: 16),
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(999),
        color: Colors.white.withValues(alpha: 0.1),
        border: Border.all(color: Colors.white.withValues(alpha: 0.12)),
      ),
      child: Row(children: [
        for (var i = 0; i < labels.length; i++)
          Expanded(
            child: GestureDetector(
              onTap: () => onChanged(i),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 200),
                curve: Ek.ease,
                padding: const EdgeInsets.symmetric(vertical: 10),
                decoration: BoxDecoration(
                  color: i == index ? Colors.white : Colors.transparent,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                  Text(labels[i],
                      style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w700,
                          color: i == index ? Ek.ink : Colors.white.withValues(alpha: 0.75))),
                  if (counts != null) ...[
                    const SizedBox(width: 8),
                    Container(
                      constraints: const BoxConstraints(minWidth: 22),
                      height: 22,
                      padding: const EdgeInsets.symmetric(horizontal: 6),
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(999),
                        color: i == index ? Ek.accent : Colors.white.withValues(alpha: 0.14),
                      ),
                      child: Text('${counts![i]}',
                          style: TextStyle(
                              fontSize: 11.5, fontWeight: FontWeight.w700, color: i == index ? Ek.ink : Colors.white)),
                    ),
                  ],
                ]),
              ),
            ),
          ),
      ]),
    );
  }
}

/// Bottom sheet with a grip, the app's sheet look.
Future<T?> showEkSheet<T>(BuildContext context, {required WidgetBuilder builder, bool tall = false}) {
  return showModalBottomSheet<T>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Ek.bg,
    barrierColor: Ek.ink.withValues(alpha: 0.5),
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(28))),
    builder: (ctx) => Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(ctx).bottom),
      child: ConstrainedBox(
        constraints: BoxConstraints(minHeight: tall ? MediaQuery.sizeOf(ctx).height * 0.46 : 0),
        child: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(18, 10, 18, 18 + MediaQuery.paddingOf(ctx).bottom),
          child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Center(
              child: Container(
                width: 44,
                height: 5,
                margin: const EdgeInsets.only(bottom: 14),
                decoration: BoxDecoration(color: const Color(0xFFC7DFE5), borderRadius: BorderRadius.circular(5)),
              ),
            ),
            builder(ctx),
          ]),
        ),
      ),
    ),
  );
}

/// Sheet heading: icon tile, title, subtitle, round close button.
class SheetHead extends StatelessWidget {
  const SheetHead({super.key, required this.icon, required this.title, this.sub});
  final String icon, title;
  final String? sub;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 18),
      child: Row(children: [
        IconTile(icon, dark: true, iconSize: 26),
        const SizedBox(width: 12),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(title, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800)),
            if (sub != null) Text(sub!, style: const TextStyle(fontSize: 12.5, color: Ek.muted)),
          ]),
        ),
        const CloseCircle(),
      ]),
    );
  }
}

class CloseCircle extends StatelessWidget {
  const CloseCircle({super.key, this.onTap});
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Pressable(
      onTap: onTap ?? () => Navigator.of(context).maybePop(),
      child: Container(
        width: 38,
        height: 38,
        alignment: Alignment.center,
        decoration: BoxDecoration(shape: BoxShape.circle, color: Colors.white, border: Border.all(color: Ek.line)),
        child: const EkIcon('close', size: 16),
      ),
    );
  }
}

/// Text field in the app style (label above, white box, cyan border on focus).
class EkField extends StatelessWidget {
  const EkField({
    super.key,
    required this.label,
    this.controller,
    this.hint,
    this.icon,
    this.error,
    this.keyboard,
    this.maxLines = 1,
    this.caps = TextCapitalization.none,
    this.onChanged,
    this.obscure = false,
    this.autofill,
    this.maxLength,
    this.formatters,
    this.focusNode,
    this.optional = false,
    this.textAlign = TextAlign.start,
    this.style,
  });
  final String label;
  final TextEditingController? controller;
  final String? hint, icon, error;
  final TextInputType? keyboard;
  final int maxLines;
  final TextCapitalization caps;
  final ValueChanged<String>? onChanged;
  final bool obscure, optional;
  final Iterable<String>? autofill;
  final int? maxLength;
  final List<dynamic>? formatters;
  final FocusNode? focusNode;
  final TextAlign textAlign;
  final TextStyle? style;

  @override
  Widget build(BuildContext context) {
    OutlineInputBorder border(Color c) =>
        OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide(color: c, width: 1.5));
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text.rich(TextSpan(children: [
          TextSpan(text: label),
          if (optional) const TextSpan(text: ' (optional)', style: TextStyle(fontWeight: FontWeight.w500, color: Ek.muted)),
        ]), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
        const SizedBox(height: 6),
        TextField(
          controller: controller,
          focusNode: focusNode,
          keyboardType: keyboard,
          maxLines: maxLines,
          textCapitalization: caps,
          onChanged: onChanged,
          obscureText: obscure,
          autofillHints: autofill,
          textAlign: textAlign,
          inputFormatters: formatters?.cast(),
          maxLength: maxLength,
          style: style ?? const TextStyle(fontSize: 15, color: Ek.ink),
          decoration: InputDecoration(
            counterText: '',
            isDense: true,
            hintText: hint,
            hintStyle: const TextStyle(color: Ek.grey),
            filled: true,
            fillColor: Colors.white,
            contentPadding: EdgeInsets.symmetric(horizontal: 14, vertical: maxLines > 1 ? 12 : 14),
            prefixIcon: icon == null ? null : Padding(padding: const EdgeInsets.only(left: 14, right: 8), child: EkIcon(icon!, size: 19, color: Ek.accentDark)),
            prefixIconConstraints: const BoxConstraints(minWidth: 0, minHeight: 0),
            enabledBorder: border(error != null ? Ek.error : Ek.line),
            focusedBorder: border(error != null ? Ek.error : Ek.accent),
          ),
        ),
        if (error != null)
          Padding(padding: const EdgeInsets.only(top: 6), child: Text(error!, style: const TextStyle(fontSize: 12.5, color: Ek.error))),
      ]),
    );
  }
}

/// Small top toast ("Car saved").
void showToast(BuildContext context, String text, {String icon = 'check'}) {
  final overlay = Overlay.of(context);
  late OverlayEntry e;
  e = OverlayEntry(
    builder: (ctx) => Positioned(
      top: MediaQuery.paddingOf(ctx).top + 16,
      left: 0,
      right: 0,
      child: Center(
        child: TweenAnimationBuilder<double>(
          tween: Tween(begin: 0, end: 1),
          duration: const Duration(milliseconds: 300),
          curve: Ek.ease,
          builder: (_, v, child) => Opacity(opacity: v, child: Transform.translate(offset: Offset(0, -12 * (1 - v)), child: child)),
          child: Material(
            color: Colors.transparent,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
              decoration: BoxDecoration(
                color: Ek.ink,
                borderRadius: BorderRadius.circular(999),
                boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.3), blurRadius: 28, offset: const Offset(0, 12))],
              ),
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                EkIcon(icon, size: 18, color: Ek.accent, stroke: 2.6),
                const SizedBox(width: 8),
                Text(text, style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.w700)),
              ]),
            ),
          ),
        ),
      ),
    ),
  );
  overlay.insert(e);
  Future.delayed(const Duration(milliseconds: 2400), e.remove);
}

/// Page background: the soft cyan wash at the top fading into the page colour (as on the Jobs home).
class WashPage extends StatelessWidget {
  const WashPage({super.key, required this.child});
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [Color(0xFFCFF3FA), Ek.bg],
          stops: [0, 0.32],
        ),
      ),
      child: child,
    );
  }
}

/// Light title row for pages on the wash: optional white back button, small caption, bold title,
/// and something on the right (a pill or a tag).
class PageTitle extends StatelessWidget {
  const PageTitle({super.key, required this.caption, required this.title, this.onBack, this.trailing});
  final String caption, title;
  final VoidCallback? onBack;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return Row(children: [
      if (onBack != null) ...[
        Pressable(
          onTap: onBack,
          child: Container(
            width: 44,
            height: 44,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: Colors.white,
              boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.06), blurRadius: 12, offset: const Offset(0, 4))],
            ),
            child: Transform.flip(flipX: true, child: const EkIcon('chevron-right', size: 20)),
          ),
        ),
        const SizedBox(width: 12),
      ],
      Expanded(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(caption, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, color: Ek.muted)),
          const SizedBox(height: 1),
          Text(title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, height: 1.15)),
        ]),
      ),
      ?trailing,
    ]);
  }
}

/// White pill for the right of a title row (a count, a date).
class TitlePill extends StatelessWidget {
  const TitlePill(this.text, {super.key, this.icon});
  final String text;
  final String? icon;

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 44,
      padding: const EdgeInsets.symmetric(horizontal: 14),
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(999),
        boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.06), blurRadius: 12, offset: const Offset(0, 4))],
      ),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        if (icon != null) ...[EkIcon(icon!, size: 16, color: Ek.accentDark), const SizedBox(width: 6)],
        Text(text, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
      ]),
    );
  }
}
