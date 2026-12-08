<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Listing;
use App\Core\Request;
use App\Core\Response;

/**
 * Customers for the admin (users with role "customer"), with their cars and booking totals.
 * Any admin role may read. "spent" = total of bookings with payment_status "paid".
 */
final class CustomerController
{
    /** GET /api/customers — ?q= (name, phone, email, plate), ?status=active|suspended|pending, ?page=&per_page=. */
    public function index(Request $r): void
    {
        $this->requireAdmin($r);

        $select = "SELECT u.id, u.full_name, u.phone, u.email, u.status, u.created_at,
                          (SELECT GROUP_CONCAT(CONCAT_WS(' ', v.make, v.model, CONCAT('· ', v.plate_number))
                                  ORDER BY v.id SEPARATOR '||')
                             FROM vehicles v WHERE v.user_id = u.id) AS cars,
                          (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = u.id) AS bookings,
                          (SELECT COALESCE(SUM(b.total_amount), 0) FROM bookings b
                             WHERE b.customer_id = u.id AND b.payment_status = 'paid') AS spent,
                          (SELECT MAX(b.created_at) FROM bookings b WHERE b.customer_id = u.id) AS last_booking_at";
        $from = 'FROM users u';
        $where = ["u.role = 'customer'"];
        $params = [];

        $q = trim((string) $r->query('q', ''));
        Listing::search($r, ['u.full_name', 'u.phone', 'u.email'], $where, $params);
        if ($q !== '') {
            // Also find a customer by one of their plates.
            $last = array_pop($where);
            $where[] = substr($last, 0, -1) . ' OR EXISTS (SELECT 1 FROM vehicles pv WHERE pv.user_id = u.id AND pv.plate_number LIKE ?))';
            $params[] = end($params);
        }
        $status = (string) $r->query('status', '');
        if (in_array($status, ['active', 'suspended', 'pending'], true)) {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }

        Listing::send($r, 'customers', $select, $from, $where, $params, 'u.created_at DESC, u.id DESC', '', [self::class, 'shape']);
    }

    /** GET /api/customers/{id} — one customer with their cars and bookings (newest first). */
    public function show(Request $r, array $args): void
    {
        $this->requireAdmin($r);
        $id = (int) $args['id'];

        $row = Database::selectOne(
            "SELECT u.id, u.full_name, u.phone, u.email, u.status, u.created_at, NULL AS cars,
                    (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = u.id) AS bookings,
                    (SELECT COALESCE(SUM(b.total_amount), 0) FROM bookings b
                       WHERE b.customer_id = u.id AND b.payment_status = 'paid') AS spent,
                    (SELECT MAX(b.created_at) FROM bookings b WHERE b.customer_id = u.id) AS last_booking_at
             FROM users u WHERE u.id = ? AND u.role = 'customer'",
            [$id]
        );
        if (!$row) {
            Response::error('Customer not found', 404);
        }

        $customer = self::shape($row);
        unset($customer['cars']);
        $customer['vehicles'] = Database::select(
            'SELECT id, make, model, plate_number, vehicle_type, color, created_at FROM vehicles WHERE user_id = ? ORDER BY id',
            [$id]
        );
        $customer['recent_bookings'] = Database::select(
            'SELECT b.id, b.reference, b.status, b.payment_status, b.total_amount, b.created_at,
                    p.name AS package_name, v.plate_number
             FROM bookings b
             JOIN packages p ON p.id = b.package_id
             JOIN vehicles v ON v.id = b.vehicle_id
             WHERE b.customer_id = ? ORDER BY b.created_at DESC, b.id DESC LIMIT 20',
            [$id]
        );

        Response::ok(['customer' => $customer]);
    }

    /** One customer row as the API returns it. cars: ["Toyota RAV4 · RAD 123 A", …]. */
    public static function shape(array $c): array
    {
        return [
            'id'              => (int) $c['id'],
            'full_name'       => $c['full_name'],
            'phone'           => $c['phone'],
            'email'           => $c['email'],
            'status'          => $c['status'],
            'created_at'      => $c['created_at'],
            'cars'            => $c['cars'] ? explode('||', $c['cars']) : [],
            'bookings'        => (int) $c['bookings'],
            'spent'           => (float) $c['spent'],
            'last_booking_at' => $c['last_booking_at'],
        ];
    }

    private function requireAdmin(Request $r): void
    {
        if (!Auth::isAdmin(Auth::require($r))) {
            Response::error('Forbidden', 403);
        }
    }
}
