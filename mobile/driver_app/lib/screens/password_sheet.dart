import 'package:ekinamba_shared/ekinamba_shared.dart' as api;
import 'package:flutter/material.dart';

import '../main.dart';
import '../ui/theme.dart';

/// Profile › Change password: current password, new one (6+ characters), and the new one again.
/// Drivers start with a temporary password from E-KINAMBA; they may keep it or change it here.
Future<void> showChangePassword(BuildContext context) async {
  final changed = await showEkSheet<bool>(context, builder: (_) => const _PasswordSheet());
  if (changed == true && context.mounted) showToast(context, 'Password changed');
}

class _PasswordSheet extends StatefulWidget {
  const _PasswordSheet();

  @override
  State<_PasswordSheet> createState() => _PasswordSheetState();
}

class _PasswordSheetState extends State<_PasswordSheet> {
  final _current = TextEditingController();
  final _next = TextEditingController();
  final _again = TextEditingController();
  String? _currentError, _nextError, _againError, _message;
  bool _busy = false, _show = false;

  @override
  void dispose() {
    _current.dispose();
    _next.dispose();
    _again.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    setState(() {
      _currentError = _current.text.isEmpty ? 'Type your current password.' : null;
      _nextError = _next.text.length < 6 ? 'At least 6 characters.' : null;
      _againError = _nextError == null && _again.text != _next.text ? 'The two new passwords are not the same.' : null;
      _message = null;
    });
    if (_currentError != null || _nextError != null || _againError != null) return;

    setState(() => _busy = true);
    try {
      await AppScope.read(context).changePassword(_current.text, _next.text);
      if (mounted) Navigator.of(context).pop(true);
    } on api.ApiException catch (e) {
      final errors = e.errors ?? const {};
      setState(() {
        _currentError = errors['current_password']?.toString();
        _nextError = errors['new_password']?.toString();
        _message = errors.isEmpty ? e.message : null;
      });
    } catch (_) {
      setState(() => _message = 'We could not reach E-KINAMBA. Check your connection and try again.');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const SheetHead(icon: 'lock', title: 'Change password', sub: 'Keep the one from E-KINAMBA or choose your own'),
        EkField(
          label: 'Current password',
          controller: _current,
          icon: 'lock',
          obscure: !_show,
          error: _currentError,
          autofill: const [AutofillHints.password],
        ),
        EkField(
          label: 'New password',
          controller: _next,
          icon: 'lock',
          hint: 'At least 6 characters',
          obscure: !_show,
          error: _nextError,
          autofill: const [AutofillHints.newPassword],
        ),
        EkField(
          label: 'New password again',
          controller: _again,
          icon: 'lock',
          obscure: !_show,
          error: _againError,
          autofill: const [AutofillHints.newPassword],
        ),
        Align(
          alignment: Alignment.centerLeft,
          child: Pressable(
            onTap: () => setState(() => _show = !_show),
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 4),
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                const EkIcon('eye', size: 17, color: Ek.accentDark),
                const SizedBox(width: 6),
                Text(_show ? 'Hide passwords' : 'Show passwords',
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Ek.accentDark)),
              ]),
            ),
          ),
        ),
        if (_message != null)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Text(_message!, style: const TextStyle(fontSize: 13, color: Ek.error)),
          ),
        const SizedBox(height: 14),
        CyanButton('Save password', icon: 'check', full: true, busy: _busy, onTap: _save),
        const SizedBox(height: 10),
        const Text(
          'Your other phones are signed out. This phone stays signed in.',
          textAlign: TextAlign.center,
          style: TextStyle(fontSize: 12, color: Ek.muted),
        ),
      ],
    );
  }
}
