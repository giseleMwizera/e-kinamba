<?php
/*
 * Drivers: quick numbers, filter tabs (availability / waiting for verification), search,
 * a table of drivers (search, Filter, Sort, Export), and an "Add driver" form in a dialog.
 * Fields follow users + driver_profiles. List: GET /api/drivers (admin_drivers()).
 * Buttons post to actions.php (PHP calls the API):
 *   Add driver → driver_add (the API makes a temporary password, shown once here and emailed if they have an email;
 *   the driver can keep it or change it in the driver app) · Verify → driver_verify ·
 *   New password → driver_password · Suspend / Reactivate → user_status.
 */
['rows' => $drivers, 'error' => $loadError] = admin_drivers();
$csrf = auth_csrf_token();
$today = API_CONNECTED ? date('Y-m-d') : '2026-12-02';
$count = fn (string $a) => count(array_filter($drivers, fn ($d) => $d['availability'] === $a && $d['is_verified']));
$pending = array_filter($drivers, fn ($d) => !$d['is_verified'] && $d['status'] !== 'suspended');
$rated = array_filter($drivers, fn ($d) => $d['total_jobs'] > 0);
$avg = $rated ? array_sum(array_column($rated, 'rating')) / count($rated) : 0;
$tabs = ['all' => ['All', count($drivers)], 'available' => ['Available', $count('available')], 'busy' => ['On a job', $count('busy')],
         'offline' => ['Offline', $count('offline')], 'pending' => ['To verify', count($pending)],
         'suspended' => ['Suspended', count(array_filter($drivers, fn ($d) => $d['status'] === 'suspended'))]];
?>
<?php if ($loadError): ?><p class="flash flash--error" role="alert"><?= h($loadError) ?></p><?php endif; ?>
<?= admin_flash_box(admin_flash()) ?>
<div class="stats stats--4">
  <article class="stat"><span class="stat__icon"><?= icon('steering-wheel') ?></span><p class="stat__value"><?= count($drivers) ?></p><p class="stat__label">Drivers in total</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('check') ?></span><p class="stat__value"><?= $count('available') ?></p><p class="stat__label">Available right now</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('route') ?></span><p class="stat__value"><?= $count('busy') ?></p><p class="stat__label">On a job right now</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('star') ?></span><p class="stat__value"><?= number_format($avg, 1) ?></p><p class="stat__label">Average rating</p></article>
</div>

