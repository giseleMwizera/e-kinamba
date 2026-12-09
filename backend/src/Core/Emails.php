<?php

declare(strict_types=1);

namespace App\Core;

/**
 * The emails E-KINAMBA sends (plain text + a simple HTML version in the site's cyan).
 * Each returns true when the email was sent (or saved, with the 'log' mail driver).
 */
final class Emails
{
    /** An admin invited a staff member: link to set their password. */
    public static function invite(string $email, string $name, string $roleName, string $link, string $invitedBy): bool
    {
        $days = (int) ek_config('staff.invite_days', 7);
        $first = self::first($name);
        $text = "Hello $first,\n\n$invitedBy invited you to the E-KINAMBA admin dashboard as $roleName.\n\n"
              . "Set your password here (the link works for $days days, once):\n$link\n\n"
              . "Then sign in with this email and your new password.\n\nIf you didn't expect this, ignore this email.\n\nE-KINAMBA";
        $html = self::html("You're invited to E-KINAMBA",
            '<p>Hello ' . self::e($first) . ',</p><p>' . self::e($invitedBy) . ' invited you to the E-KINAMBA admin dashboard as <b>'
            . self::e($roleName) . '</b>.</p>',
            'Set your password', $link,
            "The link works for $days days, once. Then sign in with this email and your new password. If you didn't expect this, ignore this email.");
        return Mailer::send($email, $name, "You're invited to the E-KINAMBA admin", $text, $html);
    }

    /** A driver account was made (or its password reset): their phone and temporary password. */
    public static function driverPassword(string $email, string $name, string $phone, string $password, bool $reset): bool
    {
        $first = self::first($name);
        $intro = $reset ? 'Your E-KINAMBA driver password was reset.' : 'Your E-KINAMBA driver account is ready.';
        $text = "Hello $first,\n\n$intro\n\nSign in to the driver app with:\n  Phone: $phone\n  Password: $password\n\n"
              . "You can keep this password, or change it in the app under Profile > Change password.\n\nE-KINAMBA";
        $html = self::html($reset ? 'Your new driver password' : 'Welcome to E-KINAMBA',
            '<p>Hello ' . self::e($first) . ',</p><p>' . self::e($intro) . ' Sign in to the driver app with:</p>'
            . '<p style="font-size:16px;line-height:1.7;margin:16px 0;padding:14px 18px;background:#f0fbfe;border-radius:12px">Phone: <b>'
            . self::e($phone) . '</b><br>Password: <b style="font-family:monospace;font-size:18px">' . self::e($password) . '</b></p>',
            null, null, 'You can keep this password, or change it in the app under Profile › Change password.');
        return Mailer::send($email, $name, $reset ? 'Your new E-KINAMBA driver password' : 'Your E-KINAMBA driver account', $text, $html);
    }

    /** An account was suspended or reactivated. */
    public static function accountStatus(string $email, string $name, bool $suspended, ?string $reason): bool
    {
        $first = self::first($name);
        $line = $suspended
            ? 'Your E-KINAMBA account has been suspended, so you cannot sign in for now.'
            : 'Your E-KINAMBA account is active again. You can sign in as before.';
        $why = $suspended && $reason ? "\n\nReason: $reason" : '';
        $text = "Hello $first,\n\n$line$why\n\nQuestions? Reply to this email or call E-KINAMBA.\n\nE-KINAMBA";
        $html = self::html($suspended ? 'Your account is suspended' : 'Your account is active again',
            '<p>Hello ' . self::e($first) . ',</p><p>' . self::e($line) . '</p>'
            . ($why ? '<p><b>Reason:</b> ' . self::e((string) $reason) . '</p>' : ''),
            null, null, 'Questions? Reply to this email or call E-KINAMBA.');
        return Mailer::send($email, $name, $suspended ? 'Your E-KINAMBA account is suspended' : 'Your E-KINAMBA account is active again', $text, $html);
    }

    private static function first(string $name): string
    {
        return explode(' ', trim($name))[0] ?: 'there';
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }

    /** One simple layout: brand line, title, body, optional button, small print. */
    private static function html(string $title, string $body, ?string $button, ?string $link, string $small): string
    {
        $btn = $button && $link
            ? '<p style="margin:24px 0"><a href="' . self::e($link) . '" style="display:inline-block;padding:13px 26px;background:#00bcdd;color:#062a33;'
              . 'font-weight:700;text-decoration:none;border-radius:999px">' . self::e($button) . '</a></p>'
              . '<p style="font-size:12px;color:#5b7a84;word-break:break-all">Or copy this link: ' . self::e($link) . '</p>'
            : '';
        return '<!doctype html><html><body style="margin:0;background:#eefafd;font-family:Arial,Helvetica,sans-serif;color:#0b2e36">'
             . '<div style="max-width:520px;margin:0 auto;padding:32px 20px">'
             . '<p style="font-weight:800;letter-spacing:.5px;color:#007d93;margin:0 0 18px">E-KINAMBA</p>'
             . '<div style="background:#fff;border-radius:20px;padding:28px 26px;border:1px solid #cdeaf2">'
             . '<h1 style="font-size:22px;margin:0 0 14px">' . self::e($title) . '</h1>'
             . '<div style="font-size:15px;line-height:1.6">' . $body . '</div>' . $btn
             . '<p style="font-size:13px;color:#5b7a84;line-height:1.5;margin:18px 0 0">' . self::e($small) . '</p>'
             . '</div></div></body></html>';
    }
}
