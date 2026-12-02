<?php
/*
 * Staff & roles: staff table (search + role filter + Invite) and a roles card showing what each
 * role can open. Roles and statuses are the backend's own (users.role / users.status).
 * DESIGN ONLY: no staff endpoints yet; nothing here is saved.
 */
$staff = sample_staff();
$nav = admin_nav();
$active = array_filter($staff, fn ($s) => $s['status'] === 'active');
$tabs = ['all' => ['All', count($staff)], 'active' => ['Active', count($active)],
         'pending' => ['Invited', count(array_filter($staff, fn ($s) => $s['status'] === 'pending'))],
         'suspended' => ['Suspended', count(array_filter($staff, fn ($s) => $s['status'] === 'suspended'))]];
?>
<div class="stats stats--4">
  <article class="stat"><p class="stat__value"><?= count($staff) ?></p><p class="stat__label">Staff accounts</p></article>
  <article class="stat"><p class="stat__value"><?= count($active) ?></p><p class="stat__label">Active accounts</p></article>
  <article class="stat"><p class="stat__value"><?= count(ADMIN_ROLES) ?></p><p class="stat__label">Roles</p></article>
  <article class="stat"><p class="stat__value"><?= count(array_filter($staff, fn ($s) => $s['last'] && str_starts_with($s['last'], '2026-12-02'))) ?></p><p class="stat__label">Signed in today</p></article>
</div>

<section class="tcard">
  <div class="tcard__bar">
    <label class="adm-search adm-search--box">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Search for a name or email" aria-label="Search staff" data-filter-search>
    </label>
    <div class="tabs" role="tablist" aria-label="Filter staff" data-filter-tabs>
      <?php foreach ($tabs as $key => [$label, $n]): ?>
        <button type="button" role="tab" class="tabs__tab<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= h($label) ?><em><?= $n ?></em></button>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn-sm btn-sm--dark btn-sm--lg" data-dialog-open="invite-staff"><?= icon('plus') ?>Invite staff</button>
  </div>
  <div class="table-wrap">
    <table class="tbl" data-filter-table data-sorts='[{"l": "Name A\u2013Z", "k": "name", "d": "asc"}, {"l": "Last signed in", "k": "last", "d": "desc"}, {"l": "Role", "k": "role", "d": "asc"}]'>
      <thead><tr><th>Name</th><th>Role</th><th>Phone</th><th>Last sign in</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
        <?php foreach ($staff as $s): ?>
          <tr data-s-name="<?= h($s['name']) ?>" data-s-last="<?= h($s['last'] ?? '') ?>" data-s-role="<?= h(ADMIN_ROLES[$s['role']]['label']) ?>" data-stage="<?= h($s['status']) ?>" data-text="<?= h(strtolower($s['name'] . ' ' . $s['email'] . ' ' . ADMIN_ROLES[$s['role']]['label'])) ?>">
            <td><span class="tbl__person"><span class="adm-avatar adm-avatar--xs"><?= h(initials($s['name'])) ?></span><span><?= h($s['name']) ?><small><?= h($s['email']) ?></small></span></span></td>
            <td><span class="role-pill"><?= icon('shield-check') ?><?= h(ADMIN_ROLES[$s['role']]['label']) ?></span></td>
            <td><?= h($s['phone']) ?></td>
            <td><?= $s['last'] ? h(admin_when($s['last'])) : '<span class="tbl__none">Not yet</span>' ?></td>
            <td><?php
                if ($s['status'] === 'active') echo '<span class="chip chip--done"><i></i>Active</span>';
                elseif ($s['status'] === 'pending') echo '<span class="chip chip--assigned"><i></i>Invited</span>';
                else echo '<span class="chip chip--cancelled"><i></i>Suspended</span>';
            ?></td>
            <td>
              <?php if ($s['role'] !== 'super_admin'): ?>
                <span class="tbl__actions" data-demo-form>
                  <button type="button" class="tbl__icon" data-demo-btn aria-label="Change role of <?= h($s['name']) ?>" title="Change role"><?= icon('shield-check') ?></button>
                  <button type="button" class="tbl__icon" data-demo-btn aria-label="<?= $s['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?> <?= h($s['name']) ?>" title="<?= $s['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?>"><?= icon($s['status'] === 'suspended' ? 'check' : 'close') ?></button>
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

<!-- Roles: what each role can open -->
<section class="tcard">
  <div class="tcard__bar"><h2 class="tcard__title">Roles and access</h2></div>
  <div class="table-wrap">
    <table class="tbl access">
      <thead>
        <tr>
          <th>Role</th>
          <?php foreach ($nav as $key => $item): ?><th class="access__col" title="<?= h($item['label']) ?>"><?= icon($item['icon']) ?><span><?= h($item['label']) ?></span></th><?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach (ADMIN_ROLES as $role => $r): ?>
          <tr>
            <td><b><?= h($r['label']) ?></b><small><?= h($r['does']) ?></small></td>
            <?php foreach ($nav as $key => $item): $ok = in_array($role, ADMIN_ACCESS[$key], true); ?>
              <td class="access__cell"><?= $ok ? '<span class="access__yes" aria-label="Yes">' . icon('check') . '</span>' : '<span class="access__no" aria-label="No">–</span>' ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Invite staff (design only) -->
<dialog class="adm-dialog" id="invite-staff" aria-labelledby="invite-title">
  <form method="dialog" class="adm-dialog__box" data-demo-form>
    <header class="adm-dialog__head">
      <h2 id="invite-title">Invite a staff member</h2>
      <button type="submit" value="close" class="adm-dialog__x" aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Full name</span><input class="input" placeholder="Full name"></label>
      <label class="adm-field"><span>Work email</span><input class="input" type="email" placeholder="name@ekinamba.rw"></label>
      <label class="adm-field"><span>Phone number</span><input class="input" type="tel" placeholder="078 123 4567"></label>
      <label class="adm-field"><span>Role</span>
        <select class="input"><?php foreach (ADMIN_ROLES as $role => $r): if ($role === 'super_admin') continue; ?><option><?= h($r['label']) ?></option><?php endforeach; ?></select>
      </label>
    </div>
    <p class="adm-dialog__hint">They get an email with a link to set their password. They can only open the sections their role allows.</p>
    <footer class="adm-dialog__foot">
      <p class="demo-note" data-demo-note hidden>Design preview: nothing was sent.</p>
      <button type="submit" value="close" class="btn-sm btn-sm--lg">Cancel</button>
      <button type="button" class="btn-sm btn-sm--accent btn-sm--lg" data-demo-btn>Send invite</button>
    </footer>
  </form>
</dialog>
