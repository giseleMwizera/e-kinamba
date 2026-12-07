import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:http/http.dart' as http;
import 'package:latlong2/latlong.dart';

import '../ui/theme.dart';

/// A picked pickup spot: bookings.pickup_lat / pickup_lng and the street name.
class Picked {
  const Picked(this.lat, this.lng, this.address);
  final double lat, lng;
  final String address;
}

class LocateError implements Exception {
  LocateError(this.message);
  final String message;
}

const _kigali = LatLng(-1.9441, 30.0619);

/// The phone's location (asks the customer for permission).
Future<(double, double)> locateMe() async {
  if (!await Geolocator.isLocationServiceEnabled()) {
    throw LocateError('Location is off on your phone. Turn it on, or pick it on the map.');
  }
  var perm = await Geolocator.checkPermission();
  if (perm == LocationPermission.denied) perm = await Geolocator.requestPermission();
  if (perm == LocationPermission.denied || perm == LocationPermission.deniedForever) {
    throw LocateError('Location is turned off for E-KINAMBA. Allow it in your settings, or pick it on the map.');
  }
  try {
    final p = await Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(accuracy: LocationAccuracy.high, timeLimit: Duration(seconds: 12)),
    );
    return (p.latitude, p.longitude);
  } catch (_) {
    throw LocateError(kIsWeb
        ? 'Your phone only shares its location on a secure (https) site. Pick it on the map instead.'
        : 'We couldn’t find you just now. Try again, or pick it on the map.');
  }
}

/// Coordinates → "KG 5 Ave, Kimihurura, Kigali" (OpenStreetMap Nominatim: free, light use only;
/// for launch use a geocoding service with an agreement).
Future<String> addressAt(double lat, double lng) async {
  String pin() => 'Pinned location (${lat.toStringAsFixed(5)}, ${lng.toStringAsFixed(5)})';
  try {
    final res = await http
        .get(
          Uri.parse('https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=17&accept-language=en&lat=$lat&lon=$lng'),
          headers: {'Accept': 'application/json'},
        )
        .timeout(const Duration(seconds: 10));
    if (res.statusCode != 200) return pin();
    final j = jsonDecode(res.body) as Map<String, dynamic>;
    final a = (j['address'] as Map?)?.cast<String, dynamic>() ?? {};
    final parts = <String>[];
    for (final p in [
      a['road'] ?? a['pedestrian'] ?? a['amenity'] ?? a['building'],
      a['suburb'] ?? a['neighbourhood'] ?? a['quarter'],
      a['city'] ?? a['town'] ?? a['county'] ?? 'Kigali',
    ]) {
      if (p is String && p.isNotEmpty && !parts.contains(p)) parts.add(p);
    }
    return parts.isEmpty ? (j['display_name'] as String? ?? pin()) : parts.join(', ');
  } catch (_) {
    return pin();
  }
}

/// Full-screen map: the pin stays in the middle (it lifts while the map moves) and the address
/// under it shows in the card at the bottom. "Use this location" returns it.
class MapPicker extends StatefulWidget {
  const MapPicker({super.key, this.start});
  final (double, double)? start;

  @override
  State<MapPicker> createState() => _MapPickerState();
}

class _MapPickerState extends State<MapPicker> {
  final _map = MapController();
  bool _moving = false, _locating = false;
  String _addr = 'Finding the address…';
  Picked? _picked;
  Timer? _timer;
  int _asked = 0;
  late LatLng _center = widget.start == null ? _kigali : LatLng(widget.start!.$1, widget.start!.$2);

