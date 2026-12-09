-- E-KINAMBA migration 2026-12-09: limit wrong sign-in tries (App\Core\LoginLimit).
-- Run once:  mysql -uroot ekinamba < backend/database/2026-12-09-login-attempts.sql
CREATE TABLE IF NOT EXISTS login_attempts (
    identifier      VARCHAR(190) NOT NULL PRIMARY KEY,   -- phone or email as typed, lower case, no spaces
    failures        INT UNSIGNED NOT NULL DEFAULT 0,      -- wrong tries in the current window
    last_failed_at  DATETIME NOT NULL,
    locked_until    DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
