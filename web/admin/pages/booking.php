<?php
/*
 * One booking: summary, customer & car, assign driver + car wash, move status, timeline.
 * Data: GET /api/bookings/{id} (admin_booking()). The buttons are forms that post to
 * admin/actions.php, which calls POST /api/bookings/{id}/assign or PATCH /api/bookings/{id}/status
 * and comes back here with a one-time message.
 * TEMPORARY: the driver is typed as a number until the backend has a drivers list (GET /api/drivers).
 * The car wash list is still sample data (ids 1 and 2 match the seed) until GET /api/car-washes exists.
 */
$flash = admin_flash();
['booking' => $b, 'error' => $loadError] = admin_booking((int) ($_GET['id'] ?? 0));
if ($loadError) {
    echo '<p class="flash flash--error" role="alert">' . h($loadError) . '</p>';
    echo '<a class="adm-back" href="' . admin_url('bookings') . '">' . icon('arrow-right') . 'All bookings</a>';
    return;
}
if (!$b) {
    echo '<section class="panel"><p>Booking not found. <a class="panel__link" href="' . admin_url('bookings') . '">Back to bookings</a></p></section>';
    return;
}
$next = ADMIN_TRANSITIONS[$b['status']];
$history = admin_history($b);
$csrf = auth_csrf_token();
$order = array_keys(ADMIN_STATUSES);
$canAssign = in_array($b['status'], ['requested', 'payment_confirmed'], true);
?>
<a class="adm-back" href="<?= admin_url('bookings') ?>"><?= icon('arrow-right') ?>All bookings</a>
<?php if ($flash): ?><p class="flash<?= $flash['type'] === 'error' ? ' flash--error' : '' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= h($flash['text']) ?></p><?php endif; ?>

<?php /* data-live-key: admin.js re-checks this page every 10 s and redraws it when the status or timeline changes
         (e.g. the driver moved the job on). Same endpoint as the customer and driver apps: GET /api/bookings/{id}. */ ?>
