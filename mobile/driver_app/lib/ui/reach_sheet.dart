import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import 'theme.dart';

/// "Call" asks how: phone call or WhatsApp. "Message": SMS or WhatsApp.
/// WhatsApp has no link that starts a call directly, so "WhatsApp call" opens the chat and the
/// customer taps the call button there.
Future<void> showReachSheet(BuildContext context, {required bool call, required String phone, required String name}) {
  final tel = phone.replaceAll(RegExp(r'[^\d+]'), '');
  final wa = tel.replaceAll(RegExp(r'\D'), '');
  return showEkSheet(
    context,
    builder: (ctx) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      SheetHead(icon: call ? 'phone' : 'chat', title: '${call ? 'Call' : 'Message'} $name', sub: phone),
      if (call)
        _Option(icon: 'phone', title: 'Phone call', note: 'Uses your airtime', uri: Uri.parse('tel:$tel'))
      else
        _Option(icon: 'sms', title: 'SMS', note: 'A normal text message', uri: Uri.parse('sms:$tel')),
      const SizedBox(height: 10),
      _Option(
        icon: 'whatsapp',
        title: call ? 'WhatsApp call' : 'WhatsApp',
        note: call ? 'Opens the chat, then tap the call button' : 'Opens a chat, uses internet',
        uri: Uri.parse('https://wa.me/$wa'),
        whatsapp: true,
      ),
    ]),
  );
}

class _Option extends StatelessWidget {
  const _Option({required this.icon, required this.title, required this.note, required this.uri, this.whatsapp = false});
  final String icon, title, note;
  final Uri uri;
  final bool whatsapp;

  @override
  Widget build(BuildContext context) {
    return Pressable(
      scale: 0.98,
      onTap: () async {
        Navigator.of(context).pop();
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      },
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: Ek.line, width: 1.5),
        ),
        child: Row(children: [
          IconTile(icon, bg: whatsapp ? const Color(0xFF25D366) : Ek.sunken, fg: whatsapp ? Colors.white : Ek.accentDark),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
              Text(note, style: const TextStyle(fontSize: 12, color: Ek.muted)),
            ]),
          ),
          const EkIcon('chevron-right', size: 18, color: Ek.grey),
        ]),
      ),
    );
  }
}
