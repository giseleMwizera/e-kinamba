<?php
/*
 * Car washes (partners): quick numbers, filter tabs, search, one card per partner, Add dialog.
 * Fields follow the car_washes table (name, contact, phone, address, lat/lng, base_cost, rating,
 * status). List: GET /api/car-washes (admin_car_washes()), with jobs_done and cars_now counted by the API.
 * The bookings list is only used for the "current vehicle" box. Add, edit and activate post to actions.php
 * (POST / PATCH /api/car-washes). Location: picked on a map in the Add / Edit dialog (search, street +
 * house number, or pin), which fills lat / lng and the address.
 * "Area" is the first part of the address (no area column in the backend).
 */
['rows' => $washes, 'error' => $loadError] = admin_car_washes();
$bookings = admin_bookings()['rows'];
$flash = admin_flash();
$csrf = auth_csrf_token();
$active = array_filter($washes, fn ($w) => $w['status'] === 'active');
$tabs = ['all' => ['All', count($washes)], 'active' => ['Active', count($active)], 'inactive' => ['Inactive', count($washes) - count($active)]];
$inWash = ['collected', 'in_transit', 'washing', 'inspected', 'ready_for_delivery'];
$avgCost = $active ? array_sum(array_column($active, 'base_cost')) / count($active) : 0;
$cheapest = min(array_column(admin_packages(), 'price') ?: [0]);
?>
<?php if ($loadError): ?><p class="flash flash--error" role="alert"><?= h($loadError) ?></p><?php endif; ?>
<?php if ($flash): ?><p class="flash<?= $flash['type'] === 'error' ? ' flash--error' : '' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= h($flash['text']) ?></p><?php endif; ?>
<div class="stats stats--4">
  <article class="stat"><span class="stat__icon"><?= icon('car-wash') ?></span><p class="stat__value"><?= count($washes) ?></p><p class="stat__label">Partner car washes</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('shield-check') ?></span><p class="stat__value"><?= count($active) ?></p><p class="stat__label">Active partners</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('car-solid') ?></span><p class="stat__value"><?= API_CONNECTED ? array_sum(array_column($washes, 'cars_now')) : count(array_filter($bookings, fn ($b) => in_array($b['status'], $inWash, true))) ?></p><p class="stat__label">Cars at a car wash now</p></article>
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
    <button type="button" class="btn-sm btn-sm--dark btn-sm--lg" data-fill-dialog="add-wash" data-fill='{"title": "Add a partner car wash", "button": "Add car wash", "wash_id": "", "lat": "", "lng": ""}'><?= icon('plus') ?>Add car wash</button>
  </div>
</div>

