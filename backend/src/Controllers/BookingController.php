<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Log;
use App\Core\Request;
use App\Core\Response;
use App\Models\Booking;

final class BookingController
{
    /** Booking list sizes for ?page= (pagination). */
    private const PER_PAGE_DEFAULT = 20;
    private const PER_PAGE_MAX = 100;

    /**
     * GET /api/bookings — scoped by role (customer: own, driver: assigned, admin: all).
     * Optional pagination: ?page=1&per_page=20 adds "pagination" {page, per_page, total, pages}.
     * Without ?page the full list comes back, exactly as before.
     */
    public function index(Request $r): void
    {
        $user = Auth::require($r);

        $from = 'FROM bookings b
                 JOIN packages p ON p.id = b.package_id
                 JOIN vehicles v ON v.id = b.vehicle_id
                 JOIN users cu   ON cu.id = b.customer_id
                 LEFT JOIN users dr ON dr.id = b.driver_id
                 LEFT JOIN car_washes cw ON cw.id = b.car_wash_id';

        if ($user['role'] === 'customer') {
            $fields = 'b.id, b.reference, b.status, b.payment_status, b.total_amount,
                       b.scheduled_at, b.created_at, b.updated_at, p.name AS package_name,
                       v.make, v.model, v.plate_number';
            $where = 'WHERE b.customer_id = ?';
            $params = [$user['id']];
        } elseif ($user['role'] === 'driver') {
            $fields = 'b.id, b.reference, b.status, b.pickup_address, b.delivery_address,
                       b.scheduled_at, b.created_at, b.updated_at, p.name AS package_name,
                       v.make, v.model, v.plate_number, cu.full_name AS customer_name';
            $where = 'WHERE b.driver_id = ?';
            $params = [$user['id']];
        } elseif (Auth::isAdmin($user)) {
            if (!Auth::canOpen($user, 'bookings', 'overview', 'payments')) {
                Response::error('Forbidden', 403);
            }
            // Admins see everything, with the car, package and car wash for the bookings table.
            $fields = 'b.id, b.reference, b.status, b.payment_status, b.payment_method, b.total_amount,
                       b.pickup_address, b.scheduled_at, b.created_at, b.updated_at,
                       p.name AS package_name, v.make, v.model, v.plate_number,
                       cu.full_name AS customer_name, cu.phone AS customer_phone,
                       dr.full_name AS driver_name, cw.name AS car_wash_name';
            $where = '';
            $params = [];
        } else {
            Response::error('Forbidden', 403);
        }

        $sql = "SELECT {$fields} {$from} {$where} ORDER BY b.created_at DESC, b.id DESC";

        if ($r->query('page') === null) {
            Response::ok(['bookings' => Database::select($sql, $params)]);
        }

        $page    = max(1, (int) $r->query('page', 1));
        $perPage = min(self::PER_PAGE_MAX, max(1, (int) $r->query('per_page', self::PER_PAGE_DEFAULT)));
        $total   = (int) (Database::selectOne("SELECT COUNT(*) AS n {$from} {$where}", $params)['n'] ?? 0);
        $offset  = ($page - 1) * $perPage;

        Response::ok([
            'bookings'   => Database::select("{$sql} LIMIT {$perPage} OFFSET {$offset}", $params),
            'pagination' => [
                'page'     => $page,
                'per_page' => $perPage,
                'total'    => $total,
                'pages'    => (int) ceil($total / $perPage),
            ],
        ]);
    }

    /** GET /api/bookings/{id} — one booking, access-checked. */
    public function show(Request $r, array $args): void
    {
        $user = Auth::require($r);
        $booking = Booking::findWithRelations((int) $args['id']);

        if (!$booking) {
            Response::error('Booking not found', 404);
        }
        if (!$this->canView($user, $booking)) {
            Response::error('Forbidden', 403);
        }
        Response::ok(['booking' => $booking]);
    }

