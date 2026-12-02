<?php
/** Small helpers for the admin pages. */

declare(strict_types=1);

/** Sidebar sections. 'live' = the backend already supports it; the rest are design-only for now. */
function admin_nav(): array
{
    return [
        'overview'   => ['label' => 'Overview',     'icon' => 'grid',          'group' => 'Operations', 'live' => true],
        'bookings'   => ['label' => 'Bookings',     'icon' => 'calendar',       'group' => 'Operations', 'live' => true],
        'drivers'    => ['label' => 'Drivers',      'icon' => 'steering-wheel', 'group' => 'Operations', 'live' => false],
        'car-washes' => ['label' => 'Car washes',   'icon' => 'car-wash',       'group' => 'Operations', 'live' => false],
        'customers'  => ['label' => 'Customers',    'icon' => 'users',   'group' => 'People',     'live' => false],
        'staff'      => ['label' => 'Staff & roles','icon' => 'shield-check',   'group' => 'People',     'live' => false],
        'packages'   => ['label' => 'Packages',     'icon' => 'diamond',        'group' => 'Business',   'live' => true],
        'payments'   => ['label' => 'Payments',     'icon' => 'tag',            'group' => 'Business',   'live' => false],
        'reviews'    => ['label' => 'Reviews',      'icon' => 'star',           'group' => 'Business',   'live' => false],
    ];
}

/** Assets live one folder up (web/assets). */
function admin_asset(string $path): string
{
    return '../' . asset($path);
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

/** "2026-12-02 09:42" → "Today, 09:42" / "Yesterday, 16:22" / "29 Nov, 13:12" (sample "today" = 2 Dec 2026). */
function admin_when(string $dt): string
{
    $today = '2026-12-02';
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
