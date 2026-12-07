<?php
/**
 * E-KINAMBA admin — the booking buttons, done by PHP (Post/Redirect/Get).
 *
 * The forms on the booking page (pages/booking.php) post here with a CSRF token. PHP calls the
 * API as the signed-in admin and goes back to the booking with a one-time message.
 *   action=status  → PATCH /api/bookings/{id}/status  { status, note? }   (also "Cancel booking")
 *   action=assign  → POST  /api/bookings/{id}/assign  { driver_id, car_wash_id? }
 *
 * TEMPORARY: the driver is typed as a number (driver_id) because the backend has no drivers list
 * yet (GET /api/drivers). Swap the number field for a dropdown once it exists.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/data.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/includes/sample.php';
require __DIR__ . '/includes/api.php';

auth_session_start();
if (!auth_is_admin()) {
    header('Location: ../sign-in.php', true, 303);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$back = 'index.php?page=booking&id=' . $id;
$go = function (string $type, string $text) use ($back): never {
    admin_flash(['type' => $type, 'text' => $text]);
    header('Location: ' . $back, true, 303);
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || $id <= 0) {
    header('Location: index.php?page=bookings', true, 303);
    exit;
}
if (!hash_equals(auth_csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
    $go('error', 'The page was open too long. Please try again.');
}
if (!API_CONNECTED) {
    $go('ok', 'Design mode: nothing was saved (API_CONNECTED is off).');
}

$action = (string) ($_POST['action'] ?? '');

if ($action === 'status') {
    $status = (string) ($_POST['status'] ?? '');
    if (!isset(ADMIN_STATUSES[$status])) {
        $go('error', 'Unknown status.');
    }
    // Cancel: the backend keeps only a note in the history (no cancel_reason field yet), so the
    // reason and the optional note go into that note together.
    $note = trim((string) ($_POST['note'] ?? ''));
    $reason = trim((string) ($_POST['cancel_reason'] ?? ''));
    if ($status === 'cancelled' && $reason !== '') {
        $note = $reason . ($note !== '' ? ': ' . $note : '');
    }
    $payload = ['status' => $status] + ($note !== '' ? ['note' => mb_substr($note, 0, 255)] : []);
    $res = admin_api('PATCH', '/bookings/' . $id . '/status', $payload);
    if ($res['status'] === 200) {
        $go('ok', $status === 'cancelled' ? 'Booking cancelled.' : 'Status changed to ' . strtolower(ADMIN_STATUSES[$status]['label']) . '.');
    }
    $go('error', admin_api_error($res));
}

if ($action === 'assign') {
    $driverId = (int) ($_POST['driver_id'] ?? 0);
    $washId = (int) ($_POST['car_wash_id'] ?? 0);
    if ($driverId <= 0) {
        $go('error', 'Type the driver’s number (ID).');
    }
    $payload = ['driver_id' => $driverId] + ($washId > 0 ? ['car_wash_id' => $washId] : []);
    $res = admin_api('POST', '/bookings/' . $id . '/assign', $payload);
    if ($res['status'] === 200) {
        $name = $res['body']['data']['booking']['driver_name'] ?? null;
        $go('ok', 'Driver assigned' . ($name ? ': ' . $name : '') . '. They see the job in the driver app.');
    }
    $go('error', $res['status'] === 422 ? 'No active driver has number ' . $driverId . '.' : admin_api_error($res));
}

$go('error', 'Unknown action.');
