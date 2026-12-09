<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Emails;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Response;
use App\Models\Invite;

/**
 * Staff & roles (admin section "staff").
 *  - Staff: users who may open the admin (config 'admin_roles'). Invited staff start "pending" and get an
 *    email with a one-time link to set their password (web/set-password.php).
 *  - Roles: the built-in Admin (users.role super_admin, no staff_role_id: every section) plus roles made
 *    here (staff_roles: a name and the admin sections it opens). Staff on a made role are stored with
 *    users.role 'operations_manager' and their staff_role_id; their access comes from the role's sections.
 * Suspend / reactivate is PATCH /api/users/{id}/status (UserController).
 */
final class StaffController
{
    /** GET /api/staff — admin accounts (newest first), the roles, and how many accounts each app role has. */
    public function index(Request $r): void
    {
        Auth::requireSection($r, 'staff');
        [$in, $roles] = self::adminRoles();

        $rows = Database::select(
            "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.staff_role_id, u.status, u.status_reason, u.created_at,
                    sr.name AS staff_role_name,
                    u.last_login_at AS last_sign_in_at,
                    (SELECT MAX(i.expires_at) FROM user_invites i WHERE i.user_id = u.id AND i.used_at IS NULL) AS invite_expires_at
             FROM users u LEFT JOIN staff_roles sr ON sr.id = u.staff_role_id
             WHERE u.role IN ($in)
             ORDER BY u.created_at DESC, u.id DESC",
            $roles
        );
        $staff = array_map(fn ($s) => [
            'id'                => (int) $s['id'],
            'full_name'         => $s['full_name'],
            'email'             => $s['email'],
            'phone'             => $s['phone'],
            'staff_role_id'     => $s['staff_role_id'] !== null ? (int) $s['staff_role_id'] : null,
            'role_name'         => $s['staff_role_name'] ?? 'Admin',
            'status'            => $s['status'],
            'status_reason'     => $s['status_reason'],
            'created_at'        => $s['created_at'],
            'last_sign_in_at'   => $s['last_sign_in_at'],
            'invite_expires_at' => $s['status'] === 'pending' ? $s['invite_expires_at'] : null,
        ], $rows);

        $counts = Database::selectOne(
            "SELECT SUM(role = 'driver') AS driver, SUM(role = 'customer') AS customer FROM users"
        ) ?? [];

        Response::ok([
            'staff'       => $staff,
            'roles'       => self::roleList(),
            'sections'    => (array) ek_config('staff.sections', []),
            'role_counts' => [
                'admin'    => count(array_filter($staff, fn ($s) => $s['staff_role_id'] === null)),
                'driver'   => (int) ($counts['driver'] ?? 0),
                'customer' => (int) ($counts['customer'] ?? 0),
            ],
        ]);
    }

