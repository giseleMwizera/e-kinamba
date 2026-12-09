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
        $select = "SELECT u.id, u.full_name, u.phone, u.email, u.status, u.created_at, u.last_login_at,
                          dp.license_number, dp.license_expiry, dp.national_id, dp.photo_path,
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

        Listing::search($r, ['u.full_name', 'u.phone', 'u.email', 'dp.license_number', 'dp.national_id'], $where, $params);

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
     * POST /api/drivers — multipart form (or JSON without a photo):
     * { full_name, phone, email?, national_id (16 digits), license_number, license_expiry? (YYYY-MM-DD), photo (file) }.
     * photo = the driver's passport photo (JPG, PNG or WebP, at most 5 MB); required when adding.
     * Drivers don't sign up themselves: the admin adds them. The API makes a temporary password and returns it
     * ONCE (temp_password) so the admin can give it to the driver; it is also emailed when there is an email.
     * The driver can keep it or change it in the driver app (Profile > Change password).
     * New drivers start "not verified": they get jobs after Verify (PATCH /api/drivers/{id}/verify).
     */
    public function store(Request $r): void
    {
        Auth::requireSection($r, 'drivers');
        [$f, $errors] = self::fields($r, null);
        [$photo, $photoError] = self::photoFile();
        if ($photoError !== null || $photo === null) {
            $errors['photo'] = $photoError ?? 'Add a passport photo of the driver.';
        }
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $password = self::tempPassword();
        Database::beginTransaction();
        try {
            $id = Database::insert(
                "INSERT INTO users (role, full_name, email, phone, password_hash, status) VALUES ('driver', ?, ?, ?, ?, 'active')",
                [$f['full_name'], $f['email'], $f['phone'], password_hash($password, PASSWORD_BCRYPT)]
            );
            Database::insert(
                "INSERT INTO driver_profiles (user_id, license_number, license_expiry, national_id, availability, is_verified)
                 VALUES (?, ?, ?, ?, 'offline', 0)",
                [$id, $f['license_number'], $f['license_expiry'], $f['national_id']]
            );
            self::savePhoto($id, $photo);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
        $emailed = $f['email'] !== null && Emails::driverPassword($f['email'], $f['full_name'], $f['phone'], $password, false);

        Response::created(['driver_id' => $id, 'full_name' => $f['full_name'], 'phone' => $f['phone'],
                           'temp_password' => $password, 'emailed' => $emailed], 'Driver added');
    }

    /**
     * POST /api/drivers/{id} — edit a driver: the same fields as Add. photo is optional here (a new one replaces
     * the old file). A new phone number is what they sign in with from then on.
     */
    public function update(Request $r, array $args): void
    {
        Auth::requireSection($r, 'drivers');
        $d = self::driver((int) $args['id']);
        $id = (int) $d['id'];
        [$f, $errors] = self::fields($r, $id);
        [$photo, $photoError] = self::photoFile();
        if ($photoError !== null) {
            $errors['photo'] = $photoError;
        }
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        Database::beginTransaction();
        try {
            Database::execute('UPDATE users SET full_name = ?, phone = ?, email = ? WHERE id = ?',
                [$f['full_name'], $f['phone'], $f['email'], $id]);
            Database::execute('UPDATE driver_profiles SET license_number = ?, license_expiry = ?, national_id = ? WHERE user_id = ?',
                [$f['license_number'], $f['license_expiry'], $f['national_id'], $id]);
            if ($photo !== null) {
                self::savePhoto($id, $photo);
            }
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
        Response::ok(['driver_id' => $id], $f['full_name'] . "'s details were saved");
    }

    /** GET /api/drivers/{id}/photo — the passport photo itself (image), for admins only. 404 when there is none. */
    public function photo(Request $r, array $args): void
    {
        Auth::requireSection($r, 'drivers', 'bookings');
        self::sendPhoto((int) $args['id']);
    }

    /** GET /api/me/photo — the signed-in driver's own passport photo (driver app Profile). */
    public function myPhoto(Request $r): void
    {
        $me = Auth::requireRole($r, ['driver']);
        self::sendPhoto((int) $me['id']);
    }

    /**
     * PATCH /api/me/availability — { availability: "available" | "offline" }: the driver app's switch.
     * Signing in sets "available" (only with a valid licence) and logging out "offline". With an expired licence
     * "available" is refused (409). While they have a job in
     * progress the admin sees "On a job" whatever this says. Returns the driver's profile (as in GET /api/me).
     */
    public function myAvailability(Request $r): void
    {
        $me = Auth::requireRole($r, ['driver']);
        $a = (string) $r->input('availability', '');
        if (!in_array($a, ['available', 'offline'], true)) {
            Response::error('Validation failed', 422, ['availability' => 'Use "available" or "offline".']);
        }
        if ($a === 'available') {
            $p = Database::selectOne('SELECT license_expiry FROM driver_profiles WHERE user_id = ?', [(int) $me['id']]);
            if (!$p || self::expired($p['license_expiry'])) {
                Response::error('Your driving licence has expired, so you cannot take jobs. Bring your new licence to E-KINAMBA.', 409);
            }
        }
        self::setAvailability((int) $me['id'], $a);
        Response::ok(['driver' => self::profileFor((int) $me['id'])], $a === 'available' ? 'You are available for jobs' : 'You are offline');
    }

    public static function setAvailability(int $userId, string $availability): void
    {
        Database::execute('UPDATE driver_profiles SET availability = ? WHERE user_id = ?', [$availability, $userId]);
    }

    /** The driver's own profile for the driver app ("driver" in GET /api/me). The photo is fetched from /api/me/photo. */
    public static function profileFor(int $userId): ?array
    {
        $p = Database::selectOne(
            'SELECT license_number, license_expiry, national_id, photo_path, availability, is_verified, rating
             FROM driver_profiles WHERE user_id = ?',
            [$userId]
        );
        if (!$p) {
            return null;
        }
        return [
            'license_number' => $p['license_number'],
            'license_expiry' => $p['license_expiry'],
            'national_id'    => $p['national_id'],
            'availability'   => $p['availability'],
            'is_verified'    => (bool) $p['is_verified'],
            'license_expired' => self::expired($p['license_expiry']),
            'rating'         => (float) $p['rating'],
            'has_photo'      => (bool) $p['photo_path'],
            'photo_version'  => $p['photo_path'] ? substr(md5($p['photo_path']), 0, 8) : null,
        ];
    }

    /** Send driver $userId's photo as the response (image), or 404. */
    private static function sendPhoto(int $userId): void
    {
        $row = Database::selectOne(
            "SELECT dp.photo_path FROM driver_profiles dp JOIN users u ON u.id = dp.user_id WHERE u.id = ? AND u.role = 'driver'",
            [$userId]
        );
        $file = $row && $row['photo_path'] ? self::uploadsDir() . '/' . $row['photo_path'] : null;
        if ($file === null || !is_file($file)) {
            Response::error('This driver has no photo yet.', 404);
        }
        $mime = array_search(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::PHOTO_TYPES, true) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($file));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=86400');
        readfile($file);
        exit;
    }

    /** PATCH /api/drivers/{id}/verify — documents checked: the driver can now be given jobs. */
    public function verify(Request $r, array $args): void
    {
        Auth::requireSection($r, 'drivers');
        $d = self::driver((int) $args['id']);
        if (empty($d['photo_path'])) {    // for safety: the admin compares the photo with the person before verifying
            Response::error('Add a passport photo of ' . $d['full_name'] . ' first (Edit driver), then verify.', 409);
        }
        if (self::expired($d['license_expiry'])) {
            Response::error($d['full_name'] . "'s driving licence has expired or has no expiry date. Add the new licence (Edit driver), then verify.", 409);
        }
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
            "SELECT u.id, u.full_name, u.phone, u.email, dp.photo_path, dp.license_expiry FROM users u JOIN driver_profiles dp ON dp.user_id = u.id
             WHERE u.id = ? AND u.role = 'driver'",
            [$id]
        );
        if (!$d) {
            Response::error('Driver not found', 404);
        }
        return $d;
    }

    /**
     * Read and check the driver fields (Add and Edit). $id = the driver being edited (null when adding),
     * so their own phone, email, licence and ID don't count as "already used".
     * Returns [fields, errors]. The national ID is kept as its 16 digits (spaces removed).
     */
    private static function fields(Request $r, ?int $id): array
    {
        $f = [
            'full_name'      => trim((string) $r->input('full_name', '')),
            'phone'          => preg_replace('/\s+/', '', (string) $r->input('phone', '')),
            'email'          => strtolower(trim((string) $r->input('email', ''))) ?: null,
            'national_id'    => preg_replace('/[\s-]+/', '', (string) $r->input('national_id', '')),
            'license_number' => strtoupper(trim((string) $r->input('license_number', ''))),
            'license_expiry' => trim((string) $r->input('license_expiry', '')) ?: null,
        ];
        $self = $id ?? 0;
        $e = [];
        if ($f['full_name'] === '') $e['full_name'] = 'Full name is required.';
        if (!preg_match('/^\+?\d{9,15}$/', $f['phone'])) $e['phone'] = 'Enter a phone number, e.g. 0781234567 or +250781234567.';
        if ($f['email'] !== null && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Email is invalid.';
        if (!preg_match('/^\d{16}$/', $f['national_id'])) $e['national_id'] = 'The national ID has 16 digits, e.g. 1 1990 8 0012345 1 22.';
        if ($f['license_number'] === '') $e['license_number'] = 'Driving licence number is required.';
        if ($f['license_expiry'] === null) {
            $e['license_expiry'] = 'Licence expiry is required.';
        } else {
            $p = explode('-', $f['license_expiry']);
            if (count($p) !== 3 || !checkdate((int) $p[1], (int) $p[2], (int) $p[0])) {
                $e['license_expiry'] = 'Use a date like 2027-06-30.';
            } elseif (self::expired($f['license_expiry'])) {
                $e['license_expiry'] = 'This licence has expired. Only drivers with a valid licence can drive for E-KINAMBA.';
            }
        }
        if (!isset($e['phone']) && Database::selectOne('SELECT id FROM users WHERE phone = ? AND id <> ?', [$f['phone'], $self])) {
            $e['phone'] = 'Someone already has an account with this phone number.';
        }
        if (!isset($e['email']) && $f['email'] !== null
            && Database::selectOne('SELECT id FROM users WHERE email = ? AND id <> ?', [$f['email'], $self])) {
            $e['email'] = 'Someone already has an account with this email.';
        }
        if (!isset($e['license_number'])
            && Database::selectOne('SELECT id FROM driver_profiles WHERE license_number = ? AND user_id <> ?', [$f['license_number'], $self])) {
            $e['license_number'] = 'Another driver has this licence number.';
        }
        if (!isset($e['national_id'])
            && Database::selectOne('SELECT id FROM driver_profiles WHERE national_id = ? AND user_id <> ?', [$f['national_id'], $self])) {
            $e['national_id'] = 'Another driver has this national ID.';
        }
        return [$f, $e];
    }

    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const PHOTO_MAX_MB = 5;

    /** The uploaded passport photo (form field "photo"), checked: [['tmp', 'ext'] or null, error or null]. */
    private static function photoFile(): array
    {
        $f = $_FILES['photo'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > self::PHOTO_MAX_MB * 1048576) {
            return [null, 'The photo is too big: at most ' . self::PHOTO_MAX_MB . ' MB.'];
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            return [null, 'The photo could not be uploaded. Please try again.'];
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$mime]) || @getimagesize($f['tmp_name']) === false) {
            return [null, 'The photo must be a JPG, PNG or WebP picture.'];
        }
        return [['tmp' => $f['tmp_name'], 'ext' => self::PHOTO_TYPES[$mime]], null];
    }

    /** Keep the photo as storage/uploads/drivers/{id}-{random}.{ext} and delete the driver's old one. */
    private static function savePhoto(int $id, array $photo): void
    {
        $base = self::uploadsDir();
        if (!is_dir($base . '/drivers') && !mkdir($base . '/drivers', 0775, true) && !is_dir($base . '/drivers')) {
            throw new \RuntimeException('Cannot create ' . $base . '/drivers');
        }
        $name = 'drivers/' . $id . '-' . bin2hex(random_bytes(8)) . '.' . $photo['ext'];
        if (!move_uploaded_file($photo['tmp'], $base . '/' . $name)) {
            throw new \RuntimeException('Cannot save the photo in ' . $base . '/drivers');
        }
        $old = Database::selectOne('SELECT photo_path FROM driver_profiles WHERE user_id = ?', [$id])['photo_path'] ?? null;
        Database::execute('UPDATE driver_profiles SET photo_path = ? WHERE user_id = ?', [$name, $id]);
        if ($old && $old !== $name && is_file($base . '/' . $old)) {
            @unlink($base . '/' . $old);
        }
    }

    /** True when a licence expiring on $date (YYYY-MM-DD) is no longer valid today (null = unknown = not valid). */
    public static function expired(?string $date): bool
    {
        return $date === null || $date === '' || $date < date('Y-m-d');
    }

    private static function uploadsDir(): string
    {
        return rtrim(str_replace('\\', '/', (string) ek_config('storage.uploads_dir')), '/');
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
            'has_photo'      => (bool) $d['photo_path'],
            'photo_version'  => $d['photo_path'] ? substr(md5($d['photo_path']), 0, 8) : null,   // changes with a new photo
            'last_login_at'  => $d['last_login_at'],
            'availability'   => $job ? 'busy' : (self::expired($d['license_expiry']) ? 'offline' : $d['profile_availability']),
            'is_verified'    => (bool) $d['is_verified'],
            'license_expired' => self::expired($d['license_expiry']),
            'rating'         => (float) $d['rating'],
            'total_jobs'     => (int) $d['total_jobs'],
            'current_job'    => $job,
        ];
    }
}
