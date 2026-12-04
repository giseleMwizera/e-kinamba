// What the customer screens show. Field names follow the E-KINAMBA API / database:
//   packages (name, description, price, duration_minutes)
//   vehicles (make, model, plate_number, vehicle_type, color)
//   bookings (reference, status, payment_status, payment_method, package_price, collection_fee,
//             total_amount, pickup_address, delivery_address, scheduled_at, customer_notes)
//   booking_status_history (status, created_at), booking_photos (before / after)

/// Pickup and delivery fee — backend booking.default_collection_fee.
const int kPickupFee = 3000;

class WashPackage {
  const WashPackage({
    required this.id,
    required this.name,
    required this.short,
    required this.description,
    required this.price,
    required this.durationMinutes,
    required this.icon,
    this.features = const [],
    this.popular = false,
  });
  final int id;
  final String name, short, description, icon;
  final int price, durationMinutes;

  /// The checklist and the Popular tag are app content (the API has no feature lists).
  final List<String> features;
  final bool popular;

  String get washTime {
    if (durationMinutes < 60) return '$durationMinutes min';
    final h = durationMinutes ~/ 60, m = durationMinutes % 60;
    return m == 0 ? '$h ${h == 1 ? 'hour' : 'hours'}' : '$h h $m min';
  }
}

class Car {
  const Car({required this.id, required this.make, required this.model, required this.plate, required this.type, this.color});
  final int id;
  final String make, model, plate, type;
  final String? color;
  String get name => '$make $model';
}

class Driver {
  const Driver({required this.name, required this.phone, this.rating = 0});
  final String name, phone;
  final double rating;
  String get firstName => name.split(' ').first;
}

class Booking {
  Booking({
    required this.id,
    required this.reference,
    required this.status,
    required this.paymentStatus,
    required this.packageName,
    required this.packagePrice,
    required this.createdAt,
    required this.pickupAddress,
    required this.car,
    required this.paymentMethod,
    this.collectionFee = kPickupFee,
    this.scheduledAt,
    String? deliveryAddress,
    this.driver,
    this.carWash,
    this.notes,
    this.photosBefore = const [],
    this.history = const {},
  }) : deliveryAddress = deliveryAddress ?? pickupAddress;

  final int id;
  final String reference; // EK-2026-000145
  String status;
  String paymentStatus; // pending | paid | refunded
  final String packageName;
  final int packagePrice, collectionFee;
  final DateTime createdAt;
  final DateTime? scheduledAt; // null = as soon as possible
  final String pickupAddress, deliveryAddress;
  final Car car;
  final String paymentMethod; // momo | airtel | card | cash
  final Driver? driver;
  final String? carWash, notes;
  final List<String> photosBefore;

  /// status → time it happened ("08:05")
  final Map<String, String> history;

  int get total => packagePrice + collectionFee;
  String get shortRef => reference.substring(reference.length - 6);
  bool get isActive => !['delivered', 'completed', 'cancelled'].contains(status);
}

class PayMethod {
  const PayMethod(this.key, this.label, this.hint, this.icon);
  final String key, label, hint, icon;
}

const kPayMethods = [
  PayMethod('momo', 'MTN MoMo', 'Pay from your MoMo wallet', 'phone-app'),
  PayMethod('airtel', 'Airtel Money', 'Pay from Airtel Money', 'phone-app'),
  PayMethod('card', 'Card', 'Visa or Mastercard', 'credit-card'),
  PayMethod('cash', 'Cash', 'Pay the driver on return', 'cash'),
];
PayMethod payMethod(String key) => kPayMethods.firstWhere((m) => m.key == key, orElse: () => kPayMethods.first);

/// vehicles.vehicle_type
const kVehicleTypes = {'sedan': 'Sedan', 'suv': 'SUV', 'pickup': 'Pickup', 'van': 'Van', 'other': 'Other'};

/// The 12 booking statuses shown to the customer as five steps.
class CustStep {
  const CustStep(this.label, this.icon, this.statuses);
  final String label, icon;
  final List<String> statuses;
}

