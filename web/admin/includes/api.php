<?php
/**
 * Admin data from the E-KINAMBA API (backend/public/index.php).
 *
 * PHP calls the API with the signed-in admin's token (auth_token(), kept in the session by
 * includes/auth.php), so the browser never talks to the API. Each function returns data in the
 * same shape as the sample data (includes/sample.php), so the page templates stay the same.
 * While API_CONNECTED is false (includes/data.php) they return the sample data instead.
 *
 *   admin_bookings()     → GET  /api/bookings          (admins see every booking)
 *   admin_booking($id)   → GET  /api/bookings/{id}     (+ status history)
 *   admin_packages()     → GET  /api/packages
 *   status / assign      → admin/actions.php (PATCH /api/bookings/{id}/status, POST /api/bookings/{id}/assign)
 *
 * MISSING IN THE BACKEND (filled with "—" or worked around here, see HANDOFF.md):
 *   - the admin list has no car, package or car wash name;
 *   - history only has changed_by (a user id), not a name.
 */

declare(strict_types=1);

/** Call the API as the signed-in admin. Returns ['status' => int, 'body' => array]. */
function admin_api(string $method, string $path, array $data = []): array
{
    return api_request($method, $path, $data, auth_token());
}

/** A short message for a failed API call, for the page. */
function admin_api_error(array $res): string
{
    if ($res['status'] === 0) {
        return 'Could not reach the E-KINAMBA API. Check that the backend is running.';
    }
    if ($res['status'] === 401) {
        return 'Your session has expired. Please sign in again.';
    }
    if ($res['status'] === 403) {
        return 'Your role is not allowed to do this.';
    }
    if ($res['status'] >= 500) {
        return 'The API had a problem (error ' . $res['status'] . '). Please try again.';
    }
    $msg = (string) ($res['body']['message'] ?? 'Request failed (error ' . $res['status'] . ').');
    $errors = $res['body']['errors'] ?? [];
    if (is_array($errors) && $errors) {
        $msg .= ' ' . implode(' ', array_map('strval', array_values($errors)));
    }
    return $msg;
}

/** "Toyota RAV4 · RAD 123 A" from make, model and plate (any may be missing). */
function admin_car_label(array $b): string
{
    $car = trim(($b['make'] ?? '') . ' ' . ($b['model'] ?? ''));
    $plate = (string) ($b['plate_number'] ?? '');
    return $car !== '' ? $car . ($plate !== '' ? ' · ' . $plate : '') : $plate;
}

/** One API booking → the shape the admin pages use (see sample_bookings()). */
function admin_booking_row(array $b): array
{
    return [
        'id'             => (int) $b['id'],
        'reference'      => (string) $b['reference'],
        'customer'       => (string) ($b['customer_name'] ?? ''),
        'customer_id'    => isset($b['customer_id']) ? (int) $b['customer_id'] : null,
        'customer_phone' => (string) ($b['customer_phone'] ?? ''),
        'car'            => admin_car_label($b),
        'package'        => (string) ($b['package_name'] ?? '—'),
        'package_price'  => (float) ($b['package_price'] ?? 0),
        'collection_fee' => (float) ($b['collection_fee'] ?? 0),
        'total_amount'   => (float) ($b['total_amount'] ?? 0),
        'status'         => (string) $b['status'],
        'payment_status' => (string) ($b['payment_status'] ?? 'pending'),
        'payment_method' => $b['payment_method'] ?? null,
        'driver'         => $b['driver_name'] ?? null,
        'driver_id'      => isset($b['driver_id']) ? (int) $b['driver_id'] : null,
        'car_wash'       => $b['car_wash_name'] ?? null,
        'car_wash_id'    => isset($b['car_wash_id']) ? (int) $b['car_wash_id'] : null,
        'created_at'     => (string) $b['created_at'],
        'pickup'         => (string) ($b['pickup_address'] ?? ''),
        'delivery'       => (string) ($b['delivery_address'] ?? ''),
        'cancel_reason'  => $b['cancel_reason'] ?? null,
        'customer_notes' => $b['customer_notes'] ?? null,
        'api_history'    => $b['history'] ?? null,
    ];
}

