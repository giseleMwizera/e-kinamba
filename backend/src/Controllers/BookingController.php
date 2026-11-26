<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Booking;

final class BookingController
{
    private const ADMIN_ROLES = [
        'super_admin', 'operations_manager', 'dispatcher', 'customer_support',
    ];

    /** GET /api/bookings — scoped by role. */
    public function index(Request $r): void
    {
        $user = Auth::require($r);

        if ($user['role'] === 'customer') {
            $rows = Database::select(
                'SELECT b.id, b.reference, b.status, b.payment_status, b.total_amount,
                        b.scheduled_at, b.created_at, p.name AS package_name,
                        v.make, v.model, v.plate_number
                 FROM bookings b
                 JOIN packages p ON p.id = b.package_id
                 JOIN vehicles v ON v.id = b.vehicle_id
                 WHERE b.customer_id = ?
                 ORDER BY b.created_at DESC',
                [$user['id']]
            );
        } elseif ($user['role'] === 'driver') {
            $rows = Database::select(
                'SELECT b.id, b.reference, b.status, b.pickup_address, b.delivery_address,
                        b.scheduled_at, b.created_at, p.name AS package_name,
                        v.make, v.model, v.plate_number, cu.full_name AS customer_name
                 FROM bookings b
                 JOIN packages p ON p.id = b.package_id
                 JOIN vehicles v ON v.id = b.vehicle_id
                 JOIN users cu   ON cu.id = b.customer_id
                 WHERE b.driver_id = ?
                 ORDER BY b.created_at DESC',
                [$user['id']]
            );
        } else {
            // Admin roles see everything.
            $rows = Database::select(
                'SELECT b.id, b.reference, b.status, b.payment_status, b.total_amount,
                        b.created_at, cu.full_name AS customer_name, dr.full_name AS driver_name
                 FROM bookings b
                 JOIN users cu ON cu.id = b.customer_id
                 LEFT JOIN users dr ON dr.id = b.driver_id
                 ORDER BY b.created_at DESC'
            );
        }

        Response::ok(['bookings' => $rows]);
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
                     pickup_address, delivery_address, scheduled_at,
                     package_price, collection_fee, total_amount, customer_notes)
                 VALUES (?, ?, ?, ?, "requested", ?, ?, ?, ?, ?, ?, ?)',
                [
                    $reference, $user['id'], $vehicleId, $packageId,
                    $pickup, $delivery, $scheduled ?: null,
                    $packagePrice, $collectionFee, $total, $notes,
                ]
            );
            Booking::logStatus($bookingId, 'requested', (int) $user['id'], 'Booking created');
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Could not create booking.', 500);
        }

        Response::created(['booking' => Booking::findWithRelations($bookingId)], 'Booking created');
    }

    /**
     * PATCH /api/bookings/{id}/status — advance the lifecycle.
     * Drivers may advance their assigned bookings; admins may advance any,
     * assign a driver/car wash, or cancel.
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

        $isAdmin  = in_array($user['role'], self::ADMIN_ROLES, true);
        $isDriver = $user['role'] === 'driver' && (int) $booking['driver_id'] === (int) $user['id'];
        if (!$isAdmin && !$isDriver) {
            Response::error('Forbidden', 403);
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

        Database::beginTransaction();
        try {
            Database::execute('UPDATE bookings SET status = ? WHERE id = ?', [$target, $id]);
            Booking::logStatus($id, $target, (int) $user['id'], $note);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Could not update status.', 500);
        }

        Response::ok(['booking' => Booking::findWithRelations($id)], 'Status updated');
    }

    /** POST /api/bookings/{id}/assign — admin assigns a driver (+ optional car wash). */
    public function assign(Request $r, array $args): void
    {
        $user = Auth::requireRole($r, self::ADMIN_ROLES);
        $id   = (int) $args['id'];
        $driverId  = (int) $r->input('driver_id', 0);
        $carWashId = $r->input('car_wash_id') ? (int) $r->input('car_wash_id') : null;

        $booking = Database::selectOne('SELECT * FROM bookings WHERE id = ?', [$id]);
        if (!$booking) {
            Response::error('Booking not found', 404);
        }

        $driver = Database::selectOne(
            'SELECT id FROM users WHERE id = ? AND role = "driver" AND status = "active"',
            [$driverId]
        );
        if (!$driver) {
            Response::error('Driver not found.', 422);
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
            Response::error('Could not assign driver.', 500);
        }

        Response::ok(['booking' => Booking::findWithRelations($id)], 'Driver assigned');
    }

    private function canView(array $user, array $booking): bool
    {
        if (in_array($user['role'], self::ADMIN_ROLES, true)) {
            return true;
        }
        if ($user['role'] === 'customer') {
            return (int) $booking['customer_id'] === (int) $user['id'];
        }
        if ($user['role'] === 'driver') {
            return (int) $booking['driver_id'] === (int) $user['id'];
        }
        return false;
    }
}
