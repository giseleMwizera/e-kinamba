import 'package:ekinamba_shared/ekinamba_shared.dart' show ApiException;
import 'package:flutter/material.dart';

import '../main.dart';
import '../data/sample.dart' show kSupportPhone;
import '../ui/logo.dart';
import '../ui/reach_sheet.dart';
import '../ui/theme.dart';

/// Driver sign in: warm dark screen with an amber glow, white logo with the DRIVER tag, glass pill
/// fields, an amber pill button. Drivers get their account from E-KINAMBA staff (no sign up), and the
/// API has no password reset yet, so the bottom link calls E-KINAMBA.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  bool _busy = false, _showPass = false;
  final _id = TextEditingController(), _pass = TextEditingController();
  Map<String, String> _errors = {};
  String? _message;

  @override
  void dispose() {
    for (final c in [_id, _pass]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    final e = <String, String>{};
    if (_id.text.trim().isEmpty) e['identifier'] = 'Write your phone number or email.';
    if (_pass.text.isEmpty) e['password'] = 'Write your password.';
    setState(() {
      _errors = e;
      _message = null;
    });
    if (e.isNotEmpty) return;

    setState(() => _busy = true);
    final state = AppScope.read(context);
    try {
      await state.login(_id.text.trim(), _pass.text);
    } on ApiException catch (err) {
      setState(() {
        _message = err.statusCode == 401 ? 'Wrong phone, email or password.' : err.message;
        _errors = {for (final k in (err.errors ?? {}).keys) k: '${err.errors![k]}'};
      });
    } catch (_) {
      setState(() => _message = 'We could not reach E-KINAMBA. Check your connection and try again.');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final pad = MediaQuery.paddingOf(context);
    return Scaffold(
      backgroundColor: const Color(0xFF140F03),
      body: Container(
        decoration: const BoxDecoration(
          gradient: LinearGradient(begin: Alignment.topCenter, end: Alignment.bottomCenter, colors: [Ek.ink, Color(0xFF140F03)]),
        ),
        child: Stack(children: [
          // The amber glow on the right
          Positioned(
            right: -160,
            top: MediaQuery.sizeOf(context).height * 0.3,
            child: IgnorePointer(
              child: Container(
                width: 420,
                height: 420,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: RadialGradient(colors: [
                    Ek.accent.withValues(alpha: 0.55),
                    Ek.accent.withValues(alpha: 0.18),
                    Ek.accent.withValues(alpha: 0),
                  ], stops: const [0, 0.45, 1]),
                ),
              ),
            ),
          ),
          SafeArea(
            child: LayoutBuilder(
              builder: (context, c) => SingleChildScrollView(
                padding: const EdgeInsets.symmetric(horizontal: 22),
                child: ConstrainedBox(
                  constraints: BoxConstraints(minHeight: c.maxHeight),
                  child: IntrinsicHeight(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                      const SizedBox(height: 18),
                      const Center(child: EkLogo(light: true, size: 34, fontSize: 17)),
                      const Spacer(),
                      const SizedBox(height: 28),
                      const Text('Driver sign in',
                          textAlign: TextAlign.center,
                          style: TextStyle(fontSize: 28, fontWeight: FontWeight.w600, color: Colors.white)),
                      const SizedBox(height: 8),
                      Text('Your jobs for today are waiting.',
                          textAlign: TextAlign.center,
                          style: TextStyle(fontSize: 14, color: Colors.white.withValues(alpha: 0.65))),
                      const SizedBox(height: 30),
                      if (_message != null)
                        Container(
                          margin: const EdgeInsets.only(bottom: 14),
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFFF8A80).withValues(alpha: 0.14),
                            borderRadius: BorderRadius.circular(14),
                          ),
                          child: Text(_message!, style: const TextStyle(color: Color(0xFFFFB4AB), fontSize: 13.5)),
                        ),
                      _GlassField(controller: _id, hint: 'Phone or email', icon: 'user', error: _errors['identifier'],
                          keyboard: TextInputType.emailAddress, autofill: const [AutofillHints.username]),
                      _GlassField(
                        controller: _pass,
                        hint: 'Password',
                        icon: 'lock',
                        error: _errors['password'],
                        obscure: !_showPass,
                        autofill: const [AutofillHints.password],
                        onSubmit: _submit,
                        trailing: GestureDetector(
                          onTap: () => setState(() => _showPass = !_showPass),
                          child: Container(
                            width: 40,
                            height: 40,
                            alignment: Alignment.center,
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: _showPass ? Colors.white.withValues(alpha: 0.12) : Colors.transparent,
                            ),
                            child: EkIcon('eye', size: 20, color: Colors.white.withValues(alpha: 0.8)),
                          ),
                        ),
                      ),
                      const SizedBox(height: 4),
                      Pressable(
                        onTap: _submit,
                        scale: 0.98,
                        child: Container(
                          height: 56,
                          decoration: BoxDecoration(color: Ek.accent, borderRadius: BorderRadius.circular(999)),
                          child: Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                            if (_busy)
                              const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2.4, color: Ek.ink))
                            else
                              const Text('LOGIN',
                                  style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, letterSpacing: 1.1)),
                            if (!_busy) ...[const SizedBox(width: 10), const EkIcon('arrow-right', size: 18)],
                          ]),
                        ),
                      ),
                      const Spacer(),
                      Padding(
                        padding: EdgeInsets.only(top: 28, bottom: pad.bottom > 0 ? 8 : 22),
                        child: GestureDetector(
                          onTap: () => showReachSheet(context, call: true, phone: kSupportPhone, name: 'E-KINAMBA'),
                          child: Text.rich(
                            const TextSpan(children: [
                              TextSpan(text: 'No account or forgot your password?'),
                              TextSpan(text: '\n'),
                              TextSpan(
                                text: 'Call E-KINAMBA',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w600,
                                  decoration: TextDecoration.underline,
                                  decorationColor: Ek.accent,
                                ),
                              ),
                            ]),
                            textAlign: TextAlign.center,
                            style: TextStyle(fontSize: 13.5, height: 1.6, color: Colors.white.withValues(alpha: 0.7)),
                          ),
                        ),
                      ),
                    ]),
                  ),
                ),
              ),
            ),
          ),
        ]),
      ),
    );
  }
}

