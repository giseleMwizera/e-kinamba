<?php
/*
 * Customers: quick numbers, filter tabs, search, table (contact, cars, bookings, spent, last booking,
 * status). Fields follow users (role customer) + vehicles. List: GET /api/customers (admin_customers()).
 * Not available yet: Suspend / Reactivate (no endpoint). With the API connected the button is disabled;
 * in design mode it still opens the demo dialog.
 * "New" = joined in the last 30 days.
 */
['rows' => $customers, 'error' => $loadError] = admin_customers();
$newSince = API_CONNECTED ? date('Y-m-d', strtotime('-30 days')) : '2026-11-01';
$newMonth = array_filter($customers, fn ($c) => $c['created_at'] >= $newSince);
$repeat = array_filter($customers, fn ($c) => $c['bookings'] > 1);
$spent = array_sum(array_column($customers, 'spent'));
$stageOf = fn ($c) => $c['status'] !== 'active' ? $c['status'] : ($c['created_at'] >= $newSince ? 'new' : 'active');
$tabs = ['all' => 'All', 'active' => 'Active', 'new' => 'New', 'pending' => 'Not verified', 'suspended' => 'Suspended'];
$counts = ['all' => count($customers)];
foreach ($customers as $c) { $k = $stageOf($c); $counts[$k] = ($counts[$k] ?? 0) + 1; }
?>
<?php if ($loadError): ?><p class="flash flash--error" role="alert"><?= h($loadError) ?></p><?php endif; ?>
<div class="stats stats--4">
  <article class="stat"><span class="stat__icon"><?= icon('users') ?></span><p class="stat__value"><?= count($customers) ?></p><p class="stat__label">Customers in total</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('calendar') ?></span><p class="stat__value"><?= count($newMonth) ?></p><p class="stat__label">Joined since <?= h(date('j F', strtotime($newSince))) ?></p></article>
  <article class="stat"><span class="stat__icon"><?= icon('sparkle-car') ?></span><p class="stat__value"><?= count($repeat) ?></p><p class="stat__label">Booked more than once</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('cash') ?></span><p class="stat__value"><?= rwf($spent) ?> <small>RWF</small></p><p class="stat__label">Paid by customers</p></article>
</div>

<section class="tcard">
  <div class="tcard__bar">
    <label class="adm-search adm-search--box">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Name, phone or plate" aria-label="Search customers" data-filter-search>
    </label>
    <div class="tabs" role="tablist" aria-label="Filter customers" data-filter-tabs>
      <?php foreach ($tabs as $key => $label): ?>
        <button type="button" role="tab" class="tabs__tab<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= h($label) ?><em><?= $counts[$key] ?? 0 ?></em></button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="table-wrap">
    <table class="tbl" data-filter-table data-sorts='[{"l": "Most recent booking", "k": "last", "d": "desc"}, {"l": "Most bookings", "k": "bookings", "d": "desc"}, {"l": "Paid the most", "k": "paid", "d": "desc"}, {"l": "Newest customers", "k": "joined", "d": "desc"}, {"l": "Name A\u2013Z", "k": "name", "d": "asc"}]'>
      <thead>
        <tr><th>Customer</th><th>Cars</th><th class="num">Bookings</th><th class="num">Paid</th><th>Last booking</th><th>Joined</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr>
      </thead>
      <tbody>
        <?php foreach ($customers as $c):
            $st = $stageOf($c); ?>
          <tr id="<?= row_id('customer', $c['full_name']) ?>" data-s-last="<?= h($c['last'] ?? '') ?>" data-s-bookings="<?= $c['bookings'] ?>" data-s-paid="<?= (int) $c['spent'] ?>" data-s-joined="<?= h($c['created_at']) ?>" data-s-name="<?= h($c['full_name']) ?>" data-stage="<?= h($st) ?>" data-text="<?= h(strtolower($c['full_name'] . ' ' . $c['phone'] . ' ' . implode(' ', $c['cars']))) ?>">
            <td><span class="tbl__person"><span class="adm-avatar adm-avatar--xs"><?= h(initials($c['full_name'])) ?></span><span><?= h($c['full_name']) ?><small><?= h($c['phone']) ?></small></span></span></td>
            <td><?php if ($c['cars']): ?><?= h($c['cars'][0]) ?><?php if (count($c['cars']) > 1): ?><small>+<?= count($c['cars']) - 1 ?> more</small><?php endif; ?><?php else: ?><span class="tbl__none">No car yet</span><?php endif; ?></td>
            <td class="num"><?= $c['bookings'] ?></td>
            <td class="num"><?= $c['spent'] ? rwf($c['spent']) . ' RWF' : '<span class="tbl__none">—</span>' ?></td>
            <td><?= $c['last'] ? h(admin_when($c['last'])) : '<span class="tbl__none">Never</span>' ?></td>
            <td><?= h(date('j M Y', strtotime($c['created_at']))) ?></td>
            <td><?php
                if ($c['status'] === 'suspended') echo '<span class="chip chip--cancelled"><i></i>Suspended</span>';
                elseif ($c['status'] === 'pending') echo '<span class="chip chip--assigned"><i></i>Not verified</span>';
                elseif ($st === 'new') echo '<span class="chip chip--new"><i></i>New</span>';
                else echo '<span class="chip chip--done"><i></i>Active</span>';
            ?></td>
            <td>
              <span class="tbl__actions">
                <a class="tbl__icon" href="tel:<?= h(preg_replace('/[^\d+]/', '', $c['phone'])) ?>" data-no-spa aria-label="Call <?= h($c['full_name']) ?>"><?= icon('phone') ?></a>
                <?php if (API_CONNECTED): ?>
                <button type="button" class="tbl__icon" disabled aria-label="<?= $c['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?> <?= h($c['full_name']) ?> (not available yet)" title="<?= $c['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?>: not available yet"><?= icon($c['status'] === 'suspended' ? 'check' : 'close') ?></button>
                <?php else: ?>
                <button type="button" class="tbl__icon" data-fill-dialog="account-status" data-fill="<?= h(json_encode(['title' => ($c['status'] === 'suspended' ? 'Reactivate ' : 'Suspend ') . $c['full_name'] . '?', 'name' => $c['full_name'], 'initials' => initials($c['full_name']), 'contact' => $c['phone'], 'text' => $c['status'] === 'suspended' ? 'They can sign in to the app and book again.' : 'They cannot sign in to the app or book until you reactivate them. Bookings in progress still finish.', 'ask_reason' => $c['status'] !== 'suspended', 'danger' => $c['status'] !== 'suspended', 'action' => $c['status'] === 'suspended' ? 'Reactivate' : 'Suspend', 'done' => $c['full_name'] . ($c['status'] === 'suspended' ? ' is active again.' : ' is suspended.')], JSON_UNESCAPED_UNICODE)) ?>" aria-label="<?= $c['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?> <?= h($c['full_name']) ?>" title="<?= $c['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?>"><?= icon($c['status'] === 'suspended' ? 'check' : 'close') ?></button>
                <?php endif; ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p class="tbl__empty" data-filter-empty hidden>No customers match.</p>
  </div>
</section>
<p class="demo-note">Customers sign up themselves in the app.</p>
<?php require __DIR__ . '/../partials/account-dialog.php'; ?>
