<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Error log: one line per error in storage/logs/YYYY-MM-DD.log.
 * The API never shows the real error to the user; it shows "Something went wrong"
 * plus a short error id, and the same id is written here so the team can find it.
 */
final class Log
{
    /** Write the error and return its id (e.g. "a1b2c3d4"). */
    public static function error(\Throwable $e, string $where = ''): string
    {
        $id = bin2hex(random_bytes(4));
        $dir = (string) ek_config('storage.logs_dir', EK_ROOT . '/storage/logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] %s %s%s: %s in %s:%d\n%s\n\n",
            date('Y-m-d H:i:s'),
            $id,
            $where !== '' ? $where . ' ' : '',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        @file_put_contents($dir . '/' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
        return $id;
    }

    /** Send the safe 500 answer for a caught error. Ends the request. */
    public static function fail(\Throwable $e, string $where = ''): void
    {
        $id = self::error($e, $where);
        Response::error('Something went wrong. Please try again.', 500, ['error_id' => $id]);
    }
}
