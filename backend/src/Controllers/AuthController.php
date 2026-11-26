<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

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

        $user = Database::selectOne(
            'SELECT * FROM users WHERE phone = ? OR email = ? LIMIT 1',
            [$identifier, $identifier]
        );

        if (!$user || !password_verify($pass, $user['password_hash'])) {
            Response::error('Invalid credentials.', 401);
        }
        if ($user['status'] !== 'active') {
            Response::error('Account is not active.', 403);
        }

        $token = Auth::issueToken((int) $user['id'], $r->input('device_name'));
        Response::ok([
            'token' => $token,
            'user'  => self::publicUser((int) $user['id']),
        ], 'Logged in');
    }

    /** GET /api/me — current user. */
    public function me(Request $r): void
    {
        $user = Auth::require($r);
        Response::ok(['user' => $user]);
    }

    /** POST /api/auth/logout — revoke current token. */
    public function logout(Request $r): void
    {
        Auth::require($r);
        Auth::revokeToken($r);
        Response::ok([], 'Logged out');
    }

    private static function publicUser(int $id): ?array
    {
        return Database::selectOne(
            'SELECT id, role, full_name, email, phone, status, created_at FROM users WHERE id = ?',
            [$id]
        );
    }
}