<section class="tcard">
  <div class="tcard__bar">
    <label class="adm-search adm-search--box">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Name, phone or licence" aria-label="Search drivers" data-filter-search>
    </label>
    <div class="tabs" role="tablist" aria-label="Filter drivers" data-filter-tabs>
      <?php foreach ($tabs as $key => [$label, $n]): ?>
        <button type="button" role="tab" class="tabs__tab<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= h($label) ?><em><?= $n ?></em></button>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn-sm btn-sm--dark btn-sm--lg" data-dialog-open="add-driver"><?= icon('plus') ?>Add driver</button>
  </div>
  <div class="table-wrap">
    <table class="tbl" data-filter-table data-sorts='[{"l": "Name A–Z", "k": "name", "d": "asc"}, {"l": "Highest rating", "k": "rating", "d": "desc"}, {"l": "Most jobs", "k": "jobs", "d": "desc"}, {"l": "Licence expires first", "k": "licence", "d": "asc"}]'>
      <thead>
        <tr><th>Driver</th><th>Rating</th><th class="num">Jobs</th><th>Licence</th><th>Status</th><th>Current job</th><th><span class="sr-only">Actions</span></th></tr>
      </thead>
      <tbody>
        <?php foreach ($drivers as $d):
            $job = $d['job'];
            $expiry = $d['license_expiry'] ?: null;
            $daysLeft = $expiry ? (int) floor((strtotime($expiry) - strtotime($today)) / 86400) : 9999;
            $expiryText = $expiry ? date('j M Y', strtotime($expiry)) : '—';
            $suspended = $d['status'] === 'suspended';
            $stage = $suspended ? 'suspended' : ($d['is_verified'] ? $d['availability'] : 'pending');
            $docs = json_encode(['id' => $d['id'], 'name' => $d['full_name'], 'license' => $d['license_number'] !== '' ? $d['license_number'] : 'Not given',
                                 'expiry' => $expiryText, 'days' => $daysLeft, 'nid' => $d['national_id'] !== '' ? $d['national_id'] : 'Not given',
                                 'verified' => $d['is_verified']]); ?>
          <tr id="<?= row_id('driver', $d['id']) ?>" data-s-name="<?= h($d['full_name']) ?>" data-s-rating="<?= $d['rating'] ?>" data-s-jobs="<?= $d['total_jobs'] ?>" data-s-licence="<?= h((string) $expiry) ?>" data-stage="<?= h($stage) ?>"
              data-text="<?= h(strtolower($d['full_name'] . ' ' . $d['phone'] . ' ' . $d['license_number'])) ?>">
            <td><span class="tbl__person"><span class="adm-avatar adm-avatar--xs"><?= h(initials($d['full_name'])) ?></span><span><?= h($d['full_name']) ?><small><?= h($d['phone']) ?></small></span></span></td>
            <td><?= $d['total_jobs'] ? '<span class="tbl__rating">' . icon('star') . number_format($d['rating'], 1) . '</span>' : '<span class="tbl__none">New</span>' ?></td>
            <td class="num"><?= $d['total_jobs'] ?></td>
            <td><?= $d['license_number'] !== '' ? h($d['license_number']) : '<span class="tbl__none">Not given</span>' ?><?php if ($expiry): ?><small<?= $daysLeft <= 60 ? ' class="tbl__warn"' : '' ?>><?= $daysLeft <= 60 ? 'Expires ' : 'Until ' ?><?= h($expiryText) ?></small><?php endif; ?></td>
            <td><?= $suspended ? '<span class="chip chip--cancelled"><i></i>Suspended</span>'
                : ($d['is_verified'] ? availability_chip($d['availability']) : '<span class="chip chip--assigned"><i></i>To verify</span>') ?></td>
            <td>
              <?php if ($job): ?>
                <a class="tbl__ref" href="<?= admin_url('booking', ['id' => $job['id']]) ?>"><?= h($job['reference']) ?></a><small><?= h(ADMIN_STATUSES[$job['status']]['label']) ?><?= $job['customer'] !== '' ? ' · ' . h($job['customer']) : '' ?></small>
              <?php elseif (!$d['is_verified']): ?>
                <span class="tbl__none">Joined <?= h(date('j M', strtotime($d['created_at']))) ?></span>
              <?php else: ?>
                <span class="tbl__none"><?= $d['availability'] === 'available' ? 'Free for the next booking' : 'Not on shift' ?></span>
              <?php endif; ?>
            </td>
            <td>
              <span class="tbl__actions">
                <?php if (!$d['is_verified'] && !$suspended): ?>
                  <button type="button" class="tbl__icon" data-docs="<?= h($docs) ?>" aria-label="Verify <?= h($d['full_name']) ?>" data-tip="Verify driver" data-tip-pos="left"><?= icon('shield-check') ?></button>
                <?php endif; ?>
                <a class="tbl__icon" href="tel:<?= h(preg_replace('/[^\d+]/', '', $d['phone'])) ?>" data-no-spa aria-label="Call <?= h($d['full_name']) ?>" data-tip="Call this driver" data-tip-pos="left"><?= icon('phone') ?></a>
                <button type="button" class="tbl__icon" data-docs="<?= h($docs) ?>" aria-label="View documents of <?= h($d['full_name']) ?>" data-tip="View documents" data-tip-pos="left"><?= icon('eye') ?></button>
                <?php if (!$suspended): ?>
                  <button type="button" class="tbl__icon" data-fill-dialog="driver-password" data-fill="<?= h(json_encode(['driver_id' => $d['id'], 'name' => $d['full_name']], JSON_UNESCAPED_UNICODE)) ?>" aria-label="New password for <?= h($d['full_name']) ?>" data-tip="New password" data-tip-pos="left"><?= icon('lock') ?></button>
                <?php endif; ?>
                <button type="button" class="tbl__icon" data-fill-dialog="account-status" data-fill="<?= h(json_encode([
                    'title' => ($suspended ? 'Reactivate ' : 'Suspend ') . $d['full_name'] . '?', 'name' => $d['full_name'],
                    'initials' => initials($d['full_name']), 'contact' => $d['phone'],
                    'text' => $suspended ? 'They can sign in to the driver app and get jobs again.'
                        : 'They are signed out of the driver app at once and get no new jobs until you reactivate them. A job they are on now is not taken away: reassign it on the booking if needed.',
                    'ask_reason' => !$suspended, 'danger' => !$suspended, 'button' => $suspended ? 'Reactivate' : 'Suspend',
                    'user_id' => $d['id'], 'status' => $suspended ? 'active' : 'suspended', 'back' => 'drivers',
                ], JSON_UNESCAPED_UNICODE)) ?>" aria-label="<?= $suspended ? 'Reactivate' : 'Suspend' ?> <?= h($d['full_name']) ?>" data-tip="<?= $suspended ? 'Reactivate' : 'Suspend' ?>" data-tip-pos="left"><?= icon($suspended ? 'check' : 'close') ?></button>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p class="tbl__empty" data-filter-empty hidden>No drivers match.</p>
  </div>
