<?php
/*
 * Staff & roles: the admin accounts (search, filter, Invite) and the three roles E-KINAMBA has for now:
 * Admin (this dashboard), Driver (driver app) and Customer (customer app). More roles can be added
 * later if the company needs them. Roles and statuses are the backend's own (users.role / users.status).
 * DESIGN ONLY: no staff endpoints yet; nothing here is saved.
 */
$staff = sample_staff();
$roleCounts = ['super_admin' => count($staff), 'driver' => count(sample_drivers()), 'customer' => count(sample_customers())];
$active = array_filter($staff, fn ($s) => $s['status'] === 'active');
$tabs = ['all' => ['All', count($staff)], 'active' => ['Active', count($active)],
         'pending' => ['Invited', count(array_filter($staff, fn ($s) => $s['status'] === 'pending'))],
         'suspended' => ['Suspended', count(array_filter($staff, fn ($s) => $s['status'] === 'suspended'))]];
?>
<div class="stats stats--4">
  <article class="stat"><span class="stat__icon"><?= icon('users') ?></span><p class="stat__value"><?= count($staff) ?></p><p class="stat__label">Admin accounts</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('shield-check') ?></span><p class="stat__value"><?= count($active) ?></p><p class="stat__label">Active accounts</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('grid') ?></span><p class="stat__value"><?= count(ADMIN_ROLES) ?></p><p class="stat__label">Roles</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('user') ?></span><p class="stat__value"><?= count(array_filter($staff, fn ($s) => $s['last'] && str_starts_with($s['last'], '2026-12-02'))) ?></p><p class="stat__label">Signed in today</p></article>
</div>

<section class="tcard">
  <div class="tcard__bar">
    <label class="adm-search adm-search--box">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Name or email" aria-label="Search admins" data-filter-search>
    </label>
    <div class="tabs" role="tablist" aria-label="Filter staff" data-filter-tabs>
      <?php foreach ($tabs as $key => [$label, $n]): ?>
        <button type="button" role="tab" class="tabs__tab<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= h($label) ?><em><?= $n ?></em></button>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn-sm btn-sm--dark btn-sm--lg" data-dialog-open="invite-staff"><?= icon('plus') ?>Invite admin</button>
  </div>
  <div class="table-wrap">
    <table class="tbl" data-filter-table data-sorts='[{"l": "Name A\u2013Z", "k": "name", "d": "asc"}, {"l": "Last signed in", "k": "last", "d": "desc"}]'>
      <thead><tr><th>Name</th><th>Role</th><th>Phone</th><th>Last sign in</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
        <?php foreach ($staff as $s): ?>
          <tr data-s-name="<?= h($s['full_name']) ?>" data-s-last="<?= h($s['last'] ?? '') ?>" data-s-role="<?= h(ADMIN_ROLES[$s['role']]['label']) ?>" data-stage="<?= h($s['status']) ?>" data-text="<?= h(strtolower($s['full_name'] . ' ' . $s['email'] . ' ' . ADMIN_ROLES[$s['role']]['label'])) ?>">
            <td><span class="tbl__person"><span class="adm-avatar adm-avatar--xs"><?= h(initials($s['full_name'])) ?></span><span><?= h($s['full_name']) ?><small><?= h($s['email']) ?></small></span></span></td>
            <td><span class="role-pill"><?= icon('shield-check') ?><?= h(ADMIN_ROLES[$s['role']]['label']) ?></span></td>
            <td><?= h($s['phone']) ?></td>
            <td><?= $s['last'] ? h(admin_when($s['last'])) : '<span class="tbl__none">Not yet</span>' ?></td>
            <td><?php
                if ($s['status'] === 'active') echo '<span class="chip chip--done"><i></i>Active</span>';
                elseif ($s['status'] === 'pending') echo '<span class="chip chip--assigned"><i></i>Invited</span>';
                else echo '<span class="chip chip--cancelled"><i></i>Suspended</span>';
            ?></td>
            <td>
              <?php if ($s['email'] !== 'admin@ekinamba.rw'): ?>
                <span class="tbl__actions">
                  <button type="button" class="tbl__icon" data-fill-dialog="account-status" data-fill="<?= h(json_encode(['title' => ($s['status'] === 'suspended' ? 'Reactivate ' : 'Suspend ') . $s['full_name'] . '?', 'name' => $s['full_name'], 'initials' => initials($s['full_name']), 'contact' => $s['phone'], 'text' => $s['status'] === 'suspended' ? 'They can sign in to the admin dashboard again.' : 'They cannot sign in to the admin dashboard until you reactivate them.', 'ask_reason' => $s['status'] !== 'suspended', 'danger' => $s['status'] !== 'suspended', 'action' => $s['status'] === 'suspended' ? 'Reactivate' : 'Suspend', 'done' => $s['full_name'] . ($s['status'] === 'suspended' ? ' is active again.' : ' is suspended.')], JSON_UNESCAPED_UNICODE)) ?>" aria-label="<?= $s['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?> <?= h($s['full_name']) ?>" title="<?= $s['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?>"><?= icon($s['status'] === 'suspended' ? 'check' : 'close') ?></button>
                </span>
              <?php else: ?><span class="tbl__none">You</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p class="tbl__empty" data-filter-empty hidden>No staff match.</p>
  </div>