/**
 * Every booking, newest first: ['rows' => [...], 'error' => null|string].
 * GET /api/bookings
 */
function admin_bookings(): array
{
    if (!API_CONNECTED) {
        return ['rows' => sample_bookings(), 'error' => null];
    }
    $res = admin_api('GET', '/bookings');
    if ($res['status'] !== 200) {
        return ['rows' => [], 'error' => admin_api_error($res)];
    }
    $rows = array_map('admin_booking_row', $res['body']['data']['bookings'] ?? []);
    return ['rows' => $rows, 'error' => null];
}

/**
 * One booking with its history: ['booking' => array|null, 'error' => null|string].
 * GET /api/bookings/{id}
 */
function admin_booking(int $id): array
{
    if (!API_CONNECTED) {
        return ['booking' => sample_booking($id), 'error' => null];
    }
    $res = admin_api('GET', '/bookings/' . $id);
    if ($res['status'] === 404) {
        return ['booking' => null, 'error' => null];
    }
    if ($res['status'] !== 200) {
        return ['booking' => null, 'error' => admin_api_error($res)];
    }
    return ['booking' => admin_booking_row($res['body']['data']['booking']), 'error' => null];
}

/**
 * Status history, oldest first: [['status', 'created_at', 'by', 'note'], ...].
 * The API only gives changed_by (a user id), so "by" is the customer, the driver or the signed-in
 * admin when the id matches one of them, otherwise "Admin". Backend gap: no name in the history.
 */
function admin_history(array $b): array
{
    if (!API_CONNECTED || !is_array($b['api_history'] ?? null)) {
        return sample_history($b);
    }
    $me = auth_user();
    $out = [];
    foreach ($b['api_history'] as $h) {
        $by = (int) ($h['changed_by'] ?? 0);
        $name = match (true) {
            $by !== 0 && $by === $b['customer_id'] => $b['customer'],
            $by !== 0 && $by === $b['driver_id']   => (string) $b['driver'],
            $by !== 0 && $by === (int) ($me['id'] ?? -1) => (string) ($me['full_name'] ?? 'Admin'),
            default => 'Admin',
        };
        $out[] = ['status' => (string) $h['status'], 'created_at' => (string) $h['created_at'], 'by' => $name, 'note' => $h['note'] ?? null];
    }
    return $out;
}

/**
 * Active packages in website order, with the website's own extras (short name, icon, features,
 * "popular") matched by name from PACKAGES in includes/data.php.
 * GET /api/packages. Falls back to PACKAGES if the API can't be reached.
 */
function admin_packages(): array
{
    $local = array_column(PACKAGES, null, 'name');
    if (!API_CONNECTED) {
        return array_values($local);
    }
    $res = admin_api('GET', '/packages');
    if ($res['status'] !== 200) {
        return array_values($local);
    }
    $out = [];
    foreach ($res['body']['data']['packages'] ?? [] as $p) {
        $extra = $local[$p['name']] ?? ['short' => $p['name'], 'icon' => 'car', 'features' => []];
        $out[] = array_merge($extra, [
            'id'               => (int) $p['id'],
            'name'             => (string) $p['name'],
            'description'      => (string) ($p['description'] ?? ''),
            'price'            => (float) $p['price'],
            'duration_minutes' => (int) $p['duration_minutes'],
        ]);
    }
    return $out;
}

/** One-time message after an action (Post/Redirect/Get): ['type' => 'ok'|'error', 'text' => string] or null. */
function admin_flash(?array $set = null): ?array
{
    if ($set !== null) {
        $_SESSION['admin_flash'] = $set;
        return $set;
    }
    $f = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $f;
}
