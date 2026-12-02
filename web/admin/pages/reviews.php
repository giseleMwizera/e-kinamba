<?php
/*
 * Reviews: KPI cards, rating breakdown (meter list: one bar per star level), and review cards with
 * filters. Fields follow the reviews table (booking, customer, rating 1–5, comment). Low ratings
 * are flagged for follow-up. DESIGN ONLY: no review endpoints yet; nothing is saved.
 */
$reviews = sample_reviews();
$n = count($reviews);
$avg = $n ? array_sum(array_column($reviews, 'rating')) / $n : 0;
$dist = array_fill(1, 5, 0);
foreach ($reviews as $r) { $dist[$r['rating']]++; }
$low = array_filter($reviews, fn ($r) => $r['rating'] <= 3);
$open = array_filter($low, fn ($r) => !$r['followed_up']);
$withComment = array_filter($reviews, fn ($r) => $r['comment']);
$stageOf = fn ($r) => $r['rating'] >= 4 ? 'good' : 'low';
$stars = function (int $n): string {
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<span class="' . ($i <= $n ? 'is-on' : '') . '">' . icon('star') . '</span>';
    }
    return '<span class="stars" aria-label="' . $n . ' out of 5">' . $out . '</span>';
};
$tabs = ['all' => ['All', $n], 'good' => ['4–5 stars', $n - count($low)], 'low' => ['3 stars or less', count($low)]];
?>
<section class="kpi-row">
  <article class="kcard">
    <p class="kcard__label"><span class="kcard__icon"><?= icon('star') ?></span>Average rating</p>
    <p class="kcard__value"><?= number_format($avg, 1) ?> <small class="kcard__of">/ 5</small></p>
    <p class="kcard__delta">From <?= $n ?> reviews</p>
  </article>
  <article class="kcard">
    <p class="kcard__label"><span class="kcard__icon"><?= icon('check') ?></span>5-star reviews</p>
    <p class="kcard__value"><?= $n ? round($dist[5] / $n * 100) : 0 ?>%</p>
    <p class="kcard__delta"><?= $dist[5] ?> of <?= $n ?></p>
  </article>
  <article class="kcard">
    <p class="kcard__label"><span class="kcard__icon"><?= icon('chat') ?></span>With a comment</p>
    <p class="kcard__value"><?= count($withComment) ?></p>
    <p class="kcard__delta">Customers who wrote something</p>
  </article>
  <article class="kcard">
    <p class="kcard__label"><span class="kcard__icon"><?= icon('bell') ?></span>Needs follow-up</p>
    <p class="kcard__value"><?= count($open) ?></p>
    <p class="kcard__delta">3 stars or less, not followed up</p>
  </article>
</section>

<div class="rv">
  <!-- Rating breakdown: meter list (name, bar, figure per row) -->
  <section class="ccard rv__dist">
    <header class="ccard__head"><h2>Rating breakdown</h2></header>
    <ul class="meters">
      <?php for ($s = 5; $s >= 1; $s--): $pct = $n ? round($dist[$s] / $n * 100) : 0; ?>
        <li>
          <span class="meters__name"><?= $s ?> <?= icon('star') ?></span>
          <span class="meters__track"><i style="width: <?= $pct ?>%"></i></span>
          <span class="meters__fig"><?= $dist[$s] ?></span>
        </li>
      <?php endfor; ?>
    </ul>
    <p class="kcard__delta">Customers rate a booking once it is completed, in the app.</p>
  </section>

  <!-- Reviews -->
  <section class="rv__list">
    <div class="adm-toolbar">
      <div class="tabs" role="tablist" aria-label="Filter reviews" data-filter-tabs>
        <?php foreach ($tabs as $key => [$label, $count]): ?>
          <button type="button" role="tab" class="tabs__tab<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= h($label) ?><em><?= $count ?></em></button>
        <?php endforeach; ?>
      </div>
      <label class="adm-search adm-search--inline">
        <?= icon('search', 'adm-search__icon') ?>
        <input type="search" placeholder="Customer, driver or word" aria-label="Search reviews" data-filter-search>
      </label>
    </div>

    <div class="rcards" data-filter-table data-sorts='[{"l": "Newest first", "k": "date", "d": "desc"}, {"l": "Lowest rating first", "k": "rating", "d": "asc"}, {"l": "Highest rating first", "k": "rating", "d": "desc"}]'>
      <?php foreach ($reviews as $r): $isLow = $r['rating'] <= 3; ?>
        <article class="rcard<?= $isLow && !$r['followed_up'] ? ' rcard--flag' : '' ?>" data-filter-item data-s-date="<?= h($r['at']) ?>" data-s-rating="<?= $r['rating'] ?>" data-stage="<?= $stageOf($r) ?>"
                 data-text="<?= h(strtolower($r['customer'] . ' ' . ($r['driver'] ?? '') . ' ' . ($r['comment'] ?? ''))) ?>">
          <header class="rcard__head">
            <span class="adm-avatar adm-avatar--xs"><?= h(initials($r['customer'])) ?></span>
            <span class="rcard__who"><b><?= h($r['customer']) ?></b><small><?= h(admin_when($r['at'])) ?></small></span>
            <?= $stars($r['rating']) ?>
          </header>
          <p class="rcard__text"><?= $r['comment'] ? '“' . h($r['comment']) . '”' : '<span class="tbl__none">No comment, rating only.</span>' ?></p>
          <footer class="rcard__foot">
            <a class="rcard__booking" href="<?= admin_url('booking', ['id' => $r['booking_id']]) ?>">#<?= h(substr($r['reference'], -6)) ?> · <?= h($r['package']) ?></a>
            <span class="rcard__meta"><?= icon('steering-wheel') ?><?= h($r['driver'] ?? '—') ?> · <?= h($r['car_wash'] ?? '—') ?></span>
            <?php if ($isLow): ?>
              <?php if ($r['followed_up']): ?>
                <span class="chip chip--done"><i></i>Followed up</span>
              <?php else: ?>
                <span class="rcard__actions" data-demo-form>
                  <a class="btn-sm btn-sm--line" href="tel:<?= h(preg_replace('/[^\d+]/', '', array_column(sample_bookings(), 'customer_phone', 'id')[$r['booking_id']])) ?>" data-no-spa><?= icon('phone') ?>Call</a>
                  <button type="button" class="btn-sm btn-sm--accent" data-demo-btn>Mark followed up</button>
                  <span class="demo-note" data-demo-note hidden>Design preview: nothing was saved.</span>
                </span>
              <?php endif; ?>
            <?php endif; ?>
          </footer>
        </article>
      <?php endforeach; ?>
      <p class="tbl__empty" data-filter-empty hidden>No reviews match.</p>
    </div>
  </section>
</div>
