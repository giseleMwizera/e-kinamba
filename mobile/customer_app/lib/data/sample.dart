import 'models.dart';

// Sample data for design mode (no API_BASE_URL given). Shaped like the API:
//   GET /api/packages, /api/me, /api/vehicles, /api/bookings, /api/bookings/{id}
// Phone numbers use X digits on purpose so they never dial a real person.

const kPackages = [
  WashPackage(
      id: 1, name: 'Basic Wash', short: 'Basic', description: 'Exterior wash and drying', price: 8000, durationMinutes: 30,
      icon: 'car', features: ['Exterior wash', 'Hand dry', 'Tyre rinse']),
  WashPackage(
      id: 2, name: 'Standard Wash', short: 'Standard', description: 'Exterior and interior cleaning', price: 12000,
      durationMinutes: 45, icon: 'sparkle-car', features: ['Everything in Basic', 'Interior vacuum', 'Dashboard wipe'], popular: true),
  WashPackage(
      id: 3, name: 'Premium Wash', short: 'Premium', description: 'Deep interior and exterior cleaning', price: 20000,
      durationMinutes: 75, icon: 'diamond', features: ['Everything in Standard', 'Seat deep clean', 'Wax finish']),
  WashPackage(
      id: 4, name: 'Executive Detail', short: 'Executive', description: 'Full detailing, polishing and interior treatment',
      price: 45000, durationMinutes: 150, icon: 'crown', features: ['Everything in Premium', 'Machine polish', 'Leather treatment']),
];

/// How it works (the same four steps as the website).
const kHowSteps = [
  ('Book Online', 'Choose your package, pick a time and tell us where your car is.', 'calendar'),
  ('We Pick', 'A verified driver collects your car from your home or office.', 'steering-wheel'),
  ('We Wash', 'A trusted partner car wash cleans it the way your package says.', 'car-wash'),
  ('We Deliver', 'Your clean car is brought back to you, ready to drive.', 'sparkle-car'),
];

/// E-KINAMBA contact (placeholder until the real number is known).
const kContactPhone = '+250 788 30X XXX';

class SampleData {
  static final now = DateTime(2026, 12, 3, 9, 10);

  static const me = (
    fullName: 'Jean Habimana',
    phone: '+250 788 30X XX1',
    email: 'customer@example.rw',
    memberSince: 'August 2026',
    phoneVerified: true,
    emailVerified: false,
  );

  static List<Car> cars() => [
        const Car(id: 1, make: 'Toyota', model: 'RAV4', plate: 'RAD 123 A', type: 'suv', color: 'White'),
        const Car(id: 2, make: 'Hyundai', model: 'Tucson', plate: 'RAF 482 C', type: 'suv', color: 'Grey'),
      ];

  static List<Booking> bookings(List<Car> cars) {
    const eric = Driver(name: 'Eric Niyonsaba', phone: '+250 788 30X XX2', rating: 4.8);
    final rav4 = cars.first;
    return [
      Booking(
        id: 145, reference: 'EK-2026-000145', status: 'washing', paymentStatus: 'paid', packageName: 'Standard Wash',
        packagePrice: 12000, createdAt: DateTime(2026, 12, 3, 8, 5), pickupAddress: 'Kimihurura, KG 5 Ave', car: rav4,
        paymentMethod: 'momo', driver: eric, carWash: 'Kigali Shine Auto Spa', notes: 'Keys are with the guard at the gate.',
        photosBefore: ['assets/img/2-handover-sm.jpg', 'assets/img/2-pick-sm.jpg'],
        history: {
          'requested': '08:05', 'payment_confirmed': '08:06', 'driver_assigned': '08:09', 'driver_en_route': '08:12',
          'collected': '08:31', 'in_transit': '08:33', 'washing': '08:52',
        },
      ),
      Booking(
        id: 151, reference: 'EK-2026-000151', status: 'payment_confirmed', paymentStatus: 'paid', packageName: 'Basic Wash',
        packagePrice: 8000, createdAt: DateTime(2026, 12, 3, 9, 40), scheduledAt: DateTime(2026, 12, 5, 9, 0),
        pickupAddress: 'Kacyiru, KG 7 Ave (office)', car: rav4, paymentMethod: 'airtel',
        history: {'requested': '09:40', 'payment_confirmed': '09:41'},
      ),
      Booking(
        id: 118, reference: 'EK-2026-000118', status: 'completed', paymentStatus: 'paid', packageName: 'Premium Wash',
        packagePrice: 20000, createdAt: DateTime(2026, 11, 20, 18, 12), scheduledAt: DateTime(2026, 11, 21, 10, 0),
        pickupAddress: 'Kimihurura, KG 5 Ave', car: rav4, paymentMethod: 'card', driver: eric, carWash: 'Kigali Shine Auto Spa',
      ),
      Booking(
        id: 104, reference: 'EK-2026-000104', status: 'cancelled', paymentStatus: 'refunded', packageName: 'Standard Wash',
        packagePrice: 12000, createdAt: DateTime(2026, 11, 14, 11, 20), scheduledAt: DateTime(2026, 11, 14, 16, 0),
        pickupAddress: 'Kimihurura, KG 5 Ave', car: rav4, paymentMethod: 'momo',
      ),
      Booking(
        id: 97, reference: 'EK-2026-000097', status: 'completed', paymentStatus: 'paid', packageName: 'Basic Wash',
        packagePrice: 8000, createdAt: DateTime(2026, 11, 8, 9, 2), scheduledAt: DateTime(2026, 11, 8, 14, 0),
        pickupAddress: 'Kimihurura, KG 5 Ave', car: rav4, paymentMethod: 'cash', driver: eric, carWash: 'Kigali Shine Auto Spa',
      ),
    ];
  }
}