  @override
  void initState() {
    super.initState();
    _lookup();
    // No saved spot yet: try to start where the customer is (quietly)
    if (widget.start == null) {
      locateMe().then((p) {
        if (mounted) _map.move(LatLng(p.$1, p.$2), 17);
      }).catchError((_) {});
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  void _lookup() {
    setState(() => _addr = 'Finding the address…');
    _timer?.cancel();
    _timer = Timer(const Duration(milliseconds: 450), () async {
      final c = _center;
      final mine = ++_asked;
      final text = await addressAt(c.latitude, c.longitude);
      if (!mounted || mine != _asked) return; // a newer spot was asked for
      setState(() {
        _addr = text;
        _picked = Picked(c.latitude, c.longitude, text);
      });
    });
  }

  Future<void> _locate() async {
    setState(() => _locating = true);
    try {
      final p = await locateMe();
      _map.move(LatLng(p.$1, p.$2), 17);
    } on LocateError catch (e) {
      setState(() => _addr = e.message);
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  void _use() {
    final c = _center;
    final near = _picked != null && (_picked!.lat - c.latitude).abs() < 1e-4 && (_picked!.lng - c.longitude).abs() < 1e-4;
    var p = near ? _picked! : Picked(c.latitude, c.longitude, _addr);
    if (p.address.startsWith('Finding')) {
      p = Picked(c.latitude, c.longitude, 'Pinned location (${c.latitude.toStringAsFixed(5)}, ${c.longitude.toStringAsFixed(5)})');
    }
    Navigator.of(context).pop(p);
  }

  @override
  Widget build(BuildContext context) {
    final pad = MediaQuery.paddingOf(context);
    return Scaffold(
      backgroundColor: const Color(0xFFE9F8FB),
      body: Stack(children: [
        FlutterMap(
          mapController: _map,
          options: MapOptions(
            initialCenter: _center,
            initialZoom: 16,
            interactionOptions: const InteractionOptions(flags: InteractiveFlag.all & ~InteractiveFlag.rotate),
            onPositionChanged: (cam, hasGesture) {
              _center = cam.center;
              if (!_moving) setState(() => _moving = true);
            },
            onMapEvent: (e) {
              if (e is MapEventMoveEnd || e is MapEventFlingAnimationEnd || e is MapEventDoubleTapZoomEnd || e is MapEventScrollWheelZoom) {
                setState(() => _moving = false);
                _lookup();
              }
            },
          ),
          children: [
            TileLayer(
              urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
              userAgentPackageName: 'rw.ekinamba.customer',
              maxZoom: 19,
            ),
            // ignore: deprecated_member_use
            const SimpleAttributionWidget(source: Text('OpenStreetMap contributors', style: TextStyle(fontSize: 9))),
          ],
        ),

        // The pin: its stick tip is the map centre
        IgnorePointer(
          child: Center(
            child: Transform.translate(
              offset: const Offset(0, -33),
              child: Column(mainAxisSize: MainAxisSize.min, children: [
                AnimatedSlide(
                  offset: _moving ? const Offset(0, -0.2) : Offset.zero,
                  duration: const Duration(milliseconds: 200),
                  curve: Ek.ease,
                  child: Container(
                    width: 50,
                    height: 50,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      color: Ek.ink,
                      border: Border.all(color: Colors.white, width: 4),
                      boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.35), blurRadius: 22, offset: const Offset(0, 10))],
                    ),
                    child: const EkIcon('map-pin-home', size: 24, color: Ek.accent),
                  ),
                ),
                Container(
                  width: 4,
                  height: 16,
                  decoration: const BoxDecoration(color: Ek.ink, borderRadius: BorderRadius.vertical(bottom: Radius.circular(4))),
                ),
                AnimatedScale(
                  scale: _moving ? 1.6 : 1,
                  duration: const Duration(milliseconds: 200),
                  child: Container(
                    width: 12,
                    height: 6,
                    decoration: BoxDecoration(
                      color: Ek.ink.withValues(alpha: _moving ? 0.18 : 0.35),
                      borderRadius: const BorderRadius.all(Radius.elliptical(12, 6)),
                    ),
                  ),
                ),
              ]),
            ),
          ),
        ),

        // Top: close and title
        Positioned(
          top: 0,
          left: 0,
          right: 0,
          child: Container(
            padding: EdgeInsets.fromLTRB(16, pad.top + 14, 16, 26),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [Ek.ink.withValues(alpha: 0.85), Ek.ink.withValues(alpha: 0)],
              ),
            ),
            child: Row(children: [
              Pressable(
                onTap: () => Navigator.of(context).pop(),
                child: Container(
                  width: 42,
                  height: 42,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: Colors.white.withValues(alpha: 0.95),
                    boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.2), blurRadius: 12, offset: const Offset(0, 4))],
                  ),
                  child: const EkIcon('close', size: 16),
                ),
              ),
              const SizedBox(width: 12),
              const Text('Move the map to your car',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Colors.white, shadows: [Shadow(blurRadius: 6, color: Colors.black38)])),
            ]),
          ),
        ),

        // Go to my location
        Positioned(
          right: 16,
          bottom: pad.bottom + 196,
          child: Pressable(
            onTap: _locating ? null : _locate,
            child: Container(
              width: 48,
              height: 48,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white,
                boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.2), blurRadius: 16, offset: const Offset(0, 6))],
              ),
              child: _locating
                  ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Ek.accentDark))
                  : const EkIcon('target', size: 22, color: Ek.accentDark),
            ),
          ),
        ),

        // The address under the pin
        Positioned(
          left: 12,
          right: 12,
          bottom: pad.bottom + 12,
          child: Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(24),
              boxShadow: [BoxShadow(color: Ek.ink.withValues(alpha: 0.25), blurRadius: 34, offset: const Offset(0, 14))],
            ),
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              const Text('PICKUP HERE', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Ek.accentDark, letterSpacing: 0.9)),
              const SizedBox(height: 4),
              SizedBox(
                height: 44,
                child: Text(_addr,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, height: 1.3, color: _moving ? Ek.muted : Ek.ink)),
              ),
              const SizedBox(height: 10),
              CyanButton('Use this location', icon: 'check', full: true, onTap: _use),
            ]),
          ),
        ),
      ]),
    );
  }
}
