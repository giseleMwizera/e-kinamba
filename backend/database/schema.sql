-- ============================================================
-- E-KINAMBA — Electronic Car Wash Platform
-- Database schema (MySQL / MariaDB)
-- ============================================================
-- Charset: utf8mb4 for full Unicode (names, addresses).
-- Engine:  InnoDB for foreign keys + transactions.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- USERS — every account (customer, driver, admin roles, partner)
-- ------------------------------------------------------------
-- Roles made on Staff & roles (name + admin sections). The built-in Admin (super_admin) is not a row.
DROP TABLE IF EXISTS staff_roles;
CREATE TABLE staff_roles (
    id          BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name        VARCHAR(60)  NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    sections    TEXT         NOT NULL,          -- JSON list of admin section keys
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id              BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    role            ENUM(
                        'super_admin','operations_manager','dispatcher',
                        'finance_officer','customer_support','driver_manager',
                        'partner_manager','car_wash_partner','driver','customer'
                    ) NOT NULL DEFAULT 'customer',
    staff_role_id   BIGINT UNSIGNED NULL,       -- staff only: a staff_roles row (NULL = full Admin)
    full_name       VARCHAR(150) NOT NULL,
    email           VARCHAR(190) UNIQUE,
    phone           VARCHAR(30)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    status          ENUM('active','suspended','pending') NOT NULL DEFAULT 'active',
    status_reason   VARCHAR(255) NULL,          -- why the account was suspended (the person sees it)
    email_verified_at DATETIME NULL,
    phone_verified_at DATETIME NULL,
    last_login_at   DATETIME NULL,              -- set at each sign-in
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_status (status),
    CONSTRAINT fk_users_staff_role FOREIGN KEY (staff_role_id) REFERENCES staff_roles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One-time links for invited admins to set their password (sha256 of the token only).
DROP TABLE IF EXISTS user_invites;
CREATE TABLE user_invites (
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

-- ------------------------------------------------------------
-- AUTH TOKENS — simple bearer tokens for the mobile apps / API
-- ------------------------------------------------------------
DROP TABLE IF EXISTS auth_tokens;
CREATE TABLE auth_tokens (
    id          BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id     BIGINT UNSIGNED NOT NULL,
    token_hash  CHAR(64) NOT NULL UNIQUE,         -- sha256 of the raw token
    device_name VARCHAR(120) NULL,
    expires_at  DATETIME NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at DATETIME NULL,
    INDEX idx_tokens_user (user_id),
    CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- DRIVER PROFILES — extra data for users with role = driver
-- ------------------------------------------------------------
DROP TABLE IF EXISTS driver_profiles;
CREATE TABLE driver_profiles (
    id              BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id         BIGINT UNSIGNED NOT NULL UNIQUE,
    license_number  VARCHAR(60) NOT NULL,
    license_expiry  DATE NULL,
    national_id     VARCHAR(40) NULL,
    photo_path      VARCHAR(255) NULL,                 -- passport photo, under storage/uploads (drivers/…)
    availability    ENUM('available','busy','offline') NOT NULL DEFAULT 'offline',
    is_verified     TINYINT(1) NOT NULL DEFAULT 0,
    rating          DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    total_jobs      INT UNSIGNED NOT NULL DEFAULT 0,
    current_lat     DECIMAL(10,7) NULL,
    current_lng     DECIMAL(10,7) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_driver_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- VEHICLES — a customer's cars
-- ------------------------------------------------------------
DROP TABLE IF EXISTS vehicles;
CREATE TABLE vehicles (
    id          BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id     BIGINT UNSIGNED NOT NULL,
    make        VARCHAR(60) NOT NULL,
    model       VARCHAR(60) NOT NULL,
    plate_number VARCHAR(20) NOT NULL,
    vehicle_type ENUM('sedan','suv','pickup','van','other') NOT NULL DEFAULT 'sedan',
    color       VARCHAR(40) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_vehicles_user (user_id),
    CONSTRAINT fk_vehicles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- CAR WASHES — partner facilities
-- ------------------------------------------------------------
DROP TABLE IF EXISTS car_washes;
CREATE TABLE car_washes (
    id           BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name         VARCHAR(150) NOT NULL,
    contact_name VARCHAR(120) NULL,
    phone        VARCHAR(30) NULL,
    address      VARCHAR(255) NULL,
    lat          DECIMAL(10,7) NULL,
    lng          DECIMAL(10,7) NULL,
    base_cost    DECIMAL(10,2) NOT NULL DEFAULT 0.00,  -- what partner charges us
    rating       DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    status       ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- PACKAGES — service tiers
-- ------------------------------------------------------------
DROP TABLE IF EXISTS packages;
CREATE TABLE packages (
    id              BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name            VARCHAR(100) NOT NULL,
    description     VARCHAR(255) NULL,
    price           DECIMAL(10,2) NOT NULL,          -- RWF
    duration_minutes INT UNSIGNED NOT NULL DEFAULT 60,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    sort_order      INT NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- BOOKINGS — the core transaction
-- ------------------------------------------------------------
DROP TABLE IF EXISTS bookings;
CREATE TABLE bookings (
    id               BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    reference        VARCHAR(20) NOT NULL UNIQUE,       -- e.g. EK-261208-03 (date YYMMDD + number of the day)
    customer_id      BIGINT UNSIGNED NOT NULL,
    vehicle_id       BIGINT UNSIGNED NOT NULL,
    package_id       BIGINT UNSIGNED NOT NULL,
    driver_id        BIGINT UNSIGNED NULL,
    car_wash_id      BIGINT UNSIGNED NULL,
    status           ENUM(
                        'requested','payment_confirmed','driver_assigned',
                        'driver_en_route','collected','in_transit','washing',
                        'inspected','ready_for_delivery','returning','delivered',
                        'completed','cancelled'
                     ) NOT NULL DEFAULT 'requested',
    pickup_address   VARCHAR(255) NOT NULL,
    pickup_lat       DECIMAL(10,7) NULL,
    pickup_lng       DECIMAL(10,7) NULL,
    delivery_address VARCHAR(255) NOT NULL,
    delivery_lat     DECIMAL(10,7) NULL,
    delivery_lng     DECIMAL(10,7) NULL,
    scheduled_at     DATETIME NULL,
    package_price    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    collection_fee   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_status   ENUM('pending','paid','refunded','failed') NOT NULL DEFAULT 'pending',
    payment_method   ENUM('momo','airtel','card','cash') NULL,
    customer_notes   VARCHAR(500) NULL,
    cancel_reason    VARCHAR(255) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_bookings_customer (customer_id),
    INDEX idx_bookings_driver (driver_id),
    INDEX idx_bookings_status (status),
    INDEX idx_bookings_payment (payment_status),
    CONSTRAINT fk_bookings_customer FOREIGN KEY (customer_id) REFERENCES users(id),
    CONSTRAINT fk_bookings_vehicle  FOREIGN KEY (vehicle_id)  REFERENCES vehicles(id),
    CONSTRAINT fk_bookings_package  FOREIGN KEY (package_id)  REFERENCES packages(id),
    CONSTRAINT fk_bookings_driver   FOREIGN KEY (driver_id)   REFERENCES users(id),
    CONSTRAINT fk_bookings_carwash  FOREIGN KEY (car_wash_id) REFERENCES car_washes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- BOOKING STATUS HISTORY — audit trail of every state change
-- ------------------------------------------------------------
DROP TABLE IF EXISTS booking_status_history;
CREATE TABLE booking_status_history (
    id            BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    booking_id    BIGINT UNSIGNED NOT NULL,
    status        VARCHAR(40) NOT NULL,
    changed_by    BIGINT UNSIGNED NULL,              -- user who made the change
    note          VARCHAR(255) NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_history_booking (booking_id),
    CONSTRAINT fk_history_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- BOOKING PHOTOS — before / after condition evidence
-- ------------------------------------------------------------
DROP TABLE IF EXISTS booking_photos;
CREATE TABLE booking_photos (
    id          BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    booking_id  BIGINT UNSIGNED NOT NULL,
    phase       ENUM('before','after') NOT NULL,
    file_path   VARCHAR(255) NOT NULL,
    uploaded_by BIGINT UNSIGNED NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_photos_booking (booking_id),
    CONSTRAINT fk_photos_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- PAYMENTS — one record per payment attempt
-- ------------------------------------------------------------
DROP TABLE IF EXISTS payments;
CREATE TABLE payments (
    id           BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    booking_id   BIGINT UNSIGNED NOT NULL,
    amount       DECIMAL(10,2) NOT NULL,
    method       ENUM('momo','airtel','card','cash') NOT NULL,
    provider_ref VARCHAR(120) NULL,                 -- gateway transaction id
    status       ENUM('pending','success','failed','refunded') NOT NULL DEFAULT 'pending',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_payments_booking (booking_id),
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- REVIEWS — customer rating after completion
-- ------------------------------------------------------------
DROP TABLE IF EXISTS reviews;
CREATE TABLE reviews (
    id          BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    booking_id  BIGINT UNSIGNED NOT NULL UNIQUE,
    customer_id BIGINT UNSIGNED NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,           -- 1..5
    comment     VARCHAR(500) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_booking  FOREIGN KEY (booking_id)  REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Wrong sign-in tries per phone/email (App\Core\LoginLimit): locked for a while after too many.
DROP TABLE IF EXISTS login_attempts;
CREATE TABLE login_attempts (
    identifier      VARCHAR(190) NOT NULL PRIMARY KEY,
    failures        INT UNSIGNED NOT NULL DEFAULT 0,
    last_failed_at  DATETIME NOT NULL,
    locked_until    DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
