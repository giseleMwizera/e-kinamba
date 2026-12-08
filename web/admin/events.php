<?php
/**
 * E-KINAMBA admin — live updates for admin.js (Server-Sent Events).
 *
 * The browser opens this page with EventSource('events.php'). It checks the admin is signed in, then
 * passes on the API's stream (GET /api/events) with the admin's token from the PHP session, so the
 * token never reaches the browser. Events look like:
 *     id: 99
 *     event: booking
 *     data: {"booking_id":12,"reference":"EK-261208-03","status":"washing",…,"waiting_for_driver":2}
 * The API ends the stream after about a minute; the browser reconnects by itself and sends the last id
 * it got (Last-Event-ID), which we pass on, so nothing is missed.
 *
 * Answers 204 (no content) when live updates can't run: not signed in as an admin, design mode, the API
 * refused or is down, or this site runs on `php -S` (one request at a time: an open stream would freeze
 * the whole admin). A 204 tells the browser not to reconnect; admin.js then checks every 10 s instead.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/data.php';
require __DIR__ . '/../includes/auth.php';

auth_session_start();
$token = auth_token();
$ok = API_CONNECTED && auth_is_admin() && $token;
session_write_close();   // release the session now, or every other admin page would wait for this stream

if (!$ok || PHP_SAPI === 'cli-server') {
    http_response_code(204);
    exit;
}

set_time_limit(120);
ignore_user_abort(false);
while (ob_get_level() > 0) {
    ob_end_clean();
}

$headers = ['Accept: text/event-stream', 'Authorization: Bearer ' . $token];
$lastId = (string) ($_SERVER['HTTP_LAST_EVENT_ID'] ?? '');
if ($lastId !== '' && ctype_digit($lastId)) {
    $headers[] = 'Last-Event-ID: ' . $lastId;
}

$status = 0;
$started = false;   // our own headers go out with the first chunk of a 200 answer
$ch = curl_init(rtrim(API_URL, '/') . '/events');
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER     => $headers,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 110,
    CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$status): int {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
            $status = (int) $m[1];
        }
        return strlen($line);
    },
    CURLOPT_WRITEFUNCTION  => function ($ch, string $chunk) use (&$status, &$started): int {
        if ($status !== 200) {
            return strlen($chunk);          // an error answer: drop it, we send 204 below
        }
        if (!$started) {
            header('Content-Type: text/event-stream; charset=utf-8');
            header('Cache-Control: no-cache, no-transform');
            header('X-Accel-Buffering: no');
            $started = true;
        }
        echo $chunk;
        flush();
        return connection_aborted() ? 0 : strlen($chunk);   // 0 = stop: the admin left the page
    },
]);
curl_exec($ch);
curl_close($ch);

if (!$started) {
    http_response_code(204);
}
