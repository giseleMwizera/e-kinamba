<?php
/*
 * Payments: KPI cards, money received split by method (one card per method), payments table with
 * filters and a Refund action. Fields follow the payments table (amount, method, provider_ref,
 * status). DESIGN ONLY: no payment endpoints yet; nothing is saved or refunded.
 */
$pay = sample_payments();
$by = fn (string $st) => array_filter($pay, fn ($p) => $p['status'] === $st);
$sum = fn (array $rows) => array_sum(array_column($rows, 'amount'));
$ok = $by('success'); $pending = $by('pending'); $failed = $by('failed'); $refunded = $by('refunded');
$fees = count($ok) * PICKUP_DELIVERY_FEE;

// Received money by method (for the segmented bar)
$methodTotals = [];
foreach (PAYMENT_METHODS as $k => $label) {
    $methodTotals[$k] = $sum(array_filter($ok, fn ($p) => $p['method'] === $k));
}
$received = $sum($ok);
$tones = ['momo' => 'a', 'airtel' => 'b', 'card' => 'c', 'cash' => 'd'];
$methodIcons = ['momo' => 'phone-app', 'airtel' => 'phone-app', 'card' => 'credit-card', 'cash' => 'cash'];
$methodCounts = [];
foreach (PAYMENT_METHODS as $k => $label) {
    $methodCounts[$k] = count(array_filter($ok, fn ($p) => $p['method'] === $k));
}
// Whole-number shares that add up to exactly 100 (largest remainder)
$shares = [];
$rest = [];
foreach ($methodTotals as $k => $v) {
    $exact = $received ? $v / $received * 100 : 0;
    $shares[$k] = (int) floor($exact);
    $rest[$k] = $exact - $shares[$k];
}
arsort($rest);
foreach (array_slice(array_keys($rest), 0, $received ? 100 - array_sum($shares) : 0) as $k) {
    $shares[$k]++;
}

$kpis = [
    ['icon' => 'check', 'label' => 'Received', 'value' => rwf($received) . ' RWF', 'note' => count($ok) . ' payments'],
    ['icon' => 'calendar', 'label' => 'Waiting for payment', 'value' => rwf($sum($pending)) . ' RWF', 'note' => count($pending) . ' booking' . (count($pending) === 1 ? '' : 's')],
    ['icon' => 'route', 'label' => 'Pickup & delivery fees', 'value' => rwf($fees) . ' RWF', 'note' => 'Included in received'],
    ['icon' => 'close', 'label' => 'Refunded / failed', 'value' => rwf($sum($refunded)) . ' RWF', 'note' => count($refunded) . ' refunded · ' . count($failed) . ' failed'],
];
$tabs = ['all' => ['All', count($pay)], 'success' => ['Received', count($ok)], 'pending' => ['Pending', count($pending)],
         'failed' => ['Failed', count($failed)], 'refunded' => ['Refunded', count($refunded)]];
$chip = ['success' => ['done', 'Received'], 'pending' => ['new', 'Pending'], 'failed' => ['cancelled', 'Failed'], 'refunded' => ['muted', 'Refunded']];
?>
<section class="kpi-row">
  <?php foreach ($kpis as $k): ?>
    <article class="kcard">
      <p class="kcard__label"><span class="kcard__icon"><?= icon($k['icon']) ?></span><?= h($k['label']) ?></p>
      <p class="kcard__value"><?= h($k['value']) ?></p>
      <p class="kcard__delta"><?= h($k['note']) ?></p>
    </article>
  <?php endforeach; ?>
</section>

