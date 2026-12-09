<?php
/*
 * Staff & roles: the admin accounts (search, filter, invite, change role, resend invite, suspend) and the roles:
 * the built-in Admin (every section), roles made here (a name + the sections they open), Driver and Customer.
 * Data: GET /api/staff (admin_staff()). Every button posts to actions.php (PHP calls the API):
 *   Invite admin → staff_invite (they get an email with a link to set their password: set-password.php)
 *   Resend invite → staff_resend · Change role → staff_role · Suspend / Reactivate → user_status
 *   Add / edit a role → role_save · Delete a role (nobody on it) → role_delete
 * Drivers and customers have their own pages; here they are only counted.
 */
['rows' => $staff, 'roles' => $roles, 'counts' => $roleCounts, 'error' => $loadError] = admin_staff();
$flash = admin_flash();
$csrf = auth_csrf_token();
$me = auth_user();
$isMe = fn ($s) => API_CONNECTED ? $s['id'] === (int) ($me['id'] ?? 0) : $s['email'] === 'admin@ekinamba.rw';
$today = API_CONNECTED ? date('Y-m-d') : '2026-12-02';
$active = array_filter($staff, fn ($s) => $s['status'] === 'active');
$tabs = ['all' => ['All', count($staff)], 'active' => ['Active', count($active)],
         'pending' => ['Invited', count(array_filter($staff, fn ($s) => $s['status'] === 'pending'))],
         'suspended' => ['Suspended', count(array_filter($staff, fn ($s) => $s['status'] === 'suspended'))]];
$nav = admin_nav(true);
$sectionNames = fn (array $keys) => implode(', ', array_map(fn ($k) => $nav[$k]['label'] ?? $k, $keys));
$roleOptions = [0 => 'Admin (every section)'] + array_column($roles, 'name', 'id');
?>
<?php if ($loadError): ?><p class="flash flash--error" role="alert"><?= h($loadError) ?></p><?php endif; ?>
<?= admin_flash_box($flash) ?>
<div class="stats stats--4">
  <article class="stat"><span class="stat__icon"><?= icon('users') ?></span><p class="stat__value"><?= count($staff) ?></p><p class="stat__label">Admin accounts</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('shield-check') ?></span><p class="stat__value"><?= count($active) ?></p><p class="stat__label">Active accounts</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('grid') ?></span><p class="stat__value"><?= 3 + count($roles) ?></p><p class="stat__label">Roles</p></article>
  <article class="stat"><span class="stat__icon"><?= icon('user') ?></span><p class="stat__value"><?= count(array_filter($staff, fn ($s) => $s['last'] && str_starts_with($s['last'], $today))) ?></p><p class="stat__label">Signed in today</p></article>
</div>

