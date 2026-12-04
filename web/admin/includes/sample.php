<?php
/**
 * SAMPLE DATA for designing the admin dashboard — NOT real.
 *
 * Shaped like the backend tables (backend/database/schema.sql) so the pages can later read the
 * API instead: bookings, users (customers / drivers), driver_profiles, car_washes, payments.
 * Packages and the pickup fee come from the real site data (includes/data.php).
 * Replace each function's body with an API call when the backend partner adds the endpoints.
 */

declare(strict_types=1);

/** Booking lifecycle, in order (Booking::STATUSES in the backend), with a label and a stage. */
const ADMIN_STATUSES = [
    'requested'          => ['label' => 'Requested',          'stage' => 'new'],
    'payment_confirmed'  => ['label' => 'Payment confirmed',  'stage' => 'new'],
    'driver_assigned'    => ['label' => 'Driver assigned',    'stage' => 'assigned'],
    'driver_en_route'    => ['label' => 'Driver en route',    'stage' => 'assigned'],
    'collected'          => ['label' => 'Collected',          'stage' => 'progress'],
    'in_transit'         => ['label' => 'In transit',         'stage' => 'progress'],
    'washing'            => ['label' => 'Washing',            'stage' => 'progress'],
    'inspected'          => ['label' => 'Inspected',          'stage' => 'progress'],
    'ready_for_delivery' => ['label' => 'Ready for delivery', 'stage' => 'progress'],
    'returning'          => ['label' => 'Returning',          'stage' => 'progress'],
    'delivered'          => ['label' => 'Delivered',          'stage' => 'done'],
    'completed'          => ['label' => 'Completed',          'stage' => 'done'],
    'cancelled'          => ['label' => 'Cancelled',          'stage' => 'cancelled'],
];

/** Next allowed statuses (Booking::TRANSITIONS in the backend). */
const ADMIN_TRANSITIONS = [
    'requested'          => ['payment_confirmed', 'cancelled'],
    'payment_confirmed'  => ['driver_assigned', 'cancelled'],
    'driver_assigned'    => ['driver_en_route', 'cancelled'],
    'driver_en_route'    => ['collected', 'cancelled'],
    'collected'          => ['in_transit'],
    'in_transit'         => ['washing'],
    'washing'            => ['inspected'],
    'inspected'          => ['ready_for_delivery'],
    'ready_for_delivery' => ['returning'],
    'returning'          => ['delivered'],
    'delivered'          => ['completed'],
    'completed'          => [],
    'cancelled'          => [],
];

/** Drivers: users (role driver) + driver_profiles. */
function sample_drivers(): array
{
    return [
        ['id' => 3,  'full_name' => 'Eric Niyonsaba',     'phone' => '+250 788 30X X01', 'email' => 'driver@example.rw',
         'availability' => 'busy',      'rating' => 4.8, 'total_jobs' => 126, 'is_verified' => true,
         'license_number' => 'RW-DL-004521', 'license_expiry' => '2028-05-01', 'national_id' => '1 1990 8 0012345 1 22',
         'area' => 'Kimihurura', 'created_at' => '2026-03-14', 'status' => 'active'],
        ['id' => 7,  'full_name' => 'Claude Mugisha',     'phone' => '+250 788 30X X02', 'email' => null,
         'availability' => 'busy', 'rating' => 4.6, 'total_jobs' => 88,  'is_verified' => true,
         'license_number' => 'RW-DL-007730', 'license_expiry' => '2027-02-18', 'national_id' => '1 1993 8 0045671 0 14',
         'area' => 'Nyarutarama', 'created_at' => '2026-05-02', 'status' => 'active'],
        ['id' => 9,  'full_name' => 'Olivier Hakizimana', 'phone' => '+250 788 30X X03', 'email' => null,
         'availability' => 'busy', 'rating' => 4.9, 'total_jobs' => 152, 'is_verified' => true,
         'license_number' => 'RW-DL-002198', 'license_expiry' => '2027-01-09', 'national_id' => '1 1988 8 0098812 1 05',
         'area' => 'Remera', 'created_at' => '2026-02-21', 'status' => 'active'],
        ['id' => 11, 'full_name' => 'Grace Uwamahoro',    'phone' => '+250 788 30X X04', 'email' => 'grace.u@example.rw',
         'availability' => 'available',   'rating' => 4.7, 'total_jobs' => 64,  'is_verified' => true,
         'license_number' => 'RW-DL-009104', 'license_expiry' => '2026-12-20', 'national_id' => '1 1995 7 0033318 0 41',
         'area' => 'Kicukiro', 'created_at' => '2026-07-11', 'status' => 'active'],
        ['id' => 14, 'full_name' => 'Jean Paul Ndayisaba','phone' => '+250 788 30X X05', 'email' => null,
         'availability' => 'offline',   'rating' => 0.0, 'total_jobs' => 0,   'is_verified' => false,
         'license_number' => 'RW-DL-011582', 'license_expiry' => '2029-08-30', 'national_id' => '1 1997 8 0061127 1 63',
         'area' => 'Gisozi', 'created_at' => '2026-11-28', 'status' => 'pending'],
    ];
}

