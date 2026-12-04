import 'package:flutter/material.dart';

import '../data/sample.dart' show kSupportPhone;
import '../main.dart';
import '../ui/reach_sheet.dart';
import '../ui/theme.dart';
import 'shell.dart';

/// Profile (GET /api/me): details, jobs counts, help and log out.
/// The API has no profile edit, password change, availability or earnings yet, so none is offered.
class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final delivered = state.jobs.where((j) => j.isDone).length;

    return ListView(padding: EdgeInsets.zero, children: [
      TealHeader(
        child: Column(children: [
          Row(children: [
            Container(
              width: 64,
              height: 64,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Ek.accent,
                border: Border.all(color: Colors.white.withValues(alpha: 0.25), width: 3),
              ),
              child: Text(initials(state.fullName), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: Ek.ink)),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(state.fullName, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Colors.white)),
                const SizedBox(height: 2),
                Text('E-KINAMBA driver', style: TextStyle(fontSize: 13, color: Colors.white.withValues(alpha: 0.7))),
              ]),
            ),
          ]),
          const SizedBox(height: 18),
          Container(
            padding: const EdgeInsets.symmetric(vertical: 12),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(18),
              color: Colors.white.withValues(alpha: 0.08),
              border: Border.all(color: Colors.white.withValues(alpha: 0.12)),
            ),
            child: Row(children: [
              _HeadStat('Open', '${state.open.length}'),
              _HeadStat('Done today', '${state.doneToday}', line: true),
              _HeadStat('Delivered', '$delivered', line: true),
            ]),
          ),
        ]),
      ),
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 20, 16, 130),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          const SectionHead('My details'),
          _Group(children: [
            _Row(icon: 'user', label: 'Full name', value: state.fullName),
            _Row(icon: 'phone', label: 'Phone', value: state.phone),
            if (state.email != null && state.email!.isNotEmpty) _Row(icon: 'mail', label: 'Email', value: state.email!),
          ]),
          const Padding(
            padding: EdgeInsets.fromLTRB(4, 8, 4, 0),
            child: Text('To change your details, call E-KINAMBA.', style: TextStyle(fontSize: 12.5, color: Ek.muted)),
          ),
          const SizedBox(height: 22),
          const SectionHead('Jobs'),
          _Group(children: [
            _Row(icon: 'steering-wheel', label: 'My jobs', onTap: () => Shell.go(context, 0)),
            _Row(icon: 'clock', label: 'History', onTap: () => Shell.go(context, 1)),
          ]),
          const SizedBox(height: 22),
          const SectionHead('Help'),
          _Group(children: [
            _Row(
              icon: 'phone',
              label: 'Call E-KINAMBA',
              sub: kSupportPhone,
              onTap: () => showReachSheet(context, call: true, phone: kSupportPhone, name: 'E-KINAMBA'),
            ),
            _Row(
              icon: 'chat',
              label: 'Send us a message',
              sub: 'SMS or WhatsApp',
              onTap: () => showReachSheet(context, call: false, phone: kSupportPhone, name: 'E-KINAMBA'),
            ),
          ]),
          const SizedBox(height: 22),
          Pressable(
            onTap: () => _logout(context),
            child: Container(
              padding: const EdgeInsets.symmetric(vertical: 15),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(999),
                border: Border.all(color: const Color(0xFFF5C9C9), width: 1.5),
              ),
              child: const Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                EkIcon('logout', size: 18, color: Ek.error),
                SizedBox(width: 8),
                Text('Log out', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Ek.error)),
              ]),
            ),
          ),
        ]),
      ),
    ]);
  }

  Future<void> _logout(BuildContext context) async {
    final yes = await showEkSheet<bool>(
      context,
      builder: (ctx) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        const SheetHead(icon: 'logout', title: 'Log out?', sub: 'You stop seeing your jobs until you sign in again'),
        Row(children: [
          Expanded(
            child: Pressable(
              onTap: () => Navigator.of(ctx).pop(false),
              child: Container(
                padding: const EdgeInsets.symmetric(vertical: 14),
                alignment: Alignment.center,
                decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(999)),
                child: const Text('Stay', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Ek.accentDark)),
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Pressable(
              onTap: () => Navigator.of(ctx).pop(true),
              child: Container(
                padding: const EdgeInsets.symmetric(vertical: 14),
                alignment: Alignment.center,
                decoration: BoxDecoration(color: Ek.error, borderRadius: BorderRadius.circular(999)),
                child: const Text('Log out', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Colors.white)),
              ),
            ),
          ),
        ]),
      ]),
    );
    if (yes == true && context.mounted) await AppScope.read(context).logout();
  }
}

class _HeadStat extends StatelessWidget {
  const _HeadStat(this.label, this.value, {this.line = false});
  final String label, value;
  final bool line;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        decoration: BoxDecoration(border: line ? Border(left: BorderSide(color: Colors.white.withValues(alpha: 0.12))) : null),
        child: Column(children: [
          Text(value, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.white)),
          const SizedBox(height: 2),
          Text(label, style: TextStyle(fontSize: 11.5, color: Colors.white.withValues(alpha: 0.65))),
        ]),
      ),
    );
  }
}

class _Group extends StatelessWidget {
  const _Group({required this.children});
  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return EkCard(
      padding: const EdgeInsets.symmetric(horizontal: 14),
      child: Column(children: [
        for (var i = 0; i < children.length; i++)
          Container(
            decoration: BoxDecoration(border: i == children.length - 1 ? null : const Border(bottom: BorderSide(color: Ek.line))),
            child: children[i],
          ),
      ]),
    );
  }
}

class _Row extends StatelessWidget {
  const _Row({required this.icon, required this.label, this.value, this.sub, this.onTap});
  final String icon, label;
  final String? value, sub;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final row = Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: Row(children: [
        IconTile(icon, size: 40, iconSize: 20, radius: 13),
        const SizedBox(width: 12),
        Expanded(
          child: value != null
              ? Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(label, style: const TextStyle(fontSize: 11.5, color: Ek.muted)),
                  Text(value!, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700)),
                ])
              : Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(label, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700)),
                  if (sub != null) Text(sub!, style: const TextStyle(fontSize: 12, color: Ek.muted)),
                ]),
        ),
        if (onTap != null) const EkIcon('chevron-right', size: 18, color: Ek.grey),
      ]),
    );
    return onTap == null ? row : Pressable(onTap: onTap, scale: 0.98, child: row);
  }
}