<section class="tcard">
  <div class="tcard__bar">
    <label class="adm-search adm-search--box">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Name, email or role" aria-label="Search admins" data-filter-search>
    </label>
    <div class="tabs" role="tablist" aria-label="Filter staff" data-filter-tabs>
      <?php foreach ($tabs as $key => [$label, $n]): ?>
        <button type="button" role="tab" class="tabs__tab<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= h($label) ?><em><?= $n ?></em></button>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn-sm btn-sm--dark btn-sm--lg" data-dialog-open="invite-staff"><?= icon('plus') ?>Invite admin</button>
  </div>
  <div class="table-wrap">
    <table class="tbl" data-filter-table data-sorts='[{"l": "Name A–Z", "k": "name", "d": "asc"}, {"l": "Last signed in", "k": "last", "d": "desc"}, {"l": "Role", "k": "role", "d": "asc"}]'>
      <thead><tr><th>Name</th><th>Role</th><th>Phone</th><th>Last sign in</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
        <?php foreach ($staff as $s):
            $suspended = $s['status'] === 'suspended'; ?>
          <tr data-s-name="<?= h($s['full_name']) ?>" data-s-last="<?= h($s['last'] ?? '') ?>" data-s-role="<?= h($s['role_name']) ?>" data-stage="<?= h($s['status']) ?>" data-text="<?= h(strtolower($s['full_name'] . ' ' . $s['email'] . ' ' . $s['phone'] . ' ' . $s['role_name'])) ?>">
            <td><span class="tbl__person"><span class="adm-avatar adm-avatar--xs"><?= h(initials($s['full_name'])) ?></span><span><?= h($s['full_name']) ?><small><?= h($s['email']) ?></small></span></span></td>
            <td><span class="role-pill"><?= icon('shield-check') ?><?= h($s['role_name']) ?></span></td>
            <td><?= h($s['phone']) ?></td>
            <td><?php
                if ($s['last']) echo h(admin_when($s['last']));
                elseif ($s['status'] === 'pending' && $s['invite_expires_at']) {
                    echo strtotime($s['invite_expires_at']) < time()
                        ? '<span class="tbl__none">Invite expired: resend it</span>'
                        : '<span class="tbl__none">Invited · link works until ' . h(date('j M', strtotime($s['invite_expires_at']))) . '</span>';
                } else echo '<span class="tbl__none">Not yet</span>';
            ?></td>
            <td><?php
                if ($s['status'] === 'active') echo '<span class="chip chip--done"><i></i>Active</span>';
                elseif ($s['status'] === 'pending') echo '<span class="chip chip--assigned"><i></i>Invited</span>';
                else echo '<span class="chip chip--cancelled"' . ($s['status_reason'] ? ' title="' . h('Reason: ' . $s['status_reason']) . '"' : '') . '><i></i>Suspended</span>';
            ?></td>
            <td>
              <?php if ($isMe($s)): ?><span class="tbl__none">You</span>
              <?php else: ?>
                <span class="tbl__actions">
                  <?php if ($s['status'] === 'pending'): ?>
                    <form method="post" action="actions.php" class="tbl__form">
                      <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                      <input type="hidden" name="action" value="staff_resend">
                      <input type="hidden" name="staff_id" value="<?= (int) $s['id'] ?>">
                      <button type="submit" class="tbl__icon" aria-label="Resend the invitation to <?= h($s['full_name']) ?>" data-tip="Resend invite" data-tip-pos="left"><?= icon('mail') ?></button>
                    </form>
                  <?php endif; ?>
                  <?php if (!$suspended): ?>
                    <button type="button" class="tbl__icon" data-fill-dialog="staff-role" data-fill="<?= h(json_encode(['staff_id' => $s['id'], 'name' => $s['full_name'], 'staff_role_id' => (string) ($s['staff_role_id'] ?? 0)], JSON_UNESCAPED_UNICODE)) ?>" aria-label="Change the role of <?= h($s['full_name']) ?>" data-tip="Change role" data-tip-pos="left"><?= icon('pencil') ?></button>
                  <?php endif; ?>
                  <button type="button" class="tbl__icon" data-fill-dialog="account-status" data-fill="<?= h(json_encode([
                      'title' => ($suspended ? 'Reactivate ' : 'Suspend ') . $s['full_name'] . '?', 'name' => $s['full_name'],
                      'initials' => initials($s['full_name']), 'contact' => $s['email'],
                      'text' => $suspended ? 'They can sign in to the admin dashboard again.' : 'They are signed out at once and cannot sign in to the admin dashboard until you reactivate them.',
                      'ask_reason' => !$suspended, 'danger' => !$suspended, 'button' => $suspended ? 'Reactivate' : 'Suspend',
                      'user_id' => $s['id'], 'status' => $suspended ? 'active' : 'suspended', 'back' => 'staff',
                  ], JSON_UNESCAPED_UNICODE)) ?>" aria-label="<?= $suspended ? 'Reactivate' : 'Suspend' ?> <?= h($s['full_name']) ?>" data-tip="<?= $suspended ? 'Reactivate' : 'Suspend' ?>" data-tip-pos="left"><?= icon($suspended ? 'check' : 'close') ?></button>
                </span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p class="tbl__empty" data-filter-empty<?= $staff ? ' hidden' : '' ?>><?= $staff ? 'No staff match.' : 'No admin accounts found.' ?></p>
  </div>
</section>

<!-- Roles: the built-in Admin, the roles made here, Driver, Customer, and a card to add one -->
<section class="roles">
  <header class="pm__head">
    <h2>Roles</h2>
  </header>
  <div class="roles__row">
    <article class="roles__card">
      <span class="roles__icon"><?= icon('shield-check') ?></span>
      <h3 class="roles__name">Admin</h3>
      <p class="roles__does"><?= h(ADMIN_ROLES['super_admin']['does']) ?></p>
      <p class="roles__meta"><span><?= icon('grid') ?>Every section</span><b><?= $roleCounts['super_admin'] ?> account<?= $roleCounts['super_admin'] === 1 ? '' : 's' ?></b></p>
    </article>
    <?php foreach ($roles as $r): ?>
      <article class="roles__card">
        <span class="roles__icon"><?= icon('user') ?></span>
        <h3 class="roles__name"><?= h($r['name']) ?></h3>
        <p class="roles__does"><?= h($r['description'] ?: 'Opens: ' . $sectionNames($r['sections']) . '.') ?></p>
        <p class="roles__opens"><b>Opens:</b> <?= h($sectionNames($r['sections'])) ?></p>
        <p class="roles__meta">
          <span class="roles__tools">
            <button type="button" class="tbl__icon" data-fill-dialog="add-role" data-fill="<?= h(json_encode([
                'title' => 'Edit role · ' . $r['name'], 'role_id' => $r['id'], 'name' => $r['name'], 'description' => (string) $r['description'],
                'sections' => $r['sections'], 'button' => 'Save role'], JSON_UNESCAPED_UNICODE)) ?>" aria-label="Edit the <?= h($r['name']) ?> role" data-tip="Edit role"><?= icon('pencil') ?></button>
            <?php if ($r['accounts'] === 0): ?>
              <form method="post" action="actions.php" class="tbl__form">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <input type="hidden" name="action" value="role_delete">
                <input type="hidden" name="role_id" value="<?= (int) $r['id'] ?>">
                <button type="submit" class="tbl__icon" aria-label="Delete the <?= h($r['name']) ?> role" data-tip="Delete role (nobody has it)"><?= icon('x') ?></button>
              </form>
            <?php endif; ?>
          </span>
          <b><?= $r['accounts'] ?> account<?= $r['accounts'] === 1 ? '' : 's' ?></b>
        </p>
      </article>
    <?php endforeach; ?>
    <?php foreach (['driver', 'customer'] as $key): $r = ADMIN_ROLES[$key]; ?>
      <article class="roles__card">
        <span class="roles__icon"><?= icon($r['icon']) ?></span>
        <h3 class="roles__name"><?= h($r['label']) ?></h3>
        <p class="roles__does"><?= h($r['does']) ?></p>
        <p class="roles__meta"><span><?= icon('grid') ?><?= h($r['where']) ?></span><b><?= $roleCounts[$key] ?> account<?= $roleCounts[$key] === 1 ? '' : 's' ?></b></p>
      </article>
    <?php endforeach; ?>
    <button type="button" class="roles__card roles__card--new" data-fill-dialog="add-role" data-fill="<?= h(json_encode(['title' => 'Add a role', 'role_id' => '', 'sections' => ['overview'], 'button' => 'Add role'])) ?>">
      <span class="roles__icon"><?= icon('plus') ?></span>
      <span class="roles__name">Add a role</span>
      <span class="roles__does">For example Finance or Support, with only the sections they need.</span>
    </button>
  </div>
