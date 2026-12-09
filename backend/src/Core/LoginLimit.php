<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Limits wrong password tries, per phone/email (table login_attempts). Driver passwords can be 4 digits,
 * so without this someone who knows a phone number could simply try all 10,000.
 *
 * After 'max_failures' wrong tries (default 5) the phone/email is locked for 'lock_minutes' (5);
 * every further 5 wrong tries lock it longer (x3 each time: 5, 15, 45 min, at most 'max_lock_minutes').
 * The count starts again after a correct password, or after 'reset_minutes' (60) with no wrong try.
 * Unknown phones/emails are counted the same way, so the answer never tells whether an account exists.
 * Keyed by phone/email, not by IP: the website signs people in from its own server, so every website
 * sign-in comes from the same IP.
 */
final class LoginLimit
{
    /** Normalise what was typed: lower case, no spaces. */
    public static function key(string $identifier): string
    {
        return mb_substr(strtolower(preg_replace('/\s+/', '', $identifier)), 0, 190);
    }

    /** Stop here (429) while the phone/email is locked. */
    public static function check(string $key): void
    {
        $row = Database::selectOne('SELECT locked_until FROM login_attempts WHERE identifier = ?', [$key]);
        if ($row && $row['locked_until'] !== null && strtotime($row['locked_until']) > time()) {
            $minutes = (int) ceil((strtotime($row['locked_until']) - time()) / 60);
            Response::error(
                'Too many wrong passwords. For your safety, try again in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's')
                . ', or call E-KINAMBA for a new password.',
                429,
                ['retry_after_minutes' => $minutes]
            );
        }
    }

    /** Count one wrong password; lock when there are too many. */
    public static function fail(string $key): void
    {
        $max = max(1, (int) ek_config('login_limit.max_failures', 5));
        $reset = max(1, (int) ek_config('login_limit.reset_minutes', 60));
        $row = Database::selectOne('SELECT failures, last_failed_at FROM login_attempts WHERE identifier = ?', [$key]);

        $failures = ($row && strtotime($row['last_failed_at']) > time() - $reset * 60) ? (int) $row['failures'] + 1 : 1;
        $locked = null;
        if ($failures % $max === 0) {
            $round = intdiv($failures, $max);                                   // 1st lock, 2nd lock, …
            $minutes = (int) ek_config('login_limit.lock_minutes', 5) * 3 ** ($round - 1);
            $minutes = min($minutes, (int) ek_config('login_limit.max_lock_minutes', 60));
            $locked = date('Y-m-d H:i:s', time() + $minutes * 60);
        }
        Database::execute(
            'INSERT INTO login_attempts (identifier, failures, last_failed_at, locked_until) VALUES (?, ?, NOW(), ?)
             ON DUPLICATE KEY UPDATE failures = VALUES(failures), last_failed_at = NOW(), locked_until = VALUES(locked_until)',
            [$key, $failures, $locked]
        );
    }

    /** A correct password: forget the wrong tries. */
    public static function clear(string $key): void
    {
        Database::execute('DELETE FROM login_attempts WHERE identifier = ?', [$key]);
    }
}
