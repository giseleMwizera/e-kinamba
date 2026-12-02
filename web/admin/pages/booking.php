<?php
/*
 * One booking: summary, customer & car, assign driver + car wash, move status, timeline.
 * Later: GET /api/bookings/{id}, POST /api/bookings/{id}/assign, PATCH /api/bookings/{id}/status.
 * DESIGN MODE: the buttons show a note instead of saving.
 */
$b = sample_booking((int) ($_GET['id'] ?? 0));
if (!$b) {
    echo '<section class="panel"><p>Booking not found. <a class="panel__link" href="' . admin_url('bookings') . '">Back to bookings</a></p></section>';
    return;
}
$next = ADMIN_TRANSITIONS[$b['status']];
$history = sample_history($b);
$order = array_keys(ADMIN_STATUSES);
$canAssign = in_array($b['status'], ['requested', 'payment_confirmed'], true);
?>
<a class="adm-back" href="<?= admin_url('bookings') ?>"><?= icon('arrow-right') ?>All bookings</a>

<section class="bk-head">
  <div>
    <p class="bk-head__ref"><?= h($b['reference']) ?></p>
    <h2 class="bk-head__title"><?= h($b['package']) ?> for <?= h($b['customer']) ?></h2>
    <p class="bk-head__meta">Booked <?= h(admin_when($b['created_at'])) ?> · <?= h($b['car']) ?></p>
  </div>
  <div class="bk-head__chips"><?= status_chip($b['status']) ?><?= payment_chip($b['payment_status']) ?></div>
</section>

<div class="adm-grid adm-grid--detail">
  <div class="adm-stack">
    <!-- Assign -->
    <section class="panel<?= $canAssign ? ' panel--attention' : '' ?>" id="assign">
      <header class="panel__head"><h2>Driver &amp; car wash</h2></header>
      <?php if ($canAssign): ?>
        <form class="assign" data-demo-form>
          <label class="adm-field">
            <span>Driver</span>
            <select class="input">
              <option value="">Choose a driver</option>
              <?php foreach (sample_drivers() as $d): ?>
                <option <?= $d['availability'] !== 'available' ? 'disabled' : '' ?>><?= h($d['name']) ?> · <?= h(ucfirst($d['availability'])) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="adm-field">
            <span>Partner car wash <em>(optional)</em></span>
            <select class="input">
              <option value="">Choose later</option>
              <?php foreach (sample_car_washes() as $w): ?><option><?= h($w['name']) ?> · <?= h($w['area']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg">Assign driver</button>
          <p class="demo-note" data-demo-note hidden>Design preview: nothing was saved.</p>
        </form>
      <?php else: ?>
        <dl class="facts">
          <div><dt>Driver</dt><dd><?= $b['driver'] ? h($b['driver']) : '<span class="tbl__none">None</span>' ?></dd></div>
          <div><dt>Car wash</dt><dd><?= $b['car_wash'] ? h($b['car_wash']) : '<span class="tbl__none">None</span>' ?></dd></div>
        </dl>
      <?php endif; ?>
    </section>

    <!-- Move status -->
    <section class="panel">
      <header class="panel__head"><h2>Update status</h2></header>
      <?php if ($next): ?>
        <div class="moves" data-demo-form>
          <?php foreach ($next as $to): ?>
            <button type="button" class="btn-sm<?= $to === 'cancelled' ? ' btn-sm--danger' : ' btn-sm--accent' ?>" data-demo-btn>
              <?= $to === 'cancelled' ? 'Cancel booking' : 'Mark as ' . h(strtolower(ADMIN_STATUSES[$to]['label'])) ?>
            </button>
          <?php endforeach; ?>
          <p class="demo-note" data-demo-note hidden>Design preview: nothing was saved.</p>
        </div>
      <?php else: ?>
        <p class="panel__text">This booking is <?= h(strtolower(ADMIN_STATUSES[$b['status']]['label'])) ?>. No further steps.</p>
      <?php endif; ?>
    </section>

    <!-- Timeline -->
    <section class="panel">
      <header class="panel__head"><h2>Timeline</h2></header>
      <ol class="timeline">
        <?php foreach (array_reverse($history) as $i => $h): ?>
          <li class="timeline__item<?= $i === 0 ? ' is-now' : '' ?><?= $h['status'] === 'cancelled' ? ' is-cancelled' : '' ?>">
            <span class="timeline__dot"></span>
            <p class="timeline__title"><?= h(ADMIN_STATUSES[$h['status']]['label']) ?></p>
            <p class="timeline__meta"><?= h(admin_when($h['at'])) ?> · <?= h($h['by']) ?><?= $h['note'] ? ' · ' . h($h['note']) : '' ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>

  <div class="adm-stack">
    <section class="panel">
      <header class="panel__head"><h2>Customer</h2></header>
      <div class="people__row people__row--big">
        <span class="adm-avatar adm-avatar--soft"><?= h(initials($b['customer'])) ?></span>
        <span class="people__name"><b><?= h($b['customer']) ?></b><small><?= h($b['customer_phone']) ?></small></span>
      </div>
      <dl class="facts">
        <div><dt>Car</dt><dd><?= h($b['car']) ?></dd></div>
        <div><dt>Pickup</dt><dd><?= h($b['pickup']) ?></dd></div>
        <div><dt>Delivery</dt><dd><?= h($b['delivery']) ?></dd></div>
      </dl>
    </section>

    <section class="panel">
      <header class="panel__head"><h2>Payment</h2></header>
      <dl class="facts facts--money">
        <div><dt><?= h($b['package']) ?></dt><dd><?= rwf($b['package_price']) ?> RWF</dd></div>
        <div><dt>Pickup &amp; delivery</dt><dd><?= rwf($b['fee']) ?> RWF</dd></div>
        <div class="facts__total"><dt>Total</dt><dd><?= rwf($b['total']) ?> RWF</dd></div>
        <div><dt>Method</dt><dd><?= $b['payment_method'] ? 'MTN MoMo' : '<span class="tbl__none">Not paid yet</span>' ?></dd></div>
        <div><dt>Status</dt><dd><?= payment_chip($b['payment_status']) ?></dd></div>
      </dl>
    </section>

    <section class="panel">
      <header class="panel__head"><h2>Progress</h2></header>
      <?php $stepIndex = array_search($b['status'], $order, true); $total = count($order) - 2; /* exclude completed+cancelled */ ?>
      <div class="meter" role="img" aria-label="Step <?= min($stepIndex + 1, $total + 1) ?> of <?= $total + 1 ?>">
        <span style="width: <?= $b['status'] === 'cancelled' ? 0 : round(min($stepIndex, $total) / $total * 100) ?>%"></span>
      </div>
      <p class="panel__text"><?= $b['status'] === 'cancelled' ? 'Cancelled' : 'Step ' . (min($stepIndex, $total) + 1) . ' of ' . ($total + 1) . ': ' . h(ADMIN_STATUSES[$b['status']]['label']) ?></p>
    </section>
  </div>
</div>
