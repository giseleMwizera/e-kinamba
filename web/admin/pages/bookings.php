<?php
/*
 * All bookings: one table card with search, stage tabs and select-all. Filtering runs in the
 * browser (admin.js). Data: GET /api/bookings (admins see every booking), via admin_bookings().
 */
['rows' => $all, 'error' => $loadError] = admin_bookings();
$tabs = ['all' => 'All', 'new' => 'New', 'assigned' => 'Driver assigned', 'progress' => 'In progress', 'done' => 'Done', 'cancelled' => 'Cancelled'];
$counts = ['all' => count($all)];
foreach ($all as $b) {
    $st = ADMIN_STATUSES[$b['status']]['stage'];
    $counts[$st] = ($counts[$st] ?? 0) + 1;
}
?>
<?php if ($loadError): ?><p class="flash flash--error" role="alert"><?= h($loadError) ?></p><?php endif; ?>
<?php /* data-live-key: admin.js redraws this list when a booking changes (live updates) and this key differs. */
$liveKey = md5(json_encode(array_map(fn ($b) => [$b['id'], $b['status'], $b['payment_status'], $b['driver'], $b['car_wash']], $all))); ?>
<section class="tcard"<?= API_CONNECTED ? ' data-live-key="' . $liveKey . '"' : '' ?>>
  <div class="tcard__bar">
    <label class="adm-search adm-search--box">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Reference, customer or plate" aria-label="Search bookings" data-filter-search>
    </label>
    <div class="tabs" role="tablist" aria-label="Filter bookings" data-filter-tabs>
      <?php foreach ($tabs as $key => $label): ?>
        <button type="button" role="tab" class="tabs__tab<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>">
          <?= h($label) ?><em><?= $counts[$key] ?? 0 ?></em>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="table-wrap">
    <table class="tbl" data-filter-table data-sorts='[{"l": "Newest first", "k": "date", "d": "desc"}, {"l": "Oldest first", "k": "date", "d": "asc"}, {"l": "Highest total", "k": "total", "d": "desc"}, {"l": "Lowest total", "k": "total", "d": "asc"}, {"l": "Customer A\u2013Z", "k": "name", "d": "asc"}]'>
      <thead>
        <tr>
          <th>Booking / Date</th><th>Customer &amp; car</th><th>Package</th><th>Driver &amp; car wash</th><th>Status</th><th>Payment</th><th class="num">Total</th><th><span class="sr-only">Open</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($all as $b): ?>
          <tr data-s-date="<?= h($b['created_at']) ?>" data-s-total="<?= (int) $b['total_amount'] ?>" data-s-name="<?= h($b['customer']) ?>" data-stage="<?= h(ADMIN_STATUSES[$b['status']]['stage']) ?>"
              data-text="<?= h(strtolower($b['reference'] . ' ' . $b['customer'] . ' ' . $b['car'])) ?>">
            <td><a class="tbl__ref" href="<?= admin_url('booking', ['id' => $b['id']]) ?>"><?= h($b['reference']) ?></a><small><?= h(admin_when($b['created_at'])) ?></small></td>
            <td><span class="tbl__person"><span class="adm-avatar adm-avatar--xs"><?= h(initials($b['customer'])) ?></span><span><?= h($b['customer']) ?><small><?= h($b['car'] !== '' ? $b['car'] : '—') ?></small></span></span></td>
            <td><?= h($b['package']) ?></td>
            <td><?= $b['driver'] ? h($b['driver']) . '<small>' . h($b['car_wash']) . '</small>' : '<span class="tbl__none">Not assigned</span>' ?></td>
            <td><?= status_chip($b['status']) ?></td>
            <td><?= payment_chip($b['payment_status']) ?></td>
            <td class="num"><?= rwf($b['total_amount']) ?> RWF</td>
            <td><a class="tbl__open" href="<?= admin_url('booking', ['id' => $b['id']]) ?>" aria-label="View booking <?= h($b['reference']) ?>" data-tip="View booking"><?= icon('eye') ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p class="tbl__empty" data-filter-empty hidden>No bookings match.</p>
  </div>
</section>
