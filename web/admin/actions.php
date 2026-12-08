<?php
/**
 * E-KINAMBA admin — the buttons that change data, done by PHP (Post/Redirect/Get).
 *
 * The forms post here with a CSRF token. PHP calls the API as the signed-in admin and goes back
 * to the page with a one-time message.
 *   action=status     → PATCH /api/bookings/{id}/status  { status, note?, cancel_reason? }   (booking page)
 *   action=assign     → POST  /api/bookings/{id}/assign  { driver_id, car_wash_id? }         (booking page)
 *   action=wash_save  → POST  /api/car-washes  or  PATCH /api/car-washes/{wash_id}          (car washes page)
 *   action=wash_state → PATCH /api/car-washes/{wash_id} { status: active|inactive }          (car washes page)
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

$action = (string) ($_POST['action'] ?? '');
$isWash = in_array($action, ['wash_save', 'wash_state'], true);
$id = (int) ($_POST['id'] ?? 0);
$back = $isWash ? 'index.php?page=car-washes' : 'index.php?page=booking&id=' . $id;
$go = function (string $type, string $text) use ($back): never {
    admin_flash(['type' => $type, 'text' => $text]);
    header('Location: ' . $back, true, 303);
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || (!$isWash && $id <= 0)) {
    header('Location: index.php?page=bookings', true, 303);
    exit;
}
if (!hash_equals(auth_csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
    $go('error', 'The page was open too long. Please try again.');
}
if (!API_CONNECTED) {
    $go('ok', 'Design mode: nothing was saved (API_CONNECTED is off).');
}

if ($action === 'status') {
    $status = (string) ($_POST['status'] ?? '');
    if (!isset(ADMIN_STATUSES[$status])) {
        $go('error', 'Unknown status.');
    }
    $note = trim((string) ($_POST['note'] ?? ''));
    $reason = trim((string) ($_POST['cancel_reason'] ?? ''));
    $payload = ['status' => $status]
        + ($note !== '' ? ['note' => mb_substr($note, 0, 255)] : [])
        + ($status === 'cancelled' && $reason !== '' ? ['cancel_reason' => mb_substr($reason, 0, 255)] : []);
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
        $go('error', 'Choose a driver.');
    }
    $payload = ['driver_id' => $driverId] + ($washId > 0 ? ['car_wash_id' => $washId] : []);
    $res = admin_api('POST', '/bookings/' . $id . '/assign', $payload);
    if ($res['status'] === 200) {
        $name = $res['body']['data']['booking']['driver_name'] ?? null;
        $go('ok', 'Driver assigned' . ($name ? ': ' . $name : '') . '. They see the job in the driver app.');
    }
    $go('error', admin_api_error($res));
}

if ($action === 'wash_save') {
    $washId = (int) ($_POST['wash_id'] ?? 0);
    $payload = [];
    foreach (['name', 'contact_name', 'phone', 'address', 'base_cost', 'status', 'lat', 'lng'] as $k) {
        if (isset($_POST[$k])) {
            $payload[$k] = trim((string) $_POST[$k]);
        }
    }
    $res = $washId > 0
        ? admin_api('PATCH', '/car-washes/' . $washId, $payload)
        : admin_api('POST', '/car-washes', $payload);
    if (in_array($res['status'], [200, 201], true)) {
        $go('ok', ($payload['name'] ?? 'Car wash') . ($washId > 0 ? ' saved.' : ' added.'));
    }
    $go('error', admin_api_error($res));
}

if ($action === 'wash_state') {
    $washId = (int) ($_POST['wash_id'] ?? 0);
    $state = (string) ($_POST['status'] ?? '');
    $res = admin_api('PATCH', '/car-washes/' . $washId, ['status' => $state]);
    if ($res['status'] === 200) {
        $name = (string) ($res['body']['data']['car_wash']['name'] ?? 'The car wash');
        $go('ok', $name . ($state === 'active' ? ' is active again.' : ' is paused. It is not offered for new bookings.'));
    }
    $go('error', admin_api_error($res));
}

$go('error', 'Unknown action.');
