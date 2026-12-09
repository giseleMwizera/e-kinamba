<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Bearer-token authentication for the API.
 *
 * On login we hand the client a raw random token and store only its
 * sha256 hash in auth_tokens. Each request re-hashes the presented token
 * to look up the owning user.
 */
final class Auth
{
    /** Issue a new token for a user. Returns the RAW token (show once). */
    public static function issueToken(int $userId, ?string $deviceName = null): string
    {
        $raw  = bin2hex(random_bytes(32));           // 64 hex chars
        $hash = hash('sha256', $raw);
        $ttl  = (int) ek_config('auth.token_ttl_days', 30);
        $expires = (new \DateTime("+{$ttl} days"))->format('Y-m-d H:i:s');

        Database::insert(
            'INSERT INTO auth_tokens (user_id, token_hash, device_name, expires_at)
             VALUES (?, ?, ?, ?)',
            [$userId, $hash, $deviceName, $expires]
        );

        return $raw;
    }

    /** Resolve the authenticated user from the request, or null. */
    public static function user(Request $request): ?array
    {
        $raw = $request->bearerToken();
        if (!$raw) {
            return null;
        }
        $hash = hash('sha256', $raw);

        $row = Database::selectOne(
            'SELECT t.id AS token_id, u.*, sr.name AS staff_role_name, sr.sections AS staff_sections
             FROM auth_tokens t
             JOIN users u ON u.id = t.user_id
             LEFT JOIN staff_roles sr ON sr.id = u.staff_role_id
             WHERE t.token_hash = ?
               AND (t.expires_at IS NULL OR t.expires_at > NOW())
               AND u.status = "active"',
            [$hash]
        );
        if (!$row) {
            return null;
        }

        Database::execute('UPDATE auth_tokens SET last_used_at = NOW() WHERE id = ?', [$row['token_id']]);
        unset($row['password_hash'], $row['token_id']);
        return $row;
    }

    /** Require an authenticated user; sends 401 and exits if missing. */
    public static function require(Request $request): array
    {
        $user = self::user($request);
        if (!$user) {
            Response::error('Unauthenticated', 401);
        }
        return $user;
    }

    /** Require one of the given roles; sends 403 if not allowed. */
    public static function requireRole(Request $request, array $roles): array
    {
        $user = self::require($request);
        if (!in_array($user['role'], $roles, true)) {
            Response::error('Forbidden', 403);
        }
        return $user;
    }

    /** Is the user one of the staff roles that may open the admin? (config 'admin_roles') */
    public static function isAdmin(array $user): bool
    {
        return in_array($user['role'], (array) ek_config('admin_roles', []), true);
    }

    /**
     * Admin sections the user may open (config 'staff.sections'), or null for all of them.
     * Staff with a role made on Staff & roles (staff_role_id) get that role's sections; the built-in
     * Admin (no staff_role_id) gets everything. Non-staff get [].
     */
    public static function sections(array $user): ?array
    {
        if (!self::isAdmin($user)) {
            return [];
        }
        if (empty($user['staff_role_id'])) {
            return null;
        }
        $raw = $user['staff_sections'] ?? Database::selectOne('SELECT sections FROM staff_roles WHERE id = ?',
            [(int) $user['staff_role_id']])['sections'] ?? '[]';
        $list = json_decode((string) $raw, true);
        return array_values(array_intersect((array) ek_config('staff.sections', []), is_array($list) ? $list : []));
    }

    /** May this staff member open one of these admin sections? */
    public static function canOpen(array $user, string ...$sections): bool
    {
        $mine = self::sections($user);
        return $mine === null || (bool) array_intersect($sections, $mine);
    }

    /** Require a staff member who may open one of these sections; 403 otherwise. */
    public static function requireSection(Request $request, string ...$sections): array
    {
        $user = self::require($request);
        if (!self::isAdmin($user) || !self::canOpen($user, ...$sections)) {
            Response::error('Forbidden', 403);
        }
        return $user;
    }

    /**
     * May the user do this? $permission is a config key under 'permissions', e.g. 'booking.cancel'.
     * Staff with a made role: allowed when the role opens the matching section (booking.* → bookings,
     * car_wash.* → car-washes).
     */
    public static function can(array $user, string $permission): bool
    {
        if (self::isAdmin($user) && !empty($user['staff_role_id'])) {
            $section = ['booking' => 'bookings', 'car_wash' => 'car-washes'][explode('.', $permission)[0]] ?? null;
            return $section !== null && self::canOpen($user, $section);
        }
        return in_array($user['role'], (array) ek_config('permissions.' . $permission, []), true);
    }

    /** Require a permission; sends 403 if the user may not. */
    public static function requirePermission(Request $request, string $permission): array
    {
        $user = self::require($request);
        if (!self::can($user, $permission)) {
            Response::error('Forbidden', 403);
        }
        return $user;
    }

    public static function revokeToken(Request $request): void
    {
        $raw = $request->bearerToken();
        if ($raw) {
            Database::execute('DELETE FROM auth_tokens WHERE token_hash = ?', [hash('sha256', $raw)]);
        }
    }
}