<!-- Received, split by method: one card per method (icon, name, amount, share of the total, number of payments) -->
<section class="pm">
  <header class="pm__head">
    <h2>Received by payment method</h2>
    <span><?= rwf($received) ?> RWF in total</span>
  </header>
  <div class="pm__row">
    <?php foreach ($methodTotals as $k => $v): ?>
      <article class="pm__card">
        <span class="pm__icon pm__icon--<?= $tones[$k] ?>"><?= icon($methodIcons[$k]) ?></span>
        <p class="pm__name"><?= h(PAYMENT_METHODS[$k]) ?></p>
        <p class="pm__amount"><?= rwf($v) ?> <small>RWF</small></p>
        <span class="pm__bar" aria-hidden="true"><i class="seg__part--<?= $tones[$k] ?>" style="width: <?= $shares[$k] ?>%"></i></span>
        <p class="pm__meta"><b><?= $shares[$k] ?>%</b> of received · <?= $methodCounts[$k] ?> payment<?= $methodCounts[$k] === 1 ? '' : 's' ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="tcard">
  <div class="tcard__bar">
    <label class="adm-search adm-search--box">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Booking, customer or transaction ID" aria-label="Search payments" data-filter-search>
    </label>
    <div class="tabs" role="tablist" aria-label="Filter payments" data-filter-tabs>
      <?php foreach ($tabs as $key => [$label, $n]): ?>
        <button type="button" role="tab" class="tabs__tab<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= h($label) ?><em><?= $n ?></em></button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="table-wrap">
    <table class="tbl" data-filter-table data-sorts='[{"l": "Newest first", "k": "date", "d": "desc"}, {"l": "Oldest first", "k": "date", "d": "asc"}, {"l": "Highest amount", "k": "amount", "d": "desc"}, {"l": "Lowest amount", "k": "amount", "d": "asc"}]'>
      <thead><tr><th>Transaction / Date</th><th>Booking</th><th>Customer</th><th>Method</th><th>Status</th><th class="num">Amount</th><th><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
        <?php foreach ($pay as $p): ?>
          <tr id="<?= row_id('payment', $p['id']) ?>" data-s-date="<?= h($p['created_at']) ?>" data-s-amount="<?= (int) $p['amount'] ?>" data-stage="<?= h($p['status']) ?>" data-text="<?= h(strtolower($p['reference'] . ' ' . $p['customer'] . ' ' . ($p['provider_ref'] ?? ''))) ?>">
            <td><span class="tbl__mono"><?= $p['provider_ref'] ? h($p['provider_ref']) : '<span class="tbl__none">' . ($p['status'] === 'pending' ? 'Not paid yet' : 'Paid in cash') . '</span>' ?></span><small><?= h(admin_when($p['created_at'])) ?></small></td>
            <td><a class="tbl__ref" href="<?= admin_url('booking', ['id' => $p['booking_id']]) ?>">#<?= h(substr($p['reference'], -6)) ?></a></td>
            <td><span class="tbl__person"><span class="adm-avatar adm-avatar--xs"><?= h(initials($p['customer'])) ?></span><?= h($p['customer']) ?></span></td>
            <td><span class="method"><i class="seg__key seg__part--<?= $tones[$p['method']] ?>"></i><?= h(PAYMENT_METHODS[$p['method']]) ?></span></td>
            <td><span class="chip chip--<?= $chip[$p['status']][0] ?>"><i></i><?= $chip[$p['status']][1] ?></span></td>
            <td class="num<?= $p['status'] === 'refunded' ? ' is-minus' : '' ?>"><?= $p['status'] === 'refunded' ? '−' : '' ?><?= rwf($p['amount']) ?> RWF</td>
            <td>
              <?php if ($p['status'] === 'success'): ?>
                <span class="tbl__actions"><button type="button" class="btn-sm btn-sm--line" data-fill-dialog="refund" data-fill="<?= h(json_encode(['reference' => $p['reference'], 'customer' => $p['customer'], 'method_label' => PAYMENT_METHODS[$p['method']], 'provider' => $p['provider_ref'] ?? 'Cash', 'paid' => rwf($p['amount']) . ' RWF', 'amount' => (int) $p['amount'], 'done' => 'Refund of ' . rwf($p['amount']) . ' RWF started. It goes back by ' . PAYMENT_METHODS[$p['method']] . '.'], JSON_UNESCAPED_UNICODE)) ?>">Refund</button></span>
              <?php elseif ($p['status'] === 'pending'): ?>
                <span class="tbl__actions" data-demo-form><button type="button" class="btn-sm btn-sm--line" data-demo-btn data-done="Reminder sent to the customer.">Send reminder</button></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p class="tbl__empty" data-filter-empty hidden>No payments match.</p>
  </div>
</section>

<!-- Refund: filled from the row (admin.js data-fill) -->
<dialog class="adm-dialog adm-dialog--sm" id="refund" aria-labelledby="refund-title">
  <form method="dialog" class="adm-dialog__box" data-demo-form>
    <header class="adm-dialog__head">
      <h2 id="refund-title">Refund <span data-f="reference"></span></h2>
      <button type="submit" value="close" class="adm-dialog__x" aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="step" data-step="form">
    <dl class="sumbox">
      <div><dt>Customer</dt><dd data-f="customer"></dd></div>
      <div><dt>Paid</dt><dd data-f="paid"></dd></div>
      <div><dt>Method</dt><dd data-f="method_label"></dd></div>
      <div><dt>Transaction</dt><dd class="tbl__mono" data-f="provider"></dd></div>
    </dl>
    <label class="adm-field"><span>Amount to refund <em>(RWF)</em></span><input class="input" type="number" name="amount" min="0" step="500"></label>
    <label class="adm-field"><span>Reason</span>
      <select class="input" name="reason"><option>Booking cancelled</option><option>Customer not happy with the wash</option><option>Charged twice</option><option>Other</option></select>
    </label>
    <p class="adm-dialog__hint">The money goes back the way the customer paid.</p>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg">Cancel</button>
      <button type="button" class="btn-sm btn-sm--danger btn-sm--lg" data-step-next>Refund</button>
    </footer>
    </div>

    <!-- Second step: are you sure? -->
    <div class="step confirm" data-step="confirm" hidden>
      <span class="confirm__icon"><?= icon('cash') ?></span>
      <h3 class="confirm__title">Refund <b data-live="amount"></b> RWF to <span data-f="customer"></span>?</h3>
      <p class="confirm__text">The money goes back by <span data-f="method_label"></span>. A refund cannot be undone.</p>
      <footer class="adm-dialog__foot confirm__foot">
        <button type="button" class="btn-sm btn-sm--lg" data-step-back>No, go back</button>
        <button type="button" class="btn-sm btn-sm--danger btn-sm--lg" data-demo-btn data-f-done>Yes, refund</button>
      </footer>
    </div>
  </form>
</dialog>
