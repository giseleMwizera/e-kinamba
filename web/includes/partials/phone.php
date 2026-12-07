<?php
/*
 * Phone illustration of the E-KINAMBA customer app (plain HTML/CSS, not a screenshot).
 * Needs $screen: 'home' (welcome, next wash, quick actions), 'trip' (booking progress) or
 * 'packages' (package list). Optional $class for extra classes on the phone, and $hero = true for a
 * curved cyan header across the top of the screen (trip and packages screens).
 * Content comes from data.php so prices and steps always match the site.
 */
$screen = $screen ?? 'home';
$popular = PACKAGES[0];
foreach (PACKAGES as $p) {
    if (!empty($p['popular'])) {
        $popular = $p;
    }
}
// Bottom bar, as the mobile apps will have it: a floating rounded bar with four tabs; the open tab's icon
// sits in a raised cyan circle that lifts the bar's top edge.
$tabs = [['map-pin-home', 'Home'], ['calendar', 'Bookings'], ['route', 'Track'], ['user', 'Profile']];
$activeTab = $screen === 'trip' ? 2 : ($screen === 'packages' ? 1 : 0);
?>
<div class="mphone<?= !empty($hero) ? ' mphone--hero' : '' ?><?= !empty($class) ? ' ' . h($class) : '' ?>" aria-hidden="true">
  <div class="mphone__screen">
    <div class="mphone__notch"></div>
    <div class="mphone__status"><span>9:41</span><span class="mphone__bars"><i></i><i></i><i></i></span></div>

    <div class="mui">
      <?php if ($screen === 'home'): ?>
        <div class="mui__head">
          <div>
            <p class="mui__muted">Welcome</p>
            <p class="mui__name">Jean H. <small>Customer</small></p>
          </div>
          <span class="mui__avatar"><?= icon('car') ?></span>
        </div>

        <div class="mui__row"><b>RWF</b><span>Car <b>1/1</b> <?= icon('chevron-down') ?></span></div>

        <div class="mui__card">
          <p class="mui__muted">Next wash total</p>
          <p class="mui__amount"><?= rwf($popular['price'] + PICKUP_DELIVERY_FEE) ?><sup>RWF</sup></p>
          <p class="mui__tiny"><?= h($popular['name']) ?> + pickup</p>
          <div class="mui__chips"><span class="mui__chip">Book again</span><span class="mui__chip mui__chip--soft">Track</span><span class="mui__card-icon"><?= icon('calendar') ?></span></div>
        </div>

        <p class="mui__section"><?= icon('route') ?>Quick actions</p>
        <div class="mui__tiles">
          <span><b>Book a wash</b><?= icon('calendar') ?></span>
          <span><b>Track car</b><?= icon('route') ?></span>
          <span><b>Packages</b><?= icon('diamond') ?></span>
          <span><b>My cars</b><?= icon('car') ?></span>
        </div>

      <?php elseif ($screen === 'trip'): ?>
        <div class="mui__head mui__head--hero">
          <div>
            <p class="mui__muted">Your booking</p>
            <p class="mui__name"><?= h($popular['name']) ?></p>
          </div>
          <span class="mui__avatar"><?= icon('route') ?></span>
        </div>
        <div class="mui__card mui__card--dark">
          <p class="mui__muted">Status</p>
          <p class="mui__status">At the partner car wash</p>
          <span class="mui__bar"><i></i></span>
        </div>
        <ol class="mui__trip">
          <?php foreach (STEPS as $i => $step): ?>
            <li class="<?= $i < 2 ? 'is-done' : ($i === 2 ? 'is-now' : '') ?>">
              <span><?= icon($i < 2 ? 'check' : $step['icon']) ?></span>
              <b><?= h($step['title']) ?></b>
              <small><?= $i < 2 ? 'Done' : ($i === 2 ? 'Now' : 'Next') ?></small>
            </li>
          <?php endforeach; ?>
        </ol>

      <?php else: ?>
        <div class="mui__hero-centre">
          <p class="mui__muted">Washes start from</p>
          <p class="mui__hero-amount"><?= rwf(min(array_column(PACKAGES, 'price'))) ?> RWF</p>
        </div>
        <p class="mui__title">Packages</p>
        <ul class="mui__list">
          <?php foreach (PACKAGES as $p): ?>
            <li><span><?= icon($p['icon']) ?></span><b><?= h($p['name']) ?><small><?= h($p['description']) ?></small></b><em><?= rwf($p['price']) ?></em></li>
          <?php endforeach; ?>
        </ul>
        <p class="mui__tiny mui__note">+ <?= rwf(PICKUP_DELIVERY_FEE) ?> RWF pickup &amp; delivery</p>
      <?php endif; ?>

      <nav class="mui__tabs">
        <?php foreach ($tabs as $i => [$ic, $label]): ?>
          <?php if ($i === $activeTab): ?>
            <span class="mui__tab is-on"><span class="mui__tab-raise"><?= icon($ic) ?></span></span>
          <?php else: ?>
            <span class="mui__tab"><?= icon($ic) ?></span>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>
</div>
