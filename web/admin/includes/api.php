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
 *   admin_drivers()      → GET  /api/drivers               (Phase 1)
 *   admin_car_washes()   → GET  /api/car-washes            (Phase 1)
 *   admin_customers()    → GET  /api/customers             (Phase 1)
 *   admin_staff()        → GET  /api/staff                 (read-only; invite/suspend Phase 8)
 *   admin_overview()     → GET  /api/admin/overview        (Phase 1)
 *   status / assign / car wash add+edit → admin/actions.php
 *
 * Not in the API yet: a driver's or car wash's "area" (shown from the address, or "—").
 */

declare(strict_types=1);

/** Call the API as the signed-in admin. Returns ['status' => int, 'body' => array]. */
function admin_api(string $method, string $path, array $data = []): array
{
    return api_request($method, $path, $data, auth_token());
}

/**
 * Like admin_api, but sends a form (multipart) with an optional uploaded file, e.g. a driver's passport photo:
 * $file is the $_FILES entry from the admin's form; it is passed on as the field $fileField.
 */
function admin_api_upload(string $path, array $fields, ?array $file = null, string $fileField = 'photo'): array
{
    $headers = ['Accept: application/json'];
    if ($token = auth_token()) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    $fields = array_map('strval', $fields);
    if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])) {
        $fields[$fileField] = new CURLFile($file['tmp_name'], (string) ($file['type'] ?? ''), (string) ($file['name'] ?? $fileField));
    }
    $ch = curl_init(rtrim(API_URL, '/') . $path);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $fields,      // an array: curl sends it as multipart/form-data
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 30,
    ]);
    $raw = curl_exec($ch);
    $status = $raw === false ? 0 : (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $body = is_string($raw) ? json_decode($raw, true) : null;
    return ['status' => $status, 'body' => is_array($body) ? $body : []];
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
        $msg = rtrim($msg, '. ') . ': ' . implode(' ', array_map('strval', array_values($errors)));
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
 * "by" is changed_by_name from the API; older answers without it fall back to matching the id.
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
        $name = !empty($h['changed_by_name']) ? (string) $h['changed_by_name'] : match (true) {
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

/** GET a list from the API: ['rows' => array, 'error' => null|string]. */
function admin_list(string $path, string $key, callable $map): array
{
    $res = admin_api('GET', $path);
    if ($res['status'] !== 200) {
        return ['rows' => [], 'error' => admin_api_error($res)];
    }
    return ['rows' => array_map($map, $res['body']['data'][$key] ?? []), 'error' => null];
}

/** "Kimihurura" from "Kimihurura, Kigali" (first part of an address), or "". */
function admin_area(?string $address): string
{
    return trim(explode(',', (string) $address)[0]);
}

/**
 * Drivers: ['rows' => [...], 'error' => null|string]. Each row has the sample_drivers() fields plus
 * 'job' (the booking they are on: id, reference, status, customer) or null.
 * GET /api/drivers
 */
function admin_drivers(): array
{
    if (!API_CONNECTED) {
        $rows = array_map(function ($d) {
            $j = sample_driver_job($d['id']);
            return $d + ['job' => $j ? ['id' => $j['id'], 'reference' => $j['reference'], 'status' => $j['status'], 'customer' => $j['customer']] : null];
        }, sample_drivers());
        return ['rows' => $rows, 'error' => null];
    }
    return admin_list('/drivers', 'drivers', fn ($d) => [
        'id'             => (int) $d['id'],
        'full_name'      => (string) $d['full_name'],
        'phone'          => (string) $d['phone'],
        'email'          => $d['email'] ?? null,
        'status'         => (string) $d['status'],
        'created_at'     => (string) $d['created_at'],
        'availability'   => (string) $d['availability'],
        'is_verified'    => (bool) $d['is_verified'],
        'rating'         => (float) $d['rating'],
        'total_jobs'     => (int) $d['total_jobs'],
        'license_number' => (string) ($d['license_number'] ?? ''),
        'license_expiry' => $d['license_expiry'] ?? null,
        'national_id'    => (string) ($d['national_id'] ?? ''),
        'has_photo'      => !empty($d['has_photo']),
        'license_expired' => !empty($d['license_expired']),
        'photo_version'  => (string) ($d['photo_version'] ?? ''),
        'last_login_at'  => $d['last_login_at'] ?? null,
        'area'           => '',
        'job'            => $d['current_job'] ? [
            'id' => (int) $d['current_job']['id'], 'reference' => (string) $d['current_job']['reference'],
            'status' => (string) $d['current_job']['status'], 'customer' => (string) ($d['current_job']['customer_name'] ?? ''),
        ] : null,
    ]);
}

/**
 * Partner car washes: ['rows' => [...], 'error' => null|string], sample_car_washes() fields plus
 * jobs_done and cars_now. GET /api/car-washes
 */
function admin_car_washes(): array
{
    if (!API_CONNECTED) {
        return ['rows' => sample_car_washes(), 'error' => null];
    }
    return admin_list('/car-washes', 'car_washes', fn ($w) => [
        'id'           => (int) $w['id'],
        'name'         => (string) $w['name'],
        'area'         => admin_area($w['address'] ?? null),
        'address'      => (string) ($w['address'] ?? ''),
        'contact_name' => (string) ($w['contact_name'] ?? ''),
        'phone'        => (string) ($w['phone'] ?? ''),
        'lat'          => $w['lat'],
        'lng'          => $w['lng'],
        'base_cost'    => (float) $w['base_cost'],
        'rating'       => (float) $w['rating'],
        'status'       => (string) $w['status'],
        'created_at'   => (string) $w['created_at'],
        'jobs_done'    => (int) $w['jobs_done'],
        'cars_now'     => (int) $w['cars_now'],
    ]);
}

/**
 * Customers: ['rows' => [...], 'error' => null|string] in the sample_customers() shape
 * (cars as labels, bookings, spent, last). GET /api/customers
 */
function admin_customers(): array
{
    if (!API_CONNECTED) {
        return ['rows' => sample_customers(), 'error' => null];
    }
    return admin_list('/customers', 'customers', fn ($c) => [
        'id'         => (int) $c['id'],
        'full_name'  => (string) $c['full_name'],
        'phone'      => (string) $c['phone'],
        'email'      => $c['email'] ?? null,
        'status'     => (string) $c['status'],
        'created_at' => (string) $c['created_at'],
        'cars'       => array_map('strval', $c['cars'] ?? []),
        'bookings'   => (int) $c['bookings'],
        'spent'      => (float) $c['spent'],
        'last'       => $c['last_booking_at'] ?? null,
    ]);
}

/**
 * Staff & roles: ['rows' => [...], 'roles' => [...], 'counts' => [...], 'error' => null|string]. GET /api/staff
 * rows: id, full_name, email, phone, staff_role_id (null = Admin), role_name, status, status_reason, last,
 *       invite_expires_at. roles: the made roles (id, name, description, sections, accounts).
 * counts: super_admin (full Admins), driver, customer.
 */
function admin_staff(): array
{
    if (!API_CONNECTED) {
        $rows = array_map(fn ($s) => $s + ['id' => null, 'staff_role_id' => null, 'role_name' => 'Admin', 'status_reason' => null,
                                            'invite_expires_at' => null], sample_staff());
        return ['rows' => $rows, 'roles' => [], 'error' => null,
                'counts' => ['super_admin' => count($rows), 'driver' => count(sample_drivers()), 'customer' => count(sample_customers())]];
    }
    $res = admin_api('GET', '/staff');
    if ($res['status'] !== 200) {
        return ['rows' => [], 'roles' => [], 'counts' => ['super_admin' => 0, 'driver' => 0, 'customer' => 0], 'error' => admin_api_error($res)];
    }
    $d = $res['body']['data'] ?? [];
    $rows = array_map(fn ($s) => [
        'id'                => (int) $s['id'],
        'full_name'         => (string) $s['full_name'],
        'email'             => (string) ($s['email'] ?? ''),
        'phone'             => (string) $s['phone'],
        'staff_role_id'     => isset($s['staff_role_id']) ? (int) $s['staff_role_id'] : null,
        'role_name'         => (string) ($s['role_name'] ?? 'Admin'),
        'status'            => (string) $s['status'],
        'status_reason'     => $s['status_reason'] ?? null,
        'last'              => $s['last_sign_in_at'] ?? null,
        'invite_expires_at' => $s['invite_expires_at'] ?? null,
    ], $d['staff'] ?? []);
    $c = $d['role_counts'] ?? [];
    return ['rows' => $rows, 'roles' => $d['roles'] ?? [], 'error' => null, 'counts' => [
        'super_admin' => (int) ($c['admin'] ?? 0),
        'driver'      => (int) ($c['driver'] ?? 0),
        'customer'    => (int) ($c['customer'] ?? 0),
    ]];
}

/**
 * Dashboard numbers:['data' => array|null, 'error' => null|string].
 * data: week (7 days like sample_week()), today, active_bookings, waiting_for_driver,
 * drivers_available, drivers_total. GET /api/admin/overview
 */
function admin_overview(): array
{
    if (!API_CONNECTED) {
        return ['data' => null, 'error' => null];
    }
    $res = admin_api('GET', '/admin/overview');
    if ($res['status'] !== 200) {
        return ['data' => null, 'error' => admin_api_error($res)];
    }
    return ['data' => $res['body']['data'], 'error' => null];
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
