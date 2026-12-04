import 'models.dart';

/// E-KINAMBA support line (placeholder until the real number is known).
const kSupportPhone = '+250 788 30X XXX';

/// Design-mode data: one driver and their jobs (same people as the customer app's sample data).
/// Phone numbers are placeholders.
class SampleData {
  static final now = DateTime(2026, 12, 3, 9, 10);

  static const me = (fullName: 'Eric Niyonsaba', phone: '+250 788 30X XX2', email: 'driver@example.rw');

  static List<Job> jobs() => [
        Job(
          id: 145,
          reference: 'EK-2026-000145',
          status: 'washing',
          packageName: 'Standard Wash',
          make: 'Toyota',
          model: 'RAV4',
          plate: 'RAD 123 A',
          color: 'White',
          customerName: 'Jean Habimana',
          customerPhone: '+250 788 30X XX1',
          pickupAddress: 'Kimihurura, KG 5 Ave',
          deliveryAddress: 'Kimihurura, KG 5 Ave',
          createdAt: DateTime(2026, 12, 3, 8, 5),
          carWash: 'Kigali Shine Auto Spa',
          notes: 'The car is parked by the gate.',
          history: {
            'driver_assigned': '08:09',
            'driver_en_route': '08:12',
            'collected': '08:31',
            'in_transit': '08:33',
            'washing': '08:52',
          },
        ),
        Job(
          id: 152,
          reference: 'EK-2026-000152',
          status: 'driver_assigned',
          packageName: 'Premium Wash',
          make: 'Honda',
          model: 'Fit',
          plate: 'RAE 777 D',
          color: 'Silver',
          customerName: 'Aline Uwase',
          customerPhone: '+250 788 30X XX3',
          pickupAddress: 'Kacyiru, KG 7 Ave',
          deliveryAddress: 'Nyarutarama, KG 9 Ave',
          scheduledAt: DateTime(2026, 12, 3, 11, 30),
          createdAt: DateTime(2026, 12, 3, 7, 40),
          carWash: 'Remera Car Care',
          notes: 'Please call when you arrive, the car is in the basement.',
          history: {'driver_assigned': '08:55'},
        ),
        Job(
          id: 153,
          reference: 'EK-2026-000153',
          status: 'driver_assigned',
          packageName: 'Basic Wash',
          make: 'Toyota',
          model: 'Corolla',
          plate: 'RAB 456 C',
          color: 'Blue',
          customerName: 'Patrick Mugisha',
          customerPhone: '+250 788 30X XX4',
          pickupAddress: 'Gisozi, KG 14 Ave',
          deliveryAddress: 'Gisozi, KG 14 Ave',
          scheduledAt: DateTime(2026, 12, 4, 9, 0),
          createdAt: DateTime(2026, 12, 2, 18, 20),
          carWash: 'Kigali Shine Auto Spa',
          history: {'driver_assigned': '08:57'},
        ),
        Job(
          id: 149,
          reference: 'EK-2026-000149',
          status: 'delivered',
          packageName: 'Basic Wash',
          make: 'Suzuki',
          model: 'Swift',
          plate: 'RAC 210 F',
          color: 'Red',
          customerName: 'Diane Mukamana',
          customerPhone: '+250 788 30X XX5',
          pickupAddress: 'Remera, KG 11 Ave',
          deliveryAddress: 'Remera, KG 11 Ave',
          createdAt: DateTime(2026, 12, 2, 14, 0),
          carWash: 'Remera Car Care',
          history: {
            'driver_assigned': '14:05', 'driver_en_route': '14:07', 'collected': '14:25', 'in_transit': '14:26',
            'washing': '14:40', 'inspected': '15:20', 'ready_for_delivery': '15:22', 'returning': '15:25', 'delivered': '15:44',
          },
        ),
        Job(
          id: 118,
          reference: 'EK-2026-000118',
          status: 'completed',
          packageName: 'Standard Wash',
          make: 'Toyota',
          model: 'RAV4',
          plate: 'RAD 123 A',
          color: 'White',
          customerName: 'Jean Habimana',
          customerPhone: '+250 788 30X XX1',
          pickupAddress: 'Kimihurura, KG 5 Ave',
          deliveryAddress: 'Kiyovu, KN 3 Rd',
          scheduledAt: DateTime(2026, 11, 20, 10, 0),
          createdAt: DateTime(2026, 11, 19, 19, 12),
          carWash: 'Kigali Shine Auto Spa',
          history: {
            'driver_assigned': '09:40', 'driver_en_route': '09:44', 'collected': '10:05', 'in_transit': '10:06',
            'washing': '10:25', 'inspected': '11:10', 'ready_for_delivery': '11:12', 'returning': '11:15', 'delivered': '11:38',
            'completed': '11:40',
          },
        ),
      ];
}
