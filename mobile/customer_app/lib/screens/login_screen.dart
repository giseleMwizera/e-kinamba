import 'package:ekinamba_shared/ekinamba_shared.dart' show ApiException;
import 'package:flutter/material.dart';

import '../main.dart';
import '../ui/logo.dart';
import '../ui/theme.dart';

/// Login and Create an account: dark teal screen with a cyan glow, white logo, centred title,
/// glass pill fields with an icon (Rwanda flag on the phone number), a cyan pill button and the
/// link to the other form at the bottom. Back returns to the welcome screen.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  bool _signup = false, _busy = false, _showPass = false;
  final _id = TextEditingController(), _pass = TextEditingController();
  final _name = TextEditingController(), _phone = TextEditingController(), _email = TextEditingController();
  Map<String, String> _errors = {};
  String? _message;

  @override
  void dispose() {
    for (final c in [_id, _pass, _name, _phone, _email]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    final e = <String, String>{};
    if (_signup) {
      if (_name.text.trim().length < 2) e['full_name'] = 'Write your full name.';
      if (_phone.text.replaceAll(RegExp(r'\D'), '').length < 9) e['phone'] = 'Write your phone number, e.g. 078 123 4567.';
      if (_email.text.trim().isNotEmpty && !_email.text.contains('@')) e['email'] = 'Check the email address.';
      if (_pass.text.length < 6) e['password'] = 'Use at least 6 characters.';
    } else {
      if (_id.text.trim().isEmpty) e['identifier'] = 'Write your phone number or email.';
      if (_pass.text.isEmpty) e['password'] = 'Write your password.';
    }
    setState(() {
      _errors = e;
      _message = null;
    });
    if (e.isNotEmpty) return;

    setState(() => _busy = true);
    final state = AppScope.read(context);
    try {
      if (_signup) {
        await state.register(
            fullName: _name.text.trim(), phone: _phone.text.trim(), password: _pass.text, email: _email.text.trim());
      } else {
        await state.login(_id.text.trim(), _pass.text);
      }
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

  void _switch() => setState(() {
        _signup = !_signup;
        _errors = {};
        _message = null;
      });

  @override
  Widget build(BuildContext context) {
    final pad = MediaQuery.paddingOf(context);
    return Scaffold(
      backgroundColor: const Color(0xFF001A20),
      body: Container(
        decoration: const BoxDecoration(
          gradient: LinearGradient(begin: Alignment.topCenter, end: Alignment.bottomCenter, colors: [Ek.ink, Color(0xFF001A20)]),
        ),
        child: Stack(children: [
          // The cyan glow on the right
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
                      Stack(alignment: Alignment.center, children: [
                        Align(
                          alignment: Alignment.centerLeft,
                          child: GlassButton(
                            icon: 'arrow-right',
                            flip: true,
                            onTap: () => AppScope.read(context).backToWelcome(),
                          ),
                        ),
                        const EkLogo(light: true, size: 34, fontSize: 17),
                      ]),
                      const Spacer(),
                      const SizedBox(height: 28),
                      AnimatedSwitcher(
                        duration: const Duration(milliseconds: 300),
                        child: Text(
                          _signup ? 'Join E-KINAMBA' : 'Login to E-KINAMBA',
                          key: ValueKey(_signup),
                          textAlign: TextAlign.center,
                          style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w600, color: Colors.white),
                        ),
                      ),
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
                      if (_signup) ...[
                        _GlassField(controller: _name, hint: 'Full name', icon: 'user', error: _errors['full_name'],
                            autofill: const [AutofillHints.name], caps: TextCapitalization.words),
                        _GlassField(controller: _phone, hint: 'Phone number', flag: true, error: _errors['phone'],
                            keyboard: TextInputType.phone, autofill: const [AutofillHints.telephoneNumber]),
                        _GlassField(controller: _email, hint: 'Email (optional)', icon: 'mail', error: _errors['email'],
                            keyboard: TextInputType.emailAddress, autofill: const [AutofillHints.email]),
                      ] else
                        _GlassField(controller: _id, hint: 'Phone or email', icon: 'user', error: _errors['identifier'],
                            keyboard: TextInputType.emailAddress, autofill: const [AutofillHints.username]),
                      _GlassField(
                        controller: _pass,
                        hint: _signup ? 'Password (6+ characters)' : 'Password',
                        icon: 'lock',
                        error: _errors['password'],
                        obscure: !_showPass,
                        autofill: [_signup ? AutofillHints.newPassword : AutofillHints.password],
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
                              Text(_signup ? 'CREATE ACCOUNT' : 'LOGIN',
                                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, letterSpacing: 1.1)),
                            if (!_busy) ...[const SizedBox(width: 10), const EkIcon('arrow-right', size: 18)],
                          ]),
                        ),
                      ),
                      const Spacer(),
                      Padding(
                        padding: EdgeInsets.only(top: 28, bottom: pad.bottom > 0 ? 8 : 22),
                        child: GestureDetector(
                          onTap: _switch,
                          child: Text.rich(
                            TextSpan(children: [
                              TextSpan(text: _signup ? 'Already have an account?' : 'Don\'t have an account?'),
                              const TextSpan(text: '  '),
                              TextSpan(
                                text: _signup ? 'Login' : 'Create an account',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w600,
                                  decoration: TextDecoration.underline,
                                  decorationColor: Ek.accent,
                                ),
                              ),
                            ]),
                            textAlign: TextAlign.center,
                            style: TextStyle(fontSize: 13.5, color: Colors.white.withValues(alpha: 0.7)),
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
    this.icon,
    this.flag = false,
    this.error,
    this.keyboard,
    this.obscure = false,
    this.trailing,
    this.autofill,
    this.caps = TextCapitalization.none,
    this.onSubmit,
  });
  final TextEditingController controller;
  final String hint;
  final String? icon, error;
  final bool flag, obscure;
  final TextInputType? keyboard;
  final Widget? trailing;
  final Iterable<String>? autofill;
  final TextCapitalization caps;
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
          textCapitalization: widget.caps,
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
              child: widget.flag
                  ? ClipRRect(borderRadius: BorderRadius.circular(3), child: const SizedBox(width: 22, height: 15, child: _RwandaFlag()))
                  : EkIcon(widget.icon!, size: 19, color: on ? Ek.accent : Colors.white.withValues(alpha: 0.7)),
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

class _RwandaFlag extends StatelessWidget {
  const _RwandaFlag();

  @override
  Widget build(BuildContext context) {
    return Stack(children: [
      Column(children: [
        Expanded(flex: 2, child: Container(color: const Color(0xFF00A1DE))),
        Expanded(child: Container(color: const Color(0xFFFAD201))),
        Expanded(child: Container(color: const Color(0xFF20603D))),
      ]),
      const Positioned(
        right: 3,
        top: 2.5,
        child: CircleAvatar(radius: 2.2, backgroundColor: Color(0xFFE5BE01)),
      ),
    ]);
  }
}
