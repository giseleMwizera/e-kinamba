// What the driver screens show. Field names follow the E-KINAMBA API / database:
//   GET /api/bookings (driver: own jobs) and GET /api/bookings/{id} (customer phone, car wash,
//   notes, history); PATCH /api/bookings/{id}/status moves a job on.

/// One job = one booking assigned to this driver.
class Job {
  Job({
    required this.id,
    required this.reference,
    required this.status,
    required this.packageName,
    required this.make,
    required this.model,
    required this.plate,
    this.color,
    required this.customerName,
    this.customerPhone,
    required this.pickupAddress,
    required this.deliveryAddress,
    this.scheduledAt,
    required this.createdAt,
    this.carWash,
    this.notes,
    Map<String, String>? history,
  }) : history = history ?? {};

  final int id;
  final String reference; // EK-2026-000145
  String status;
  final String packageName;
  final String make, model, plate;
  final String? color;
  final String customerName;
  String? customerPhone; // only in GET /api/bookings/{id}
  final String pickupAddress, deliveryAddress;
  final DateTime? scheduledAt; // null = as soon as possible
  final DateTime createdAt;
  String? carWash, notes;
  final Map<String, String> history; // status → 'HH:MM'

  String get car => '$make $model';
  String get shortRef => reference.substring(reference.length - 6);
  bool get isOpen => !['delivered', 'completed', 'cancelled'].contains(status);
  bool get isDone => status == 'delivered' || status == 'completed';
  bool get started => isOpen && status != 'driver_assigned';
  bool get sameReturn => deliveryAddress == pickupAddress;
  String get customerFirst => customerName.split(' ').first;
}

/// The job as five steps for the driver.
class DriveStep {
  const DriveStep(this.label, this.icon, this.statuses);
  final String label, icon;
  final List<String> statuses;
}

const kDriveSteps = [
  DriveStep('Pick up', 'steering-wheel', ['driver_assigned', 'driver_en_route']),
  DriveStep('To wash', 'route', ['collected', 'in_transit']),
  DriveStep('Washing', 'sparkle-car', ['washing', 'inspected', 'ready_for_delivery']),
  DriveStep('Return', 'route', ['returning']),
  DriveStep('Delivered', 'map-pin-home', ['delivered', 'completed']),
];

int driveStep(String status) => kDriveSteps.indexWhere((s) => s.statuses.contains(status));

/// What the driver does next: the status it moves to, the button, and what the customer is told.
class NextMove {
  const NextMove(this.status, this.button, this.icon, this.confirm, this.hint);
  final String status, button, icon, confirm, hint;
}

/// The statuses a driver may set (BookingController::updateStatus $driverAllowed), in order.
const kNext = {
  'driver_assigned': NextMove('driver_en_route', 'Start trip to customer', 'steering-wheel', 'Going to the customer?',
      'The customer sees that you are on the way.'),
  'driver_en_route': NextMove('collected', 'I picked up the car', 'car', 'Got the car?',
      'Check the car with the customer before you drive off.'),
  'collected': NextMove('in_transit', 'Drive to the car wash', 'route', 'Leaving for the car wash?',
      'The customer sees the car is on its way to the wash.'),
  'in_transit': NextMove('washing', 'Car handed to the car wash', 'car-wash', 'Car at the car wash?',
      'Hand the car and the package to the car wash team.'),
  'washing': NextMove('inspected', 'Wash checked', 'shield-check', 'Is the wash done well?',
      'Check inside and out against the package.'),
  'inspected': NextMove('ready_for_delivery', 'Ready to take back', 'check', 'Ready to take it back?',
      'The customer sees their car is ready.'),
  'ready_for_delivery': NextMove('returning', 'Start return trip', 'route', 'Taking the car back?',
      'The customer sees the car is coming back.'),
  'returning': NextMove('delivered', 'Delivered to the customer', 'map-pin-home', 'Car handed back?',
      'Hand the keys to the customer. This finishes the job.'),
};

/// What each status means to the driver: (headline, timeline line).
const kJobText = {
  'driver_assigned': ('New job', 'Job given to you'),
  'driver_en_route': ('On the way to the customer', 'Trip to the customer started'),
  'collected': ('Car picked up', 'Car picked up'),
  'in_transit': ('Driving to the car wash', 'Left for the car wash'),
  'washing': ('At the car wash', 'Handed to the car wash'),
  'inspected': ('Wash checked', 'Wash checked'),
  'ready_for_delivery': ('Ready to take back', 'Ready to take back'),
  'returning': ('Taking the car back', 'Return trip started'),
  'delivered': ('Delivered', 'Delivered to the customer'),
  'completed': ('Completed', 'Completed'),
  'cancelled': ('Cancelled', 'Cancelled'),
};

/// The flow a driver sees in the timeline.
const kJobFlow = [
  'driver_assigned', 'driver_en_route', 'collected', 'in_transit', 'washing',
  'inspected', 'ready_for_delivery', 'returning', 'delivered',
];

/// Where the driver should be heading for this status: (label, address or null for the car wash).
(String, String?) whereTo(Job j) => switch (j.status) {
      'driver_assigned' || 'driver_en_route' => ('Pick up at', j.pickupAddress),
      'collected' || 'in_transit' || 'washing' || 'inspected' || 'ready_for_delivery' => ('Car wash', null),
      _ => ('Return to', j.deliveryAddress),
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
bool sameDay(DateTime a, DateTime b) => a.year == b.year && a.month == b.month && a.day == b.day;

/// "Today, 11:30", "Tomorrow, 09:00", "Fri 5 Dec, 09:00" or "As soon as possible".
String whenText(DateTime? at, DateTime now) {
  if (at == null) return 'As soon as possible';
  final diff = DateTime(at.year, at.month, at.day).difference(DateTime(now.year, now.month, now.day)).inDays;
  if (diff == 0) return 'Today, ${hm(at)}';
  if (diff == 1) return 'Tomorrow, ${hm(at)}';
  if (diff == -1) return 'Yesterday, ${hm(at)}';
  return '${weekday(at)} ${dayMonth(at)}, ${hm(at)}';
}

/// 'YYYY-MM-DD HH:MM:SS' from the API → DateTime.
DateTime? parseApiDate(String? s) => (s == null || s.isEmpty) ? null : DateTime.tryParse(s.replaceFirst(' ', 'T'));
