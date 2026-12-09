<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Sends email. Two drivers (config 'mail.driver'):
 *   - 'smtp': a small SMTP client (STARTTLS or SSL, AUTH LOGIN). Works with Gmail (an App Password),
 *     Outlook, Zoho, Mailtrap, a company mail server…  Settings go in config.local.php (not in Git).
 *   - 'log':  nothing leaves the PC; each email is saved as a .eml file in storage/mail
 *     (open it with Outlook / Thunderbird, or read it as text). The default until SMTP is set up.
 * send() never throws: it returns true when the email was sent (or saved) and logs the reason otherwise.
 */
final class Mailer
{
    /** Last driver used: 'smtp' or 'log' (so callers can tell the admin where the email went). */
    public static string $lastDriver = 'log';

    public static function send(string $toEmail, string $toName, string $subject, string $text, ?string $html = null): bool
    {
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $message = self::build($toEmail, $toName, $subject, $text, $html);
        $driver = (string) ek_config('mail.driver', 'log');
        self::$lastDriver = $driver === 'smtp' ? 'smtp' : 'log';

        try {
            if ($driver === 'smtp') {
                self::smtp($toEmail, $message);
            } else {
                self::saveToFolder($toEmail, $message);
            }
            return true;
        } catch (\Throwable $e) {
            Log::error($e, 'mail to ' . $toEmail);
            return false;
        }
    }

    /** The whole message (headers + body), with CRLF line ends. */
    private static function build(string $toEmail, string $toName, string $subject, string $text, ?string $html): string
    {
        $fromEmail = (string) ek_config('mail.from_email', 'no-reply@ekinamba.rw');
        $fromName = (string) ek_config('mail.from_name', 'E-KINAMBA');
        $domain = substr(strrchr($fromEmail, '@') ?: '@ekinamba.rw', 1);

        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::address($fromEmail, $fromName),
            'To: ' . self::address($toEmail, $toName),
            'Subject: ' . self::encode($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
        ];
        $textPart = chunk_split(base64_encode($text));
        if ($html === null) {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: base64';
            $body = $textPart;
        } else {
            $boundary = 'ek-' . bin2hex(random_bytes(8));
            $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
            $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $textPart
                  . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                  . chunk_split(base64_encode($html)) . "--$boundary--\r\n";
        }
        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private static function address(string $email, string $name): string
    {
        return $name === '' ? '<' . $email . '>' : self::encode($name) . ' <' . $email . '>';
    }

    /** RFC 2047 for non-ASCII header text. */
    private static function encode(string $s): string
    {
        $s = str_replace(["\r", "\n"], ' ', $s);
        return preg_match('/[^\x20-\x7e]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
    }

    private static function saveToFolder(string $toEmail, string $message): void
    {
        $dir = (string) ek_config('mail.log_dir', EK_ROOT . '/storage/mail');
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new \RuntimeException('Cannot create ' . $dir);
        }
        $name = date('Y-m-d_His') . '_' . preg_replace('/[^a-z0-9]+/i', '-', $toEmail) . '_' . bin2hex(random_bytes(2)) . '.eml';
        if (file_put_contents($dir . '/' . $name, $message) === false) {
            throw new \RuntimeException('Cannot write ' . $name);
        }
    }

    private static function smtp(string $toEmail, string $message): void
    {
        $host = (string) ek_config('mail.smtp.host', '');
        $port = (int) ek_config('mail.smtp.port', 587);
        $enc = strtolower((string) ek_config('mail.smtp.encryption', 'tls'));   // tls (STARTTLS) | ssl | none
        $user = (string) ek_config('mail.smtp.username', '');
        $pass = (string) ek_config('mail.smtp.password', '');
        $timeout = (int) ek_config('mail.smtp.timeout', 10);
        if ($host === '') {
            throw new \RuntimeException('mail.smtp.host is not set');
        }

        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $s = @stream_socket_client(($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, $timeout,
            STREAM_CLIENT_CONNECT, $ctx);
        if (!$s) {
            throw new \RuntimeException("SMTP connect to $host:$port failed: $errstr ($errno)");
        }
        stream_set_timeout($s, $timeout);
        try {
            $read = function (int ...$ok) use ($s): string {
                $out = '';
                while (($line = fgets($s, 1024)) !== false) {
                    $out .= $line;
                    if (strlen($line) < 4 || $line[3] === ' ') {
                        break;
                    }
                }
                if (!in_array((int) substr($out, 0, 3), $ok, true)) {
                    throw new \RuntimeException('SMTP: ' . trim($out ?: 'no answer'));
                }
                return $out;
            };
            $cmd = function (string $line, int ...$ok) use ($s, $read): string {
                fwrite($s, $line . "\r\n");
                return $read(...$ok);
            };
            $helo = gethostname() ?: 'localhost';

            $read(220);
            $cmd('EHLO ' . $helo, 250);
            if ($enc === 'tls') {
                $cmd('STARTTLS', 220);
                if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new \RuntimeException('SMTP: STARTTLS failed');
                }
                $cmd('EHLO ' . $helo, 250);
            }
            if ($user !== '') {
                $cmd('AUTH LOGIN', 334);
                $cmd(base64_encode($user), 334);
                $cmd(base64_encode($pass), 235);
            }
            $from = (string) ek_config('mail.from_email', $user);
            $cmd('MAIL FROM:<' . $from . '>', 250);
            $cmd('RCPT TO:<' . $toEmail . '>', 250, 251);
            $cmd('DATA', 354);
            // Dot-stuffing: a line starting with "." gets one more.
            $data = preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], ["\n", "\r\n"], $message));
            $cmd($data . "\r\n.", 250);
            $cmd('QUIT', 221);
        } finally {
            fclose($s);
        }
    }
}