/** The booking a driver is on right now (from bookings where driver_id = driver). */
function sample_driver_job(int $driverId): ?array
{
    foreach (sample_bookings() as $b) {
        if ($b['driver_id'] === $driverId && in_array(ADMIN_STATUSES[$b['status']]['stage'], ['assigned', 'progress'], true)) {
            return $b;
        }
    }
    return null;
}

/** Partner car washes (car_washes table). base_cost = what the partner charges E-KINAMBA per wash. */
function sample_car_washes(): array
{
    return [
        ['id' => 1, 'name' => 'Kigali Shine Auto Spa', 'area' => 'Kimihurura', 'address' => 'Kimihurura, Kigali',
         'contact_name' => 'Patrick M.', 'phone' => '+250 788 30X X06', 'lat' => -1.951, 'lng' => 30.096,
         'base_cost' => 6000, 'rating' => 4.6, 'status' => 'active', 'created_at' => '2026-02-10'],
        ['id' => 2, 'name' => 'Remera Car Care', 'area' => 'Remera', 'address' => 'Remera, Kigali',
         'contact_name' => 'Alice U.', 'phone' => '+250 788 30X X07', 'lat' => -1.957, 'lng' => 30.113,
         'base_cost' => 5500, 'rating' => 4.4, 'status' => 'active', 'created_at' => '2026-03-02'],
        ['id' => 3, 'name' => 'Nyamirambo Auto Wash', 'area' => 'Nyamirambo', 'address' => 'Nyamirambo, Kigali',
         'contact_name' => 'Hassan K.', 'phone' => '+250 788 30X X08', 'lat' => -1.979, 'lng' => 30.044,
         'base_cost' => 5000, 'rating' => 4.1, 'status' => 'inactive', 'created_at' => '2026-09-18'],
    ];
}

