import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../ui/theme.dart';

/// What came back from a card payment (only the brand and the last 4 digits are kept).
class PaidCard {
  const PaidCard(this.brand, this.last4);
  final String brand, last4;
}

/// Pay by card: card details → the bank checks it's you (code by SMS, "3-D Secure") → the amount is taken.
///
/// DESIGN MODE: nothing is charged. Any card that passes the checks (e.g. 4242 4242 4242 4242, a future
/// date, any 3-digit CVV) and any 6-digit code go through. When a card payment provider is connected,
/// its secure form or SDK takes these details, charges the card and tells the backend
/// (bookings.payment_status = 'paid'). The card number must never go to the E-KINAMBA API or be stored.
class CardPayScreen extends StatefulWidget {
  const CardPayScreen({super.key, required this.amount, required this.label});
  final int amount;
  final String label;

  @override
  State<CardPayScreen> createState() => _CardPayScreenState();
}

class _CardPayScreenState extends State<CardPayScreen> {
  String _view = 'card'; // card | wait | otp
  String _waitTitle = '';
  final _number = TextEditingController(), _name = TextEditingController(), _exp = TextEditingController();
  final _cvv = TextEditingController(), _otp = TextEditingController();
  final _cvvFocus = FocusNode();
  Map<String, bool> _bad = {};
  String _brand = '', _last4 = '';
  bool _resent = false;

  String get _amount => '${rwf(widget.amount)} RWF';

  @override
  void initState() {
    super.initState();
    _cvvFocus.addListener(() => setState(() {}));
    for (final c in [_number, _name, _exp, _cvv, _otp]) {
      c.addListener(() => setState(() {}));
    }
  }

  @override
  void dispose() {
    for (final c in [_number, _name, _exp, _cvv, _otp]) {
      c.dispose();
    }
    _cvvFocus.dispose();
    super.dispose();
  }

  static String digits(String v) => v.replaceAll(RegExp(r'\D'), '');

  static String brandOf(String n) {
    if (n.startsWith('4')) return 'Visa';
    if (RegExp(r'^(5[1-5]|2(2[2-9]|[3-6]\d|7[01]|720))').hasMatch(n)) return 'Mastercard';
    return '';
  }

  /// Luhn check: catches a wrong or mistyped card number.
  static bool luhn(String n) {
    var sum = 0;
    for (var i = 0; i < n.length; i++) {
      var d = int.parse(n[n.length - 1 - i]);
      if (i.isOdd) {
        d *= 2;
        if (d > 9) d -= 9;
      }
      sum += d;
    }
    return n.isNotEmpty && sum % 10 == 0;
  }

  static bool expOk(String v) {
    final m = RegExp(r'^(\d{2})/(\d{2})$').firstMatch(v);
    if (m == null) return false;
    final month = int.parse(m[1]!), year = 2000 + int.parse(m[2]!);
    if (month < 1 || month > 12) return false;
    final now = DateTime.now();
    return DateTime(year, month + 1, 1).isAfter(now) && year < now.year + 20;
  }

  void _wait(String title, int ms, VoidCallback then) {
    FocusScope.of(context).unfocus();
    setState(() {
      _view = 'wait';
      _waitTitle = title;
    });
    Future.delayed(Duration(milliseconds: ms), () {
      if (mounted) then();
    });
  }

