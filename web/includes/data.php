<?php
/**
 * Page content. Everything the landing page shows lives here so text and prices
 * can be changed without touching the markup.
 */

declare(strict_types=1);

/** Navbar links — same order as the sections on the page. */
const NAV_LINKS = [
    ['label' => 'Home',         'id' => 'home'],
    ['label' => 'About',        'id' => 'about'],
    ['label' => 'Packages',     'id' => 'packages'],
    ['label' => 'How It Works', 'id' => 'how-it-works'],
    ['label' => 'Contact',      'id' => 'contact'],
];

const ABOUT_FEATURES = [
    ['title' => 'Verified drivers',      'text' => 'Licensed drivers, checked by our team before they ever collect a car.', 'icon' => 'shield-check'],
    ['title' => 'Trusted car washes',    'text' => 'We partner with professional car washes across Kigali.',               'icon' => 'car-wash'],
    ['title' => 'Track every step',      'text' => 'Follow your booking from pickup to washing to delivery.',              'icon' => 'route'],
    ['title' => 'Home or office pickup', 'text' => 'We collect your car where you are and bring it back clean.',           'icon' => 'map-pin-home'],
];

/**
 * Prices in RWF — match the backend's seed data (backend/database/seed.sql).
 * 'features' (the checklist on each card) and 'popular' (the badge) are website-only content:
 * the backend has no feature lists or popularity data, so keep them in step with the real service.
 */
const PACKAGES = [
    [
        'name' => 'Basic Wash', 'short' => 'Basic', 'description' => 'Exterior wash and drying', 'price' => 8000, 'duration_minutes' => 30, 'icon' => 'car',
        'features' => ['Exterior wash', 'Hand dry', 'Tyre rinse'],
    ],
    [
        'name' => 'Standard Wash', 'short' => 'Standard', 'description' => 'Exterior and interior cleaning', 'price' => 12000, 'duration_minutes' => 45, 'icon' => 'sparkle-car',
        'features' => ['Everything in Basic', 'Interior vacuum', 'Dashboard wipe'],
        'popular' => true,
    ],
    [
        'name' => 'Premium Wash', 'short' => 'Premium', 'description' => 'Deep interior and exterior cleaning', 'price' => 20000, 'duration_minutes' => 75, 'icon' => 'diamond',
        'features' => ['Everything in Standard', 'Seat deep clean', 'Wax finish'],
    ],
    [
        'name' => 'Executive Detail', 'short' => 'Executive', 'description' => 'Full detailing, polishing and interior treatment', 'price' => 45000, 'duration_minutes' => 150, 'icon' => 'crown',
        'features' => ['Everything in Premium', 'Machine polish', 'Leather treatment'],
    ],
];

/** Mirrors the backend's booking.default_collection_fee (backend/config/config.php). */
const PICKUP_DELIVERY_FEE = 3000;

const STEPS = [
    ['title' => 'Book Online', 'text' => 'Choose your package, pick a time and tell us where your car is.', 'icon' => 'calendar'],
    ['title' => 'We Pick',     'text' => 'A verified driver collects your car from your home or office.',     'icon' => 'steering-wheel'],
    ['title' => 'We Wash',     'text' => 'A trusted partner car wash cleans it the way your package says.', 'icon' => 'car-wash'],
    ['title' => 'We Deliver',  'text' => 'Your clean car is brought back to you, ready to drive.',          'icon' => 'sparkle-car'],
];

/** "Aline Uwase" -> "AU" (avatar initials). */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = array_map(static fn (string $p): string => mb_strtoupper(mb_substr($p, 0, 1)), array_slice($parts, 0, 2));
    return implode('', $letters);
}

/** Contact form subjects. `divider` draws a line above that option in the dropdown. */
const CONTACT_SUBJECTS = [
    ['value' => 'Booking question',   'icon' => 'calendar'],
    ['value' => 'Packages & pricing', 'icon' => 'tag'],
    ['value' => 'Partner car wash',   'icon' => 'car-wash'],
    ['value' => 'Become a driver',    'icon' => 'steering-wheel'],
    ['value' => 'Other',              'icon' => 'chat', 'divider' => true],
];

/*
 * Contact details shown in the Contact section.
 * PLACEHOLDER: CONTACT_PHONE and CONTACT_EMAIL are not real yet. Put E-KINAMBA's real number and
 * address here before going live (the X digits never dial anyone; example.com is a reserved test domain).
 */
const CONTACT_PHONE   = '+250 788 30X XXX';
const CONTACT_EMAIL   = 'hello@example.com';
const CONTACT_ADDRESS = 'Kigali, Rwanda';

const SOCIAL_LINKS = [
    ['label' => 'X',         'href' => '#', 'icon' => 'x'],
    ['label' => 'Facebook',  'href' => '#', 'icon' => 'facebook'],
    ['label' => 'Instagram', 'href' => '#', 'icon' => 'instagram'],
];

/** 8000 -> "8,000" */
function rwf(int $amount): string
{
    return number_format($amount);
}

/** Short id for a package, used in its card's id and the nav dropdown, e.g. "standard". */
function package_slug(array $package): string
{
    return strtolower($package['short']);
}

/**
 * E-KINAMBA API (backend/public/index.php). PHP calls it from the server (includes/auth.php), so
 * the browser never talks to it directly. Local dev: the API on port 8099 (Apache, or php -S 127.0.0.1:8099
 * backend/public/index.php). Other servers: set the EK_API_URL environment variable (Apache: SetEnv EK_API_URL …).
 */
define('API_URL', getenv('EK_API_URL') ?: 'http://127.0.0.1:8099/api');

/**
 * Is the website connected to the API?
 * true  = sign in / sign up / sign out call the API at API_URL (includes/auth.php). The backend
 *         and database must be running.
 * false = DESIGN MODE: sign in / sign up don't call the API. Any password works; an identifier
 *         starting with "admin" opens the admin, anything else goes to get-the-app.php.
 */
const API_CONNECTED = true;

/**
 * Password reset (forgot-password.php).
 * DESIGN MODE (true): the steps can be walked through (email/phone → code → new password → done),
 * but NOTHING is sent and nothing is saved — the API has no reset or one-time-code endpoints yet.
 * Before going live: set this to false (the first step then says "call us") until the backend
 * adds those endpoints and they are connected in assets/js/auth.js (initReset).
 */
const PASSWORD_RESET_ENABLED = true;

/**
 * Store links for the customer app (get-the-app.php). The app is not published yet, so these are
 * empty and the badges say "Coming soon". Paste the real store links here once it is live.
 */
const PLAY_STORE_URL = '';
const APP_STORE_URL  = '';
