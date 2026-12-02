<?php
/*
 * Customers: quick numbers, filter tabs, search, table (contact, cars, bookings, spent, last booking,
 * status). Fields follow users (role customer) + vehicles. DESIGN ONLY: the backend has no customer
 * endpoints yet; nothing here is saved.
 */
$customers = sample_customers();
$monthStart = '2026-12-01';
$newMonth = array_filter($customers, fn ($c) => $c['joined'] >= '2026-11-01');
$repeat = array_filter($customers, fn ($c) => $c['bookings'] > 1);
$spent = array_sum(array_column($customers, 'spent'));
$stageOf = fn ($c) => $c['status'] !== 'active' ? $c['status'] : ($c['joined'] >= '2026-11-01' ? 'new' : 'active');
$tabs = ['all' => 'All', 'active' => 'Active', 'new' => 'New', 'pending' => 'Not verified', 'suspended' => 'Suspended'];
$counts = ['all' => count($customers)];
foreach ($customers as $c) { $k = $stageOf($c); $counts[$k] = ($counts[$k] ?? 0) + 1; }
?>
<div class="stats stats--4">
  <article class="stat"><p class="stat__value"><?= count($customers) ?></p><p class="stat__label">Customers in total</p></article>
  <article class="stat"><p class="stat__value"><?= count($newMonth) ?></p><p class="stat__label">Joined since 1 November</p></article>
  <article class="stat"><p class="stat__value"><?= count($repeat) ?></p><p class="stat__label">Booked more than once</p></article>
  <article class="stat"><p class="stat__value"><?= rwf($spent) ?> <small>RWF</small></p><p class="stat__label">Paid by customers</p></article>
</div>

<section class="tcard">
  <div class="tcard__bar">
    <label class="adm-search adm-search--box">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Search for a name, phone or plate" aria-label="Search customers" data-filter-search>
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
          <tr data-s-last="<?= h($c['last'] ?? '') ?>" data-s-bookings="<?= $c['bookings'] ?>" data-s-paid="<?= (int) $c['spent'] ?>" data-s-joined="<?= h($c['joined']) ?>" data-s-name="<?= h($c['name']) ?>" data-stage="<?= h($st) ?>" data-text="<?= h(strtolower($c['name'] . ' ' . $c['phone'] . ' ' . implode(' ', $c['cars']))) ?>">
            <td><span class="tbl__person"><span class="adm-avatar adm-avatar--xs"><?= h(initials($c['name'])) ?></span><span><?= h($c['name']) ?><small><?= h($c['phone']) ?></small></span></span></td>
            <td><?php if ($c['cars']): ?><?= h($c['cars'][0]) ?><?php if (count($c['cars']) > 1): ?><small>+<?= count($c['cars']) - 1 ?> more</small><?php endif; ?><?php else: ?><span class="tbl__none">No car yet</span><?php endif; ?></td>
            <td class="num"><?= $c['bookings'] ?></td>
            <td class="num"><?= $c['spent'] ? rwf($c['spent']) . ' RWF' : '<span class="tbl__none">—</span>' ?></td>
            <td><?= $c['last'] ? h(admin_when($c['last'])) : '<span class="tbl__none">Never</span>' ?></td>
            <td><?= h(date('j M Y', strtotime($c['joined']))) ?></td>
            <td><?php
                if ($c['status'] === 'suspended') echo '<span class="chip chip--cancelled"><i></i>Suspended</span>';
                elseif ($c['status'] === 'pending') echo '<span class="chip chip--assigned"><i></i>Not verified</span>';
                elseif ($st === 'new') echo '<span class="chip chip--new"><i></i>New</span>';
                else echo '<span class="chip chip--done"><i></i>Active</span>';
            ?></td>
            <td>
              <span class="tbl__actions" data-demo-form>
                <a class="tbl__icon" href="tel:<?= h(preg_replace('/[^\d+]/', '', $c['phone'])) ?>" data-no-spa aria-label="Call <?= h($c['name']) ?>"><?= icon('phone') ?></a>
                <button type="button" class="tbl__icon" data-demo-btn aria-label="<?= $c['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?> <?= h($c['name']) ?>" title="<?= $c['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?>"><?= icon($c['status'] === 'suspended' ? 'check' : 'close') ?></button>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p class="tbl__empty" data-filter-empty hidden>No customers match.</p>
  </div>
</section>
<p class="demo-note">Customers sign up themselves in the app. Suspend / reactivate is a design preview: nothing is saved yet.</p>