/** Bookings, newest first. Totals = package price + pickup fee, like the backend. */
function sample_bookings(): array
{
    static $rows = null;
    if ($rows !== null) {
        return $rows;
    }
    $pkg = [];
    foreach (PACKAGES as $i => $p) {
        $pkg[$i + 1] = $p;
    }
    $raw = [
        // ref no, customer, phone, package id, status, payment, driver id, wash id, created, pickup, car
        [148, 'Aline Uwase',      '+250 788 30X X09', 2, 'requested',          'pending', null, null, '2026-12-02 09:42', 'Kacyiru, KG 7 Ave',     'Toyota RAV4 · RAD 123 A'],
        [147, 'Patrick Nshuti',   '+250 788 30X X10', 4, 'payment_confirmed',  'paid',    null, null, '2026-12-02 09:15', 'Kiyovu, KN 3 Rd',       'Mercedes GLE · RAF 870 C'],
        [146, 'Diane Ingabire',   '+250 788 30X X11', 1, 'driver_en_route',    'paid',    7,    1,    '2026-12-02 08:51', 'Nyarutarama, KG 9 Ave', 'Suzuki Swift · RAE 442 B'],
        [145, 'Jean Habimana',    '+250 788 30X X12', 2, 'washing',            'paid',    3,    1,    '2026-12-02 08:05', 'Kimihurura, KG 5 Ave',  'Toyota RAV4 · RAD 123 A'],
        [144, 'Samuel Mutabazi',  '+250 788 30X X13', 3, 'ready_for_delivery', 'paid',    9,    2,    '2026-12-02 07:40', 'Remera, KG 11 Ave',     'Hyundai Tucson · RAC 905 D'],
        [143, 'Esther Mukamana',  '+250 788 30X X14', 2, 'returning',          'paid',    9,    2,    '2026-12-01 16:22', 'Gisozi, KG 14 Ave',     'Kia Sportage · RAB 218 F'],
        [142, 'Kevin Nkurunziza', '+250 788 30X X15', 1, 'completed',          'paid',    7,    1,    '2026-12-01 14:10', 'Kicukiro, KK 15 Rd',    'Toyota Corolla · RAA 661 E'],
        [141, 'Aline Uwase',      '+250 788 30X X09', 4, 'completed',          'paid',    3,    1,    '2026-12-01 11:30', 'Kacyiru, KG 7 Ave',     'Toyota RAV4 · RAD 123 A'],
        [140, 'Yves Iradukunda',  '+250 788 30X X16', 2, 'cancelled',          'refunded',null, null, '2026-12-01 10:05', 'Gikondo, KK 31 Ave',    'Nissan X-Trail · RAG 310 A'],
        [139, 'Chantal Uwimana',  '+250 788 30X X17', 3, 'completed',          'paid',    9,    2,    '2026-11-30 15:48', 'Kibagabaga, KG 20 Ave', 'Honda CR-V · RAF 117 B'],
        [138, 'Patrick Nshuti',   '+250 788 30X X10', 2, 'completed',          'paid',    7,    1,    '2026-11-30 09:20', 'Kiyovu, KN 3 Rd',       'Mercedes GLE · RAF 870 C'],
        [137, 'Moses Habyarimana','+250 788 30X X18', 1, 'completed',          'paid',    3,    2,    '2026-11-29 13:12', 'Kanombe, KK 19 Ave',    'Toyota Vitz · RAD 778 C'],
    ];
    $drivers = array_column(sample_drivers(), null, 'id');
    $washes  = array_column(sample_car_washes(), null, 'id');
    $rows = [];
    foreach ($raw as [$n, $cust, $phone, $pid, $status, $pay, $did, $wid, $created, $pickup, $car]) {
        $p = $pkg[$pid];
        $rows[] = [
            'id' => $n, 'reference' => sprintf('EK-2026-%06d', $n),
            'customer' => $cust, 'customer_phone' => $phone, 'car' => $car,
            'package' => $p['name'], 'package_price' => $p['price'], 'collection_fee' => PICKUP_DELIVERY_FEE,
            'total_amount' => $p['price'] + PICKUP_DELIVERY_FEE,
            'status' => $status, 'payment_status' => $pay, 'payment_method' => $pay === 'pending' ? null : 'momo',
            'driver' => $did ? $drivers[$did]['full_name'] : null, 'driver_id' => $did,
            'car_wash' => $wid ? $washes[$wid]['name'] : null,
            'created_at' => $created, 'pickup' => $pickup, 'delivery' => $pickup,
        ];
    }
    return $rows;
}

function sample_booking(int $id): ?array
{
    foreach (sample_bookings() as $b) {
        if ($b['id'] === $id) {
            return $b;
        }
    }
    return null;
}

/** Status history for a booking: every step up to its current status (booking_status_history). */
function sample_history(array $b): array
{
    $order = array_keys(ADMIN_STATUSES);
    $time = strtotime($b['created_at']);
    $steps = [];
    if ($b['status'] === 'cancelled') {
        return [
            ['status' => 'requested', 'created_at' => date('Y-m-d H:i', $time), 'by' => $b['customer'], 'note' => 'Booking created'],
            ['status' => 'cancelled', 'created_at' => date('Y-m-d H:i', $time + 1500), 'by' => 'E-KINAMBA Admin', 'note' => 'Customer cancelled; refunded'],
        ];
    }
    foreach ($order as $i => $s) {
        if ($s === 'cancelled') {
            break;
        }
        $steps[] = ['status' => $s, 'created_at' => date('Y-m-d H:i', $time + $i * 14 * 60),
                    'by' => $i === 0 ? $b['customer'] : ($i <= 2 ? 'E-KINAMBA Admin' : ($b['driver'] ?? 'E-KINAMBA Admin')),
                    'note' => $i === 0 ? 'Booking created' : null];
        if ($s === $b['status']) {
            break;
        }
    }
    return $steps;
}

