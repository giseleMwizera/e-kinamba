<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\LoginLimit;
use App\Core\Request;
use App\Core\Response;
use App\Models\Invite;

final class AuthController
{
    /** POST /api/auth/register — self-registration for customers. */
    public function register(Request $r): void
    {
        $name  = trim((string) $r->input('full_name', ''));
        $phone = trim((string) $r->input('phone', ''));
        $email = trim((string) $r->input('email', '')) ?: null;
        $pass  = (string) $r->input('password', '');

        $errors = [];
        if ($name === '')                 $errors['full_name'] = 'Full name is required.';
        if ($phone === '')                $errors['phone'] = 'Phone is required.';
        if (strlen($pass) < 6)            $errors['password'] = 'Password must be at least 6 characters.';
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email is invalid.';
        }
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $exists = Database::selectOne(
            'SELECT id FROM users WHERE phone = ? OR (email IS NOT NULL AND email = ?)',
            [$phone, $email]
        );
        if ($exists) {
            Response::error('An account with that phone or email already exists.', 409);
        }

        $userId = Database::insert(
            'INSERT INTO users (role, full_name, email, phone, password_hash)
             VALUES ("customer", ?, ?, ?, ?)',
            [$name, $email, $phone, password_hash($pass, PASSWORD_BCRYPT)]
        );