</section>

<!-- Invite an admin: they get an email with a link to set their password -->
<dialog class="adm-dialog" id="invite-staff" aria-labelledby="invite-title">
  <form method="post" action="actions.php" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="staff_invite">
    <header class="adm-dialog__head">
      <h2 id="invite-title">Invite an admin</h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Full name</span><input class="input" name="full_name" required maxlength="150" placeholder="Full name"></label>
      <label class="adm-field"><span>Work email</span><input class="input" type="email" name="email" required maxlength="190" placeholder="name@ekinamba.rw"></label>
      <label class="adm-field"><span>Phone number</span><input class="input" type="tel" name="phone" required maxlength="30" placeholder="078 123 4567"></label>
      <label class="adm-field"><span>Role</span>
        <select class="input" name="staff_role_id">
          <?php foreach ($roleOptions as $id => $label): ?><option value="<?= (int) $id ?>"><?= h($label) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <p class="adm-dialog__hint">They get an email with a link to set their password (it works for 7 days, once). Drivers are added on the Drivers page; customers sign up in the app.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Cancel</button>
      <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg">Send invite</button>
    </footer>
  </form>
</dialog>

<!-- Change someone's role -->
<dialog class="adm-dialog adm-dialog--sm" id="staff-role" aria-labelledby="staff-role-title">
  <form method="post" action="actions.php" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="staff_role">
    <input type="hidden" name="staff_id" value="">
    <header class="adm-dialog__head">
      <h2 id="staff-role-title">Change role · <span data-f="name"></span></h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <label class="adm-field"><span>Role</span>
      <select class="input" name="staff_role_id">
        <?php foreach ($roleOptions as $id => $label): ?><option value="<?= (int) $id ?>"><?= h($label) ?></option><?php endforeach; ?>
      </select>
    </label>
    <p class="adm-dialog__hint">They see only the sections of their role, from the next page they open.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Cancel</button>
      <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg">Save role</button>
    </footer>
  </form>
</dialog>

<!-- Add or edit a role: name, what it is for, and which admin sections it can open -->
<dialog class="adm-dialog" id="add-role" aria-labelledby="add-role-title">
  <form method="post" action="actions.php" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="role_save">
    <input type="hidden" name="role_id" value="">
    <header class="adm-dialog__head">
      <h2 id="add-role-title" data-f="title">Add a role</h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Role name</span><input class="input" name="name" required maxlength="60" placeholder="Finance"></label>
      <label class="adm-field"><span>Short description <em>(optional)</em></span><input class="input" name="description" maxlength="255" placeholder="Checks payments and refunds"></label>
    </div>
    <fieldset class="perm">
      <legend>Sections this role can open</legend>
      <?php $groups = [];
        foreach ($nav as $key => $n) { $groups[$n['group']][$key] = $n; }
        foreach ($groups as $group => $items): ?>
        <div class="perm__group">
          <p class="perm__title"><?= h($group) ?></p>
          <?php foreach ($items as $key => $n): ?>
            <label class="perm__item"><input type="checkbox" name="sections[]" value="<?= h($key) ?>"<?= $key === 'overview' ? ' checked' : '' ?>><?= icon($n['icon']) ?><?= h($n['label']) ?></label>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </fieldset>
    <p class="adm-dialog__hint">A section lets them see it and use its buttons (for example Bookings: assign drivers, change status, cancel). After saving, invite people to this role with Invite admin.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Cancel</button>
      <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg"><span data-f="button">Add role</span></button>
    </footer>
  </form>
</dialog>
<?php require __DIR__ . '/../partials/account-dialog.php'; ?>
