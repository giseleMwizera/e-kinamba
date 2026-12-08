<?php
/*
 * Overview (minimal, like the reference): four KPI cards with a change vs last week,
 * two charts (bookings this week vs last week; paid revenue), and a bookings table.
 * Numbers: GET /api/admin/overview (admin_overview()); table: GET /api/bookings. Sample data when
 * API_CONNECTED is off.
 */
['data' => $ov, 'error' => $loadError] = admin_overview();
$all = admin_bookings()['rows'];
$week = $ov['week'] ?? sample_week();
$sum = fn (string $k) => array_sum(array_column($week, $k));
/* % change vs last week; null when last week was 0 (no % possible), see $vsNote. */
$pct = fn ($now, $before) => $before ? round(($now - $before) / $before * 100, 1) : null;
$vsNote = fn ($now) => $now ? 'New — nothing last week' : 'None this week or last week';
$bk = $sum('bookings'); $bkPrev = $sum('prev');
$rev = $sum('revenue'); $revPrev = $sum('prev_revenue');
$active = count(array_filter($all, fn ($b) => in_array(ADMIN_STATUSES[$b['status']]['stage'], ['new', 'assigned', 'progress'], true)));
$waiting = count(array_filter($all, fn ($b) => in_array($b['status'], ['requested', 'payment_confirmed'], true)));
$drivers = sample_drivers();
$free = count(array_filter($drivers, fn ($d) => $d['availability'] === 'available' && $d['is_verified']));
$driversTotal = count($drivers);
if ($ov) {
    $active = (int) $ov['active_bookings'];
    $waiting = (int) $ov['waiting_for_driver'];
    $free = (int) $ov['drivers_available'];
    $driversTotal = (int) $ov['drivers_total'];
}

$kpis = [
    ['icon' => 'calendar', 'label' => 'Bookings this week', 'value' => (string) $bk, 'delta' => $pct($bk, $bkPrev), 'note' => $vsNote($bk)],
    ['icon' => 'tag', 'label' => 'Revenue paid this week', 'value' => rwf($rev) . ' RWF', 'delta' => $pct($rev, $revPrev), 'note' => $vsNote($rev)],
    ['icon' => 'route', 'label' => 'Active bookings', 'value' => (string) $active, 'note' => $waiting . ' waiting for a driver'],
    ['icon' => 'steering-wheel', 'label' => 'Drivers available', 'value' => $free . ' of ' . $driversTotal, 'note' => 'Right now'],
];

/** Line chart: 7 points in a 0–100 × 0–100 box (y grows down), scaled to $top. */
$path = function (array $vals, int $top): string {
    $n = count($vals) - 1;
    $p = [];
    foreach ($vals as $i => $v) {
        $p[] = round($i / $n * 100, 2) . ',' . round(100 - $v / $top * 100, 2);
    }
    return 'M' . implode(' L', $p);
};
/** Smooth curve through the same points (Catmull-Rom turned into cubic Béziers), like the reference. */
$smooth = function (array $vals, int $top): string {
    $n = count($vals) - 1;
    $pt = [];
    foreach ($vals as $i => $v) {
        $pt[] = [$i / $n * 100, 100 - $v / $top * 100];
    }
    $d = 'M' . round($pt[0][0], 2) . ',' . round($pt[0][1], 2);
    for ($i = 0; $i < $n; $i++) {
        $p0 = $pt[max($i - 1, 0)]; $p1 = $pt[$i]; $p2 = $pt[$i + 1]; $p3 = $pt[min($i + 2, $n)];
        $c1 = [$p1[0] + ($p2[0] - $p0[0]) / 6, $p1[1] + ($p2[1] - $p0[1]) / 6];
        $c2 = [$p2[0] - ($p3[0] - $p1[0]) / 6, $p2[1] - ($p3[1] - $p1[1]) / 6];
        $d .= sprintf(' C%.2f,%.2f %.2f,%.2f %.2f,%.2f', $c1[0], $c1[1], $c2[0], $c2[1], $p2[0], $p2[1]);
    }
    return $d;
};
/** A round top for a chart's y axis (4 equal steps) that fits every value, at least $min. */
$scale = function (array $vals, int $min): array {
    $step = max($min, max($vals ?: [0])) / 4;
    $mag = 10 ** floor(log10(max($step, 1)));
    $step = (int) (ceil($step / $mag) * $mag);
    return ['top' => $step * 4, 'ticks' => [$step * 4, $step * 3, $step * 2, $step, 0]];
};
$bkVals = array_merge(array_column($week, 'bookings'), array_column($week, 'prev'));
$revVals = array_merge(array_column($week, 'revenue'), array_column($week, 'prev_revenue'));
$charts = [
    ['id' => 'bookings', 'title' => 'Bookings', 'unit' => ''] + $scale($bkVals, 4)
     + ['now' => array_column($week, 'bookings'), 'before' => array_column($week, 'prev')],
    ['id' => 'revenue', 'title' => 'Revenue paid', 'unit' => ' RWF'] + $scale($revVals, 20000)
     + ['now' => array_column($week, 'revenue'), 'before' => array_column($week, 'prev_revenue')],
];
$short = fn (int $v) => $v >= 1000 ? rtrim(rtrim(number_format($v / 1000, 1), '0'), '.') . 'K' : (string) $v;
?>
<?php if ($loadError): ?><p class="flash flash--error" role="alert"><?= h($loadError) ?></p><?php endif; ?>
<?php /* data-live-key: admin.js redraws the overview when a booking changes (live updates) and this key differs. */
$liveKey = md5(json_encode([$kpis, $week, array_map(fn ($b) => [$b['id'], $b['status'], $b['payment_status']], array_slice($all, 0, 7))])); ?>
<section class="kpi-row"<?= API_CONNECTED ? ' data-live-key="' . $liveKey . '"' : '' ?>>
  <?php foreach ($kpis as $k): ?>
    <article class="kcard">
      <p class="kcard__label"><span class="kcard__icon"><?= icon($k['icon']) ?></span><?= h($k['label']) ?></p>
      <p class="kcard__value"><?= h($k['value']) ?></p>
      <?php if (isset($k['delta'])): $up = $k['delta'] >= 0; ?>
        <p class="kcard__delta <?= $up ? 'is-up' : 'is-down' ?>">
          <span><?= $up ? '↗' : '↘' ?> <?= ($up ? '+' : '') . number_format($k['delta'], 1) ?>%</span> vs last week
        </p>
      <?php else: ?>
        <p class="kcard__delta"><?= h($k['note']) ?></p>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>