</section>

<!-- Roles: Admin, Driver, Customer, and a card to add a new one -->
<section class="roles">
  <header class="pm__head">
    <h2>Roles</h2>
  </header>
  <div class="roles__row">
    <?php foreach (ADMIN_ROLES as $key => $r): ?>
      <article class="roles__card">
        <span class="roles__icon"><?= icon($r['icon']) ?></span>
        <h3 class="roles__name"><?= h($r['label']) ?></h3>
        <p class="roles__does"><?= h($r['does']) ?></p>
        <p class="roles__meta"><span><?= icon('grid') ?><?= h($r['where']) ?></span><b><?= $roleCounts[$key] ?> account<?= $roleCounts[$key] === 1 ? '' : 's' ?></b></p>
      </article>
    <?php endforeach; ?>
    <button type="button" class="roles__card roles__card--new" data-dialog-open="add-role">
      <span class="roles__icon"><?= icon('plus') ?></span>
      <span class="roles__name">Add a role</span>
      <span class="roles__does">For example Finance or Support, with only the sections they need.</span>
    </button>
  </div>
</section>

<!-- Invite an admin -->
<dialog class="adm-dialog" id="invite-staff" aria-labelledby="invite-title">
  <form method="dialog" class="adm-dialog__box" data-demo-form>
    <header class="adm-dialog__head">
      <h2 id="invite-title">Invite an admin</h2>
      <button type="submit" value="close" class="adm-dialog__x" aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Full name</span><input class="input" placeholder="Full name"></label>
      <label class="adm-field"><span>Work email</span><input class="input" type="email" placeholder="name@ekinamba.rw"></label>
      <label class="adm-field"><span>Phone number</span><input class="input" type="tel" placeholder="078 123 4567"></label>
      <label class="adm-field"><span>Role</span>
        <select class="input"><option>Admin</option></select>
      </label>
    </div>
    <p class="adm-dialog__hint">They get an email with a link to set their password. Drivers are added on the Drivers page; customers sign up in the app.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg">Cancel</button>
      <button type="button" class="btn-sm btn-sm--accent btn-sm--lg" data-demo-btn data-done="Invite sent. They get an email to set their password.">Send invite</button>
    </footer>
  </form>
</dialog>

<!-- Add a role: name, what it is for, and which admin sections it can open -->
<dialog class="adm-dialog" id="add-role" aria-labelledby="add-role-title">
  <form method="dialog" class="adm-dialog__box" data-demo-form>
    <header class="adm-dialog__head">
      <h2 id="add-role-title">Add a role</h2>
      <button type="submit" value="close" class="adm-dialog__x" aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Role name</span><input class="input" placeholder="Finance"></label>
      <label class="adm-field"><span>Short description</span><input class="input" placeholder="Checks payments and refunds"></label>
    </div>
    <fieldset class="perm">
      <legend>Sections this role can open</legend>
      <?php $groups = [];
        foreach (admin_nav() as $key => $n) { $groups[$n['group']][$key] = $n; }
        foreach ($groups as $group => $items): ?>
        <div class="perm__group">
          <p class="perm__title"><?= h($group) ?></p>
          <?php foreach ($items as $key => $n): ?>
            <label class="perm__item"><input type="checkbox" name="sections[]" value="<?= h($key) ?>"<?= $key === 'overview' ? ' checked' : '' ?>><?= icon($n['icon']) ?><?= h($n['label']) ?></label>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </fieldset>
    <p class="adm-dialog__hint">After saving, invite people to this role with Invite admin.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg">Cancel</button>
      <button type="button" class="btn-sm btn-sm--accent btn-sm--lg" data-demo-btn data-done="Role added.">Add role</button>
    </footer>
  </form>
</dialog>
<?php require __DIR__ . '/../partials/account-dialog.php'; ?>
