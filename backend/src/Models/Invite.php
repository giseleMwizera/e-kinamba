<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * One-time "set your password" links for invited staff (user_invites). Only the sha256 of the token
 * is stored; the raw token goes in the emailed link once.
 */
final class Invite
{
    /** Make a new link for the user (older unused links stop working). Returns the raw token. */
    public static function create(int $userId, ?int $createdBy): string
    {
        Database::execute('DELETE FROM user_invites WHERE user_id = ? AND used_at IS NULL', [$userId]);
        $raw = bin2hex(random_bytes(32));
        $days = max(1, (int) ek_config('staff.invite_days', 7));
        Database::insert(
            'INSERT INTO user_invites (user_id, token_hash, expires_at, created_by) VALUES (?, ?, ?, ?)',
            [$userId, hash('sha256', $raw), date('Y-m-d H:i:s', strtotime("+{$days} days")), $createdBy]
        );
        return $raw;
    }

    /** The link for a raw token: {web_url}/set-password.php?token=… */
    public static function link(string $raw): string
    {
        return rtrim((string) ek_config('app.web_url', 'http://localhost:8000'), '/') . '/set-password.php?token=' . $raw;
    }

    /**
     * The invite and its user for a raw token, with 'state': ok | used | expired; null if unknown.
     */
    public static function find(string $raw): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $raw)) {
            return null;
        }
        $row = Database::selectOne(
            'SELECT i.id AS invite_id, i.expires_at, i.used_at, u.id, u.full_name, u.email, u.status
             FROM user_invites i JOIN users u ON u.id = i.user_id WHERE i.token_hash = ?',
            [hash('sha256', $raw)]
        );
        if (!$row) {
            return null;
        }
        $row['state'] = $row['used_at'] !== null ? 'used' : (strtotime($row['expires_at']) < time() ? 'expired' : 'ok');
        return $row;
    }

    public static function markUsed(int $inviteId): void
    {
        Database::execute('UPDATE user_invites SET used_at = NOW() WHERE id = ?', [$inviteId]);
    }
}
