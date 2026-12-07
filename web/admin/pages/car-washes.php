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
  <article class="stat"><span class="stat__icon"><?= icon('car-wash') ?></span><p class="stat__value"><?= count($washes) ?></p><p class="stat__label">Partner car washes</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('shield-check') ?></span><p class="stat__value"><?= count($active) ?></p><p class="stat__label">Active partners</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('car-solid') ?></span><p class="stat__value"><?= count(array_filter($bookings, fn ($b) => in_array($b['status'], $inWash, true))) ?></p><p class="stat__label">Cars at a car wash now</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('tag') ?></span><p class="stat__value"><?= rwf($avgCost) ?> <small>RWF</small></p><p class="stat__label">Average cost per wash</p></article>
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
    <button type="button" class="btn-sm btn-sm--dark btn-sm--lg" data-fill-dialog="add-wash" data-fill='{"title": "Add a partner car wash", "action": "Add car wash", "done": "Car wash added."}'><?= icon('plus') ?>Add car wash</button>
  </div>
</div>

<section class="dgrid" data-filter-table data-cols="<?= h(json_encode(['Car wash', 'Area', 'Address', 'Contact', 'Phone', 'Cost per wash (RWF)', 'Rating', 'Washes done', 'Status', 'Car there now'])) ?>" data-sorts='[{"l": "Name A\u2013Z", "k": "name", "d": "asc"}, {"l": "Highest rating", "k": "rating", "d": "desc"}, {"l": "Lowest cost per wash", "k": "cost", "d": "asc"}, {"l": "Most washes", "k": "done", "d": "desc"}]'>
  <?php foreach ($washes as $w):
      $mine = array_filter($bookings, fn ($b) => $b['car_wash'] === $w['name']);
      $now = array_filter($mine, fn ($b) => in_array($b['status'], $inWash, true));
      $doneCount = count(array_filter($mine, fn ($b) => ADMIN_STATUSES[$b['status']]['stage'] === 'done'));
      $off = $w['status'] !== 'active'; ?>
    <article class="wcard wc<?= $off ? ' wcard--off' : '' ?>" data-filter-item data-s-name="<?= h($w['name']) ?>" data-s-rating="<?= $w['rating'] ?>" data-s-cost="<?= (int) $w['base_cost'] ?>" data-s-done="<?= $doneCount ?>" data-stage="<?= h($w['status']) ?>"
             data-text="<?= h(strtolower($w['name'] . ' ' . $w['area'] . ' ' . $w['contact_name'])) ?>"
             data-row="<?= h(json_encode([$w['name'], $w['area'], $w['address'], $w['contact_name'], $w['phone'], (int) $w['base_cost'], number_format($w['rating'], 1), $doneCount, $off ? 'Inactive' : 'Active',
                 $now ? reset($now)['reference'] . ' · ' . reset($now)['car'] . ' · ' . ADMIN_STATUSES[reset($now)['status']]['label'] : ''])) ?>">
      <!-- Logo tile, name and area, status -->
      <header class="wc__head">
        <span class="wc__logo"><?= icon('car-wash') ?></span>
        <div class="wc__who">
          <h2><?= h($w['name']) ?></h2>
          <p><?= icon('map-pin') ?><?= h($w['area']) ?></p>
        </div>
        <span class="chip chip--<?= $off ? 'muted' : 'done' ?>"><i></i><?= $off ? 'Inactive' : 'Active' ?></span>
      </header>

      <!-- Three numbers split by thin lines -->
      <dl class="wc__stats">
        <div><dt>Cost / wash</dt><dd><?= rwf($w['base_cost']) ?><small>RWF</small></dd></div>
        <div><dt>Rating</dt><dd><?= number_format($w['rating'], 1) ?><?= icon('star', 'wc__star') ?></dd></div>
        <div><dt>Washes done</dt><dd><?= $doneCount ?></dd></div>
      </dl>

      <!-- Contact and location -->
      <div class="wc__block">
        <p class="wc__label"><?= icon('user') ?>Contact &amp; location</p>
        <ul class="wcard__lines wc__lines">
          <li><?= icon('phone') ?><span><?= h($w['contact_name']) ?> · <a href="tel:<?= h(preg_replace('/[^\d+]/', '', $w['phone'])) ?>"><?= h($w['phone']) ?></a></span></li>
          <li><?= icon('map-pin') ?><span><?= h($w['address']) ?><i class="wc__sep"></i><a class="wc__map" href="https://www.google.com/maps?q=<?= $w['lat'] ?>,<?= $w['lng'] ?>" target="_blank" rel="noopener">Map<?= icon('arrow-up-right') ?></a></span></li>
        </ul>
      </div>

      <?php if ($off): ?>
        <!-- Inactive: two large buttons -->
        <div class="wc__actions" data-demo-form>
          <button type="button" class="wc__btn wc__btn--accent" data-demo-btn data-done="<?= h($w['name']) ?> is active again."><?= icon('play') ?>Activate</button>
          <button type="button" class="wc__btn" data-fill-dialog="add-wash" data-fill="<?= h(json_encode(['title' => 'Edit ' . $w['name'], 'action' => 'Save changes', 'done' => $w['name'] . ' saved.', 'name' => $w['name'], 'area' => $w['area'], 'contact_name' => $w['contact_name'], 'phone' => $w['phone'], 'address' => $w['address'], 'base_cost' => (int) $w['base_cost'], 'status' => $w['status']], JSON_UNESCAPED_UNICODE)) ?>"><?= icon('pencil') ?>Edit details</button>
        </div>
      <?php else: ?>
        <!-- What E-KINAMBA keeps from a Basic Wash, and how many cars are there now -->
        <div class="wc__money">
          <?= icon('tag', 'wc__money-icon') ?>
          <p><small>Basic wash difference</small><b><?= rwf($cheapest - $w['base_cost']) ?> RWF</b></p>
          <span class="wc__pill<?= $now ? '' : ' wc__pill--idle' ?>"><?= icon('car-solid') ?><?= $now ? count($now) . ' car' . (count($now) > 1 ? 's' : '') . ' currently' : 'No cars now' ?></span>
        </div>

        <?php if ($now): $b = reset($now); ?>
          <!-- The car at this car wash right now -->
          <a class="wc__car dcard__job" href="<?= admin_url('booking', ['id' => $b['id']]) ?>">
            <span class="wc__car-pic"><?= car_photo($b['car']) ?></span>
            <span class="wc__car-text">
              <span class="wc__car-top"><small><?= icon('car') ?>Current vehicle</small><?= status_chip($b['status']) ?></span>
              <b><?= h($b['reference']) ?></b>
              <em><?= h($b['car']) ?></em>
            </span>
          </a>
        <?php endif; ?>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <p class="tbl__empty" data-filter-empty hidden>No car washes match.</p>
