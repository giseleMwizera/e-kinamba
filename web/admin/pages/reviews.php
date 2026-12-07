<?php
/*
 * Reviews: KPI cards, rating breakdown (meter list: one bar per star level), and a list of reviews
 * (customer on the left, review on the right, Make public + Reply by email) with filters. Fields follow the reviews table (booking, customer, rating 1–5, comment). Low ratings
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
// Per customer: email (for Reply), money paid across their bookings, and how many reviews they left
$emails = array_column(sample_customers(), 'email', 'full_name');
$spentBy = [];
foreach (sample_bookings() as $b) {
    if ($b['payment_status'] === 'paid') {
        $spentBy[$b['customer']] = ($spentBy[$b['customer']] ?? 0) + $b['total_amount'];
    }
}
$reviewsBy = array_count_values(array_column($reviews, 'customer'));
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

    <div class="rlist" data-filter-table data-cols="<?= h(json_encode(['Date', 'Customer', 'Rating', 'Comment', 'Booking', 'Package', 'Driver', 'Car wash', 'Follow-up'])) ?>" data-sorts='[{"l": "Newest first", "k": "date", "d": "desc"}, {"l": "Lowest rating first", "k": "rating", "d": "asc"}, {"l": "Highest rating first", "k": "rating", "d": "desc"}]'>
      <?php foreach (array_values($reviews) as $i => $r):
          $isLow = $r['rating'] <= 3;
          $email = $emails[$r['customer']] ?? null;
          $first = explode(' ', $r['customer'])[0];
          // Reply: the same email (to, subject, greeting) in Gmail, Outlook or the computer's mail app
          $subject = 'Your E-KINAMBA review';
          $body = "Hi $first,\n\nThank you for rating your " . $r['package'] . ' (' . $r['reference'] . ").\n\n";
          $mail = $email ? [
              'gmail'   => 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode($email) . '&su=' . rawurlencode($subject) . '&body=' . rawurlencode($body),
              'outlook' => 'https://outlook.office.com/mail/deeplink/compose?to=' . rawurlencode($email) . '&subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body),
              'app'     => 'mailto:' . $email . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body),
          ] : null; ?>
        <article class="rrow" id="<?= row_id('review', $r['booking_id']) ?>" data-filter-item data-s-date="<?= h($r['created_at']) ?>" data-s-rating="<?= $r['rating'] ?>" data-stage="<?= $stageOf($r) ?>"
                 data-text="<?= h(strtolower($r['customer'] . ' ' . ($r['driver'] ?? '') . ' ' . ($r['comment'] ?? ''))) ?>"
                 data-row="<?= h(json_encode([date('j M Y, H:i', strtotime($r['created_at'])), $r['customer'], $r['rating'] . ' / 5', $r['comment'] ?? '', $r['reference'], $r['package'], $r['driver'] ?? '', $r['car_wash'] ?? '',
                     $isLow ? ($r['followed_up'] ? 'Followed up' : 'Needs follow-up') : ''])) ?>">
          <!-- Who: placeholder photo (until customers can upload one), name, what they have spent and how many reviews they left -->
          <div class="rrow__who">
            <img class="rrow__avatar" src="<?= admin_asset('assets/img/avatars/placeholder-' . ($i % 3 + 1) . '.svg') ?>" alt="" width="56" height="56">
            <div>
              <p class="rrow__name"><?= h($r['customer']) ?></p>
              <p class="rrow__fact">Total spent: <b><?= rwf($spentBy[$r['customer']] ?? 0) ?> RWF</b></p>
              <p class="rrow__fact">Total reviews: <b><?= $reviewsBy[$r['customer']] ?></b></p>
            </div>
          </div>

          <!-- The review -->
          <div class="rrow__body">
            <p class="rrow__top">
              <?= $stars($r['rating']) ?>
              <span class="rrow__date"><?= h(date('j M Y', strtotime($r['created_at']))) ?></span>
              <?php if ($isLow): ?>
                <?= $r['followed_up'] ? '<span class="chip chip--done"><i></i>Followed up</span>' : '<span class="chip chip--assigned"><i></i>Needs follow-up</span>' ?>
              <?php endif; ?>
            </p>
            <p class="rrow__text"><?= $r['comment'] ? h($r['comment']) : '<span class="tbl__none">No comment, rating only.</span>' ?></p>
            <p class="rrow__meta">
              <a href="<?= admin_url('booking', ['id' => $r['booking_id']]) ?>" data-tip="Open this booking" data-tip-pos="below">#<?= h(substr($r['reference'], -6)) ?></a>
              · <?= h($r['package']) ?> · <?= icon('steering-wheel') ?><?= h($r['driver'] ?? '—') ?> · <?= h($r['car_wash'] ?? '—') ?>
            </p>

            <!-- Make public: shows the review on the home page.
                 Reply: opens a new email to the customer (Gmail, Outlook or the mail app). -->
            <div class="rrow__actions">
              <button type="button" class="rrow__btn" data-public-toggle aria-pressed="false" data-tip="Show this review on the home page" data-tip-pos="below">
                <?= icon('eye') ?><span>Make public</span>
              </button>
              <?php if ($mail): ?>
                <div class="mailpick" data-mailpick>
                  <button type="button" class="rrow__btn" aria-haspopup="true" aria-expanded="false" data-mailpick-btn><?= icon('mail') ?>Reply by email<?= icon('chevron-down', 'mailpick__chev') ?></button>
                  <div class="mailpick__menu" role="menu" hidden>
                    <p class="mailpick__to">To <b><?= h($email) ?></b></p>
                    <a role="menuitem" href="<?= h($mail['gmail']) ?>" target="_blank" rel="noopener" data-no-spa><?= icon('mail') ?>Write in Gmail</a>
                    <a role="menuitem" href="<?= h($mail['outlook']) ?>" target="_blank" rel="noopener" data-no-spa><?= icon('mail') ?>Write in Outlook</a>
                    <a role="menuitem" href="<?= h($mail['app']) ?>" data-no-spa><?= icon('mail') ?>Open my email app</a>
                    <button type="button" role="menuitem" data-copy="<?= h($email) ?>"><?= icon('check') ?>Copy email address</button>
                  </div>
                </div>
              <?php else: ?>
                <span class="rrow__btn is-disabled" data-tip="This customer has no email on file" data-tip-pos="below"><?= icon('mail') ?>Reply by email</span>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
      <p class="tbl__empty" data-filter-empty hidden>No reviews match.</p>
    </div>
  </section>
</div>
