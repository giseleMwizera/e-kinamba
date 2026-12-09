import 'package:flutter/material.dart';

import '../main.dart';
import 'theme.dart';

/// The driver's round picture: their passport photo from E-KINAMBA (GET /api/me/photo), or their initials.
class DriverAvatar extends StatelessWidget {
  const DriverAvatar({super.key, this.size = 44});
  final double size;

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final photo = state.photo;
    return Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: Ek.accent,
        boxShadow: [BoxShadow(color: Colors.white.withValues(alpha: 0.7), spreadRadius: 3)],
      ),
      child: photo != null
          ? Image.memory(photo, width: size, height: size, fit: BoxFit.cover, gaplessPlayback: true)
          : Text(initials(state.fullName), style: TextStyle(fontWeight: FontWeight.w800, fontSize: size * 0.34, color: Ek.ink)),
    );
  }
}