<section class="dgrid" data-filter-table data-cols="<?= h(json_encode(['Car wash', 'Area', 'Address', 'Contact', 'Phone', 'Cost per wash (RWF)', 'Rating', 'Washes done', 'Status', 'Car there now'])) ?>" data-sorts='[{"l": "Name A\u2013Z", "k": "name", "d": "asc"}, {"l": "Highest rating", "k": "rating", "d": "desc"}, {"l": "Lowest cost per wash", "k": "cost", "d": "asc"}, {"l": "Most washes", "k": "done", "d": "desc"}]'>
  <?php foreach ($washes as $w):
      $mine = array_filter($bookings, fn ($b) => $b['car_wash'] === $w['name']);
      $now = array_filter($mine, fn ($b) => in_array($b['status'], $inWash, true));
      // Counts from the API (by car wash id); design mode has no API numbers, so count the sample bookings.
      $doneCount = $w['jobs_done'] ?? count(array_filter($mine, fn ($b) => ADMIN_STATUSES[$b['status']]['stage'] === 'done'));
      $carsNow = $w['cars_now'] ?? count($now);
      $isNew = (float) $w['rating'] <= 0;
      $off = $w['status'] !== 'active';
      // Fills the Add/Edit dialog. Key "button" = the save button's label (not "action": that is the form's hidden field).
      $editFill = json_encode(['title' => 'Edit ' . $w['name'], 'button' => 'Save changes', 'wash_id' => (int) $w['id'], 'name' => $w['name'],
          'contact_name' => $w['contact_name'], 'phone' => $w['phone'], 'address' => $w['address'], 'base_cost' => (int) $w['base_cost'],
          'status' => $w['status'], 'lat' => $w['lat'] ?? '', 'lng' => $w['lng'] ?? ''], JSON_UNESCAPED_UNICODE); ?>
    <article class="wcard wc<?= $off ? ' wcard--off' : '' ?>" data-filter-item data-s-name="<?= h($w['name']) ?>" data-s-rating="<?= $w['rating'] ?>" data-s-cost="<?= (int) $w['base_cost'] ?>" data-s-done="<?= $doneCount ?>" data-stage="<?= h($w['status']) ?>"
             data-text="<?= h(strtolower($w['name'] . ' ' . $w['area'] . ' ' . $w['contact_name'])) ?>"
             data-row="<?= h(json_encode([$w['name'], $w['area'], $w['address'], $w['contact_name'], $w['phone'], (int) $w['base_cost'], $isNew ? 'New' : number_format($w['rating'], 1), $doneCount, $off ? 'Inactive' : 'Active',
                 $now ? reset($now)['reference'] . ' · ' . reset($now)['car'] . ' · ' . ADMIN_STATUSES[reset($now)['status']]['label'] : ''])) ?>">
      <!-- Logo tile, name and area, status -->
      <header class="wc__head">
        <span class="wc__logo"><?= icon('car-wash') ?></span>
        <div class="wc__who">
          <h2><?= h($w['name']) ?></h2>
          <p><?= icon('map-pin') ?><?= $w['area'] !== '' ? h($w['area']) : '—' ?></p>
        </div>
        <span class="chip chip--<?= $off ? 'muted' : 'done' ?>"><i></i><?= $off ? 'Inactive' : 'Active' ?></span>
      </header>

      <!-- Three numbers split by thin lines -->
      <dl class="wc__stats">
        <div><dt>Cost / wash</dt><dd><?= rwf($w['base_cost']) ?><small>RWF</small></dd></div>
        <div><dt>Rating</dt><dd><?= $isNew ? 'New' : number_format($w['rating'], 1) . icon('star', 'wc__star') ?></dd></div>
        <div><dt>Washes done</dt><dd><?= $doneCount ?></dd></div>
      </dl>

      <!-- Contact and location -->
      <div class="wc__block">
        <p class="wc__label"><?= icon('user') ?>Contact &amp; location</p>
        <ul class="wcard__lines wc__lines">
          <li><?= icon('phone') ?><span><?= h($w['contact_name'] !== '' ? $w['contact_name'] : 'No contact yet') ?><?php if ($w['phone'] !== ''): ?> · <a href="tel:<?= h(preg_replace('/[^\d+]/', '', $w['phone'])) ?>"><?= h($w['phone']) ?></a><?php endif; ?></span></li>
          <li><?= icon('map-pin') ?><span><?= h($w['address'] !== '' ? $w['address'] : 'No address yet') ?><?php if ($w['lat'] !== null && $w['lng'] !== null): ?><i class="wc__sep"></i><a class="wc__map" href="https://www.google.com/maps?q=<?= $w['lat'] ?>,<?= $w['lng'] ?>" target="_blank" rel="noopener">Map<?= icon('arrow-up-right') ?></a><?php endif; ?></span></li>
        </ul>
      </div>

      <?php if ($off): ?>
        <!-- Inactive: two large buttons -->
        <form class="wc__actions" method="post" action="actions.php">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <input type="hidden" name="action" value="wash_state">
          <input type="hidden" name="wash_id" value="<?= (int) $w['id'] ?>">
          <button type="submit" name="status" value="active" class="wc__btn wc__btn--accent"><?= icon('play') ?>Activate</button>
          <button type="button" class="wc__btn" data-fill-dialog="add-wash" data-fill="<?= h($editFill) ?>"><?= icon('pencil') ?>Edit details</button>
        </form>
      <?php else: ?>
        <!-- What E-KINAMBA keeps from a Basic Wash, and how many cars are there now -->
        <div class="wc__money">
          <?= icon('tag', 'wc__money-icon') ?>
          <p><small>Basic wash difference</small><b><?= rwf($cheapest - $w['base_cost']) ?> RWF</b></p>
          <span class="wc__pill<?= $carsNow ? '' : ' wc__pill--idle' ?>"><?= icon('car-solid') ?><?= $carsNow ? $carsNow . ' car' . ($carsNow > 1 ? 's' : '') . ' currently' : 'No cars now' ?></span>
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

        <!-- Active: edit, or pause (not offered for new bookings until activated again) -->
        <form class="wc__actions" method="post" action="actions.php">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <input type="hidden" name="action" value="wash_state">
          <input type="hidden" name="wash_id" value="<?= (int) $w['id'] ?>">
          <button type="button" class="wc__btn" data-fill-dialog="add-wash" data-fill="<?= h($editFill) ?>"><?= icon('pencil') ?>Edit details</button>
          <button type="submit" name="status" value="inactive" class="wc__btn"><?= icon('pause') ?>Pause</button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <p class="tbl__empty" data-filter-empty hidden>No car washes match.</p>