</section>

<!-- Add car wash -->
<dialog class="adm-dialog" id="add-wash" aria-labelledby="add-wash-title">
  <form method="dialog" class="adm-dialog__box" data-demo-form>
    <header class="adm-dialog__head">
      <h2 id="add-wash-title" data-f="title">Add a partner car wash</h2>
      <button type="submit" value="close" class="adm-dialog__x" aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Car wash name</span><input class="input" name="name" placeholder="Kigali Shine Auto Spa"></label>
      <label class="adm-field"><span>Area</span><input class="input" name="area" placeholder="Kimihurura"></label>
      <label class="adm-field"><span>Contact person</span><input class="input" name="contact_name" placeholder="Full name"></label>
      <label class="adm-field"><span>Phone number</span><input class="input" type="tel" name="phone" placeholder="078 123 4567"></label>
      <label class="adm-field adm-field--full"><span>Address</span><input class="input" name="address" placeholder="Kimihurura, Kigali"></label>
      <label class="adm-field"><span>Cost per wash <em>(RWF, what they charge us)</em></span><input class="input" type="number" name="base_cost" min="0" step="500" placeholder="6000"></label>
      <label class="adm-field"><span>Status</span><select class="input" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></label>
    </div>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg">Cancel</button>
      <button type="button" class="btn-sm btn-sm--accent btn-sm--lg" data-demo-btn data-f-done data-done="Car wash added."><span data-f="action">Add car wash</span></button>
    </footer>
  </form>
</dialog>
