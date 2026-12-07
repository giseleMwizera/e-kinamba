import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../data/models.dart';
import 'reach_sheet.dart';
import 'theme.dart';

/// Opens the address in the phone's maps app (Google Maps link: works on Android, iPhone and web).
Future<void> openMaps(String address) => launchUrl(
      Uri.parse('https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent('$address, Kigali')}'),
      mode: LaunchMode.externalApplication,
    );

/// Round call / message button.
class RoundAction extends StatelessWidget {
  const RoundAction({super.key, required this.icon, this.onTap, this.soft = false});
  final String icon;
  final VoidCallback? onTap;
  final bool soft;

  @override
  Widget build(BuildContext context) {
    return Pressable(
      onTap: onTap,
      child: Container(
        width: 44,
        height: 44,
        alignment: Alignment.center,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: soft ? Colors.white : Ek.accent,
          border: soft ? Border.all(color: Ek.line) : null,
          boxShadow: soft ? null : Ek.accentShadow,
        ),
        child: EkIcon(icon, size: 20, color: soft ? Ek.accentDark : Ek.ink),
      ),
    );
  }
}

/// Customer: initials, name, note, and message / call buttons while the job is open.
class CustomerRow extends StatelessWidget {
  const CustomerRow({super.key, required this.job, this.note = 'Customer'});
  final Job job;
  final String note;

  @override
  Widget build(BuildContext context) {
    final phone = job.customerPhone;
    return Row(children: [
      Container(
        width: 44,
        height: 44,
        alignment: Alignment.center,
        decoration: const BoxDecoration(shape: BoxShape.circle, gradient: Ek.tealGradient),
        child: Text(initials(job.customerName), style: const TextStyle(color: Ek.accent, fontSize: 14, fontWeight: FontWeight.w800)),
      ),
      const SizedBox(width: 12),
      Expanded(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(job.customerName, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
          Text(note, style: const TextStyle(fontSize: 12, color: Ek.muted)),
          if (phone != null && job.isOpen) Text(phone, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Ek.accentDark)),
        ]),
      ),
      if (phone != null && job.isOpen) ...[
        RoundAction(
          icon: 'chat',
          soft: true,
          onTap: () => showReachSheet(context, call: false, phone: phone, name: job.customerFirst),
        ),
        const SizedBox(width: 8),
        RoundAction(icon: 'phone', onTap: () => showReachSheet(context, call: true, phone: phone, name: job.customerFirst)),
      ],
    ]);
  }
}

/// Small coloured status pill.
class StatusPill extends StatelessWidget {
  const StatusPill(this.job, {super.key});
  final Job job;

  @override
  Widget build(BuildContext context) {
    final (text, bg, fg, dot) = switch (job.status) {
      'cancelled' => ('Cancelled', const Color(0xFFFDECEC), Ek.error, false),
      'delivered' || 'completed' => ('Delivered', const Color(0xFFDDF4E4), Ek.ok, false),
      'driver_assigned' => ('New', Ek.sunken, Ek.accentDark, false),
      _ => ('In progress', Ek.accent.withValues(alpha: 0.18), Ek.accentDark, true),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(999)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        if (dot) ...[const CircleAvatar(radius: 3.5, backgroundColor: Ek.accent), const SizedBox(width: 6)],
        Text(text, style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: fg)),
      ]),
    );
  }
}

/// Five short bars: done amber, current dark, rest soft.
class StepBars extends StatelessWidget {
  const StepBars({super.key, required this.step, this.onDark = false});
  final int step;
  final bool onDark;

  @override
  Widget build(BuildContext context) {
    return Row(children: [
      for (var i = 0; i < kDriveSteps.length; i++) ...[
        if (i > 0) const SizedBox(width: 4),
        Expanded(
          child: Container(
            height: 5,
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(5),
              color: i < step
                  ? Ek.accent
                  : i == step
                      ? (onDark ? Colors.white : Ek.ink)
                      : (onDark ? Colors.white.withValues(alpha: 0.15) : Ek.sunken),
            ),
          ),
        ),
      ],
    ]);
  }
}

/// Icon + small label + value, used for addresses and times.
class InfoLine extends StatelessWidget {
  const InfoLine(this.icon, this.text, {super.key, this.color, this.bold = false});
  final String icon, text;
  final Color? color;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    return Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Padding(padding: const EdgeInsets.only(top: 1), child: EkIcon(icon, size: 16, color: Ek.accentDark)),
      const SizedBox(width: 8),
      Expanded(
        child: Text(text,
            style: TextStyle(fontSize: 13.5, height: 1.35, color: color ?? Ek.text, fontWeight: bold ? FontWeight.w700 : FontWeight.w400)),
      ),
    ]);
  }
}

/// Confirm sheet before a status change, with an optional note for the job history.
Future<(bool, String?)> confirmMove(BuildContext context, NextMove next) async {
  final note = TextEditingController();
  final ok = await showEkSheet<bool>(
    context,
    builder: (ctx) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      SheetHead(icon: next.icon, title: next.confirm, sub: next.hint),
      EkField(label: 'Note', controller: note, hint: 'e.g. Small scratch on the back door', optional: true, maxLines: 2),
      const SizedBox(height: 4),
      CyanButton(next.button, icon: 'check', full: true, upper: false, onTap: () => Navigator.of(ctx).pop(true)),
      const SizedBox(height: 10),
      Pressable(
        onTap: () => Navigator.of(ctx).pop(false),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 14),
          alignment: Alignment.center,
          decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(999)),
          child: const Text('Not yet', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Ek.accentDark)),
        ),
      ),
    ]),
  );
  final text = note.text.trim();
  return (ok == true, text.isEmpty ? null : text);
}
