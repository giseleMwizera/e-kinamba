// Data models shared by the customer and driver apps.
// Field names mirror the E-KINAMBA API JSON.

class ApiUser {
  final int id;
  final String role;
  final String fullName;
  final String? email;
  final String phone;
  final String status;

  ApiUser({
    required this.id,
    required this.role,
    required this.fullName,
    this.email,
    required this.phone,
    required this.status,
  });

  factory ApiUser.fromJson(Map<String, dynamic> j) => ApiUser(
        id: j['id'] as int,
        role: j['role'] as String,
        fullName: j['full_name'] as String,
        email: j['email'] as String?,
        phone: j['phone'] as String,
        status: j['status'] as String? ?? 'active',
      );
}

class Package {
  final int id;
  final String name;
  final String? description;
  final double price;
  final int durationMinutes;

  Package({
    required this.id,
    required this.name,
    this.description,
    required this.price,
    required this.durationMinutes,
  });

  factory Package.fromJson(Map<String, dynamic> j) => Package(
        id: j['id'] as int,
        name: j['name'] as String,
        description: j['description'] as String?,
        price: double.parse(j['price'].toString()),
        durationMinutes: j['duration_minutes'] as int? ?? 60,
      );
}

class Vehicle {
  final int id;
  final String make;
  final String model;
  final String plateNumber;
  final String vehicleType;
  final String? color;

  Vehicle({
    required this.id,
    required this.make,
    required this.model,
    required this.plateNumber,
    required this.vehicleType,
    this.color,
  });

  String get label => '$make $model · $plateNumber';

  factory Vehicle.fromJson(Map<String, dynamic> j) => Vehicle(
        id: j['id'] as int,
        make: j['make'] as String,
        model: j['model'] as String,
        plateNumber: j['plate_number'] as String,
        vehicleType: j['vehicle_type'] as String? ?? 'sedan',
        color: j['color'] as String?,
      );
}

/// The 12-state booking lifecycle (+ cancelled), in order.
const List<String> kBookingStatuses = [
  'requested',
  'payment_confirmed',
  'driver_assigned',
  'driver_en_route',
  'collected',
  'in_transit',
  'washing',
  'inspected',
  'ready_for_delivery',
  'returning',
  'delivered',
  'completed',
  'cancelled',
];

String prettyStatus(String s) =>
    s.split('_').map((w) => w.isEmpty ? w : '${w[0].toUpperCase()}${w.substring(1)}').join(' ');

class Booking {
  final int id;
  final String reference;
  final String status;
  final String? paymentStatus;
  final double totalAmount;
  final String? packageName;
  final String? make;
  final String? model;
  final String? plateNumber;
  final String? pickupAddress;
  final String? deliveryAddress;
  final String? customerName;
  final String? driverName;
  final String? customerPhone; // GET /api/bookings/{id}
  final String? carWashName; // GET /api/bookings/{id}
  final String? customerNotes;
  final String? scheduledAt; // 'YYYY-MM-DD HH:MM:SS', null = as soon as possible
  final String? createdAt;
  final List<BookingHistory> history;

  Booking({
    required this.id,
    required this.reference,
    required this.status,
    this.paymentStatus,
    required this.totalAmount,
    this.packageName,
    this.make,
    this.model,
    this.plateNumber,
    this.pickupAddress,
    this.deliveryAddress,
    this.customerName,
    this.driverName,
    this.customerPhone,
    this.carWashName,
    this.customerNotes,
    this.scheduledAt,
    this.createdAt,
    this.history = const [],
  });

  String get vehicleLabel =>
      [make, model].where((e) => e != null).join(' ') +
      (plateNumber != null ? ' · $plateNumber' : '');

  factory Booking.fromJson(Map<String, dynamic> j) => Booking(
        id: j['id'] as int,
        reference: j['reference'] as String,
        status: j['status'] as String,
        paymentStatus: j['payment_status'] as String?,
        totalAmount: double.parse((j['total_amount'] ?? '0').toString()),
        packageName: j['package_name'] as String?,
        make: j['make'] as String?,
        model: j['model'] as String?,
        plateNumber: j['plate_number'] as String?,
        pickupAddress: j['pickup_address'] as String?,
        deliveryAddress: j['delivery_address'] as String?,
        customerName: j['customer_name'] as String?,
        driverName: j['driver_name'] as String?,
        customerPhone: j['customer_phone'] as String?,
        carWashName: j['car_wash_name'] as String?,
        customerNotes: j['customer_notes'] as String?,
        scheduledAt: j['scheduled_at'] as String?,
        createdAt: j['created_at'] as String?,
        history: (j['history'] as List?)
                ?.map((h) => BookingHistory.fromJson(h as Map<String, dynamic>))
                .toList() ??
            const [],
      );
}

class BookingHistory {
  final String status;
  final String? note;
  final String createdAt;

  BookingHistory({required this.status, this.note, required this.createdAt});

  factory BookingHistory.fromJson(Map<String, dynamic> j) => BookingHistory(
        status: j['status'] as String,
        note: j['note'] as String?,
        createdAt: j['created_at'] as String? ?? '',
      );
}
