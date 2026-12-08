<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

/**
 * Admin dashboard numbers. Any admin role.
 */
final class AdminController
{
    /**
     * GET /api/admin/overview
     *   today:  bookings made today, revenue paid today
     *   week:   last 7 days (oldest first, today last): day, date, bookings, revenue, and the same
     *           weekday one week earlier (prev, prev_revenue)
     *   active_bookings (not delivered / completed / cancelled, like the admin list's "Done" tab), waiting_for_driver (requested + payment_confirmed),
     *   drivers_available (active, verified, not on a job, availability "available"), drivers_total
     * Revenue = total_amount of paid bookings, counted on the day the booking was made (no payment
     * dates until payments arrive in Phase 2).
     */
    public function overview(Request $r): void
    {
        if (!Auth::isAdmin(Auth::require($r))) {
            Response::error('Forbidden', 403);
        }

        $from = date('Y-m-d', strtotime('-13 days'));
        $rows = Database::select(
            "SELECT DATE(created_at) AS d, COUNT(*) AS bookings,
                    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_amount END), 0) AS revenue
             FROM bookings WHERE created_at >= ? GROUP BY DATE(created_at)",
            [$from . ' 00:00:00']
        );
        $byDay = [];
        foreach ($rows as $row) {
            $byDay[$row['d']] = ['bookings' => (int) $row['bookings'], 'revenue' => (float) $row['revenue']];
        }

        $week = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $prev = date('Y-m-d', strtotime("-" . ($i + 7) . " days"));
            $week[] = [
                'day'          => date('D', strtotime($date)),
                'date'         => $date,
                'bookings'     => $byDay[$date]['bookings'] ?? 0,
                'revenue'      => $byDay[$date]['revenue'] ?? 0,
                'prev'         => $byDay[$prev]['bookings'] ?? 0,
                'prev_revenue' => $byDay[$prev]['revenue'] ?? 0,
            ];
        }
        $today = end($week);

        $counts = Database::selectOne(
            "SELECT
                SUM(status NOT IN ('delivered', 'completed', 'cancelled')) AS active_bookings,
                SUM(status IN ('requested', 'payment_confirmed')) AS waiting_for_driver
             FROM bookings"
        );
        $drivers = Database::selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(u.status = 'active' AND dp.is_verified = 1 AND dp.availability = 'available'
                        AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.driver_id = u.id
                            AND b.status IN ('driver_assigned', 'driver_en_route', 'collected', 'in_transit',
                                             'washing', 'inspected', 'ready_for_delivery', 'returning'))) AS available
             FROM users u LEFT JOIN driver_profiles dp ON dp.user_id = u.id
             WHERE u.role = 'driver'"
        );

        Response::ok([
            'today'              => ['bookings' => $today['bookings'], 'revenue' => $today['revenue']],
            'week'               => $week,
            'active_bookings'    => (int) ($counts['active_bookings'] ?? 0),
            'waiting_for_driver' => (int) ($counts['waiting_for_driver'] ?? 0),
            'drivers_available'  => (int) ($drivers['available'] ?? 0),
            'drivers_total'      => (int) ($drivers['total'] ?? 0),
        ]);
    }
}