<section class="bk-head"<?= API_CONNECTED ? ' data-live-key="' . h($b['status'] . '|' . count($history)) . '"' : '' ?>>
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
      <header class="panel__head"><span class="panel__icon"><?= icon('steering-wheel') ?></span><h2>Driver &amp; car wash</h2></header>
      <?php if ($canAssign): ?>
        <form class="assign" method="post" action="actions.php">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <input type="hidden" name="action" value="assign">
          <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
          <!-- TEMPORARY: a number until the backend has a drivers list (GET /api/drivers) -->
          <label class="adm-field">
            <span>Driver number <em>(ID, e.g. 3 for the demo driver)</em></span>
            <input class="input" type="number" name="driver_id" min="1" step="1" inputmode="numeric" placeholder="3" required>
          </label>
          <label class="adm-field">
            <span>Partner car wash <em>(optional)</em></span>
            <select class="input" name="car_wash_id">
              <option value="">No car wash yet</option>
              <?php foreach (sample_car_washes() as $w): if ($w['status'] !== 'active') continue; ?><option value="<?= (int) $w['id'] ?>"><?= h($w['name']) ?> · <?= h($w['area']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <button type="submit" class="btn-sm btn-sm--accent btn-sm--lg">Assign driver</button>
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
      <header class="panel__head"><span class="panel__icon"><?= icon('route') ?></span><h2>Update status</h2></header>
      <?php if ($next): ?>
        <form class="moves" method="post" action="actions.php">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <input type="hidden" name="action" value="status">
          <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
          <?php foreach ($next as $to): ?>
            <?php if ($to === 'cancelled'): ?>
              <button type="button" class="btn-sm btn-sm--danger" data-dialog-open="cancel-booking">Cancel booking</button>
            <?php else: ?>
              <button type="submit" class="btn-sm btn-sm--accent" name="status" value="<?= h($to) ?>">Mark as <?= h(strtolower(ADMIN_STATUSES[$to]['label'])) ?></button>
            <?php endif; ?>
          <?php endforeach; ?>
        </form>
      <?php else: ?>
        <p class="panel__text">This booking is <?= h(strtolower(ADMIN_STATUSES[$b['status']]['label'])) ?>. No further steps.</p>
      <?php endif; ?>
    </section>

    <!-- Timeline -->
    <section class="panel">
      <header class="panel__head"><span class="panel__icon"><?= icon('calendar') ?></span><h2>Timeline</h2></header>
      <ol class="timeline">
        <?php foreach (array_reverse($history) as $i => $h): ?>
          <li class="timeline__item<?= $i === 0 ? ' is-now' : '' ?><?= $h['status'] === 'cancelled' ? ' is-cancelled' : '' ?>">
            <span class="timeline__dot"></span>
            <p class="timeline__title"><?= h(ADMIN_STATUSES[$h['status']]['label']) ?></p>
            <p class="timeline__meta"><?= h(admin_when($h['created_at'])) ?> · <?= h($h['by']) ?><?= $h['note'] ? ' · ' . h($h['note']) : '' ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>

  <div class="adm-stack">
    <section class="panel">
      <header class="panel__head"><span class="panel__icon"><?= icon('user') ?></span><h2>Customer</h2></header>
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
      <header class="panel__head"><span class="panel__icon"><?= icon('cash') ?></span><h2>Payment</h2></header>
      <dl class="facts facts--money">
        <div><dt><?= h($b['package']) ?></dt><dd><?= rwf($b['package_price']) ?> RWF</dd></div>
        <div><dt>Pickup &amp; delivery</dt><dd><?= rwf($b['collection_fee']) ?> RWF</dd></div>
        <div class="facts__total"><dt>Total</dt><dd><?= rwf($b['total_amount']) ?> RWF</dd></div>
        <div><dt>Method</dt><dd><?= $b['payment_method'] ? h(PAYMENT_METHODS[$b['payment_method']] ?? $b['payment_method']) : '<span class="tbl__none">Not paid yet</span>' ?></dd></div>
        <div><dt>Status</dt><dd><?= payment_chip($b['payment_status']) ?></dd></div>
      </dl>
    </section>

    <section class="panel">
      <header class="panel__head"><span class="panel__icon"><?= icon('target') ?></span><h2>Progress</h2></header>
      <?php $stepIndex = array_search($b['status'], $order, true); $total = count($order) - 2; /* exclude completed+cancelled */ ?>
      <div class="meter" role="img" aria-label="Step <?= min($stepIndex + 1, $total + 1) ?> of <?= $total + 1 ?>">
        <span style="width: <?= $b['status'] === 'cancelled' ? 0 : round(min($stepIndex, $total) / $total * 100) ?>%"></span>
      </div>
      <p class="panel__text"><?= $b['status'] === 'cancelled' ? 'Cancelled' : 'Step ' . (min($stepIndex, $total) + 1) . ' of ' . ($total + 1) . ': ' . h(ADMIN_STATUSES[$b['status']]['label']) ?></p>
    </section>
  </div>
</div>

<?php if (in_array('cancelled', $next ?? [], true)): $isPaid = $b['payment_status'] === 'paid'; ?>
<!-- Cancel booking: reason (bookings.cancel_reason) and, when paid, the refund -->
<dialog class="adm-dialog adm-dialog--sm" id="cancel-booking" aria-labelledby="cancel-title">
  <form method="post" action="actions.php" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="status">
    <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
    <header class="adm-dialog__head">
      <h2 id="cancel-title">Cancel booking <?= h($b['reference']) ?>?</h2>
      <button type="submit" formmethod="dialog" formnovalidate value="close" class="adm-dialog__x" aria-label="Close"><?= icon('close') ?></button>
    </header>
    <dl class="sumbox">
      <div><dt>Customer</dt><dd><?= h($b['customer']) ?></dd></div>
      <div><dt>Package</dt><dd><?= h($b['package']) ?></dd></div>
      <div><dt>Total</dt><dd><?= rwf($b['total_amount']) ?> RWF</dd></div>
      <div><dt>Payment</dt><dd><?= $isPaid ? 'Paid' . ($b['payment_method'] ? ' · ' . h(PAYMENT_METHODS[$b['payment_method']]) : '') : 'Not paid yet' ?></dd></div>
    </dl>
    <label class="adm-field"><span>Reason</span>
      <select class="input" name="cancel_reason">
        <option>Customer asked to cancel</option>
        <option>No driver available</option>
        <option>Car wash closed</option>
        <option>Payment not received</option>
        <option>Other</option>
      </select>
    </label>
    <label class="adm-field"><span>Note to the customer <em>(optional)</em></span><textarea class="input input--textarea" rows="3" name="note" placeholder="We are sorry, …"></textarea></label>
    <?php if ($isPaid && !API_CONNECTED): ?>
      <label class="adm-check"><input type="checkbox" name="refund" checked> Refund <?= rwf($b['total_amount']) ?> RWF to the customer</label>
    <?php elseif ($isPaid): ?>
      <p class="adm-dialog__hint">Refunds can't be made here yet (the backend has no refund endpoint). Refund <?= rwf($b['total_amount']) ?> RWF by hand.</p>
    <?php endif; ?>
    <p class="adm-dialog__hint"><?= API_CONNECTED ? 'The customer sees it in the app.' : 'The customer gets a text message.' ?> A cancelled booking cannot be opened again.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" formmethod="dialog" formnovalidate value="close" class="btn-sm btn-sm--lg">Keep booking</button>
      <button type="submit" name="status" value="cancelled" class="btn-sm btn-sm--danger btn-sm--lg">Cancel booking</button>
    </footer>
  </form>
</dialog>
<?php endif; ?>
