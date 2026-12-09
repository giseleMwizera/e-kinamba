<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Emails;
use App\Core\Listing;
use App\Core\LoginLimit;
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
        Auth::requireSection($r, 'drivers', 'bookings');      // bookings: the assign form lists drivers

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

    /**
     * POST /api/drivers — { full_name, phone, email?, national_id?, license_number, license_expiry? (YYYY-MM-DD) }.
     * Drivers don't sign up themselves: the admin adds them. The API makes a temporary password and returns it
     * ONCE (temp_password) so the admin can give it to the driver; it is also emailed when there is an email.
     * The driver can keep it or change it in the driver app (Profile > Change password).
     * New drivers start "not verified": they get jobs after Verify (PATCH /api/drivers/{id}/verify).
     */
    public function store(Request $r): void
    {
        Auth::requireSection($r, 'drivers');
        $name = trim((string) $r->input('full_name', ''));
        $phone = preg_replace('/\s+/', '', (string) $r->input('phone', ''));
        $email = strtolower(trim((string) $r->input('email', ''))) ?: null;
        $nid = trim((string) $r->input('national_id', '')) ?: null;
        $licence = strtoupper(trim((string) $r->input('license_number', '')));
        $expiry = trim((string) $r->input('license_expiry', '')) ?: null;

        $errors = [];
        if ($name === '') $errors['full_name'] = 'Full name is required.';
        if (!preg_match('/^\+?\d{9,15}$/', $phone)) $errors['phone'] = 'Enter a phone number, e.g. 0781234567 or +250781234567.';
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email is invalid.';
        if ($licence === '') $errors['license_number'] = 'Driving licence number is required.';
        if ($expiry !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry)) $errors['license_expiry'] = 'Use a date like 2027-06-30.';
        if (!$errors && Database::selectOne('SELECT id FROM users WHERE phone = ?', [$phone])) {
            $errors['phone'] = 'Someone already has an account with this phone number.';
        }
        if (!$errors && $email !== null && Database::selectOne('SELECT id FROM users WHERE email = ?', [$email])) {
            $errors['email'] = 'Someone already has an account with this email.';
        }
        if (!$errors && Database::selectOne('SELECT id FROM driver_profiles WHERE license_number = ?', [$licence])) {
            $errors['license_number'] = 'Another driver has this licence number.';
        }
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $password = self::tempPassword();
        Database::beginTransaction();
        try {
            $id = Database::insert(
                "INSERT INTO users (role, full_name, email, phone, password_hash, status) VALUES ('driver', ?, ?, ?, ?, 'active')",
                [$name, $email, $phone, password_hash($password, PASSWORD_BCRYPT)]
            );
            Database::insert(
                "INSERT INTO driver_profiles (user_id, license_number, license_expiry, national_id, availability, is_verified)
                 VALUES (?, ?, ?, ?, 'offline', 0)",
                [$id, $licence, $expiry, $nid]
            );
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
        $emailed = $email !== null && Emails::driverPassword($email, $name, $phone, $password, false);

        Response::created(['driver_id' => $id, 'full_name' => $name, 'phone' => $phone,
                           'temp_password' => $password, 'emailed' => $emailed], 'Driver added');
    }

    /** PATCH /api/drivers/{id}/verify — documents checked: the driver can now be given jobs. */
    public function verify(Request $r, array $args): void
    {
        Auth::requireSection($r, 'drivers');
        $d = self::driver((int) $args['id']);
        Database::execute('UPDATE driver_profiles SET is_verified = 1 WHERE user_id = ?', [(int) $d['id']]);
        Response::ok(['driver_id' => (int) $d['id']], $d['full_name'] . ' is verified');
    }

    /** POST /api/drivers/{id}/password — a new temporary password (the driver forgot theirs). Returned once. */
    public function resetPassword(Request $r, array $args): void
    {
        Auth::requireSection($r, 'drivers');
        $d = self::driver((int) $args['id']);
        $password = self::tempPassword();
        Database::execute('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_BCRYPT), (int) $d['id']]);
        Database::execute('DELETE FROM auth_tokens WHERE user_id = ?', [(int) $d['id']]);   // the old password's sessions end
        LoginLimit::clear(LoginLimit::key((string) $d['phone']));                          // a locked-out driver can sign in again
        if ($d['email']) {
            LoginLimit::clear(LoginLimit::key((string) $d['email']));
        }
        $emailed = $d['email'] && Emails::driverPassword((string) $d['email'], $d['full_name'], $d['phone'], $password, true);
        Response::ok(['driver_id' => (int) $d['id'], 'full_name' => $d['full_name'], 'phone' => $d['phone'],
                      'temp_password' => $password, 'emailed' => $emailed], 'Password reset');
    }

    /** The driver (user + profile) or 404. */
    private static function driver(int $id): array
    {
        $d = Database::selectOne(
            "SELECT u.id, u.full_name, u.phone, u.email FROM users u JOIN driver_profiles dp ON dp.user_id = u.id
             WHERE u.id = ? AND u.role = 'driver'",
            [$id]
        );
        if (!$d) {
            Response::error('Driver not found', 404);
        }
        return $d;
    }

    /**
     * A 4-digit temporary password, e.g. "4821" (easy to give by phone). Skips the easy-to-guess ones:
     * all the same digit (1111) and straight runs (1234, 9876).
     */
    private static function tempPassword(): string
    {
        do {
            $pin = sprintf('%04d', random_int(0, 9999));
            $steps = array_map(fn ($i) => (int) $pin[$i + 1] - (int) $pin[$i], [0, 1, 2]);
            $easy = count(array_unique($steps)) === 1 && in_array($steps[0], [-1, 0, 1], true);
        } while ($easy);
        return $pin;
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
