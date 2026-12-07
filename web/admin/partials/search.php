<?php
/*
 * Global search (UI only): the header search field filters this small index of the sample data in the browser
 * (admin.js). Later the backend can answer a search endpoint instead.
 */
$idx = [];
foreach (sample_bookings() as $b) {
    $idx[] = ['g' => 'Bookings', 't' => $b['reference'], 's' => $b['customer'] . ' · ' . $b['package'] . ' · ' . ADMIN_STATUSES[$b['status']]['label'],
              'k' => $b['reference'] . ' ' . $b['customer'] . ' ' . $b['car'], 'u' => '?page=booking&id=' . $b['id'], 'i' => 'calendar'];
}
foreach (sample_customers() as $c) {
    $idx[] = ['g' => 'Customers', 't' => $c['full_name'], 's' => $c['phone'] . ($c['cars'] ? ' · ' . $c['cars'][0] : ''),
              'k' => $c['full_name'] . ' ' . $c['phone'] . ' ' . implode(' ', $c['cars']), 'u' => '?page=customers', 'i' => 'users'];
}
foreach (sample_drivers() as $d) {
    $idx[] = ['g' => 'Drivers', 't' => $d['full_name'], 's' => $d['phone'] . ' · ' . $d['area'], 'k' => $d['full_name'] . ' ' . $d['phone'] . ' ' . $d['area'], 'u' => '?page=drivers', 'i' => 'steering-wheel'];
}
foreach (sample_car_washes() as $w) {
    $idx[] = ['g' => 'Car washes', 't' => $w['name'], 's' => $w['area'] . ' · ' . $w['contact_name'], 'k' => $w['name'] . ' ' . $w['area'] . ' ' . $w['contact_name'], 'u' => '?page=car-washes', 'i' => 'car-wash'];
}
foreach (admin_nav() as $key => $item) {
    $idx[] = ['g' => 'Pages', 't' => $item['label'], 's' => 'Go to ' . $item['label'], 'k' => $item['label'], 'u' => '?page=' . $key, 'i' => $item['icon']];
}
$icons = [];
foreach (array_unique(array_column($idx, 'i')) as $ic) { $icons[$ic] = icon($ic); }
?>
<script type="application/json" id="gsearch-data"><?= json_encode(['items' => $idx, 'icons' => $icons], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