    /**
     * POST /api/staff — invite someone: { full_name, email, phone, staff_role_id (empty = Admin) }.
     * Makes a pending account and emails them a link to set their password.
     */
    public function store(Request $r): void
    {
        $me = Auth::requireSection($r, 'staff');
        $name = trim((string) $r->input('full_name', ''));
        $email = strtolower(trim((string) $r->input('email', '')));
        $phone = preg_replace('/\s+/', '', (string) $r->input('phone', ''));
        $roleId = (int) $r->input('staff_role_id', 0);

        $errors = [];
        if ($name === '') $errors['full_name'] = 'Full name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'A valid email is required: the invitation goes there.';
        if ($phone === '') $errors['phone'] = 'Phone is required.';
        $role = $roleId > 0 ? Database::selectOne('SELECT id, name FROM staff_roles WHERE id = ?', [$roleId]) : null;
        if ($roleId > 0 && !$role) $errors['staff_role_id'] = 'That role no longer exists.';
        if (!$errors && Database::selectOne('SELECT id FROM users WHERE email = ?', [$email])) {
            $errors['email'] = 'Someone already has an account with this email.';
        }
        if (!$errors && Database::selectOne('SELECT id FROM users WHERE phone = ?', [$phone])) {
            $errors['phone'] = 'Someone already has an account with this phone number.';
        }
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        // Nobody knows this password: the account opens once they set their own from the email.
        $id = Database::insert(
            "INSERT INTO users (role, staff_role_id, full_name, email, phone, password_hash, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')",
            [$role ? 'operations_manager' : 'super_admin', $role ? (int) $role['id'] : null, $name, $email, $phone,
             password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT)]
        );
        $mail = self::sendInvite($id, $name, $email, $role['name'] ?? 'Admin', $me);
        Response::created(['staff_id' => $id] + $mail, 'Invitation sent');
    }

    /** POST /api/staff/{id}/invite — send the invitation again (new link; the old one stops working). */
    public function resend(Request $r, array $args): void
    {
        $me = Auth::requireSection($r, 'staff');
        $u = self::staffMember((int) $args['id']);
        if ($u['status'] !== 'pending') {
            Response::error('This person already set their password.', 409);
        }
        Response::ok(self::sendInvite((int) $u['id'], $u['full_name'], (string) $u['email'], $u['staff_role_name'] ?? 'Admin', $me),
            'Invitation sent again');
    }

    /** PATCH /api/staff/{id} — change their role: { staff_role_id (empty = Admin) }. */
    public function update(Request $r, array $args): void
    {
        $me = Auth::requireSection($r, 'staff');
        $u = self::staffMember((int) $args['id']);
        $roleId = (int) $r->input('staff_role_id', 0);
        if ((int) $u['id'] === (int) $me['id']) {
            Response::error('You cannot change your own role. Ask another Admin.', 422);
        }
        $role = $roleId > 0 ? Database::selectOne('SELECT id, name FROM staff_roles WHERE id = ?', [$roleId]) : null;
        if ($roleId > 0 && !$role) {
            Response::error('Validation failed', 422, ['staff_role_id' => 'That role no longer exists.']);
        }
        if (!$role && $u['staff_role_id'] === null) {
            Response::ok(['role_name' => 'Admin'], 'No change');
        }
        if ($role && $u['staff_role_id'] === null) {
            self::keepOneAdmin((int) $u['id']);
        }
        Database::execute('UPDATE users SET role = ?, staff_role_id = ? WHERE id = ?',
            [$role ? 'operations_manager' : 'super_admin', $role ? (int) $role['id'] : null, (int) $u['id']]);
        Response::ok(['role_name' => $role['name'] ?? 'Admin'], 'Role changed');
    }

    // ---- Roles ----

    /** POST /api/staff/roles — { name, description?, sections: [section keys] }. */
    public function storeRole(Request $r): void
    {
        Auth::requireSection($r, 'staff');
        [$name, $desc, $sections] = self::roleInput($r, 0);
        $id = Database::insert('INSERT INTO staff_roles (name, description, sections) VALUES (?, ?, ?)',
            [$name, $desc, json_encode($sections)]);
        Response::created(['role' => self::roleList($id)[0]], 'Role added');
    }

    /** PATCH /api/staff/roles/{id} — same fields as adding. */
    public function updateRole(Request $r, array $args): void
    {
        Auth::requireSection($r, 'staff');
        $id = (int) $args['id'];
        if (!Database::selectOne('SELECT id FROM staff_roles WHERE id = ?', [$id])) {
            Response::error('Role not found', 404);
        }
        [$name, $desc, $sections] = self::roleInput($r, $id);
        Database::execute('UPDATE staff_roles SET name = ?, description = ?, sections = ? WHERE id = ?',
            [$name, $desc, json_encode($sections), $id]);
        Response::ok(['role' => self::roleList($id)[0]], 'Role saved');
    }

    /** DELETE /api/staff/roles/{id} — only when nobody has the role. */
    public function deleteRole(Request $r, array $args): void
    {
        Auth::requireSection($r, 'staff');
        $id = (int) $args['id'];
        $role = Database::selectOne('SELECT id, name FROM staff_roles WHERE id = ?', [$id]);
        if (!$role) {
            Response::error('Role not found', 404);
        }
        $n = (int) (Database::selectOne('SELECT COUNT(*) AS n FROM users WHERE staff_role_id = ?', [$id])['n'] ?? 0);
        if ($n > 0) {
            Response::error("{$n} " . ($n === 1 ? 'person has' : 'people have') . ' this role. Give them another role first.', 409);
        }
        Database::execute('DELETE FROM staff_roles WHERE id = ?', [$id]);
        Response::ok([], 'Role deleted');
    }

    // ---- Helpers ----

    /** The staff member or 404. */
    private static function staffMember(int $id): array
    {
        [$in, $roles] = self::adminRoles();
        $u = Database::selectOne(
            "SELECT u.*, sr.name AS staff_role_name FROM users u LEFT JOIN staff_roles sr ON sr.id = u.staff_role_id
             WHERE u.id = ? AND u.role IN ($in)",
            array_merge([$id], $roles)
        );
        if (!$u) {
            Response::error('Staff member not found', 404);
        }
        return $u;
    }

    /** Refuse when this would leave no active full Admin. */
    public static function keepOneAdmin(int $leavingId): void
    {
        $n = (int) (Database::selectOne(
            "SELECT COUNT(*) AS n FROM users WHERE role = 'super_admin' AND staff_role_id IS NULL AND status = 'active' AND id <> ?",
            [$leavingId]
        )['n'] ?? 0);
        if ($n === 0) {
            Response::error('E-KINAMBA needs at least one active Admin. Make someone else Admin first.', 422);
        }
    }

    /** Make the link, email it. Returns ['mail' => sent|saved|failed, 'invite_link' => only in local log mode]. */
    private static function sendInvite(int $id, string $name, string $email, string $roleName, array $by): array
    {
        $raw = Invite::create($id, (int) $by['id']);
        $link = Invite::link($raw);
        $ok = Emails::invite($email, $name, $roleName, $link, (string) $by['full_name']);
        $out = ['mail' => !$ok ? 'failed' : (Mailer::$lastDriver === 'smtp' ? 'sent' : 'saved')];
        if (Mailer::$lastDriver === 'log' && ek_config('app.env') === 'local') {
            $out['invite_link'] = $link;   // no real email on this PC: let the admin open the link
        }
        return $out;
    }

    /** [ '?, ?, …', [roles] ] for "role IN (…)". */
    private static function adminRoles(): array
    {
        $roles = array_values((array) ek_config('admin_roles', ['super_admin']));
        return [implode(', ', array_fill(0, count($roles), '?')), $roles];
    }

    /** Made roles with how many staff have each; one role when $id is given. */
    private static function roleList(int $id = 0): array
    {
        $rows = Database::select(
            'SELECT r.id, r.name, r.description, r.sections, (SELECT COUNT(*) FROM users u WHERE u.staff_role_id = r.id) AS accounts
             FROM staff_roles r' . ($id ? ' WHERE r.id = ?' : '') . ' ORDER BY r.name',
            $id ? [$id] : []
        );
        return array_map(fn ($x) => [
            'id'          => (int) $x['id'],
            'name'        => $x['name'],
            'description' => $x['description'],
            'sections'    => array_values(array_intersect((array) ek_config('staff.sections', []), (array) json_decode($x['sections'], true))),
            'accounts'    => (int) $x['accounts'],
        ], $rows);
    }

    /** Checked role fields: [name, description, sections]. */
    private static function roleInput(Request $r, int $exceptId): array
    {
        $name = trim((string) $r->input('name', ''));
        $desc = trim((string) $r->input('description', '')) ?: null;
        $given = $r->input('sections', []);
        $sections = array_values(array_intersect((array) ek_config('staff.sections', []), is_array($given) ? $given : []));

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Give the role a name.';
        } elseif (mb_strlen($name) > 60) {
            $errors['name'] = 'Keep the name under 60 characters.';
        } elseif (strcasecmp($name, 'Admin') === 0 || strcasecmp($name, 'Driver') === 0 || strcasecmp($name, 'Customer') === 0
            || Database::selectOne('SELECT id FROM staff_roles WHERE LOWER(name) = LOWER(?) AND id <> ?', [$name, $exceptId])) {
            $errors['name'] = 'A role with this name already exists.';
        }
        if (!$sections) {
            $errors['sections'] = 'Tick at least one section.';
        }
        if ($desc !== null && mb_strlen($desc) > 255) {
            $errors['description'] = 'Keep the description under 255 characters.';
        }
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }
        return [$name, $desc, $sections];
    }
}