    /** POST /api/bookings — customer creates a booking. */
    public function store(Request $r): void
    {
        $user = Auth::requireRole($r, ['customer']);

        $vehicleId = (int) $r->input('vehicle_id', 0);
        $packageId = (int) $r->input('package_id', 0);
        $pickup    = trim((string) $r->input('pickup_address', ''));
        $delivery  = trim((string) $r->input('delivery_address', '')) ?: $pickup;
        $scheduled = $r->input('scheduled_at');     // 'YYYY-MM-DD HH:MM:SS' or null
        $notes     = trim((string) $r->input('customer_notes', '')) ?: null;

        $errors = [];
        if ($pickup === '') $errors['pickup_address'] = 'Pickup address is required.';

        // Map points (optional). Delivery defaults to the pickup point, like the address.
        $pickupLat   = $this->coordinate($r->input('pickup_lat'), 90, 'pickup_lat', $errors);
        $pickupLng   = $this->coordinate($r->input('pickup_lng'), 180, 'pickup_lng', $errors);
        $deliveryLat = $this->coordinate($r->input('delivery_lat'), 90, 'delivery_lat', $errors);
        $deliveryLng = $this->coordinate($r->input('delivery_lng'), 180, 'delivery_lng', $errors);
        if (!isset($errors['pickup_lat']) && !isset($errors['pickup_lng'])
            && ($pickupLat === null) !== ($pickupLng === null)) {
            $errors['pickup_lat'] = 'Send both pickup_lat and pickup_lng, or neither.';
        }
        if (!isset($errors['delivery_lat']) && !isset($errors['delivery_lng'])
            && ($deliveryLat === null) !== ($deliveryLng === null)) {
            $errors['delivery_lat'] = 'Send both delivery_lat and delivery_lng, or neither.';
        }
        if ($deliveryLat === null && trim((string) $r->input('delivery_address', '')) === '') {
            $deliveryLat = $pickupLat;
            $deliveryLng = $pickupLng;
        }

        $vehicle = Database::selectOne(
            'SELECT * FROM vehicles WHERE id = ? AND user_id = ?',
            [$vehicleId, $user['id']]
        );
        if (!$vehicle) $errors['vehicle_id'] = 'Vehicle not found or not yours.';

        $package = Database::selectOne(
            'SELECT * FROM packages WHERE id = ? AND is_active = 1',
            [$packageId]
        );
        if (!$package) $errors['package_id'] = 'Package not found.';

        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $collectionFee = (float) ek_config('booking.default_collection_fee', 3000);
        $packagePrice  = (float) $package['price'];
        $total         = $packagePrice + $collectionFee;
        $reference     = Booking::generateReference();

        Database::beginTransaction();
        try {
            $bookingId = Database::insert(
                'INSERT INTO bookings
                    (reference, customer_id, vehicle_id, package_id, status,
                     pickup_address, pickup_lat, pickup_lng,
                     delivery_address, delivery_lat, delivery_lng, scheduled_at,
                     package_price, collection_fee, total_amount, customer_notes)
                 VALUES (?, ?, ?, ?, "requested", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $reference, $user['id'], $vehicleId, $packageId,
                    $pickup, $pickupLat, $pickupLng,
                    $delivery, $deliveryLat, $deliveryLng, $scheduled ?: null,
                    $packagePrice, $collectionFee, $total, $notes,
                ]
            );
            Booking::logStatus($bookingId, 'requested', (int) $user['id'], 'Booking created');
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            Log::fail($e, 'booking.store');
        }

        Response::created(['booking' => Booking::findWithRelations($bookingId)], 'Booking created');
    }