<section class="chart-row">
  <?php $c = $charts[0]; /* Bookings: line chart */ ?>
  <article class="ccard">
    <header class="ccard__head">
      <h2><?= h($c['title']) ?></h2>
      <ul class="ccard__legend"><li><i class="is-now"></i>This week</li><li><i class="is-before"></i>Last week</li></ul>
    </header>
    <div class="lchart" role="img" aria-label="Bookings per day, this week and last week">
      <div class="lchart__grid" aria-hidden="true">
        <?php foreach ($c['ticks'] as $t): ?><span><em><?= h($short($t)) ?></em></span><?php endforeach; ?>
      </div>
      <svg class="lchart__svg" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <defs>
          <linearGradient id="bk-fill" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#00bfe0" stop-opacity="0.45"/>
            <stop offset="100%" stop-color="#00bfe0" stop-opacity="0.04"/>
          </linearGradient>
        </defs>
        <path class="lchart__area lchart__area--grad" d="<?= $smooth($c['now'], $c['top']) ?> L100,100 L0,100 Z"/>
        <path class="lchart__before" d="<?= $smooth($c['before'], $c['top']) ?>" vector-effect="non-scaling-stroke"/>
        <path class="lchart__now" d="<?= $smooth($c['now'], $c['top']) ?>" vector-effect="non-scaling-stroke"/>
      </svg>
      <div class="lchart__hits">
        <?php $peak = array_search(max($c['now']), $c['now'], true); ?>
        <?php foreach ($week as $i => $d): $v = $c['now'][$i]; ?>
          <div class="lchart__hit<?= $i === count($week) - 1 ? ' is-last' : '' ?><?= $i === $peak ? ' is-peak' : '' ?>" tabindex="0" style="--x: <?= round($i / (count($week) - 1) * 100, 2) ?>%; --y: <?= round(100 - $v / $c['top'] * 100, 2) ?>%">
            <span class="lchart__guide"></span><span class="lchart__dot"></span>
            <?php if ($i === $peak): ?><span class="lchart__pill"><?= $v ?> bookings</span><?php endif; ?>
            <span class="lchart__tip"><b><?= $v ?> bookings</b><small><?= h(date('D j M', strtotime($d['date']))) ?> · last week <?= $c['before'][$i] ?></small></span>
            <span class="lchart__day<?= $i === count($week) - 1 ? ' is-today' : '' ?>"><?= h($d['day']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </article>

  <?php $c = $charts[1]; /* Revenue: grouped bar chart (this week vs last week per day) */ ?>
  <article class="ccard">
    <header class="ccard__head">
      <h2><?= h($c['title']) ?></h2>
      <ul class="ccard__legend"><li><i class="is-bar"></i>This week</li><li><i class="is-bar is-bar--before"></i>Last week</li></ul>
    </header>
    <div class="bchart" role="img" aria-label="Revenue paid per day, this week and last week">
      <div class="lchart__grid" aria-hidden="true">
        <?php foreach ($c['ticks'] as $t): ?><span><em><?= h($short($t)) ?></em></span><?php endforeach; ?>
      </div>
      <div class="bchart__cols">
        <?php foreach ($week as $i => $d): $v = $c['now'][$i]; $pv = $c['before'][$i]; ?>
          <div class="bchart__slot<?= $i === count($week) - 1 ? ' is-last' : '' ?><?= $i === 0 ? ' is-first' : '' ?>" tabindex="0">
            <span class="bchart__bar bchart__bar--before" style="height: <?= round($pv / $c['top'] * 100, 2) ?>%"></span>
            <span class="bchart__bar" style="height: <?= round($v / $c['top'] * 100, 2) ?>%"></span>
            <span class="lchart__tip bchart__tip"><b><?= h(rwf($v)) ?> RWF</b><small><?= h(date('D j M', strtotime($d['date']))) ?> · last week <?= h(rwf($pv)) ?></small></span>
            <span class="bchart__day<?= $i === count($week) - 1 ? ' is-today' : '' ?>"><?= h($d['day']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </article>
</section>
<?php
/* Latest activity: PLACEHOLDER events until the backend logs sign-ins, sign-ups and driver status. */
$activity = [
    ['who' => 'E-KINAMBA Admin',  'what' => 'signed in to the admin',            'type' => 'Admin',    'tone' => 'b', 'icon' => 'shield-check',   'created_at' => '2026-12-02 09:31'],
    ['who' => 'Claudine Mukeshimana', 'what' => 'created an account in the app', 'type' => 'Sign-up',  'tone' => 'a', 'icon' => 'users',          'created_at' => '2026-12-02 09:18'],
    ['who' => 'Claude Mugisha',   'what' => 'went online in the driver app',     'type' => 'Driver',   'tone' => 'c', 'icon' => 'steering-wheel', 'created_at' => '2026-12-02 08:46'],
    ['who' => 'Jean Habimana',    'what' => 'signed in to the app',              'type' => 'Customer', 'tone' => 'a', 'icon' => 'map-pin-home',   'created_at' => '2026-12-02 08:02'],
    ['who' => 'E-KINAMBA Admin',  'what' => 'refunded booking #000140',          'type' => 'Admin',    'tone' => 'b', 'icon' => 'cash',           'created_at' => '2026-12-01 17:20'],
    ['who' => 'Jean Paul Ndayisaba', 'what' => 'applied to become a driver',     'type' => 'Driver',   'tone' => 'c', 'icon' => 'steering-wheel', 'created_at' => '2026-12-01 15:04'],
    ['who' => 'Kevin Nkurunziza', 'what' => 'rated booking #000142 ★ 5',         'type' => 'Review',   'tone' => 'd', 'icon' => 'star',           'created_at' => '2026-12-01 18:02'],
];
usort($activity, fn ($x, $y) => strcmp($y['created_at'], $x['created_at']));
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$day = fn (string $dt) => str_starts_with($dt, $today) ? 'Today' : (str_starts_with($dt, $yesterday) ? 'Yesterday' : date('j M', strtotime($dt)));
?>
<div class="feeds">
  <!-- Latest bookings (list, like the reference) -->
  <section class="feed">
    <header class="feed__head">
      <h2>Latest bookings</h2>
      <a class="feed__go" href="<?= admin_url('bookings') ?>" aria-label="All bookings"><?= icon('arrow-right') ?></a>
    </header>
    <ul class="feed__list">
      <?php foreach (array_slice($all, 0, 7) as $b): ?>
        <li class="feed__row">
          <span class="feed__day"><?= h($day($b['created_at'])) ?><small><?= h(substr($b['created_at'], 11, 5)) ?></small></span>
          <span class="feed__main"><b><?= h($b['customer']) ?></b><small><?= h($b['package']) ?></small></span>
          <span class="feed__status"><?= status_chip($b['status']) ?></span>
          <span class="feed__amount"><?= rwf($b['total_amount']) ?> RWF</span>
          <a class="tbl__open" href="<?= admin_url('booking', ['id' => $b['id']]) ?>" aria-label="View booking <?= h($b['reference']) ?>" data-tip="View booking"><?= icon('eye') ?></a>
        </li>
      <?php endforeach; ?>
    </ul>
    <a class="feed__more" href="<?= admin_url('bookings') ?>">See more <?= icon('arrow-right') ?></a>
  </section>

  <!-- Latest activity (placeholder) -->
  <section class="feed">
    <header class="feed__head">
      <h2>Latest activity</h2>
      <a class="feed__go" href="<?= admin_url('staff') ?>" aria-label="Staff &amp; roles"><?= icon('arrow-right') ?></a>
    </header>
    <ul class="feed__list">
      <?php foreach ($activity as $a): ?>
        <li class="feed__row feed__row--act">
          <span class="feed__day"><?= h($day($a['created_at'])) ?><small><?= h(substr($a['created_at'], 11, 5)) ?></small></span>
          <span class="feed__ico feed__ico--<?= $a['tone'] ?>"><?= icon($a['icon']) ?></span>
          <span class="feed__main"><b><?= h($a['who']) ?></b><small><?= h($a['what']) ?></small></span>
          <span class="feed__type feed__type--<?= $a['tone'] ?>"><i></i><?= h($a['type']) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <a class="feed__more" href="<?= admin_url('staff') ?>">See more <?= icon('arrow-right') ?></a>
  </section>
</div>