</section>

<!-- Add car wash -->
<dialog class="adm-dialog adm-dialog--map" id="add-wash" aria-labelledby="add-wash-title">
  <form method="post" action="actions.php" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="wash_save">
    <input type="hidden" name="wash_id" value="">
    <header class="adm-dialog__head">
      <h2 id="add-wash-title" data-f="title">Add a partner car wash</h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Car wash name</span><input class="input" name="name" placeholder="Kigali Shine Auto Spa" required maxlength="150"></label>
      <label class="adm-field"><span>Contact person</span><input class="input" name="contact_name" placeholder="Full name" maxlength="120"></label>
      <label class="adm-field"><span>Phone number</span><input class="input" type="tel" name="phone" placeholder="078 123 4567"></label>
      <label class="adm-field"><span>Cost per wash <em>(RWF, what they charge us)</em></span><input class="input" type="number" name="base_cost" min="0" step="500" placeholder="6000"></label>
      <label class="adm-field"><span>Status</span><select class="input" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></label>

      <?php /* Location: search a place, type street + house number, or click / drag the pin. The pin fills
               lat / lng (hidden) and the address (still editable). Map and search: OpenStreetMap (Leaflet in
               assets/vendor, loaded by admin.js when this dialog opens; search by Nominatim). */ ?>
      <fieldset class="locpick adm-field--full" data-map-picker>
        <legend>Location</legend>
        <div class="locpick__row">
          <input class="input" type="search" data-loc-q placeholder="Search a place, e.g. Kimihurura or the car wash's name" aria-label="Search a place">
          <button type="button" class="btn-sm btn-sm--lg" data-loc-search><?= icon('search') ?>Search</button>
        </div>
        <ul class="locpick__results" data-loc-results hidden></ul>
        <div class="locpick__row locpick__row--street">
          <input class="input" data-loc-street placeholder="Street, e.g. KG 9 Ave" aria-label="Street">
          <input class="input" data-loc-house placeholder="House no." aria-label="House number" maxlength="12">
          <button type="button" class="btn-sm btn-sm--lg" data-loc-find>Find</button>
        </div>
        <div class="locpick__map" data-loc-map role="application" aria-label="Map: click to place the pin, drag it to adjust"></div>
        <p class="locpick__status" data-loc-status aria-live="polite">Search, type the street, or click the map to place the pin.</p>
        <input type="hidden" name="lat" value="">
        <input type="hidden" name="lng" value="">
      </fieldset>
      <label class="adm-field adm-field--full"><span>Address <em>(filled from the pin, area first; you can edit it)</em></span><input class="input" name="address" placeholder="Kimihurura, KG 9 Ave No. 12, Kigali" maxlength="255"></label>
    </div>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Cancel</button>
      <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg"><span data-f="button">Add car wash</span></button>
    </footer>
  </form>
</dialog>