/** Customers (users with role customer + their vehicles). Bookings and spending come from sample_bookings(). */
function sample_customers(): array
{
    $base = [
        ['full_name' => 'Aline Uwase',        'phone' => '+250 788 30X X09', 'email' => 'aline.u@example.rw', 'created_at' => '2026-09-04', 'status' => 'active',    'cars' => ['Toyota RAV4 · RAD 123 A']],
        ['full_name' => 'Patrick Nshuti',     'phone' => '+250 788 30X X10', 'email' => null,                 'created_at' => '2026-10-12', 'status' => 'active',    'cars' => ['Mercedes GLE · RAF 870 C']],
        ['full_name' => 'Diane Ingabire',     'phone' => '+250 788 30X X11', 'email' => 'diane.i@example.rw', 'created_at' => '2026-11-20', 'status' => 'active',    'cars' => ['Suzuki Swift · RAE 442 B']],
        ['full_name' => 'Jean Habimana',      'phone' => '+250 788 30X X12', 'email' => 'customer@example.rw','created_at' => '2026-06-30', 'status' => 'active',    'cars' => ['Toyota RAV4 · RAD 123 A', 'Toyota Prado · RAC 019 B']],
        ['full_name' => 'Samuel Mutabazi',    'phone' => '+250 788 30X X13', 'email' => null,                 'created_at' => '2026-11-28', 'status' => 'active',    'cars' => ['Hyundai Tucson · RAC 905 D']],
        ['full_name' => 'Esther Mukamana',    'phone' => '+250 788 30X X14', 'email' => 'esther.m@example.rw','created_at' => '2026-08-15', 'status' => 'active',    'cars' => ['Kia Sportage · RAB 218 F']],
        ['full_name' => 'Kevin Nkurunziza',   'phone' => '+250 788 30X X15', 'email' => null,                 'created_at' => '2026-07-02', 'status' => 'active',    'cars' => ['Toyota Corolla · RAA 661 E']],
        ['full_name' => 'Yves Iradukunda',    'phone' => '+250 788 30X X16', 'email' => null,                 'created_at' => '2026-11-30', 'status' => 'suspended', 'cars' => ['Nissan X-Trail · RAG 310 A']],
        ['full_name' => 'Chantal Uwimana',    'phone' => '+250 788 30X X17', 'email' => 'chantal@example.rw', 'created_at' => '2026-05-21', 'status' => 'active',    'cars' => ['Honda CR-V · RAF 117 B']],
        ['full_name' => 'Moses Habyarimana',  'phone' => '+250 788 30X X18', 'email' => null,                 'created_at' => '2026-10-03', 'status' => 'active',    'cars' => ['Toyota Vitz · RAD 778 C']],
        ['full_name' => 'Claudine Mukeshimana','phone' => '+250 788 30X X19','email' => null,                 'created_at' => '2026-12-01', 'status' => 'pending',   'cars' => []],
    ];
    $out = [];
    foreach ($base as $c) {
        $mine = array_filter(sample_bookings(), fn ($b) => $b['customer'] === $c['full_name']);
        $paid = array_filter($mine, fn ($b) => $b['payment_status'] === 'paid');
        $last = $mine ? max(array_column($mine, 'created_at')) : null;
        $out[] = $c + ['bookings' => count($mine), 'spent' => array_sum(array_column($paid, 'total_amount')), 'last' => $last];
    }
    return $out;
}

/** Staff roles (users.role in the backend schema) and what each can do. */
const ADMIN_ROLES = [
    'super_admin' => ['label' => 'Admin',    'icon' => 'shield-check',   'where' => 'Admin dashboard (this site)',
                   'does' => 'Runs E-KINAMBA: bookings, drivers, car washes, customers, packages, payments, reviews and staff.'],
    'driver'   => ['label' => 'Driver',   'icon' => 'steering-wheel', 'where' => 'Driver app',
                   'does' => 'Picks up cars, takes them to the car wash and brings them back. Sees only their own jobs.'],
    'customer' => ['label' => 'Customer', 'icon' => 'user',           'where' => 'Customer app and website',
                   'does' => 'Books washes, pays and follows their car from pickup to delivery.'],
];

function sample_staff(): array
{
    return [
        ['full_name' => 'E-KINAMBA Admin',   'email' => 'admin@ekinamba.rw',   'phone' => '+250 788 30X X20', 'role' => 'super_admin', 'status' => 'active',    'last' => '2026-12-02 09:40'],
    ];
}