    /**
     * PATCH /api/bookings/{id}/status — advance the lifecycle.
     * Drivers may advance their own job along the trip. Staff need a permission (config 'permissions'):
     *   payment_confirmed → booking.confirm_payment (also sets payment_status = paid)
     *   cancelled         → booking.cancel (saves cancel_reason; send "cancel_reason", else "note" is used)
     *   anything else     → booking.move
     */
    public function updateStatus(Request $r, array $args): void
    {
        $user   = Auth::require($r);
        $id     = (int) $args['id'];
        $target = (string) $r->input('status', '');
        $note   = trim((string) $r->input('note', '')) ?: null;

        $booking = Database::selectOne('SELECT * FROM bookings WHERE id = ?', [$id]);
        if (!$booking) {
            Response::error('Booking not found', 404);
        }

        $isAdmin  = Auth::isAdmin($user);
        $isDriver = $user['role'] === 'driver' && (int) $booking['driver_id'] === (int) $user['id'];
        if (!$isAdmin && !$isDriver) {
            Response::error('Forbidden', 403);
        }
        if ($isAdmin) {
            $permission = match ($target) {
                'payment_confirmed' => 'booking.confirm_payment',
                'cancelled'         => 'booking.cancel',
                default             => 'booking.move',
            };
            if (!Auth::can($user, $permission)) {
                Response::error('Your role is not allowed to do this.', 403);
            }
        }

        if (!in_array($target, Booking::STATUSES, true)) {
            Response::error('Unknown status.', 422);
        }
        if (!Booking::canTransition($booking['status'], $target)) {
            Response::error(
                "Cannot move from {$booking['status']} to {$target}.",
                422
            );
        }

        // Drivers may only drive the physical hand-off states, not cancel/assign.
        $driverAllowed = ['driver_en_route', 'collected', 'in_transit', 'washing',
                          'inspected', 'ready_for_delivery', 'returning', 'delivered'];
        if (!$isAdmin && !in_array($target, $driverAllowed, true)) {
            Response::error('Drivers cannot set this status.', 403);
        }

        $set = ['status = ?'];
        $params = [$target];
        if ($target === 'payment_confirmed') {
            // No payment provider yet (Phase 2): staff confirming the payment means it is paid.
            $set[] = 'payment_status = "paid"';
        }
        if ($target === 'cancelled') {
            $reason = trim((string) $r->input('cancel_reason', '')) ?: $note;
            $set[] = 'cancel_reason = ?';
            $params[] = $reason !== null ? mb_substr($reason, 0, 255) : null;
        }
        $params[] = $id;

        Database::beginTransaction();
        try {
            Database::execute('UPDATE bookings SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
            Booking::logStatus($id, $target, (int) $user['id'], $note);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            Log::fail($e, 'booking.updateStatus');
        }

        Response::ok(['booking' => Booking::findWithRelations($id)], 'Status updated');
    }

    /**
     * POST /api/bookings/{id}/assign — staff assign a driver (+ optional car wash).
     * Needs booking.assign. Only while the booking is requested or payment_confirmed.
     */
    public function assign(Request $r, array $args): void
    {
        $user = Auth::require($r);
        if (!Auth::can($user, 'booking.assign')) {
            Response::error('Your role is not allowed to do this.', 403);
        }
        $id   = (int) $args['id'];
        $driverId  = (int) $r->input('driver_id', 0);
        $carWashId = $r->input('car_wash_id') ? (int) $r->input('car_wash_id') : null;

        $booking = Database::selectOne('SELECT * FROM bookings WHERE id = ?', [$id]);
        if (!$booking) {
            Response::error('Booking not found', 404);
        }
        if (!in_array($booking['status'], ['requested', 'payment_confirmed'], true)) {
            Response::error("A driver can't be assigned while the booking is {$booking['status']}.", 422);
        }

        $driver = Database::selectOne(
            'SELECT u.id, dp.is_verified, dp.license_expiry FROM users u LEFT JOIN driver_profiles dp ON dp.user_id = u.id
             WHERE u.id = ? AND u.role = "driver" AND u.status = "active"',
            [$driverId]
        );
        if (!$driver) {
            Response::error('Driver not found.', 422);
        }
        if ((int) ($driver['is_verified'] ?? 0) !== 1) {
            Response::error('This driver is not verified yet.', 422);
        }
        if (DriverController::expired($driver['license_expiry'] ?? null)) {
            Response::error("This driver's licence has expired. Choose another driver.", 422);
        }
        if ($carWashId !== null) {
            $wash = Database::selectOne('SELECT id FROM car_washes WHERE id = ? AND status = "active"', [$carWashId]);
            if (!$wash) {
                Response::error('Car wash not found.', 422);
            }
        }

        Database::beginTransaction();
        try {
            Database::execute(
                'UPDATE bookings SET driver_id = ?, car_wash_id = ?, status = "driver_assigned" WHERE id = ?',
                [$driverId, $carWashId, $id]
            );
            Booking::logStatus($id, 'driver_assigned', (int) $user['id'], 'Driver assigned');
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            Log::fail($e, 'booking.assign');
        }

        Response::ok(['booking' => Booking::findWithRelations($id)], 'Driver assigned');
    }

    private function canView(array $user, array $booking): bool
    {
        if (Auth::isAdmin($user)) {
            return Auth::canOpen($user, 'bookings', 'overview', 'payments');
        }
        if ($user['role'] === 'customer') {
            return (int) $booking['customer_id'] === (int) $user['id'];
        }
        if ($user['role'] === 'driver') {
            return (int) $booking['driver_id'] === (int) $user['id'];
        }
        return false;
    }

    /**
     * Read an optional map coordinate. null when not sent; adds an error when it is not a number
     * within ±$max (90 for latitude, 180 for longitude).
     */
    private function coordinate($value, int $max, string $field, array &$errors): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value) || abs((float) $value) > $max) {
            $errors[$field] = "{$field} must be a number between -{$max} and {$max}.";
            return null;
        }
        return round((float) $value, 7);
    }
}