const kSteps = [
  CustStep('Booked', 'calendar', ['requested', 'payment_confirmed', 'driver_assigned', 'driver_en_route']),
  CustStep('Picked up', 'steering-wheel', ['collected', 'in_transit']),
  CustStep('Washing', 'sparkle-car', ['washing', 'inspected', 'ready_for_delivery']),
  CustStep('Coming back', 'route', ['returning']),
  CustStep('Delivered', 'map-pin-home', ['delivered', 'completed']),
];

int stepIndex(String status) => kSteps.indexWhere((s) => s.statuses.contains(status));

/// What each status means to the customer: (headline, timeline line).
const kStatusText = {
  'requested': ('Waiting for payment', 'Booking made'),
  'payment_confirmed': ('Finding you a driver', 'Payment received'),
  'driver_assigned': ('Driver assigned', 'Driver assigned'),
  'driver_en_route': ('Driver on the way to you', 'Driver on the way to you'),
  'collected': ('Your car was picked up', 'Car picked up'),
  'in_transit': ('On the way to the car wash', 'On the way to the car wash'),
  'washing': ('Your car is being washed', 'Washing started'),
  'inspected': ('Wash checked', 'Wash checked by our team'),
  'ready_for_delivery': ('Ready to come back', 'Ready to come back'),
  'returning': ('On its way back to you', 'On its way back to you'),
  'delivered': ('Delivered', 'Delivered to you'),
  'completed': ('Completed', 'Completed'),
  'cancelled': ('Cancelled', 'Cancelled'),
};

const kStatusIcons = {
  'requested': 'calendar', 'payment_confirmed': 'cash', 'driver_assigned': 'user', 'driver_en_route': 'steering-wheel',
  'collected': 'car', 'in_transit': 'route', 'washing': 'sparkle-car', 'inspected': 'shield-check',
  'ready_for_delivery': 'check', 'returning': 'route', 'delivered': 'map-pin-home', 'completed': 'check', 'cancelled': 'close',
};

/// Colour names → a swatch (vehicles.color is free text).
int colorSwatch(String? color) {
  const map = {
    'white': 0xFFF4F7F8, 'black': 0xFF1D2326, 'grey': 0xFF8A959A, 'gray': 0xFF8A959A, 'silver': 0xFFC3CCD0,
    'red': 0xFFC62828, 'blue': 0xFF1F5FBF, 'green': 0xFF2E7D4F, 'yellow': 0xFFF2C200, 'brown': 0xFF7A5230,
    'beige': 0xFFD9C7A3, 'orange': 0xFFE8772E, 'gold': 0xFFC9A646,
  };
  return map[(color ?? '').trim().toLowerCase()] ?? 0xFFB5D3DA;
}

const _days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const _months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
String two(int n) => n.toString().padLeft(2, '0');
String hm(DateTime d) => '${two(d.hour)}:${two(d.minute)}';
String dayMonth(DateTime d) => '${d.day} ${_months[d.month - 1]}';
String weekday(DateTime d) => _days[d.weekday - 1];

/// "Today, 08:30", "Tomorrow, 09:00", "Fri 5 Dec, 09:00" or "As soon as possible".
String whenText(DateTime? at, DateTime now) {
  if (at == null) return 'As soon as possible';
  final today = DateTime(now.year, now.month, now.day);
  final day = DateTime(at.year, at.month, at.day);
  final diff = day.difference(today).inDays;
  if (diff == 0) return 'Today, ${hm(at)}';
  if (diff == 1) return 'Tomorrow, ${hm(at)}';
  return '${weekday(at)} ${dayMonth(at)}, ${hm(at)}';
}

/// "08:52" today, "Yesterday", or "21 Nov".
String agoText(DateTime at, DateTime now) {
  final today = DateTime(now.year, now.month, now.day);
  final day = DateTime(at.year, at.month, at.day);
  final diff = today.difference(day).inDays;
  if (diff == 0) return hm(at);
  if (diff == 1) return 'Yesterday';
  return dayMonth(at);
}

class Note {
  Note({required this.id, required this.icon, required this.tone, required this.title, required this.text, required this.at, required this.booking});
  final String id, icon, tone, title, text; // tone: live | done | off
  final DateTime at;
  final Booking booking;
}