/** Payments (payments table): one per paid / attempted booking. method: momo|airtel|card|cash, status: pending|success|failed|refunded. */
function sample_payments(): array
{
    $methods = [148 => 'momo', 147 => 'momo', 146 => 'airtel', 145 => 'momo', 144 => 'card', 143 => 'momo', 142 => 'cash',
                141 => 'momo', 140 => 'airtel', 139 => 'card', 138 => 'momo', 137 => 'airtel'];
    $out = [];
    foreach (sample_bookings() as $b) {
        $status = ['paid' => 'success', 'pending' => 'pending', 'refunded' => 'refunded', 'failed' => 'failed'][$b['payment_status']];
        $m = $methods[$b['id']] ?? 'momo';
        $out[] = ['id' => 900 + $b['id'], 'booking_id' => $b['id'], 'reference' => $b['reference'], 'customer' => $b['customer'],
                  'amount' => $b['total_amount'], 'method' => $m, 'status' => $status, 'created_at' => $b['created_at'],
                  'provider_ref' => ($status === 'pending' || $m === 'cash') ? null : ['momo' => 'MP', 'airtel' => 'AM', 'card' => 'CD'][$m] . '-' . (73140000 + $b['id'] * 37)];
    }
    // A failed attempt before a later success (MoMo prompt declined)
    $out[] = ['id' => 1036, 'booking_id' => 146, 'reference' => 'EK-2026-000146', 'customer' => 'Diane Ingabire',
              'amount' => 11000, 'method' => 'momo', 'status' => 'failed', 'created_at' => '2026-12-02 08:49', 'provider_ref' => 'MP-73145360'];
    usort($out, fn ($x, $y) => strcmp($y['created_at'], $x['created_at']));
    return $out;
}

const PAYMENT_METHODS = ['momo' => 'MTN MoMo', 'airtel' => 'Airtel Money', 'card' => 'Card', 'cash' => 'Cash'];

/** Reviews (reviews table: one per completed booking, rating 1–5, optional comment). Only completed bookings are reviewed. */
function sample_reviews(): array
{
    $byId = array_column(sample_bookings(), null, 'id');
    $raw = [
        [142, 5, 'Picked up from my office at 2pm and back before 5. Car looks brand new.', '2026-12-01 18:02'],
        [141, 5, 'Executive Detail was worth it. The interior smells great.', '2026-12-01 16:40'],
        [139, 4, 'Very good wash. The driver arrived 15 minutes late, but called ahead.', '2026-11-30 19:11'],
        [138, 3, 'Outside was clean but the floor mats were still a bit dusty.', '2026-11-30 14:25'],
        [137, 2, 'Took longer than promised and nobody updated me.', '2026-11-29 17:58'],
    ];
    $out = [];
    foreach ($raw as [$bid, $rating, $comment, $at]) {
        $b = $byId[$bid];
        $out[] = ['id' => $bid, 'booking_id' => $bid, 'reference' => $b['reference'], 'customer' => $b['customer'],
                  'package' => $b['package'], 'driver' => $b['driver'], 'car_wash' => $b['car_wash'],
                  'rating' => $rating, 'comment' => $comment, 'created_at' => $at, 'followed_up' => $bid === 138];
    }
    usort($out, fn ($x, $y) => strcmp($y['created_at'], $x['created_at']));
    return $out;
}

/** Last 7 days: bookings and paid revenue per day, plus the same weekday a week earlier (prev). */
function sample_week(): array
{
    return [
        ['day' => 'Thu', 'date' => '2026-11-26', 'bookings' => 9,  'prev' => 7,  'revenue' => 117000, 'prev_revenue' => 89000],
        ['day' => 'Fri', 'date' => '2026-11-27', 'bookings' => 14, 'prev' => 11, 'revenue' => 196000, 'prev_revenue' => 141000],
        ['day' => 'Sat', 'date' => '2026-11-28', 'bookings' => 18, 'prev' => 16, 'revenue' => 268000, 'prev_revenue' => 219000],
        ['day' => 'Sun', 'date' => '2026-11-29', 'bookings' => 11, 'prev' => 12, 'revenue' => 151000, 'prev_revenue' => 158000],
        ['day' => 'Mon', 'date' => '2026-11-30', 'bookings' => 12, 'prev' => 9,  'revenue' => 162000, 'prev_revenue' => 117000],
        ['day' => 'Tue', 'date' => '2026-12-01', 'bookings' => 15, 'prev' => 10, 'revenue' => 214000, 'prev_revenue' => 132000],
        ['day' => 'Wed', 'date' => '2026-12-02', 'bookings' => 6,  'prev' => 8,  'revenue' => 78000,  'prev_revenue' => 104000],
    ];
}

