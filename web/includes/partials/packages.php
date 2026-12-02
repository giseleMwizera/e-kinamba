<section id="packages" class="section">
  <div class="container">
    <header class="plans__head">
      <p class="plans__label">Our packages</p>
      <h2 class="h2 plans__title">Choose the wash that suits your car</h2>
      <p class="plans__lead">Every package includes pickup and delivery, for <?= rwf(PICKUP_DELIVERY_FEE) ?> RWF extra.</p>
    </header>

    <!--
      Four plan cards. The selected one is highlighted (tinted, cyan rule and button); it starts on
      the popular plan and changes when a package is picked in the nav dropdown or a card is clicked
      (main.js). Hovering or focusing another card previews the highlight there (CSS).
    -->
    <ul class="plans">
      <?php foreach (PACKAGES as $package):
          $popular = !empty($package['popular']); ?>
        <li class="plan<?= $popular ? ' plan--popular is-selected' : '' ?>" id="package-<?= h(package_slug($package)) ?>" data-plan="<?= h(package_slug($package)) ?>">
          <?php if ($popular): ?><span class="plan__tag">Most popular</span><?php endif; ?>
          <h3 class="plan__name"><?= h($package['name']) ?></h3>

          <p class="plan__price"><?= rwf($package['price']) ?><span>RWF</span></p>
          <p class="plan__desc"><?= h($package['description']) ?></p>

          <hr class="plan__rule">

          <ul class="plan__features">
            <?php foreach ($package['features'] as $feature): ?>
              <li><span class="plan__check"><?= icon('check') ?></span><?= h($feature) ?></li>
            <?php endforeach; ?>
          </ul>

          <div class="plan__foot">
            <p class="plan__total">Total with pickup <strong><?= rwf($package['price'] + PICKUP_DELIVERY_FEE) ?> RWF</strong></p>
            <a href="get-the-app.php" class="btn btn--lg plan__book">Book <?= h($package['short']) ?></a>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
