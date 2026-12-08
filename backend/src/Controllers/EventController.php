<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

/**
 * Live updates for the admin (Server-Sent Events). Any admin role.
 *
 * GET /api/events   (Authorization: Bearer <token>)
 *   Answers text/event-stream. Every events.tick_seconds it looks for new rows in
 *   booking_status_history (every create, assign, status move, payment confirm and cancel writes one)
 *   and sends each as:
 *       id: <history id>
 *       event: booking
 *       data: {"booking_id":12,"reference":"EK-261208-03","status":"washing","payment_status":"pending",
 *              "waiting_for_driver":2}   (bookings that need a driver now, for the sidebar badge)
 *   A ": ping" comment every events.heartbeat_seconds keeps the connection open. After
 *   events.max_seconds the stream ends; the browser reconnects by itself and sends the last id it got
 *   (Last-Event-ID header), so nothing is missed. Without that header it starts from "now".
 *
 * Needs a server that runs several requests at once (Apache, nginx + PHP-FPM). Under `php -S` it answers 503.
 * "X-Accel-Buffering: no" tells nginx not to hold the events back.
 */
final class EventController
{
    public function stream(Request $r): void
    {
        $user = Auth::require($r);
        if (!Auth::isAdmin($user)) {
            Response::error('Forbidden', 403);
        }
        // `php -S` runs one request at a time: an open stream would freeze the whole API. 503 = "not
        // here"; the admin then falls back to checking every 10 s.
        if (PHP_SAPI === 'cli-server') {
            Response::error('Live updates need Apache or nginx, not php -S.', 503);
        }

        $tick = max(1, (int) ek_config('events.tick_seconds', 1));
        $beat = max(5, (int) ek_config('events.heartbeat_seconds', 15));
        $max  = max(10, (int) ek_config('events.max_seconds', 55));

        $last = (int) ($_SERVER['HTTP_LAST_EVENT_ID'] ?? 0);
        if ($last <= 0) {
            $last = (int) (Database::selectOne('SELECT COALESCE(MAX(id), 0) AS id FROM booking_status_history')['id'] ?? 0);
        }

        set_time_limit($max + 15);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-transform');
        header('X-Accel-Buffering: no');
        echo "retry: 2000\n\n"; // browser waits 2 s before reconnecting
        flush();

        $started = time();
        $quietSince = time();
        while (time() - $started < $max) {
            $rows = Database::select(
                'SELECT h.id, h.booking_id, h.status, b.reference, b.payment_status
                 FROM booking_status_history h JOIN bookings b ON b.id = h.booking_id
                 WHERE h.id > ? ORDER BY h.id LIMIT 100',
                [$last]
            );
            $waiting = $rows ? (int) (Database::selectOne(
                "SELECT COUNT(*) AS n FROM bookings WHERE status IN ('requested', 'payment_confirmed')"
            )['n'] ?? 0) : 0;
            foreach ($rows as $row) {
                $last = (int) $row['id'];
                echo "id: {$last}\nevent: booking\ndata: " . json_encode([
                    'booking_id'     => (int) $row['booking_id'],
                    'reference'      => $row['reference'],
                    'status'         => $row['status'],
                    'payment_status' => $row['payment_status'],
                    'waiting_for_driver' => $waiting,
                ]) . "\n\n";
            }
            if ($rows) {
                $quietSince = time();
                flush();
            } elseif (time() - $quietSince >= $beat) {
                echo ": ping\n\n";
                flush();
                $quietSince = time();
            }
            if (connection_aborted()) {
                return;
            }
            sleep($tick);
        }
    }
}