/** Notifications for the bell, built from the data above: new bookings, failed payments, drivers to verify,
 *  licences about to expire, low ratings to follow up and new customers. Newest first. Each has a stable id; once read it leaves the list (admin.js keeps the read ids). */
function sample_notifications(): array
{
    $today = '2026-12-02';
    $out = [];
    foreach (sample_bookings() as $b) {
        if ($b['status'] === 'requested') {
            $out[] = ['icon' => 'calendar', 'tone' => 'new', 'title' => 'New booking from ' . $b['customer'],
                      'text' => $b['package'] . ' · ' . $b['reference'] . '. Waiting for payment.', 'created_at' => $b['created_at'],
                      'id' => 'booking-' . $b['id'], 'page' => 'booking', 'params' => ['id' => $b['id']]];
        }
        if ($b['status'] === 'payment_confirmed' && !$b['driver']) {
            $out[] = ['icon' => 'steering-wheel', 'tone' => 'assigned', 'title' => 'Paid booking needs a driver',
                      'text' => $b['customer'] . ' · ' . $b['reference'] . ' is paid. Assign a driver.', 'created_at' => $b['created_at'],
                      'id' => 'assign-' . $b['id'], 'page' => 'booking', 'params' => ['id' => $b['id'], '#' => 'assign']];
        }
    }
    foreach (sample_payments() as $p) {
        if ($p['status'] === 'failed') {
            $out[] = ['icon' => 'cash', 'tone' => 'cancelled', 'title' => 'Payment failed',
                      'text' => $p['customer'] . ' · ' . rwf($p['amount']) . ' RWF by ' . PAYMENT_METHODS[$p['method']] . '.', 'created_at' => $p['created_at'],
                      'id' => 'payment-' . $p['id'], 'page' => 'payments', 'params' => ['#' => row_id('payment', $p['id'])]];
        }
    }
    foreach (sample_drivers() as $d) {
        if (!$d['is_verified']) {
            $out[] = ['icon' => 'shield-check', 'tone' => 'assigned', 'title' => 'Driver to verify',
                      'text' => $d['full_name'] . ' joined. Check the licence and national ID.', 'created_at' => $d['created_at'] . ' 10:00',
                      'id' => 'verify-' . $d['id'], 'page' => 'drivers', 'params' => ['#' => row_id('driver', $d['id'])]];
        } elseif ((strtotime($d['license_expiry']) - strtotime($today)) / 86400 <= 60) {
            $out[] = ['icon' => 'id-card', 'tone' => 'assigned', 'title' => 'Licence expires soon',
                      'text' => $d['full_name'] . "'s licence ends on " . date('j M Y', strtotime($d['license_expiry'])) . '.', 'created_at' => $today . ' 07:00',
                      'id' => 'licence-' . $d['id'], 'page' => 'drivers', 'params' => ['#' => row_id('driver', $d['id'])]];
        }
    }
    foreach (sample_reviews() as $r) {
        if ($r['rating'] <= 3 && !$r['followed_up']) {
            $out[] = ['icon' => 'star', 'tone' => 'cancelled', 'title' => $r['rating'] . '-star review',
                      'text' => $r['customer'] . ' rated ' . $r['package'] . '. Follow up.', 'created_at' => $r['created_at'],
                      'id' => 'review-' . $r['booking_id'], 'page' => 'reviews', 'params' => ['#' => row_id('review', $r['booking_id'])]];
        }
    }
    foreach (sample_customers() as $c) {
        if ($c['created_at'] >= date('Y-m-d', strtotime($today . ' -7 days'))) {
            $out[] = ['icon' => 'user', 'tone' => 'new', 'title' => 'New customer',
                      'text' => $c['full_name'] . ' signed up in the app.', 'created_at' => $c['created_at'] . ' 12:00',
                      'id' => row_id('customer', $c['full_name']), 'page' => 'customers', 'params' => ['#' => row_id('customer', $c['full_name'])]];
        }
    }
    usort($out, fn ($x, $y) => strcmp($y['created_at'], $x['created_at']));
    return $out;
}