  void _go() {
    if (_view == 'card') {
      final n = digits(_number.text);
      final bad = {
        'number': n.length != 16 || brandOf(n).isEmpty || !luhn(n),
        'name': _name.text.trim().length < 3,
        'exp': !expOk(_exp.text),
        'cvv': _cvv.text.length != 3,
      };
      setState(() => _bad = bad);
      if (bad.values.any((b) => b)) return;
      _brand = brandOf(n);
      _last4 = n.substring(12);
      _wait('Contacting your bank…', 1400, () => setState(() => _view = 'otp'));
    } else if (_view == 'otp') {
      final bad = _otp.text.length != 6;
      setState(() => _bad = {'otp': bad});
      if (bad) return;
      _wait('Taking $_amount from your card…', 1600, () => Navigator.of(context).pop(PaidCard(_brand, _last4)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final n = digits(_number.text);
    final shown = (n + '················'.substring(n.length))
        .replaceAllMapped(RegExp(r'(.{4})(?=.)'), (m) => '${m[1]} ')
        .replaceAll('·', '•');
    final brand = brandOf(n);
    // Keyboard open: drop the amount box and the card logos (the amount is on the button) so the
    // form keeps room to show the field being typed in.
    final typing = MediaQuery.viewInsetsOf(context).bottom > 0;
    return PopScope(
      canPop: _view == 'card',
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && _view == 'otp') setState(() => _view = 'card');
      },
      child: Scaffold(
        backgroundColor: Ek.bg,
        body: Column(
          children: [
            TealHeader(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  HeaderTitle(
                    caption: 'Secure payment',
                    title: 'Pay by card',
                    onBack: _view == 'wait' ? null : () => _view == 'otp' ? setState(() => _view = 'card') : Navigator.of(context).pop(),
                  ),
                  AnimatedSize(
                    duration: const Duration(milliseconds: 220),
                    curve: Ek.ease,
                    child: typing
                        ? const SizedBox(width: double.infinity)
                        : Container(
                            margin: const EdgeInsets.only(top: 16),
                            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.08),
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text('Amount to pay', style: TextStyle(fontSize: 12, color: Colors.white.withValues(alpha: 0.7))),
                                const SizedBox(height: 2),
                                Text(
                                  _amount,
                                  style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: Colors.white, height: 1.15),
                                ),
                                const SizedBox(height: 2),
                                Text(widget.label, style: TextStyle(fontSize: 12.5, color: Colors.white.withValues(alpha: 0.7))),
                              ],
                            ),
                          ),
                  ),
                ],
              ),
            ),
            Expanded(
              child: AnimatedSwitcher(
                duration: const Duration(milliseconds: 300),
                child: switch (_view) {
                  'wait' => _waitView(),
                  'otp' => _otpView(),
                  _ => _cardView(shown, brand),
                },
              ),
            ),
            if (_view != 'wait')
              SafeArea(
                top: false,
                minimum: const EdgeInsets.fromLTRB(18, 12, 18, 14),
                child: Column(
                  children: [
                    CyanButton(
                      _view == 'otp' ? 'Confirm and pay $_amount' : 'Pay $_amount',
                      icon: 'lock',
                      full: true,
                      upper: false,
                      onTap: _go,
                    ),
                    if (!typing) ...[
                      const SizedBox(height: 10),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const Text(
                            'VISA',
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w900,
                              fontStyle: FontStyle.italic,
                              color: Color(0xFF1A1F71),
                            ),
                          ),
                          const SizedBox(width: 12),
                          SizedBox(
                            width: 30,
                            height: 18,
                            child: Stack(
                              children: [
                                const Positioned(left: 0, child: CircleAvatar(radius: 9, backgroundColor: Color(0xFFEB001B))),
                                Positioned(
                                  left: 12,
                                  child: CircleAvatar(radius: 9, backgroundColor: const Color(0xFFF79E1B).withValues(alpha: 0.9)),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _err(String k, String text) => _bad[k] == true
      ? Padding(
          padding: const EdgeInsets.only(top: 0, bottom: 12),
          child: Text(text, style: const TextStyle(fontSize: 12.5, color: Ek.error)),
        )
      : const SizedBox.shrink();

  Widget _cardView(String shown, String brand) {
    final back = _cvvFocus.hasFocus;
    return ListView(
      key: const ValueKey('card'),
      padding: const EdgeInsets.fromLTRB(18, 18, 18, 8),
      children: [
        // The card that fills in as you type (turns over for the CVV)
        TweenAnimationBuilder<double>(
          tween: Tween(end: back ? 1 : 0),
          duration: const Duration(milliseconds: 500),
          curve: Ek.ease,
          builder: (_, t, _) => Transform(
            alignment: Alignment.center,
            transform: Matrix4.identity()
              ..setEntry(3, 2, 0.001)
              ..rotateY(3.1416 * t),
            child: AspectRatio(
              aspectRatio: 1.586,
              child: Container(
                margin: const EdgeInsets.only(bottom: 20),
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(20),
                  gradient: const LinearGradient(
                    begin: Alignment(-0.7, -1),
                    end: Alignment(0.7, 1),
                    colors: [Ek.teal, Ek.ink],
                    stops: [0, 0.85],
                  ),
                  boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.28), blurRadius: 32, offset: const Offset(0, 16))],
                ),
                child: t > 0.5
                    ? Column(
                        children: [
                          const SizedBox(height: 22),
                          Container(height: 40, color: const Color(0xFF00161B)),
                        ],
                      )
                    : Stack(
                        children: [
                          Positioned(
                            right: -80,
                            top: -90,
                            child: Container(
                              width: 260,
                              height: 220,
                              decoration: BoxDecoration(
                                gradient: RadialGradient(colors: [Ek.accent.withValues(alpha: 0.45), Ek.accent.withValues(alpha: 0)]),
                              ),
                            ),
                          ),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Row(
                                children: [
                                  SvgPicture.string(_chip, width: 44, height: 34),
                                  const Spacer(),
                                  if (brand == 'Visa')
                                    const Text(
                                      'VISA',
                                      style: TextStyle(
                                        fontSize: 22,
                                        fontWeight: FontWeight.w900,
                                        fontStyle: FontStyle.italic,
                                        color: Colors.white,
                                      ),
                                    ),
                                  if (brand == 'Mastercard')
                                    SizedBox(
                                      width: 46,
                                      height: 28,
                                      child: Stack(
                                        children: [
                                          const Positioned(left: 0, child: CircleAvatar(radius: 14, backgroundColor: Color(0xFFEB001B))),
                                          Positioned(
                                            left: 18,
                                            child: CircleAvatar(
                                              radius: 14,
                                              backgroundColor: const Color(0xFFF79E1B).withValues(alpha: 0.9),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                ],
                              ),
                              FittedBox(
                                fit: BoxFit.scaleDown,
                                alignment: Alignment.centerLeft,
                                child: Text(
                                  shown,
                                  style: const TextStyle(
                                    fontSize: 21,
                                    fontWeight: FontWeight.w700,
                                    letterSpacing: 1.6,
                                    color: Colors.white,
                                    fontFeatures: [FontFeature.tabularFigures()],
                                  ),
                                ),
                              ),
                              Row(
                                crossAxisAlignment: CrossAxisAlignment.end,
                                children: [
                                  Expanded(
                                    child: _cardLabel(
                                      'Card holder',
                                      _name.text.trim().isEmpty ? 'YOUR NAME' : _name.text.trim().toUpperCase(),
                                    ),
                                  ),
                                  _cardLabel('Expires', _exp.text.isEmpty ? 'MM/YY' : _exp.text, end: true),
                                ],
                              ),
                            ],
                          ),
                        ],
                      ),
              ),
            ),
          ),
        ),

        EkField(
          label: 'Card number',
          controller: _number,
          hint: '1234 5678 9012 3456',
          icon: 'credit-card',
          keyboard: TextInputType.number,
          autofill: const [AutofillHints.creditCardNumber],
          formatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(16), _GroupFormatter()],
          error: _bad['number'] == true ? 'Check the card number. We take Visa and Mastercard.' : null,
        ),
        EkField(
          label: 'Name on card',
          controller: _name,
          hint: 'As it is written on the card',
          caps: TextCapitalization.characters,
          autofill: const [AutofillHints.creditCardName],
          error: _bad['name'] == true ? 'Write the name on the card.' : null,
        ),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: EkField(
                label: 'Expiry date',
                controller: _exp,
                hint: 'MM/YY',
                keyboard: TextInputType.number,
                autofill: const [AutofillHints.creditCardExpirationDate],
                formatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(4), _ExpiryFormatter()],
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: EkField(
                label: 'CVV',
                controller: _cvv,
                hint: '123',
                icon: 'lock',
                obscure: true,
                focusNode: _cvvFocus,
                keyboard: TextInputType.number,
                autofill: const [AutofillHints.creditCardSecurityCode],
                formatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(3)],
              ),
            ),
          ],
        ),
        _err('exp', 'Check the expiry date. The card may have expired.'),
        _err('cvv', 'The CVV is the 3 numbers on the back of the card.'),
        Container(
          margin: const EdgeInsets.only(top: 4),
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          decoration: BoxDecoration(color: Ek.sunken, borderRadius: BorderRadius.circular(16)),
          child: const Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              EkIcon('shield-check', size: 20, color: Ek.accentDark),
              SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Your card details go straight to our payment partner over a secure connection. E-KINAMBA never sees or keeps them.',
                  style: TextStyle(fontSize: 12.5, height: 1.4),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _cardLabel(String label, String value, {bool end = false}) => Column(
    crossAxisAlignment: end ? CrossAxisAlignment.end : CrossAxisAlignment.start,
    children: [
      Text(label.toUpperCase(), style: TextStyle(fontSize: 9.5, color: Colors.white.withValues(alpha: 0.65), letterSpacing: 0.8)),
      Text(
        value,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Colors.white, letterSpacing: 0.5),
      ),
    ],
  );

  Widget _waitView() => Center(
    key: const ValueKey('wait'),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        const SizedBox(
          width: 56,
          height: 56,
          child: CircularProgressIndicator(strokeWidth: 5, color: Ek.accent, backgroundColor: Ek.sunken),
        ),
        const SizedBox(height: 24),
        Text(_waitTitle, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
        const SizedBox(height: 6),
        const Text('Don’t close this page.', style: TextStyle(fontSize: 13.5, color: Ek.muted)),
        const SizedBox(height: 60),
      ],
    ),
  );

  Widget _otpView() => ListView(
    key: const ValueKey('otp'),
    padding: const EdgeInsets.fromLTRB(18, 24, 18, 8),
    children: [
      const Center(child: IconTile('shield-check', size: 60, iconSize: 30, radius: 20, dark: true)),
      const SizedBox(height: 12),
      const Text(
        'Confirm it’s you',
        textAlign: TextAlign.center,
        style: TextStyle(fontSize: 19, fontWeight: FontWeight.w800),
      ),
      const SizedBox(height: 6),
      Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 300),
          child: Text.rich(
            TextSpan(
              children: [
                const TextSpan(text: 'Your bank sent a 6-digit code by SMS to the phone number linked to your card '),
                TextSpan(
                  text: '$_brand •••• $_last4',
                  style: const TextStyle(color: Ek.ink, fontWeight: FontWeight.w700),
                ),
                const TextSpan(text: '.'),
              ],
            ),
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 13.5, height: 1.5, color: Ek.muted),
          ),
        ),
      ),
      const SizedBox(height: 18),
      EkField(
        label: 'Code from your bank',
        controller: _otp,
        hint: '••••••',
        keyboard: TextInputType.number,
        autofill: const [AutofillHints.oneTimeCode],
        formatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(6)],
        textAlign: TextAlign.center,
        style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, letterSpacing: 12, color: Ek.ink),
        error: _bad['otp'] == true ? 'Type the 6 numbers from the SMS.' : null,
      ),
      Center(
        child: TextButton(
          onPressed: _resent
              ? null
              : () {
                  setState(() => _resent = true);
                  Future.delayed(const Duration(seconds: 20), () {
                    if (mounted) setState(() => _resent = false);
                  });
                },
          child: Text(
            _resent ? 'New code sent' : 'Didn’t get it? Send the code again',
            style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: _resent ? Ek.muted : Ek.accentDark),
          ),
        ),
      ),
    ],
  );

  /// Gold chip with the contact lines.
  static const _chip =
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 42 32"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f6e3a1"/><stop offset=".5" stop-color="#e0bd62"/><stop offset="1" stop-color="#b98f35"/></linearGradient></defs><rect x=".5" y=".5" width="41" height="31" rx="6" fill="url(#g)" stroke="#a37b28" stroke-opacity=".5"/><g fill="none" stroke="#8a6620" stroke-opacity=".7" stroke-width="1.1" stroke-linecap="round"><path d="M.5 11h11.5M.5 21h11.5M30 11h11.5M30 21h11.5"/><path d="M12 .5v8.5a4 4 0 0 0 4 4M30 .5v8.5a4 4 0 0 1-4 4M12 31.5V23a4 4 0 0 1 4-4M30 31.5V23a4 4 0 0 0-4-4"/><rect x="16" y="11" width="10" height="10" rx="2.5"/><path d="M21 .5V11M21 21v10.5"/></g></svg>';
}

/// 4242424242424242 → "4242 4242 4242 4242"
class _GroupFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(TextEditingValue oldValue, TextEditingValue newValue) {
    final d = newValue.text.replaceAll(' ', '');
    final t = d.replaceAllMapped(RegExp(r'(\d{4})(?=\d)'), (m) => '${m[1]} ');
    return TextEditingValue(
      text: t,
      selection: TextSelection.collapsed(offset: t.length),
    );
  }
}

/// "0829" → "08/29"; "4" → "04/"
class _ExpiryFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(TextEditingValue oldValue, TextEditingValue newValue) {
    var d = newValue.text.replaceAll('/', '');
    if (d.length == 1 && int.parse(d) > 1) d = '0$d';
    final deleting = newValue.text.length < oldValue.text.length;
    final t = d.length > 2 || (d.length == 2 && !deleting) ? '${d.substring(0, 2)}/${d.substring(2)}' : d;
    return TextEditingValue(
      text: t,
      selection: TextSelection.collapsed(offset: t.length),
    );
  }
}
