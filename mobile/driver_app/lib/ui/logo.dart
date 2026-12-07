import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

import 'theme.dart';

/// E-KINAMBA mark and name (same as the website logo) with a small amber DRIVER tag.
class EkLogo extends StatelessWidget {
  const EkLogo({super.key, this.light = false, this.size = 36, this.fontSize = 18});
  final bool light;
  final double size, fontSize;

  static const _mark =
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M10.21 12.43A18 18 0 0 1 41.61 20.26M37.79 35.57A18 18 0 0 1 6.39 27.74" stroke-width="2.4"/><g stroke-width="1.75" transform="translate(23.6 24.5) scale(1.2) translate(-24.2 -24.5)"><path d="M14.6 29H13.4c-.6 0-1-.4-1-1v-3.6c0-.7.5-1.3 1.2-1.4l3.2-.6 2.7-3.7c.5-.6 1.2-1 2-1h5.3c.8 0 1.5.3 2 .9l3.2 3.8 3.7.8c.7.2 1.3.8 1.3 1.6V28c0 .6-.4 1-1 1h-.9A3.4 3.4 0 0 0 27.1 29h-5.7A3.4 3.4 0 0 0 14.6 29z"/><path d="M17.4 22.4h13.1M24.2 18.6v3.8"/><circle cx="18" cy="29" r="2.3"/><circle cx="30.5" cy="29" r="2.3"/></g></g><path d="M42.56 24.76L44.75 19.18L38.3 20.55zM5.44 23.24L3.25 28.82L9.7 27.45z" fill="currentColor" stroke="currentColor" stroke-width=".8" stroke-linejoin="round"/></svg>';

  @override
  Widget build(BuildContext context) {
    final c = light ? Colors.white : Ek.ink;
    return Row(mainAxisSize: MainAxisSize.min, children: [
      SvgPicture.string(_mark, width: size, height: size, theme: SvgTheme(currentColor: c)),
      const SizedBox(width: 10),
      Text('E-KINAMBA', style: TextStyle(fontSize: fontSize, fontWeight: FontWeight.w800, letterSpacing: -0.2, color: c)),
      const SizedBox(width: 8),
      Container(
        padding: EdgeInsets.symmetric(horizontal: fontSize * 0.4, vertical: fontSize * 0.12),
        decoration: BoxDecoration(color: Ek.accent, borderRadius: BorderRadius.circular(999)),
        child: Text('DRIVER',
            style: TextStyle(fontSize: fontSize * 0.55, fontWeight: FontWeight.w800, letterSpacing: 0.8, color: Ek.ink)),
      ),
    ]);
  }
}
