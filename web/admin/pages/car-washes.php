<?php
/*
 * Car washes (partners): quick numbers, filter tabs, search, one card per partner, Add dialog.
 * Fields follow the car_washes table (name, contact, phone, address, lat/lng, base_cost, rating,
 * status). DESIGN ONLY: the backend has no car wash endpoints yet; nothing here is saved.
 */
$washes = sample_car_washes();
$bookings = sample_bookings();
$active = array_filter($washes, fn ($w) => $w['status'] === 'active');
$tabs = ['all' => ['All', count($washes)], 'active' => ['Active', count($active)], 'inactive' => ['Inactive', count($washes) - count($active)]];
$inWash = ['collected', 'in_transit', 'washing', 'inspected', 'ready_for_delivery'];
$avgCost = $active ? array_sum(array_column($active, 'base_cost')) / count($active) : 0;
$cheapest = min(array_column(PACKAGES, 'price'));
?>
<div class="stats stats--4">
  <article class="stat"><p class="stat__value"><?= count($washes) ?></p><p class="stat__label">Partner car washes</p></article>
  <article class="stat"><p class="stat__value"><?= count($active) ?></p><p class="stat__label">Active partners</p></article>
  <article class="stat"><p class="stat__value"><?= count(array_filter($bookings, fn ($b) => in_array($b['status'], $inWash, true))) ?></p><p class="stat__label">Cars at a car wash now</p></article>
  <article class="stat"><p class="stat__value"><?= rwf($avgCost) ?> <small>RWF</small></p><p class="stat__label">Average cost per wash</p></article>
</div>

<div class="adm-toolbar">
  <div class="tabs" role="tablist" aria-label="Filter car washes" data-filter-tabs>
    <?php foreach ($tabs as $key => [$label, $n]): ?>
      <button type="button" role="tab" class="tabs__tab<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= h($label) ?><em><?= $n ?></em></button>
    <?php endforeach; ?>
  </div>
  <div class="adm-toolbar__right">
    <label class="adm-search adm-search--inline">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Name, area or contact" aria-label="Search car washes" data-filter-search>
    </label>
    <button type="button" class="btn-sm btn-sm--dark btn-sm--lg" data-dialog-open="add-wash"><?= icon('plus') ?>Add car wash</button>
  </div>
</div>

<section class="dgrid" data-filter-table data-sorts='[{"l": "Name A\u2013Z", "k": "name", "d": "asc"}, {"l": "Highest rating", "k": "rating", "d": "desc"}, {"l": "Lowest cost per wash", "k": "cost", "d": "asc"}, {"l": "Most washes", "k": "done", "d": "desc"}]'>
  <?php foreach ($washes as $w):
      $mine = array_filter($bookings, fn ($b) => $b['car_wash'] === $w['name']);
      $now = array_filter($mine, fn ($b) => in_array($b['status'], $inWash, true));
      $doneCount = count(array_filter($mine, fn ($b) => ADMIN_STATUSES[$b['status']]['stage'] === 'done'));
      $off = $w['status'] !== 'active'; ?>
    <article class="dcard wcard<?= $off ? ' wcard--off' : '' ?>" data-filter-item data-s-name="<?= h($w['name']) ?>" data-s-rating="<?= $w['rating'] ?>" data-s-cost="<?= (int) $w['base_cost'] ?>" data-s-done="<?= $doneCount ?>" data-stage="<?= h($w['status']) ?>"
             data-text="<?= h(strtolower($w['name'] . ' ' . $w['area'] . ' ' . $w['contact'])) ?>">
      <header class="dcard__head">
        <span class="wcard__logo"><?= icon('car-wash') ?></span>
        <div class="dcard__who">
          <h2><?= h($w['name']) ?></h2>
          <p><?= icon('map-pin') ?><?= h($w['area']) ?></p>
        </div>
        <span class="chip chip--<?= $off ? 'muted' : 'done' ?>"><i></i><?= $off ? 'Inactive' : 'Active' ?></span>
      </header>

      <dl class="dcard__facts">
        <div><dt>Cost / wash</dt><dd><?= rwf($w['base_cost']) ?></dd></div>
        <div><dt>Rating</dt><dd><?= icon('star') ?><?= number_format($w['rating'], 1) ?></dd></div>
        <div><dt>Washes done</dt><dd><?= $doneCount ?></dd></div>
      </dl>

      <ul class="wcard__lines">
        <li><?= icon('users') ?><span><?= h($w['contact']) ?> · <a href="tel:<?= h(preg_replace('/[^\d+]/', '', $w['phone'])) ?>"><?= h($w['phone']) ?></a></span></li>
        <li><?= icon('map-pin-home') ?><span><?= h($w['address']) ?> · <a href="https://www.google.com/maps?q=<?= $w['lat'] ?>,<?= $w['lng'] ?>" target="_blank" rel="noopener">Map</a></span></li>
        <li><?= icon('tag') ?><span>Basic Wash price minus this cost: <b><?= rwf($cheapest - $w['base_cost']) ?> RWF</b></span></li>
      </ul>

      <?php if ($now): $b = reset($now); ?>
        <a class="dcard__job" href="<?= admin_url('booking', ['id' => $b['id']]) ?>">
          <span><small><?= count($now) ?> car<?= count($now) > 1 ? 's' : '' ?> here now</small><b><?= h($b['reference']) ?> · <?= h($b['car']) ?></b></span>
          <?= status_chip($b['status']) ?>
        </a>
      <?php elseif ($off): ?>
        <div class="dcard__actions" data-demo-form>
          <button type="button" class="btn-sm btn-sm--accent" data-demo-btn>Activate</button>
          <button type="button" class="btn-sm" data-demo-btn>Edit details</button>
          <p class="demo-note" data-demo-note hidden>Design preview: nothing was saved.</p>
        </div>
      <?php else: ?>
        <p class="dcard__job dcard__job--idle">No cars here right now</p>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <p class="tbl__empty" data-filter-empty hidden>No car washes match.</p>
</section>

<!-- Add car wash (design only) -->
<dialog class="adm-dialog" id="add-wash" aria-labelledby="add-wash-title">
  <form method="dialog" class="adm-dialog__box" data-demo-form>
    <header class="adm-dialog__head">
      <h2 id="add-wash-title">Add a partner car wash</h2>
      <button type="submit" value="close" class="adm-dialog__x" aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Car wash name</span><input class="input" placeholder="Kigali Shine Auto Spa"></label>
      <label class="adm-field"><span>Area</span><input class="input" placeholder="Kimihurura"></label>
      <label class="adm-field"><span>Contact person</span><input class="input" placeholder="Full name"></label>
      <label class="adm-field"><span>Phone number</span><input class="input" type="tel" placeholder="078 123 4567"></label>
      <label class="adm-field adm-field--full"><span>Address</span><input class="input" placeholder="KG 5 Ave, Kimihurura, Kigali"></label>
      <label class="adm-field"><span>Cost per wash <em>(RWF, what they charge us)</em></span><input class="input" type="number" min="0" step="500" placeholder="6000"></label>
      <label class="adm-field"><span>Status</span><select class="input"><option>Active</option><option>Inactive</option></select></label>
    </div>
    <footer class="adm-dialog__foot">
      <p class="demo-note" data-demo-note hidden>Design preview: nothing was saved.</p>
      <button type="submit" value="close" class="btn-sm btn-sm--lg">Cancel</button>
      <button type="button" class="btn-sm btn-sm--accent btn-sm--lg" data-demo-btn>Add car wash</button>
    </footer>
  </form>
</dialog>
