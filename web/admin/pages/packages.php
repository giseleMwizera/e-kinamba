<?php
/*
 * Packages: KPI cards, one card per package (price, duration, what's included, bookings and
 * revenue from it), the pickup & delivery fee, and an Edit / New package form.
 * Names, descriptions, prices and durations: GET /api/packages (admin_packages()); the icon, short
 * name and "what's included" are the website's own (PACKAGES in includes/data.php).
 * The bookings / revenue figures are still SAMPLE DATA: the admin bookings list from the backend
 * has no package name yet. Editing needs an API the backend partner will add: DESIGN ONLY.
 */
$packages = admin_packages();
$bookings = sample_bookings();
$paid = array_filter($bookings, fn ($b) => $b['payment_status'] === 'paid');
$rows = [];
foreach ($packages as $i => $p) {
    $mine = array_filter($bookings, fn ($b) => $b['package'] === $p['name']);
    $rev = array_sum(array_column(array_filter($paid, fn ($b) => $b['package'] === $p['name']), 'package_price'));
    $rows[] = $p + ['count' => count($mine), 'revenue' => $rev, 'n' => $i + 1];
}
$totalBookings = array_sum(array_column($rows, 'count'));
$top = $rows; usort($top, fn ($a, $b) => $b['count'] <=> $a['count']); $top = $top[0] ?? ['short' => '—', 'count' => 0];
$avg = $paid ? array_sum(array_column($paid, 'total_amount')) / count($paid) : 0;
$fmtMin = fn (int $m) => $m >= 60 ? intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . ($m % 60) . ' min' : '') : $m . ' min';
?>
<section class="kpi-row">
  <article class="kcard">
    <p class="kcard__label"><span class="kcard__icon"><?= icon('diamond') ?></span>Active packages</p>
    <p class="kcard__value"><?= count($rows) ?></p>
    <p class="kcard__delta">Shown on the website and app</p>
  </article>
  <article class="kcard">
    <p class="kcard__label"><span class="kcard__icon"><?= icon('star') ?></span>Most booked</p>
    <p class="kcard__value"><?= h($top['short']) ?></p>
    <p class="kcard__delta"><?= $top['count'] ?> of <?= $totalBookings ?> bookings</p>
  </article>
  <article class="kcard">
    <p class="kcard__label"><span class="kcard__icon"><?= icon('tag') ?></span>Average booking</p>
    <p class="kcard__value"><?= rwf($avg) ?> RWF</p>
    <p class="kcard__delta">Paid bookings, incl. pickup</p>
  </article>
  <article class="kcard">
    <p class="kcard__label"><span class="kcard__icon"><?= icon('route') ?></span>Pickup &amp; delivery</p>
    <p class="kcard__value"><?= rwf(PICKUP_DELIVERY_FEE) ?> RWF</p>
    <p class="kcard__delta">Added to every booking</p>
  </article>
</section>

<div class="adm-toolbar">
  <p class="adm-hello">Customers see these packages, in this order, on the website and in the app.<?= API_CONNECTED ? ' Bookings and revenue figures are sample data for now.' : '' ?></p>
  <button type="button" class="btn-sm btn-sm--dark btn-sm--lg" data-fill-dialog="edit-package" data-fill='{"title": "New package", "action": "Add package", "done": "Package added."}'><?= icon('plus') ?>New package</button>
</div>

<section class="pkg-grid">
  <?php foreach ($rows as $p): $share = $totalBookings ? round($p['count'] / $totalBookings * 100) : 0; ?>
    <article class="pkg<?= !empty($p['popular']) ? ' pkg--popular' : '' ?>">
      <div class="pkg__top">
        <span class="pkg__icon"><?= icon($p['icon']) ?></span>
        <?php if (!empty($p['popular'])): ?><span class="chip chip--new"><i></i>Most popular</span><?php endif; ?>
        <span class="chip chip--done"><i></i>Active</span>
      </div>
      <h2 class="pkg__name"><?= h($p['name']) ?></h2>
      <p class="pkg__desc"><?= h($p['description']) ?></p>
      <p class="pkg__price"><?= rwf($p['price']) ?> <small>RWF</small></p>
      <p class="pkg__meta"><?= icon('calendar') ?>About <?= h($fmtMin($p['duration_minutes'])) ?> at the car wash</p>

      <ul class="pkg__features">
        <?php foreach ($p['features'] as $f): ?><li><?= icon('check') ?><?= h($f) ?></li><?php endforeach; ?>
      </ul>

      <div class="pkg__stats">
        <div><small>Bookings</small><b><?= $p['count'] ?></b></div>
        <div><small>Revenue</small><b><?= rwf($p['revenue']) ?></b></div>
        <div><small>Share</small><b><?= $share ?>%</b></div>
      </div>
      <span class="pkg__bar" aria-hidden="true"><i style="width: <?= $share ?>%"></i></span>

      <button type="button" class="btn-sm btn-sm--line" data-fill-dialog="edit-package" data-fill="<?= h(json_encode(['title' => 'Edit ' . $p['name'], 'action' => 'Save package', 'done' => $p['name'] . ' saved.', 'name' => $p['name'], 'price' => (int) $p['price'], 'description' => $p['description'], 'duration_minutes' => $p['duration_minutes'], 'sort_order' => $p['n'], 'features' => implode("\n", $p['features']), 'is_active' => true], JSON_UNESCAPED_UNICODE)) ?>"><?= icon('tag') ?>Edit package</button>
    </article>
  <?php endforeach; ?>
</section>
<!-- Edit / new package -->
<dialog class="adm-dialog" id="edit-package" aria-labelledby="edit-package-title">
  <form method="dialog" class="adm-dialog__box" data-demo-form>
    <header class="adm-dialog__head">
      <h2 id="edit-package-title" data-f="title">Package details</h2>
      <button type="submit" value="close" class="adm-dialog__x" aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="adm-dialog__grid">
      <label class="adm-field"><span>Name</span><input class="input" name="name" placeholder="Standard Wash"></label>
      <label class="adm-field"><span>Price <em>(RWF)</em></span><input class="input" type="number" name="price" min="0" step="500" placeholder="12000"></label>
      <label class="adm-field adm-field--full"><span>Short description</span><input class="input" name="description" placeholder="Exterior and interior cleaning"></label>
      <label class="adm-field"><span>Time at the car wash <em>(minutes)</em></span><input class="input" type="number" name="duration_minutes" min="10" step="5" placeholder="45"></label>
      <label class="adm-field"><span>Order on the website</span><input class="input" type="number" name="sort_order" min="1" placeholder="2"></label>
      <label class="adm-field adm-field--full"><span>What's included <em>(one per line)</em></span><textarea class="input input--textarea" rows="4" name="features" placeholder="Everything in Basic&#10;Interior vacuum&#10;Dashboard wipe"></textarea></label>
      <label class="adm-check adm-field--full"><input type="checkbox" name="is_active" checked> Show this package to customers</label>
    </div>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg">Cancel</button>
      <button type="button" class="btn-sm btn-sm--accent btn-sm--lg" data-demo-btn data-f-done data-done="Package saved."><span data-f="action">Save package</span></button>
    </footer>
  </form>
</dialog>
