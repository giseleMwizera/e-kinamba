import 'package:flutter/material.dart';

import '../data/sample.dart' show kContactPhone;
import '../main.dart';
import '../ui/reach_sheet.dart';
import '../ui/theme.dart';
import 'packages_screen.dart';
import 'shell.dart';

/// Profile (GET /api/auth/me): details, shortcuts, help and log out.
/// The API has no profile edit or password change yet, so neither is offered here.
class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final spent = state.bookings.where((b) => b.status == 'delivered' || b.status == 'completed').fold<int>(0, (s, b) => s + b.total);

    return ListView(
      padding: EdgeInsets.zero,
      children: [
        TealHeader(
          child: Column(
            children: [
              Row(
                children: [
                  Container(
                    width: 64,
                    height: 64,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      color: Ek.accent,
                      boxShadow: [BoxShadow(color: Colors.white.withValues(alpha: 0.7), spreadRadius: 3)],
                    ),
                    child: Text(
                      initials(state.fullName),
                      style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: Ek.ink),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(state.fullName, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 2),
                        Text(
                          state.memberSince.isEmpty ? 'E-KINAMBA customer' : 'Customer since ${state.memberSince}',
                          style: const TextStyle(fontSize: 13, color: Ek.muted),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),
              Container(
                padding: const EdgeInsets.symmetric(vertical: 16),
                decoration: BoxDecoration(borderRadius: BorderRadius.circular(24), color: Colors.white, boxShadow: Ek.cardShadow),
                child: Row(
                  children: [
                    _HeadStat('Bookings', '${state.bookings.length}'),
                    _HeadStat('Cars', '${state.cars.length}', line: true),
                    _HeadStat('Spent', rwf(spent), unit: 'RWF', line: true),
                  ],
                ),
              ),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(18, 24, 18, 130),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const SectionHead('My details'),
              _Group(
                children: [
                  _Row(icon: 'user', label: 'Full name', value: state.fullName),
                  _Row(
                    icon: 'phone',
                    label: 'Phone',
                    value: state.phone,
                    tag: state.phoneVerified ? 'Verified' : 'Not verified',
                    ok: state.phoneVerified,
                  ),
                  if (state.email != null && state.email!.isNotEmpty)
                    _Row(
                      icon: 'mail',
                      label: 'Email',
                      value: state.email!,
                      tag: state.emailVerified ? 'Verified' : 'Not verified',
                      ok: state.emailVerified,
                    ),
                ],
              ),
              const SizedBox(height: 24),
              const SectionHead('Account'),
              _Group(
                children: [
                  _Row(icon: 'car', label: 'My cars', onTap: () => Shell.go(context, 2)),
                  _Row(icon: 'calendar', label: 'My bookings', onTap: () => Shell.go(context, 1)),
                ],
              ),
              const SizedBox(height: 24),
              const SectionHead('Help'),
              _Group(
                children: [
                  _Row(
                    icon: 'phone',
                    label: 'Call E-KINAMBA',
                    sub: kContactPhone,
                    onTap: () => showReachSheet(context, call: true, phone: kContactPhone, name: 'E-KINAMBA'),
                  ),
                  _Row(
                    icon: 'chat',
                    label: 'Send us a message',
                    sub: 'SMS or WhatsApp',
                    onTap: () => showReachSheet(context, call: false, phone: kContactPhone, name: 'E-KINAMBA'),
                  ),
                  _Row(
                    icon: 'route',
                    label: 'How it works',
                    onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const PackagesScreen(showHow: true))),
                  ),
                  _Row(
                    icon: 'tag',
                    label: 'Packages and prices',
                    onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const PackagesScreen())),
                  ),
                ],
              ),
              const SizedBox(height: 24),
              Pressable(
                onTap: () => _logout(context),
                child: Container(
                  padding: const EdgeInsets.symmetric(vertical: 15),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(color: const Color(0xFFF5C9C9), width: 1.5),
                  ),
                  child: const Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      EkIcon('logout', size: 18, color: Ek.error),
                      SizedBox(width: 8),
                      Text(
                        'Log out',
                        style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Ek.error),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Future<void> _logout(BuildContext context) async {
    final yes = await showEkSheet<bool>(
      context,
      builder: (ctx) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SheetHead(icon: 'logout', title: 'Log out?', sub: 'You can sign in again any time'),
          Row(
            children: [
              Expanded(child: SoftPillButton('Stay', onTap: () => Navigator.of(ctx).pop(false))),
              const SizedBox(width: 10),
              Expanded(
                child: Pressable(
                  onTap: () => Navigator.of(ctx).pop(true),
                  child: Container(
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    alignment: Alignment.center,
                    decoration: BoxDecoration(color: Ek.error, borderRadius: BorderRadius.circular(999)),
                    child: const Text(
                      'Log out',
                      style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Colors.white),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
    if (yes == true && context.mounted) await AppScope.read(context).logout();
  }
}

class SoftPillButton extends StatelessWidget {
  const SoftPillButton(this.label, {super.key, this.onTap});
  final String label;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => Pressable(
    onTap: onTap,
    child: Container(
      padding: const EdgeInsets.symmetric(vertical: 14),
      alignment: Alignment.center,
      decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(999)),
      child: Text(
        label,
        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Ek.accentDark),
      ),
    ),
  );
}

class _HeadStat extends StatelessWidget {
  const _HeadStat(this.label, this.value, {this.unit, this.line = false});
  final String label, value;
  final String? unit;
  final bool line;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        decoration: BoxDecoration(
          border: line ? const Border(left: BorderSide(color: Ek.line)) : null,
        ),
        child: Column(
          children: [
            Text.rich(
              TextSpan(
                children: [
                  TextSpan(text: value),
                  if (unit != null)
                    TextSpan(
                      text: ' $unit',
                      style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Ek.muted),
                    ),
                ],
              ),
              style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 2),
            Text(label, style: const TextStyle(fontSize: 11.5, color: Ek.muted)),
          ],
        ),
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
      child: Column(
        children: [
          for (var i = 0; i < children.length; i++)
            Container(
              decoration: BoxDecoration(
                border: i == children.length - 1 ? null : const Border(bottom: BorderSide(color: Ek.line)),
              ),
              child: children[i],
            ),
        ],
      ),
    );
  }
}

class _Row extends StatelessWidget {
  const _Row({required this.icon, required this.label, this.value, this.sub, this.tag, this.ok = true, this.onTap});
  final String icon, label;
  final String? value, sub, tag;
  final bool ok;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final row = Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: Row(
        children: [
          IconTile(icon, size: 40, iconSize: 20, radius: 13),
          const SizedBox(width: 12),
          Expanded(
            child: value != null
                ? Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(label, style: const TextStyle(fontSize: 11.5, color: Ek.muted)),
                      Text(value!, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700)),
                    ],
                  )
                : Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(label, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700)),
                      if (sub != null) Text(sub!, style: const TextStyle(fontSize: 12, color: Ek.muted)),
                    ],
                  ),
          ),
          if (tag != null)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
              decoration: BoxDecoration(
                color: ok ? const Color(0xFFDDF4E4) : const Color(0xFFFFF1D6),
                borderRadius: BorderRadius.circular(999),
              ),
              child: Text(
                tag!,
                style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: ok ? const Color(0xFF1E6B3E) : const Color(0xFF8A5A00)),
              ),
            ),
          if (onTap != null) const EkIcon('chevron-right', size: 18, color: Ek.grey),
        ],
      ),
    );
    return onTap == null ? row : Pressable(onTap: onTap, scale: 0.98, child: row);
  }
}
