<?php
/**
 * E-KINAMBA — Get the app page. Every Book / Get Started button leads here: bookings are made in
 * the customer app (mobile/customer_app).
 *
 * Left: headline, intro and the store badges (partials/store-badges.php). Right: the app on a phone
 * (partials/phone.php) with three floating cards. The apps are not in the stores yet, so the badges
 * show "Coming soon" until APP_STORE_URL / PLAY_STORE_URL are set in includes/data.php.
 */

declare(strict_types=1);

require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/data.php';

$phoneTel = preg_replace('/[^\d+]/', '', CONTACT_PHONE);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Get the app — E-KINAMBA</title>
  <meta name="description" content="Book a car wash in Kigali with the E-KINAMBA app: we pick up your car, get it washed and bring it back.">
  <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/favicon.svg') ?>">
  <link rel="preload" href="assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
  <script src="<?= asset('assets/js/main.js') ?>" defer></script>
</head>
<body class="app-page">
  <?php partial('header', ['base' => './', 'hideBook' => true]); ?>

  <div class="app">
    <main class="app__main">
      <!-- Left: words and store badges -->
      <section class="app__copy">
        <p class="app__eyebrow">The E-KINAMBA app</p>
        <h1 class="app__title">
          <span>Book &amp; Track Your Car Wash</span>
          <span>With <span class="app__brand">E-KINAMBA
            <svg class="app__scribble" viewBox="0 0 300 24" preserveAspectRatio="none" aria-hidden="true" focusable="false">
              <path d="M4 15C60 6 140 4 296 9"/><path d="M14 21C90 14 170 13 262 17"/>
            </svg></span></span>
        </h1>
        <p class="app__lead">Choose a package, pick a time and follow your car from pickup to delivery, all in our app.</p>

        <?php partial('store-badges'); ?>

        <?php if (PLAY_STORE_URL === '' && APP_STORE_URL === ''): ?>
          
        <?php endif; ?>
      </section>

      <!-- Right: the app on a phone, with three floating cards -->
      <section class="app__visual" aria-label="Illustration of the E-KINAMBA app">
        <?php partial('phone', ['screen' => 'home', 'hero' => true]); ?>

        <div class="fcard fcard--a" aria-hidden="true">
          <span class="fcard__avatar"><?= icon('steering-wheel') ?></span>
          <span class="fcard__text"><small>Pickup</small><b>Driver on the way</b></span>
        </div>
        <div class="fcard fcard--b" aria-hidden="true">
          <span class="fcard__avatar fcard__avatar--cyan"><?= icon('car-wash') ?></span>
          <span class="fcard__text"><small>Standard Wash</small><b><?= rwf(PACKAGES[1]['price']) ?> RWF</b></span>
          <span class="fcard__end"><?= icon('arrow-up-right') ?></span>
        </div>
        <div class="fcard fcard--c" aria-hidden="true">
          <span class="fcard__avatar"><?= icon('check') ?></span>
          <span class="fcard__text"><small>Delivered</small><b>Car back, clean</b></span>
          <span class="fcard__end fcard__end--ink"><?= icon('map-pin-home') ?></span>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