</section>

<!-- Add driver -->
<dialog class="adm-dialog" id="add-driver" aria-labelledby="add-driver-title">
  <form method="post" action="actions.php" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="driver_add">
    <header class="adm-dialog__head">
      <h2 id="add-driver-title">Add a driver</h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Full name</span><input class="input" name="full_name" required maxlength="150" placeholder="Jean Habimana"></label>
      <label class="adm-field"><span>Phone number <em>(they sign in with it)</em></span><input class="input" type="tel" name="phone" required maxlength="20" placeholder="078 123 4567"></label>
      <label class="adm-field"><span>Email <em>(optional: the password is emailed too)</em></span><input class="input" type="email" name="email" maxlength="190" placeholder="name@example.com"></label>
      <label class="adm-field"><span>National ID <em>(optional)</em></span><input class="input" name="national_id" maxlength="40" placeholder="1 1990 8 0012345 1 22"></label>
      <label class="adm-field"><span>Driving licence number</span><input class="input" name="license_number" required maxlength="60" placeholder="RW-DL-000000"></label>
      <label class="adm-field"><span>Licence expiry <em>(optional)</em></span><input class="input" type="date" name="license_expiry"></label>
    </div>
    <p class="adm-dialog__hint">E-KINAMBA makes a temporary password and shows it to you once: give it to the driver with their phone number. They can keep it or change it in the driver app (Profile › Change password). New drivers get jobs after you verify their documents.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Cancel</button>
      <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg">Add driver</button>
    </footer>
  </form>
</dialog>

<!-- Driver documents: filled from the row's data-docs (admin.js) -->
<dialog class="adm-dialog" id="driver-docs" aria-labelledby="docs-title">
  <form method="post" action="actions.php" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="driver_verify">
    <input type="hidden" name="driver_id" value="">
    <header class="adm-dialog__head">
      <h2 id="docs-title">Documents · <span data-doc="name"></span></h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="docs">
      <article class="docs__card">
        <div class="docs__pic"><?= icon('id-card') ?><span>Driving licence</span></div>
        <dl class="docs__facts">
          <div><dt>Licence number</dt><dd data-doc="license"></dd></div>
          <div><dt>Expiry</dt><dd><span data-doc="expiry"></span> <span class="chip chip--done" data-doc-warn><i></i>Valid</span></dd></div>
        </dl>
      </article>
      <article class="docs__card">
        <div class="docs__pic"><?= icon('id-card') ?><span>National ID</span></div>
        <dl class="docs__facts">
          <div><dt>ID number</dt><dd data-doc="nid"></dd></div>
          <div><dt>Issued by</dt><dd>NIDA Rwanda</dd></div>
        </dl>
      </article>
    </div>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Close</button>
      <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg" data-doc-verify><?= icon('shield-check') ?>Verify driver</button>
    </footer>
  </form>
</dialog>

<!-- New temporary password for a driver who forgot theirs -->
<dialog class="adm-dialog adm-dialog--sm" id="driver-password" aria-labelledby="driver-pw-title">
  <form method="post" action="actions.php" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="driver_password">
    <input type="hidden" name="driver_id" value="">
    <header class="adm-dialog__head">
      <h2 id="driver-pw-title">New password · <span data-f="name"></span></h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <p class="panel__text">E-KINAMBA makes a new temporary password and shows it to you once. Their current password stops working and they are signed out of the driver app. They can keep the new one or change it in the app.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Cancel</button>
      <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg"><?= icon('lock') ?>Make a new password</button>
    </footer>
  </form>
</dialog>
<?php require __DIR__ . '/../partials/account-dialog.php'; ?>