        $token = Auth::issueToken($userId, $r->input('device_name'));
        Response::created([
            'token' => $token,
            'user'  => self::publicUser($userId),
        ], 'Registered');
    }

    /** POST /api/auth/login — phone or email + password. */
    public function login(Request $r): void
    {
        $identifier = trim((string) $r->input('identifier', ''));   // phone or email
        $pass       = (string) $r->input('password', '');

        if ($identifier === '' || $pass === '') {
            Response::error('Identifier and password are required.', 422);
        }
        $limitKey = LoginLimit::key($identifier);
        LoginLimit::check($limitKey);   // 429 while locked after too many wrong passwords

        $user = Database::selectOne(
            'SELECT * FROM users WHERE phone = ? OR phone = ? OR email = ? LIMIT 1',
            [$identifier, preg_replace('/\s+/', '', $identifier), $identifier]
        );

        if (!$user || !password_verify($pass, $user['password_hash'])) {
            LoginLimit::fail($limitKey);
            LoginLimit::check($limitKey);   // that try was one too many: say so now
            Response::error('Invalid credentials.', 401);
        }
        LoginLimit::clear($limitKey);
        if ($user['status'] === 'suspended') {
            $why = trim((string) $user['status_reason']);
            Response::error('Your account is suspended.' . ($why !== '' ? ' Reason: ' . rtrim($why, '.') . '.' : '')
                . ' Contact E-KINAMBA if you think this is a mistake.', 403);
        }
        if ($user['status'] !== 'active') {
            Response::error('Your account is not active yet. Open the invitation email to set your password.', 403);
        }

        Database::execute('UPDATE users SET last_login_at = NOW() WHERE id = ?', [(int) $user['id']]);
        $licence = $user['role'] === 'driver'
            ? Database::selectOne('SELECT license_expiry FROM driver_profiles WHERE user_id = ?', [(int) $user['id']]) : null;
        if ($licence) {   // signing in = ready for jobs, but never with an expired licence
            DriverController::setAvailability((int) $user['id'], DriverController::expired($licence['license_expiry']) ? 'offline' : 'available');   // signing in = ready for jobs (they can switch off in the app)
        }
        $token = Auth::issueToken((int) $user['id'], $r->input('device_name'));
        Response::ok([
            'token' => $token,
            'user'  => self::publicUser((int) $user['id']),
        ], 'Logged in');
    }

    /** GET /api/me — current user, with 'sections' (admin pages they may open; null = all). */
    public function me(Request $r): void
    {
        $user = Auth::require($r);
        Response::ok(['user' => self::publicUser((int) $user['id'])]);
    }

    /** POST /api/me/password — { current_password, new_password }. Signs out the user's other devices. */
    public function changePassword(Request $r): void
    {
        $user = Auth::require($r);
        $current = (string) $r->input('current_password', '');
        $new = (string) $r->input('new_password', '');

        $limitKey = 'change:' . (int) $user['id'];
        LoginLimit::check($limitKey);
        $row = Database::selectOne('SELECT password_hash FROM users WHERE id = ?', [(int) $user['id']]);
        $errors = [];
        if (!$row || !password_verify($current, $row['password_hash'])) {
            LoginLimit::fail($limitKey);
            LoginLimit::check($limitKey);
            $errors['current_password'] = 'Your current password is not right.';
        }
        if (strlen($new) < 6) {
            $errors['new_password'] = 'The new password needs at least 6 characters.';
        } elseif ($new === $current) {
            $errors['new_password'] = 'Choose a password different from the current one.';
        }
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        LoginLimit::clear($limitKey);
        Database::execute('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_BCRYPT), (int) $user['id']]);
        $raw = $r->bearerToken();
        Database::execute('DELETE FROM auth_tokens WHERE user_id = ? AND token_hash <> ?', [(int) $user['id'], hash('sha256', (string) $raw)]);
        Response::ok([], 'Password changed');
    }

    /** GET /api/invites/{token} — who an invitation is for (the set-password page). No sign-in needed. */
    public function invite(Request $r, array $args): void
    {
        $inv = Invite::find((string) $args['token']);
        if (!$inv) {
            Response::error('This link is not valid. Ask the admin who invited you for a new one.', 404);
        }
        Response::ok(['invite' => ['full_name' => $inv['full_name'], 'email' => $inv['email'], 'state' => $inv['state']]]);
    }

    /** POST /api/auth/set-password — { token, password }: an invited staff member sets their password. */
    public function setPassword(Request $r): void
    {
        $inv = Invite::find((string) $r->input('token', ''));
        $pass = (string) $r->input('password', '');
        if (!$inv) {
            Response::error('This link is not valid. Ask the admin who invited you for a new one.', 404);
        }
        if ($inv['state'] === 'used') {
            Response::error('This link was already used. Sign in with your email and password.', 410);
        }
        if ($inv['state'] === 'expired') {
            Response::error('This link has expired. Ask the admin who invited you to send a new one.', 410);
        }
        if ($inv['status'] === 'suspended') {
            Response::error('This account is suspended.', 403);
        }
        if (strlen($pass) < 6) {
            Response::error('Validation failed', 422, ['password' => 'Password must be at least 6 characters.']);
        }

        Database::execute(
            "UPDATE users SET password_hash = ?, status = 'active', status_reason = NULL, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?",
            [password_hash($pass, PASSWORD_BCRYPT), (int) $inv['id']]
        );
        Invite::markUsed((int) $inv['invite_id']);
        Response::ok(['email' => $inv['email']], 'Password set');
    }

    /** POST /api/auth/logout — revoke current token. A driver who logs out goes offline (no new jobs). */
    public function logout(Request $r): void
    {
        $user = Auth::require($r);
        Auth::revokeToken($r);
        if ($user['role'] === 'driver') {
            DriverController::setAvailability((int) $user['id'], 'offline');
        }
        Response::ok([], 'Logged out');
    }

    /** The user as the apps and website see it. Staff also get 'staff_role' and 'sections' (null = every section). */
    public static function publicUser(int $id): ?array
    {
        $u = Database::selectOne(
            'SELECT u.id, u.role, u.staff_role_id, u.full_name, u.email, u.phone, u.status, u.created_at,
                    sr.name AS staff_role_name, sr.sections AS staff_sections
             FROM users u LEFT JOIN staff_roles sr ON sr.id = u.staff_role_id WHERE u.id = ?',
            [$id]
        );
        if (!$u) {
            return null;
        }
        if (Auth::isAdmin($u)) {
            $u['staff_role'] = $u['staff_role_name'] ?? 'Admin';
            $u['sections'] = Auth::sections($u);
        }
        unset($u['staff_sections'], $u['staff_role_name']);
        if ($u['role'] === 'driver') {
            $u['driver'] = DriverController::profileFor((int) $u['id']);
        }
        return $u;
    }
}
