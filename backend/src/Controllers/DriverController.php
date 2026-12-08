<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Listing;
use App\Core\Request;
use App\Core\Response;

/**
 * Drivers for the admin (users with role "driver" + driver_profiles).
 * Used by the admin Drivers page and the "Assign driver" dropdown on a booking.
 */
final class DriverController
{
    /** Booking states where the driver is busy with that job. */
    private const ON_JOB = ['driver_assigned', 'driver_en_route', 'collected', 'in_transit', 'washing',
                            'inspected', 'ready_for_delivery', 'returning'];

    /**
     * GET /api/drivers — any admin role.
     * Filters: ?q= (name, phone, email, licence), ?availability=available|busy|offline,
     * ?status=active|suspended|pending. Pagination: ?page=&per_page=.
     * "availability" is "busy" while the driver has a job in progress, whatever the profile says.
     */
    public function index(Request $r): void
    {
        $user = Auth::require($r);
        if (!Auth::isAdmin($user)) {
            Response::error('Forbidden', 403);
        }

        $onJob = "'" . implode("','", self::ON_JOB) . "'";
        $select = "SELECT u.id, u.full_name, u.phone, u.email, u.status, u.created_at,
                          dp.license_number, dp.license_expiry, dp.national_id,
                          COALESCE(dp.availability, 'offline') AS profile_availability,
                          COALESCE(dp.is_verified, 0) AS is_verified, COALESCE(dp.rating, 0) AS rating,
                          (SELECT COUNT(*) FROM bookings d WHERE d.driver_id = u.id
                              AND d.status IN ('delivered', 'completed')) AS total_jobs,
                          cj.id AS job_id, cj.reference AS job_reference, cj.status AS job_status,
                          jc.full_name AS job_customer";
        $from = "FROM users u
                 LEFT JOIN driver_profiles dp ON dp.user_id = u.id
                 LEFT JOIN bookings cj ON cj.id = (
                     SELECT b.id FROM bookings b WHERE b.driver_id = u.id AND b.status IN ({$onJob})
                     ORDER BY b.updated_at DESC, b.id DESC LIMIT 1)
                 LEFT JOIN users jc ON jc.id = cj.customer_id";
        $where = ["u.role = 'driver'"];
        $params = [];

        Listing::search($r, ['u.full_name', 'u.phone', 'u.email', 'dp.license_number'], $where, $params);

        $status = (string) $r->query('status', '');
        if (in_array($status, ['active', 'suspended', 'pending'], true)) {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }
        $availability = (string) $r->query('availability', '');
        if ($availability === 'busy') {
            $where[] = 'cj.id IS NOT NULL';
        } elseif (in_array($availability, ['available', 'offline'], true)) {
            $where[] = "cj.id IS NULL AND COALESCE(dp.availability, 'offline') = ?";
            $params[] = $availability;
        }

        Listing::send($r, 'drivers', $select, $from, $where, $params, 'u.full_name ASC', '', [$this, 'shape']);
    }

    /** One driver row as the API returns it. */
    public function shape(array $d): array
    {
        $job = $d['job_id'] ? [
            'id'            => (int) $d['job_id'],
            'reference'     => $d['job_reference'],
            'status'        => $d['job_status'],
            'customer_name' => $d['job_customer'],
        ] : null;
        return [
            'id'             => (int) $d['id'],
            'full_name'      => $d['full_name'],
            'phone'          => $d['phone'],
            'email'          => $d['email'],
            'status'         => $d['status'],
            'created_at'     => $d['created_at'],
            'license_number' => $d['license_number'],
            'license_expiry' => $d['license_expiry'],
            'national_id'    => $d['national_id'],
            'availability'   => $job ? 'busy' : $d['profile_availability'],
            'is_verified'    => (bool) $d['is_verified'],
            'rating'         => (float) $d['rating'],
            'total_jobs'     => (int) $d['total_jobs'],
            'current_job'    => $job,
        ];
    }
}
