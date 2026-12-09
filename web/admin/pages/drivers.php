<?php
/*
 * Drivers: quick numbers, filter tabs (availability / waiting for verification), search,
 * a table of drivers (search, Filter, Sort, Export), and an "Add driver" form in a dialog.
 * Fields follow users + driver_profiles. List: GET /api/drivers (admin_drivers()).
 * Buttons post to actions.php (PHP calls the API):
 *   Add driver → driver_add (with the passport photo; the API makes a temporary password, shown once here and
 *   emailed if they have an email; the driver can keep it or change it in the driver app) · Edit → driver_edit ·
 *   Verify (in the driver's details; needs a photo) → driver_verify · New password → driver_password ·
 *   Suspend / Reactivate → user_status.
 * Photos come through driver-photo.php (admins only), never as public files.
 */
['rows' => $drivers, 'error' => $loadError] = admin_drivers();
$csrf = auth_csrf_token();
$today = API_CONNECTED ? date('Y-m-d') : '2026-12-02';
$expiredOf = fn (array $d): bool => !($d['license_expiry'] ?? null) || $d['license_expiry'] < $today;   // no valid licence = no jobs
$count = fn (string $a) => count(array_filter($drivers, fn ($d) => $d['availability'] === $a && $d['is_verified'] && !$expiredOf($d)));
$pending = array_filter($drivers, fn ($d) => !$d['is_verified'] && $d['status'] !== 'suspended');
$rated = array_filter($drivers, fn ($d) => $d['total_jobs'] > 0);
$avg = $rated ? array_sum(array_column($rated, 'rating')) / count($rated) : 0;
$photoUrl = fn (array $d): string => $d['has_photo'] ?? false ? 'driver-photo.php?id=' . $d['id'] . '&v=' . $d['photo_version'] : '';
$when = fn (?string $t): string => $t ? date('j M Y, H:i', strtotime($t)) : 'Never';
$tabs = ['all' => ['All', count($drivers)], 'available' => ['Available', $count('available')], 'busy' => ['On a job', $count('busy')],
         'offline' => ['Offline', $count('offline')], 'pending' => ['To verify', count($pending)],
         'expired' => ['Licence expired', count(array_filter($drivers, fn ($d) => $d['status'] !== 'suspended' && $d['is_verified'] && $expiredOf($d)))],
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
            $expired = $expiredOf($d);
            $stage = $suspended ? 'suspended' : (!$d['is_verified'] ? 'pending' : ($expired ? 'expired' : $d['availability']));
            $photo = $photoUrl($d);
            $nid = $d['national_id'];
            $statusChip = match (true) {
                $suspended => ['chip chip--cancelled', 'Suspended'],
                !$d['is_verified'] => ['chip chip--assigned', 'To verify'],
                $expired => ['chip chip--cancelled', 'Licence expired'],
                $d['availability'] === 'available' => ['chip chip--done', 'Available'],
                $d['availability'] === 'busy' => ['chip chip--assigned', 'On a job'],
                default => ['chip chip--muted', 'Offline'],
            };
            $view = json_encode([
                'driver_id' => $d['id'], 'name' => $d['full_name'], 'initials' => initials($d['full_name']),
                'photo_url' => $photo, 'no_photo' => $photo === '',
                'phone' => $d['phone'], 'email' => $d['email'] ?: 'Not given',
                'license' => $d['license_number'] !== '' ? $d['license_number'] : 'Not given',
                'expiry' => $expiry ? $expiryText : 'Not given',
                'expiry_cls' => $expiry ? 'chip chip--' . ($daysLeft < 0 ? 'cancelled' : ($daysLeft <= 60 ? 'assigned' : 'done')) : 'chip chip--muted',
                'expiry_text' => $expiry ? ($daysLeft < 0 ? 'Expired' : ($daysLeft <= 60 ? 'Expires soon' : 'Valid')) : 'No date',
                'nid' => strlen($nid) === 16 ? implode(' ', [$nid[0], substr($nid, 1, 4), $nid[5], substr($nid, 6, 7), $nid[13], substr($nid, 14)]) : ($nid !== '' ? $nid : 'Not given'),
                'status_cls' => $statusChip[0], 'status_text' => $statusChip[1],
                'rating' => $d['total_jobs'] ? number_format($d['rating'], 1) . ' / 5' : 'No ratings yet',
                'jobs' => (string) $d['total_jobs'],
                'job' => $job ? $job['reference'] . ' · ' . ADMIN_STATUSES[$job['status']]['label'] : 'None',
                'joined' => date('j M Y', strtotime($d['created_at'])), 'last' => $when($d['last_login_at'] ?? null),
                'can_verify' => !$d['is_verified'] && !$suspended && $photo !== '' && !$expired,
                'needs_photo' => !$d['is_verified'] && !$suspended && $photo === '',
                'is_expired' => $expired && !$suspended,
            ], JSON_UNESCAPED_UNICODE);
            $editData = json_encode([
                'driver_id' => $d['id'], 'name' => $d['full_name'], 'full_name' => $d['full_name'], 'phone' => $d['phone'],
                'email' => (string) ($d['email'] ?? ''), 'national_id' => $nid, 'license_number' => $d['license_number'],
                'license_expiry' => (string) ($expiry ?? ''), 'photo_url' => $photo, 'no_photo' => $photo === '',
            ], JSON_UNESCAPED_UNICODE); ?>
          <tr id="<?= row_id('driver', $d['id']) ?>" data-s-name="<?= h($d['full_name']) ?>" data-s-rating="<?= $d['rating'] ?>" data-s-jobs="<?= $d['total_jobs'] ?>" data-s-licence="<?= h((string) $expiry) ?>" data-stage="<?= h($stage) ?>"
              data-text="<?= h(strtolower($d['full_name'] . ' ' . $d['phone'] . ' ' . ($d['email'] ?? '') . ' ' . $d['license_number'] . ' ' . $nid)) ?>">
            <td><span class="tbl__person"><span class="adm-avatar adm-avatar--xs"><?= $photo !== '' ? '<img src="' . h($photo) . '" alt="" loading="lazy">' : h(initials($d['full_name'])) ?></span><span><?= h($d['full_name']) ?><small><?= h($d['phone']) ?></small></span></span></td>
            <td><?= $d['total_jobs'] ? '<span class="tbl__rating">' . icon('star') . number_format($d['rating'], 1) . '</span>' : '<span class="tbl__none">New</span>' ?></td>
            <td class="num"><?= $d['total_jobs'] ?></td>
            <td><?= $d['license_number'] !== '' ? h($d['license_number']) : '<span class="tbl__none">Not given</span>' ?><?php if ($expired): ?><small class="tbl__bad"><?= $expiry ? 'Expired ' . h($expiryText) : 'No expiry date' ?></small><?php elseif ($expiry): ?><small<?= $daysLeft <= 60 ? ' class="tbl__warn"' : '' ?>><?= $daysLeft <= 60 ? 'Expires ' : 'Until ' ?><?= h($expiryText) ?></small><?php endif; ?></td>
            <td><span class="<?= $statusChip[0] ?>"><i></i><?= h($statusChip[1]) ?></span></td>
            <td>
              <?php if ($job): ?>
                <a class="tbl__ref" href="<?= admin_url('booking', ['id' => $job['id']]) ?>"><?= h($job['reference']) ?></a><small><?= h(ADMIN_STATUSES[$job['status']]['label']) ?><?= $job['customer'] !== '' ? ' · ' . h($job['customer']) : '' ?></small>
              <?php elseif ($expired && !$suspended): ?>
                <span class="tbl__none">No jobs until the licence is renewed</span>
              <?php elseif (!$d['is_verified']): ?>
                <span class="tbl__none">Joined <?= h(date('j M', strtotime($d['created_at']))) ?></span>
              <?php else: ?>
                <span class="tbl__none"><?= $d['availability'] === 'available' ? 'Free for the next booking' : 'Not on shift' ?></span>
              <?php endif; ?>
            </td>
            <td>
              <span class="tbl__actions">
                <?php if (!$d['is_verified'] && !$suspended): ?>
                  <button type="button" class="tbl__icon" data-fill-dialog="driver-view" data-fill="<?= h($view) ?>" aria-label="Verify <?= h($d['full_name']) ?>" data-tip="Check and verify" data-tip-pos="left"><?= icon('shield-check') ?></button>
                <?php endif; ?>
                <a class="tbl__icon" href="tel:<?= h(preg_replace('/[^\d+]/', '', $d['phone'])) ?>" data-no-spa aria-label="Call <?= h($d['full_name']) ?>" data-tip="Call this driver" data-tip-pos="left"><?= icon('phone') ?></a>
                <button type="button" class="tbl__icon" data-fill-dialog="driver-view" data-fill="<?= h($view) ?>" aria-label="View <?= h($d['full_name']) ?>" data-tip="View details" data-tip-pos="left"><?= icon('eye') ?></button>
                <button type="button" class="tbl__icon" data-fill-dialog="driver-edit" data-fill="<?= h($editData) ?>" data-edit-driver="<?= (int) $d['id'] ?>" aria-label="Edit <?= h($d['full_name']) ?>" data-tip="Edit details" data-tip-pos="left"><?= icon('pencil') ?></button>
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

<?php
/** The driver fields, shared by Add and Edit. $edit: the photo may stay as it is. */
$driverFields = function (bool $edit): void { ?>
    <div class="photo-pick">
      <span class="photo-pick__frame">
        <img alt="Passport photo" hidden<?= $edit ? ' data-f-src="photo_url"' : '' ?>><?= icon('user') ?>
      </span>
      <div class="photo-pick__text">
        <strong>Passport photo</strong>
        <small>A clear photo of the driver's face, like on an ID. JPG, PNG or WebP, up to 5 MB.<?= $edit ? ' Leave it to keep the current one.' : '' ?></small>
        <label class="btn-sm photo-pick__btn"><?= icon('plus') ?><span><?= $edit ? 'Choose a new photo' : 'Choose a photo' ?></span>
          <input class="sr-only" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input<?= $edit ? '' : ' required' ?>>
        </label>
        <small class="photo-pick__name" data-photo-name></small>
      </div>
    </div>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Full name</span><input class="input" name="full_name" required maxlength="150" placeholder="e.g. Jean Habimana"></label>
      <label class="adm-field"><span>Phone number <em>(they sign in with it)</em></span><input class="input" type="tel" name="phone" required maxlength="20" placeholder="e.g. 078 123 4567"></label>
      <label class="adm-field"><span>National ID number</span><input class="input" name="national_id" required maxlength="24" inputmode="numeric" pattern="[0-9 ]{16,24}" title="The 16 digits of the national ID"></label>
      <label class="adm-field"><span>Driving licence number</span><input class="input" name="license_number" required maxlength="60"></label>
      <label class="adm-field"><span>Licence expiry <em>(must be a future date)</em></span><input class="input" type="date" name="license_expiry" required min="<?= h(date('Y-m-d', strtotime('+1 day'))) ?>"></label>
      <label class="adm-field"><span>Email <em>(optional<?= $edit ? '' : ': the password is emailed too' ?>)</em></span><input class="input" type="email" name="email" maxlength="190"></label>
    </div>
<?php }; ?>

<!-- Add driver -->
<dialog class="adm-dialog" id="add-driver" aria-labelledby="add-driver-title">
  <form method="post" action="actions.php" enctype="multipart/form-data" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="driver_add">
    <header class="adm-dialog__head">
      <h2 id="add-driver-title">Add a driver</h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <?php $driverFields(false); ?>
    <p class="adm-dialog__hint">E-KINAMBA makes a 4-digit temporary password and shows it to you once: give it to the driver with their phone number. They can keep it or change it in the driver app (Profile › Change password). New drivers get jobs after you check their details and verify them.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Cancel</button>
      <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg">Add driver</button>
    </footer>
  </form>
</dialog>

<!-- Edit driver: filled from the row's Edit button (data-fill) -->
<dialog class="adm-dialog" id="driver-edit" aria-labelledby="driver-edit-title">
  <form method="post" action="actions.php" enctype="multipart/form-data" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="driver_edit">
    <input type="hidden" name="driver_id" value="">
    <header class="adm-dialog__head">
      <h2 id="driver-edit-title">Edit · <span data-f="name"></span></h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <?php $driverFields(true); ?>
    <p class="adm-dialog__hint">If you change the phone number, the driver signs in with the new one from now on.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Cancel</button>
      <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg"><?= icon('check') ?>Save changes</button>
    </footer>
  </form>
</dialog>

<!-- Driver details: everything about the driver, filled from the row's View button. Verify is here. -->
<dialog class="adm-dialog" id="driver-view" aria-labelledby="driver-view-title">
  <form method="post" action="actions.php" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="driver_verify">
    <input type="hidden" name="driver_id" value="">
    <header class="adm-dialog__head">
      <h2 id="driver-view-title">Driver details</h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="dv">
      <div class="dv__who">
        <span class="dv__photo">
          <img alt="Passport photo" data-f-src="photo_url" hidden>
          <span class="dv__nophoto" data-f-show="no_photo"><?= icon('user') ?><small>No photo yet</small></span>
        </span>
        <div class="dv__id">
          <p class="dv__name" data-f="name"></p>
          <p class="dv__sub" data-f="phone"></p>
          <span class="chip" data-f-class="status_cls"><i></i><span data-f="status_text"></span></span>
        </div>
      </div>
      <dl class="dv__facts">
        <div><dt>Driving licence number</dt><dd data-f="license"></dd></div>
        <div><dt>Licence expiry</dt><dd><span data-f="expiry"></span> <span class="chip" data-f-class="expiry_cls"><i></i><span data-f="expiry_text"></span></span></dd></div>
        <div><dt>National ID number</dt><dd data-f="nid"></dd></div>
        <div><dt>Email</dt><dd data-f="email"></dd></div>
        <div><dt>Rating</dt><dd data-f="rating"></dd></div>
        <div><dt>Jobs done</dt><dd data-f="jobs"></dd></div>
        <div><dt>Current job</dt><dd data-f="job"></dd></div>
        <div><dt>Joined</dt><dd data-f="joined"></dd></div>
        <div><dt>Last sign in</dt><dd data-f="last"></dd></div>
      </dl>
      <p class="dv__warn" data-f-show="needs_photo"><?= icon('shield-check') ?>Add a passport photo (Edit) before you verify this driver.</p>
      <p class="dv__warn dv__warn--bad" data-f-show="is_expired"><?= icon('id-card') ?>The driving licence has expired: this driver gets no jobs. Enter the new licence and its expiry date (Edit).</p>
    </div>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Close</button>
      <button type="button" class="btn-sm btn-sm--lg" data-view-edit><?= icon('pencil') ?>Edit</button>
      <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg" data-f-show="can_verify"><?= icon('shield-check') ?>Verify driver</button>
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
