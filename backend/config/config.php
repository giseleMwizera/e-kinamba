<?php
/**
 * E-KINAMBA — application configuration.
 *
 * Defaults target the local MAMP / MariaDB setup. To override locally
 * without touching this file, create config/config.local.php returning
 * an array that is merged over these values.
 */

$config = [
    'app' => [
        'name'     => 'E-KINAMBA',
        'env'      => 'local',            // local | production
        'debug'    => true,
        'base_url' => 'http://localhost:8888/ekinamba/backend/public',
        'timezone' => 'Africa/Kigali',
        // The website (web/). Links in emails point here, e.g. {web_url}/set-password.php?token=…
        'web_url'  => 'http://localhost:8000',
    ],

    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'ekinamba',
        'user'    => 'root',
        'pass'    => 'root',
        'charset' => 'utf8mb4',
    ],

    'auth' => [
        'token_ttl_days' => 30,           // bearer token lifetime
    ],

    'booking' => [
        'reference_prefix' => 'EK',
        'default_collection_fee' => 3000, // RWF, per the concept note
    ],

    'storage' => [
        'uploads_dir' => __DIR__ . '/../storage/uploads',
        'logs_dir'    => __DIR__ . '/../storage/logs',     // error log, one file per day (not in Git)
    ],

    // Email. 'log' saves each email as a .eml file in storage/mail (nothing is sent; for local work).
    // To really send, set this in config.local.php, e.g. with Gmail (an App Password, not the normal one):
    //   'mail' => ['driver' => 'smtp', 'from_email' => 'you@gmail.com',
    //              'smtp' => ['host' => 'smtp.gmail.com', 'port' => 587, 'encryption' => 'tls',
    //                         'username' => 'you@gmail.com', 'password' => 'the 16-letter app password']],
    'mail' => [
        'driver'     => 'log',              // log | smtp
        'from_email' => 'no-reply@ekinamba.rw',
        'from_name'  => 'E-KINAMBA',
        'log_dir'    => __DIR__ . '/../storage/mail',
        'smtp'       => ['host' => '', 'port' => 587, 'encryption' => 'tls', 'username' => '', 'password' => '', 'timeout' => 10],
    ],

    // Wrong passwords (App\Core\LoginLimit): after max_failures the phone/email is locked lock_minutes,
    // then x3 for each further round (5, 15, 45…, at most max_lock_minutes). Forgotten after reset_minutes.
    'login_limit' => [
        'max_failures'     => 5,
        'lock_minutes'     => 5,
        'max_lock_minutes' => 60,
        'reset_minutes'    => 60,
    ],

    // Staff: invitation links last this long; the admin sections a role can be given (web/admin pages).
    'staff' => [
        'invite_days' => 7,
        'sections'    => ['overview', 'bookings', 'drivers', 'car-washes', 'customers', 'staff', 'packages', 'payments', 'reviews'],
    ],

    // Live updates: GET /api/events (Server-Sent Events). Each open stream holds one PHP process,
    // so it closes itself after max_seconds and the browser reconnects (and catches up) on its own.
    'events' => [
        'tick_seconds'      => 1,   // how often the stream looks for new booking changes
        'heartbeat_seconds' => 15,  // keep-alive comment when nothing happened
        'max_seconds'       => 55,  // then close; the browser reconnects
    ],

    // Staff roles allowed into the admin (same list as web/includes/auth.php AUTH_ADMIN_ROLES).
    'admin_roles' => [
        'super_admin', 'operations_manager', 'dispatcher', 'finance_officer',
        'customer_support', 'driver_manager', 'partner_manager',
    ],

    // Who may do what on a booking (Auth::can($user, 'booking.cancel')).
    // Drivers are separate: they may only move their own job along the trip (BookingController).
    'permissions' => [
        'booking' => [
            'assign'          => ['super_admin', 'operations_manager', 'dispatcher', 'driver_manager'],
            'move'            => ['super_admin', 'operations_manager', 'dispatcher', 'driver_manager'],
            'confirm_payment' => ['super_admin', 'operations_manager', 'dispatcher', 'driver_manager', 'finance_officer'],
            'cancel'          => ['super_admin', 'operations_manager', 'dispatcher', 'driver_manager', 'customer_support'],
        ],
        'car_wash' => [
            'manage' => ['super_admin', 'operations_manager', 'partner_manager'],   // add / edit / (de)activate
        ],
    ],
];

$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

return $config;
