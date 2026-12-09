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
 *   action=user_status     → PATCH  /api/users/{user_id}/status { status, reason }   (customers, drivers, staff)
 *   action=staff_invite    → POST   /api/staff                                       (staff: invite by email)
 *   action=staff_resend    → POST   /api/staff/{staff_id}/invite
 *   action=staff_role      → PATCH  /api/staff/{staff_id} { staff_role_id }
 *   action=role_save       → POST   /api/staff/roles  or  PATCH /api/staff/roles/{role_id}
 *   action=role_delete     → DELETE /api/staff/roles/{role_id}
 *   action=driver_add      → POST   /api/drivers           (multipart, with the passport photo; the temporary password is shown once)
 *   action=driver_edit     → POST   /api/drivers/{driver_id} (multipart; a new photo is optional)
 *   action=driver_verify   → PATCH  /api/drivers/{driver_id}/verify
 *   action=driver_password → POST   /api/drivers/{driver_id}/password  (new temporary password)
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
$pageOf = [
    'user_status' => null, 'staff_invite' => 'staff', 'staff_resend' => 'staff', 'staff_role' => 'staff',
    'role_save' => 'staff', 'role_delete' => 'staff',
    'driver_add' => 'drivers', 'driver_edit' => 'drivers', 'driver_verify' => 'drivers', 'driver_password' => 'drivers',
];
$isPeople = array_key_exists($action, $pageOf);
$id = (int) ($_POST['id'] ?? 0);
if ($isPeople) {
    $page = $pageOf[$action] ?? (string) ($_POST['back'] ?? '');
    $back = 'index.php?page=' . (in_array($page, ['staff', 'drivers', 'customers'], true) ? $page : 'overview');
} else {
    $back = $isWash ? 'index.php?page=car-washes' : 'index.php?page=booking&id=' . $id;
}
/** Back to the page with a message; $extra may add 'secret' (+ 'secret_label') or 'link' (+ 'link_label'). */
$go = function (string $type, string $text, array $extra = []) use ($back): never {
    admin_flash(['type' => $type, 'text' => $text] + $extra);
    header('Location: ' . $back, true, 303);
    exit;
};
$post = fn (string $k): string => trim((string) ($_POST[$k] ?? ''));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || (!$isWash && !$isPeople && $id <= 0)) {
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

// ---- People: status, staff, roles, drivers ----

if ($action === 'user_status') {
    $status = $post('status');
    $res = admin_api('PATCH', '/users/' . (int) ($_POST['user_id'] ?? 0) . '/status',
        ['status' => $status] + ($post('reason') !== '' ? ['reason' => mb_substr($post('reason'), 0, 255)] : []));
    if ($res['status'] === 200) {
        $mailed = !empty($res['body']['data']['emailed']) ? ' They were told by email.' : '';
        $go('ok', ($status === 'suspended' ? 'Account suspended. They are signed out and cannot sign in until you reactivate them.'
            : 'Account reactivated. They can sign in again.') . $mailed);
    }
    $go('error', admin_api_error($res));
}

if ($action === 'staff_invite') {
    $res = admin_api('POST', '/staff', ['full_name' => $post('full_name'), 'email' => $post('email'),
        'phone' => $post('phone'), 'staff_role_id' => (int) $post('staff_role_id')]);
    if ($res['status'] === 201) {
        $d = $res['body']['data'] ?? [];
        $email = $post('email');
        if (($d['mail'] ?? '') === 'failed') {
            $go('error', 'The account was made but the email could not be sent. Check the mail settings, then use Resend invite.');
        }
        $go('ok', ($d['mail'] ?? '') === 'sent' ? 'Invitation sent to ' . $email . '. They set their password from the email.'
            : 'Invitation saved for ' . $email . ' (email is in test mode: it was saved in backend/storage/mail, not sent).',
            isset($d['invite_link']) ? ['link' => $d['invite_link'], 'link_label' => 'Their set-password link (test mode)'] : []);
    }
    $go('error', admin_api_error($res));
}

if ($action === 'staff_resend') {
    $res = admin_api('POST', '/staff/' . (int) ($_POST['staff_id'] ?? 0) . '/invite');
    if ($res['status'] === 200) {
        $d = $res['body']['data'] ?? [];
        if (($d['mail'] ?? '') === 'failed') {
            $go('error', 'The email could not be sent. Check the mail settings.');
        }
        $go('ok', 'Invitation sent again. The old link no longer works.',
            isset($d['invite_link']) ? ['link' => $d['invite_link'], 'link_label' => 'Their set-password link (test mode)'] : []);
    }
    $go('error', admin_api_error($res));
}

if ($action === 'staff_role') {
    $res = admin_api('PATCH', '/staff/' . (int) ($_POST['staff_id'] ?? 0), ['staff_role_id' => (int) $post('staff_role_id')]);
    if ($res['status'] === 200) {
        $go('ok', 'Role changed to ' . ($res['body']['data']['role_name'] ?? 'the new role') . '. It applies the next time they open a page.');
    }
    $go('error', admin_api_error($res));
}

if ($action === 'role_save') {
    $roleId = (int) ($_POST['role_id'] ?? 0);
    $sections = array_values(array_filter(array_map('strval', (array) ($_POST['sections'] ?? []))));
    $payload = ['name' => $post('name'), 'description' => $post('description'), 'sections' => $sections];
    $res = $roleId > 0 ? admin_api('PATCH', '/staff/roles/' . $roleId, $payload) : admin_api('POST', '/staff/roles', $payload);
    if (in_array($res['status'], [200, 201], true)) {
        $go('ok', 'Role ' . $payload['name'] . ($roleId > 0 ? ' saved.' : ' added. Invite people to it with Invite admin.'));
    }
    $go('error', admin_api_error($res));
}

if ($action === 'role_delete') {
    $res = admin_api('DELETE', '/staff/roles/' . (int) ($_POST['role_id'] ?? 0));
    $res['status'] === 200 ? $go('ok', 'Role deleted.') : $go('error', admin_api_error($res));
}

if ($action === 'driver_add' || $action === 'driver_edit') {
    $payload = [];
    foreach (['full_name', 'phone', 'email', 'national_id', 'license_number', 'license_expiry'] as $k) {
        $payload[$k] = $post($k);
    }
    $photo = $_FILES['photo'] ?? null;
    if ($photo && in_array($photo['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        $go('error', 'The photo is too big: at most 5 MB.');
    }
    if ($action === 'driver_edit') {
        $res = admin_api_upload('/drivers/' . (int) ($_POST['driver_id'] ?? 0), $payload, $photo);
        $res['status'] === 200
            ? $go('ok', (string) ($res['body']['message'] ?? 'Saved') . '.')
            : $go('error', admin_api_error($res));
    }
    $res = admin_api_upload('/drivers', $payload, $photo);
    if ($res['status'] === 201) {
        $d = $res['body']['data'] ?? [];
        $go('ok', ($d['full_name'] ?? 'The driver') . ' was added. They sign in to the driver app with ' . ($d['phone'] ?? 'their phone')
            . ' and this temporary password' . (!empty($d['emailed']) ? ' (also sent to their email)' : '')
            . '. Check their details and verify them before giving them jobs.',
            ['secret' => (string) ($d['temp_password'] ?? ''), 'secret_label' => 'Temporary password: shown only now']);
    }
    $go('error', admin_api_error($res));
}

if ($action === 'driver_verify') {
    $res = admin_api('PATCH', '/drivers/' . (int) ($_POST['driver_id'] ?? 0) . '/verify');
    $res['status'] === 200
        ? $go('ok', ($res['body']['message'] ?? 'Driver verified') . '. They can now be given jobs.')
        : $go('error', admin_api_error($res));
}

if ($action === 'driver_password') {
    $res = admin_api('POST', '/drivers/' . (int) ($_POST['driver_id'] ?? 0) . '/password');
    if ($res['status'] === 200) {
        $d = $res['body']['data'] ?? [];
        $go('ok', 'New temporary password for ' . ($d['full_name'] ?? 'the driver') . '. Their old password no longer works'
            . (!empty($d['emailed']) ? '; it was also sent to their email.' : '.'),
            ['secret' => (string) ($d['temp_password'] ?? ''), 'secret_label' => 'Temporary password: shown only now']);
    }
    $go('error', admin_api_error($res));
}

$go('error', 'Unknown action.');
