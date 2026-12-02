<?php
/*
 * Drivers: quick numbers, filter tabs (availability / waiting for verification), search,
 * one card per driver, and an "Add driver" form in a dialog.
 * Fields follow users + driver_profiles in the backend schema. DESIGN ONLY: the backend has no
 * driver endpoints yet (the partner will add them); nothing here is saved.
 */
$drivers = sample_drivers();
$today = '2026-12-02';
$count = fn (string $a) => count(array_filter($drivers, fn ($d) => $d['availability'] === $a && $d['verified']));
$pending = array_filter($drivers, fn ($d) => !$d['verified']);
$rated = array_filter($drivers, fn ($d) => $d['jobs'] > 0);
$avg = $rated ? array_sum(array_column($rated, 'rating')) / count($rated) : 0;
$tabs = ['all' => ['All', count($drivers)], 'available' => ['Available', $count('available')], 'busy' => ['On a job', $count('busy')],
         'offline' => ['Offline', $count('offline')], 'pending' => ['To verify', count($pending)]];
?>
<div class="stats stats--4">
  <article class="stat"><p class="stat__value"><?= count($drivers) ?></p><p class="stat__label">Drivers in total</p></article>
  <article class="stat"><p class="stat__value"><?= $count('available') ?></p><p class="stat__label">Available right now</p></article>
  <article class="stat"><p class="stat__value"><?= $count('busy') ?></p><p class="stat__label">On a job right now</p></article>
  <article class="stat"><p class="stat__value"><?= number_format($avg, 1) ?></p><p class="stat__label">Average rating</p></article>
</div>

<div class="adm-toolbar">
  <div class="tabs" role="tablist" aria-label="Filter drivers" data-filter-tabs>
    <?php foreach ($tabs as $key => [$label, $n]): ?>
      <button type="button" role="tab" class="tabs__tab<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= h($label) ?><em><?= $n ?></em></button>
    <?php endforeach; ?>
  </div>
  <div class="adm-toolbar__right">
    <label class="adm-search adm-search--inline">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Name, phone or area" aria-label="Search drivers" data-filter-search>
    </label>
    <button type="button" class="btn-sm btn-sm--dark btn-sm--lg" data-dialog-open="add-driver"><?= icon('plus') ?>Add driver</button>
  </div>
</div>

<section class="dgrid" data-filter-table data-sorts='[{"l": "Name A\u2013Z", "k": "name", "d": "asc"}, {"l": "Highest rating", "k": "rating", "d": "desc"}, {"l": "Most jobs", "k": "jobs", "d": "desc"}, {"l": "Licence expires first", "k": "licence", "d": "asc"}]'>
  <?php foreach ($drivers as $d):
      $job = sample_driver_job($d['id']);
      $daysLeft = (int) floor((strtotime($d['license_expiry']) - strtotime($today)) / 86400);
      $stage = $d['verified'] ? $d['availability'] : 'pending'; ?>
    <article class="dcard<?= $d['verified'] ? '' : ' dcard--pending' ?>" data-filter-item data-s-name="<?= h($d['name']) ?>" data-s-rating="<?= $d['rating'] ?>" data-s-jobs="<?= $d['jobs'] ?>" data-s-licence="<?= h($d['license_expiry']) ?>" data-stage="<?= h($stage) ?>"
             data-text="<?= h(strtolower($d['name'] . ' ' . $d['phone'] . ' ' . $d['area'])) ?>">
      <header class="dcard__head">
        <span class="adm-avatar adm-avatar--lg<?= $d['availability'] === 'available' && $d['verified'] ? '' : ' adm-avatar--soft' ?>"><?= h(initials($d['name'])) ?></span>
        <div class="dcard__who">
          <h2><?= h($d['name']) ?></h2>
          <p><?= h($d['phone']) ?></p>
        </div>
        <?= $d['verified'] ? availability_chip($d['availability']) : '<span class="chip chip--assigned"><i></i>To verify</span>' ?>
      </header>

      <dl class="dcard__facts">
        <div><dt>Rating</dt><dd><?= $d['jobs'] ? icon('star') . number_format($d['rating'], 1) : '<span class="tbl__none">New</span>' ?></dd></div>
        <div><dt>Jobs</dt><dd><?= $d['jobs'] ?></dd></div>
        <div><dt>Area</dt><dd><?= h($d['area']) ?></dd></div>
      </dl>

      <p class="dcard__line"><?= icon('shield-check') ?>Licence <?= h($d['license']) ?>
        <?php if ($daysLeft <= 60): ?><span class="dcard__warn">expires <?= h(date('j M', strtotime($d['license_expiry']))) ?></span><?php endif; ?>
      </p>

      <?php if (!$d['verified']): ?>
        <p class="dcard__job dcard__job--pending">Joined <?= h(date('j M', strtotime($d['joined']))) ?>. Check the licence and national ID before the first job.</p>
        <div class="dcard__actions" data-demo-form>
          <button type="button" class="btn-sm btn-sm--accent" data-demo-btn>Verify driver</button>
          <button type="button" class="btn-sm" data-demo-btn>View documents</button>
          <p class="demo-note" data-demo-note hidden>Design preview: nothing was saved.</p>
        </div>
      <?php elseif ($job): ?>
        <a class="dcard__job" href="<?= admin_url('booking', ['id' => $job['id']]) ?>">
          <span><small>Current job</small><b><?= h($job['reference']) ?> · <?= h($job['customer']) ?></b></span>
          <?= status_chip($job['status']) ?>
        </a>
      <?php else: ?>
        <p class="dcard__job dcard__job--idle"><?= $d['availability'] === 'available' ? 'Free for the next booking' : 'Not on shift' ?></p>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <p class="tbl__empty" data-filter-empty hidden>No drivers match.</p>
</section>

<!-- Add driver (design only) -->
<dialog class="adm-dialog" id="add-driver" aria-labelledby="add-driver-title">
  <form method="dialog" class="adm-dialog__box" data-demo-form>
    <header class="adm-dialog__head">
      <h2 id="add-driver-title">Add a driver</h2>
      <button type="submit" value="close" class="adm-dialog__x" aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Full name</span><input class="input" placeholder="Jean Habimana"></label>
      <label class="adm-field"><span>Phone number</span><input class="input" type="tel" placeholder="078 123 4567"></label>
      <label class="adm-field"><span>Email <em>(optional)</em></span><input class="input" type="email" placeholder="name@example.com"></label>
      <label class="adm-field"><span>National ID</span><input class="input" placeholder="1 1990 8 0012345 1 22"></label>
      <label class="adm-field"><span>Driving licence number</span><input class="input" placeholder="RW-DL-000000"></label>
      <label class="adm-field"><span>Licence expiry</span><input class="input" type="date"></label>
    </div>
    <p class="adm-dialog__hint">The driver gets a text message with a link to set their password and install the driver app.</p>
    <footer class="adm-dialog__foot">
      <p class="demo-note" data-demo-note hidden>Design preview: nothing was saved.</p>
      <button type="submit" value="close" class="btn-sm btn-sm--lg">Cancel</button>
      <button type="button" class="btn-sm btn-sm--accent btn-sm--lg" data-demo-btn>Add driver</button>
    </footer>
  </form>
</dialog>
