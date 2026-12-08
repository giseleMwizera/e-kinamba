<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Booking lifecycle: the 12-state journey plus 'cancelled'.
 * Encodes the allowed forward transitions and which role may perform them.
 */
final class Booking
{
    // Ordered lifecycle states.
    public const STATUSES = [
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

    /**
     * Allowed transitions: from => [to states].
     * Admin/dispatcher assign drivers; drivers advance the physical journey.
     */
    public const TRANSITIONS = [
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

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /**
     * Generate a unique human-readable reference: prefix, booking date (YYMMDD), number of the day.
     * e.g. EK-261208-03 = the 3rd booking made on 8 Dec 2026. Past 99 a day it simply grows (EK-261208-100).
     */
    public static function generateReference(): string
    {
        $prefix = (string) ek_config('booking.reference_prefix', 'EK');
        $base   = $prefix . '-' . date('ymd') . '-';
        $count  = Database::selectOne('SELECT COUNT(*) AS n FROM bookings WHERE reference LIKE ?', [$base . '%']);
        $n      = (int) ($count['n'] ?? 0);
        do {
            $n++;
            $ref = $base . str_pad((string) $n, 2, '0', STR_PAD_LEFT);
            $exists = Database::selectOne('SELECT id FROM bookings WHERE reference = ?', [$ref]);
        } while ($exists);
        return $ref;
    }

    /** Load a booking with its related records. */
    public static function findWithRelations(int $id): ?array
    {
        $booking = Database::selectOne(
            'SELECT b.*, p.name AS package_name, v.make, v.model, v.plate_number,
                    cu.full_name AS customer_name, cu.phone AS customer_phone,
                    dr.full_name AS driver_name, dr.phone AS driver_phone,
                    cw.name AS car_wash_name
             FROM bookings b
             JOIN packages p  ON p.id = b.package_id
             JOIN vehicles v  ON v.id = b.vehicle_id
             JOIN users cu    ON cu.id = b.customer_id
             LEFT JOIN users dr ON dr.id = b.driver_id
             LEFT JOIN car_washes cw ON cw.id = b.car_wash_id
             WHERE b.id = ?',
            [$id]
        );
        if (!$booking) {
            return null;
        }

        // changed_by_name: who made each change (null if that user was deleted).
        $booking['history'] = Database::select(
            'SELECT h.status, h.note, h.changed_by, u.full_name AS changed_by_name, h.created_at
             FROM booking_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.booking_id = ? ORDER BY h.created_at ASC, h.id ASC',
            [$id]
        );
        return $booking;
    }

    /** Record a status change in the audit trail. */
    public static function logStatus(int $bookingId, string $status, ?int $changedBy, ?string $note = null): void
    {
        Database::insert(
            'INSERT INTO booking_status_history (booking_id, status, changed_by, note)
             VALUES (?, ?, ?, ?)',
            [$bookingId, $status, $changedBy, $note]
        );
    }
}