/// Glass pill field: icon on the left, the placeholder names the field.
class _GlassField extends StatefulWidget {
  const _GlassField({
    required this.controller,
    required this.hint,
    required this.icon,
    this.error,
    this.keyboard,
    this.obscure = false,
    this.trailing,
    this.autofill,
    this.onSubmit,
  });
  final TextEditingController controller;
  final String hint;
  final String icon;
  final String? error;
  final bool obscure;
  final TextInputType? keyboard;
  final Widget? trailing;
  final Iterable<String>? autofill;
  final VoidCallback? onSubmit;

  @override
  State<_GlassField> createState() => _GlassFieldState();
}

class _GlassFieldState extends State<_GlassField> {
  final _focus = FocusNode();

  @override
  void initState() {
    super.initState();
    _focus.addListener(() => setState(() {}));
  }

  @override
  void dispose() {
    _focus.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final on = _focus.hasFocus;
    OutlineInputBorder b(Color c) => OutlineInputBorder(borderRadius: BorderRadius.circular(999), borderSide: BorderSide(color: c));
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        TextField(
          controller: widget.controller,
          focusNode: _focus,
          keyboardType: widget.keyboard,
          obscureText: widget.obscure,
          autofillHints: widget.autofill,
          cursorColor: Colors.white,
          onSubmitted: (_) => widget.onSubmit?.call(),
          style: const TextStyle(color: Colors.white, fontSize: 15),
          decoration: InputDecoration(
            hintText: widget.hint.toUpperCase(),
            hintStyle: TextStyle(color: Colors.white.withValues(alpha: 0.6), fontSize: 12.5, fontWeight: FontWeight.w500, letterSpacing: 1),
            filled: true,
            fillColor: Colors.white.withValues(alpha: on ? 0.09 : 0.06),
            contentPadding: const EdgeInsets.symmetric(vertical: 18, horizontal: 20),
            prefixIcon: Padding(
              padding: const EdgeInsets.only(left: 20, right: 14),
              child: EkIcon(widget.icon, size: 19, color: on ? Ek.accent : Colors.white.withValues(alpha: 0.7)),
            ),
            prefixIconConstraints: const BoxConstraints(minWidth: 0, minHeight: 0),
            suffixIcon: widget.trailing == null ? null : Padding(padding: const EdgeInsets.only(right: 8), child: widget.trailing),
            suffixIconConstraints: const BoxConstraints(minWidth: 0, minHeight: 0),
            enabledBorder: b(widget.error != null ? const Color(0xFFFF8A80) : Colors.white.withValues(alpha: 0.16)),
            focusedBorder: b(widget.error != null ? const Color(0xFFFF8A80) : Ek.accent),
          ),
        ),
        if (widget.error != null)
          Padding(
            padding: const EdgeInsets.only(left: 22, top: 6),
            child: Text(widget.error!, style: const TextStyle(color: Color(0xFFFF9B91), fontSize: 12.5)),
          ),
      ]),
    );
  }
}
