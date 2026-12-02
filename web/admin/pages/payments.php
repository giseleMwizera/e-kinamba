<?php
/*
 * Payments: KPI cards, money received split by method (segmented bar), payments table with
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

<!-- Received, split by method: one whole in parts → tall segmented bar with a legend -->
<section class="ccard">
  <header class="ccard__head">
    <h2>Received by payment method</h2>
    <span class="kcard__delta"><?= rwf($received) ?> RWF in total</span>
  </header>
  <div class="seg" role="img" aria-label="<?= h(implode(', ', array_map(fn ($k) => PAYMENT_METHODS[$k] . ' ' . rwf($methodTotals[$k]) . ' RWF', array_keys(array_filter($methodTotals))))) ?>">
    <?php foreach ($methodTotals as $k => $v): if (!$v) continue; $share = round($v / $received * 100); ?>
      <span class="seg__part seg__part--<?= $tones[$k] ?>" style="flex-grow: <?= $v ?>" tabindex="0">
        <?php if ($share >= 10): ?><em><?= $share ?>%</em><?php endif; ?>
        <span class="lchart__tip seg__tip"><b><?= rwf($v) ?> RWF</b><small><?= h(PAYMENT_METHODS[$k]) ?> · <?= $share ?>%</small></span>
      </span>
    <?php endforeach; ?>
  </div>
  <ul class="seg__legend">
    <?php foreach ($methodTotals as $k => $v): ?>
      <li><i class="seg__key seg__part--<?= $tones[$k] ?>"></i><?= h(PAYMENT_METHODS[$k]) ?><b><?= rwf($v) ?> RWF</b></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="tcard">
  <div class="tcard__bar">
    <label class="adm-search adm-search--box">
      <?= icon('search', 'adm-search__icon') ?>
      <input type="search" placeholder="Search for a booking, customer or transaction ID" aria-label="Search payments" data-filter-search>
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
          <tr data-s-date="<?= h($p['at']) ?>" data-s-amount="<?= (int) $p['amount'] ?>" data-stage="<?= h($p['status']) ?>" data-text="<?= h(strtolower($p['reference'] . ' ' . $p['customer'] . ' ' . ($p['provider_ref'] ?? ''))) ?>">
            <td><span class="tbl__mono"><?= $p['provider_ref'] ? h($p['provider_ref']) : '<span class="tbl__none">' . ($p['status'] === 'pending' ? 'Not paid yet' : 'Paid in cash') . '</span>' ?></span><small><?= h(admin_when($p['at'])) ?></small></td>
            <td><a class="tbl__ref" href="<?= admin_url('booking', ['id' => $p['booking_id']]) ?>">#<?= h(substr($p['reference'], -6)) ?></a></td>
            <td><span class="tbl__person"><span class="adm-avatar adm-avatar--xs"><?= h(initials($p['customer'])) ?></span><?= h($p['customer']) ?></span></td>
            <td><span class="method"><i class="seg__key seg__part--<?= $tones[$p['method']] ?>"></i><?= h(PAYMENT_METHODS[$p['method']]) ?></span></td>
            <td><span class="chip chip--<?= $chip[$p['status']][0] ?>"><i></i><?= $chip[$p['status']][1] ?></span></td>
            <td class="num<?= $p['status'] === 'refunded' ? ' is-minus' : '' ?>"><?= $p['status'] === 'refunded' ? '−' : '' ?><?= rwf($p['amount']) ?> RWF</td>
            <td>
              <?php if ($p['status'] === 'success'): ?>
                <span class="tbl__actions" data-demo-form><button type="button" class="btn-sm btn-sm--line" data-demo-btn>Refund</button></span>
              <?php elseif ($p['status'] === 'pending'): ?>
                <span class="tbl__actions" data-demo-form><button type="button" class="btn-sm btn-sm--line" data-demo-btn>Send reminder</button></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p class="tbl__empty" data-filter-empty hidden>No payments match.</p>
  </div>
</section>
<p class="demo-note">Refunds and reminders are a design preview: nothing is sent or refunded yet.</p>
