-- E-KINAMBA migration 2026-12-09: staff roles, invitations, suspend reasons.
-- Run once on an existing database:  mysql -uroot ekinamba < backend/database/2026-12-09-staff-roles-invites.sql
-- (schema.sql already has these for new installs.)

-- Roles the admin makes on Staff & roles: a name and the admin sections it may open.
-- The built-in "Admin" role is not a row: users.role = 'super_admin' with no staff_role_id opens everything.
CREATE TABLE IF NOT EXISTS staff_roles (
    id          BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name        VARCHAR(60)  NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    sections    TEXT         NOT NULL,          -- JSON list of admin section keys, e.g. ["overview","payments"]
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE users
    ADD COLUMN staff_role_id BIGINT UNSIGNED NULL AFTER role,
    ADD COLUMN status_reason VARCHAR(255) NULL AFTER status,
    ADD CONSTRAINT fk_users_staff_role FOREIGN KEY (staff_role_id) REFERENCES staff_roles(id) ON DELETE SET NULL;

-- One-time links: an invited admin opens it to set their password. Only the sha256 of the token is kept.
CREATE TABLE IF NOT EXISTS user_invites (
    id          BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id     BIGINT UNSIGNED NOT NULL,
    token_hash  CHAR(64) NOT NULL UNIQUE,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    created_by  BIGINT UNSIGNED NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_invite_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_invite_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- When they last signed in (kept even after they sign out or are suspended).
ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL AFTER phone_verified_at;
