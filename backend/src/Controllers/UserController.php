<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Emails;
use App\Core\Request;
use App\Core\Response;

/**
 * Account status for any person: customers (section "customers"), drivers ("drivers") and staff ("staff").
 */
final class UserController
{
    /**
     * PATCH /api/users/{id}/status — { status: active|suspended, reason? }.
     * Suspending signs them out everywhere and they cannot sign in until reactivated; the reason is shown
     * to them at sign-in and emailed (when they have an email). Bookings already in progress still finish.
     */
    public function status(Request $r, array $args): void
    {
        $me = Auth::require($r);
        $id = (int) $args['id'];
        $status = (string) $r->input('status', '');
        $reason = trim((string) $r->input('reason', '')) ?: null;

        $u = Database::selectOne('SELECT id, role, staff_role_id, full_name, email, status FROM users WHERE id = ?', [$id]);
        if (!$u) {
            Response::error('Account not found', 404);
        }
        $section = $u['role'] === 'customer' ? 'customers' : ($u['role'] === 'driver' ? 'drivers' : (Auth::isAdmin($u) ? 'staff' : null));
        if ($section === null || !Auth::isAdmin($me) || !Auth::canOpen($me, $section)) {
            Response::error('Forbidden', 403);
        }
        if (!in_array($status, ['active', 'suspended'], true)) {
            Response::error('Validation failed', 422, ['status' => 'Status must be active or suspended.']);
        }
        if ($id === (int) $me['id']) {
            Response::error('You cannot change your own account status.', 422);
        }
        if ($status === 'suspended' && $reason === null) {
            Response::error('Validation failed', 422, ['reason' => 'Say why: the person sees it.']);
        }
        if ($reason !== null && mb_strlen($reason) > 255) {
            Response::error('Validation failed', 422, ['reason' => 'Keep the reason under 255 characters.']);
        }
        if ($u['status'] === 'pending' && $status === 'active') {
            Response::error('They have not set their password yet. Send the invitation again instead.', 409);
        }
        if ($status === 'suspended' && $u['role'] === 'super_admin' && $u['staff_role_id'] === null) {
            StaffController::keepOneAdmin($id);
        }
        if ($u['status'] === $status) {
            Response::ok(['status' => $status], 'No change');
        }

        Database::execute('UPDATE users SET status = ?, status_reason = ? WHERE id = ?',
            [$status, $status === 'suspended' ? $reason : null, $id]);
        if ($status === 'suspended') {
            Database::execute('DELETE FROM auth_tokens WHERE user_id = ?', [$id]);   // signed out everywhere
            if ($u['role'] === 'driver') {
                Database::execute("UPDATE driver_profiles SET availability = 'offline' WHERE user_id = ?", [$id]);
            }
        }
        $mailed = $u['email'] ? Emails::accountStatus((string) $u['email'], $u['full_name'], $status === 'suspended', $reason) : false;

        Response::ok(['status' => $status, 'emailed' => $mailed], $status === 'suspended' ? 'Suspended' : 'Reactivated');
    }
}
