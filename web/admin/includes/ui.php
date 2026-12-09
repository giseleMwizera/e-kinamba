<?php
/** Small helpers for the admin pages. */

declare(strict_types=1);

/** Sidebar sections. 'live' = the backend already has endpoints for it. */
/**
 * The admin sections. By default only those the signed-in staff member may open (their role's sections,
 * from the API as user.sections; null = all). admin_nav(true) lists every section (e.g. for "Add a role").
 */
function admin_nav(bool $all = false): array
{
    $nav = [
        'overview'   => ['label' => 'Overview',     'icon' => 'grid',          'group' => 'Operations', 'live' => true],
        'bookings'   => ['label' => 'Bookings',     'icon' => 'calendar',       'group' => 'Operations', 'live' => true],
        'drivers'    => ['label' => 'Drivers',      'icon' => 'steering-wheel', 'group' => 'Operations', 'live' => false],
        'car-washes' => ['label' => 'Car washes',   'icon' => 'car-wash',       'group' => 'Operations', 'live' => false],
        'customers'  => ['label' => 'Customers',    'icon' => 'users',   'group' => 'People',     'live' => false],
        'staff'      => ['label' => 'Staff & roles','icon' => 'shield-check',   'group' => 'People',     'live' => false],
        'packages'   => ['label' => 'Packages',     'icon' => 'diamond',        'group' => 'Business',   'live' => true],
        'payments'   => ['label' => 'Payments',     'icon' => 'cash',            'group' => 'Business',   'live' => false],
        'reviews'    => ['label' => 'Reviews',      'icon' => 'star',           'group' => 'Business',   'live' => false],
    ];
    return $all ? $nav : array_filter($nav, fn ($key) => admin_can_open($key), ARRAY_FILTER_USE_KEY);
}

/** May the signed-in staff member open this admin section? */
function admin_can_open(string $section): bool
{
    $sections = auth_user()['sections'] ?? null;
    return !is_array($sections) || in_array($section, $sections, true);
}

/** Assets live one folder up (web/assets). */
function admin_asset(string $path): string
{
    return '../' . asset($path);
}

/** Car photo for a booking's car (white or grey SUV): an <img> for the "Current vehicle" panels. */
function car_photo(string $car): string
{
    $white = preg_match('/RAV4|Corolla|Swift|CR-V/i', $car);
    return '<img src="' . admin_asset('assets/img/cars/car-' . ($white ? 'white' : 'grey') . '.png') . '" alt="" width="120" height="63" loading="lazy">';
}

/** Anchor id for a row (customer-aline-uwase), so links and notifications can jump to it. */
function row_id(string $kind, string|int $key): string
{
    return $kind . '-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $key)), '-');
}

function admin_url(string $page, array $params = []): string
{
    return '?' . h(http_build_query(['page' => $page] + $params));
}

/** Status chip: a dot + label, coloured by stage (never colour alone). */
function status_chip(string $status): string
{
    $s = ADMIN_STATUSES[$status] ?? ['label' => $status, 'stage' => 'new'];
    return '<span class="chip chip--' . h($s['stage']) . '"><i></i>' . h($s['label']) . '</span>';
}

function payment_chip(string $status): string
{
    $map = ['paid' => 'done', 'pending' => 'new', 'refunded' => 'cancelled', 'failed' => 'cancelled'];
    return '<span class="chip chip--' . ($map[$status] ?? 'new') . '"><i></i>' . h(ucfirst($status)) . '</span>';
}

function availability_chip(string $a): string
{
    $map = ['available' => 'done', 'busy' => 'assigned', 'offline' => 'muted'];
    return '<span class="chip chip--' . ($map[$a] ?? 'muted') . '"><i></i>' . h(ucfirst($a)) . '</span>';
}

/** "2026-12-02 09:42" → "Today, 09:42" / "Yesterday, 16:22" / "29 Nov, 13:12". Today is the real date when the
    API is connected, 2 Dec 2026 for the sample data. */
function admin_when(string $dt): string
{
    $today = API_CONNECTED ? date('Y-m-d') : '2026-12-02';
    $d = substr($dt, 0, 10);
    $t = substr($dt, 11, 5);
    if ($d === $today) {
        return 'Today, ' . $t;
    }
    if ($d === date('Y-m-d', strtotime($today . ' -1 day'))) {
        return 'Yesterday, ' . $t;
    }
    return date('j M', strtotime($d)) . ', ' . $t;
}

/**
 * The one-time message after an action (admin_flash()), with an optional secret (a temporary password)
 * or link (a test-mode invitation link) to copy.
 */
function admin_flash_box(?array $f): string
{
    if (!$f) {
        return '';
    }
    $err = ($f['type'] ?? '') === 'error';
    $out = '<div class="flash' . ($err ? ' flash--error' : '') . '" role="' . ($err ? 'alert' : 'status') . '"><p>' . h((string) $f['text']) . '</p>';
    if (!empty($f['secret'])) {
        $out .= '<p class="flash__extra"><span>' . h((string) ($f['secret_label'] ?? 'Copy this')) . '</span><code class="flash__secret">' . h((string) $f['secret']) . '</code></p>';
    }
    if (!empty($f['link'])) {
        $out .= '<p class="flash__extra"><span>' . h((string) ($f['link_label'] ?? 'Link')) . '</span><a class="flash__link" href="' . h((string) $f['link']) . '" target="_blank" rel="noopener" data-no-spa>' . h((string) $f['link']) . '</a></p>';
    }
    return $out . '</div>';
}
