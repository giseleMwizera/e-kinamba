<?php
/**
 * E-KINAMBA — Welcome screen for phones (the first screen a phone sees when it opens the site,
 * once per visit: index.php sends phones here). The foamy car (same as the sign-in page) on the curved
 * soft-cyan panel, and below it a headline per step, dots and Get Started (opens Login, which links to Create an account).
 * Wider screens go to the home page. Headlines change on their own, by swiping, or with the dots: assets/js/welcome.js.
 */

declare(strict_types=1);

require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/data.php';

// The four steps of the service; the car stays, the words change.
$slides = [
    ['title' => 'Car wash, <span>at home</span>',  'text' => 'Book from your phone, we do the rest.'],
    ['title' => 'We <span>pick it up</span>',       'text' => 'A verified driver collects your car.'],
    ['title' => 'Track it <span>live</span>',       'text' => 'Picked up, washed, on its way back.'],
    ['title' => 'Back, <span>shining</span>',       'text' => 'Delivered clean. Pay by MoMo or card.'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#d6f3fa">
  <title>Welcome — E-KINAMBA</title>
  <meta name="description" content="On-demand car wash in Kigali: book, we pick up, wash and deliver.">
  <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/favicon.svg') ?>">
  <link rel="preload" href="assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
  <script>
    /* Seen once per visit, so the home page doesn't send this phone back here. Wide screens: home page. */
    try { sessionStorage.setItem('ek-welcomed', '1'); } catch (e) {}
    if (window.matchMedia('(min-width: 600px)').matches) location.replace('./');
  </script>
  <script src="<?= asset('assets/js/welcome.js') ?>" defer></script>
</head>
<body class="welcome-page">
  <main class="welcome" data-welcome>
    <!-- Curved soft-cyan panel (the same curve as the sign-in page on phones): logo, Skip and the car -->
    <div class="welcome__panel">
    <header class="welcome__top">
      <?php partial('logo'); ?>
      <a href="sign-in.php" class="welcome__skip">Skip</a>
    </header>

    <!-- The car -->
    <div class="welcome__car" aria-hidden="true">
      <img src="<?= asset('assets/img/car-wash.jpg') ?>" alt="" width="1536" height="1024" fetchpriority="high">
    </div>

    </div>

    <div class="welcome__bottom">
      <div class="welcome__copy" aria-live="polite">
        <?php foreach ($slides as $i => $s): ?>
          <div class="welcome__slide<?= $i === 0 ? ' is-active' : '' ?>" data-slide<?= $i ? ' hidden' : '' ?>>
            <h1 class="welcome__title"><?= $s['title'] ?></h1>
            <p class="welcome__text"><?= h($s['text']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="welcome__dots" role="tablist" aria-label="Slides">
        <?php foreach ($slides as $i => $s): ?>
          <button type="button" role="tab" class="welcome__dot<?= $i === 0 ? ' is-active' : '' ?>" aria-label="Slide <?= $i + 1 ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" data-dot="<?= $i ?>"><i></i></button>
        <?php endforeach; ?>
      </div>

      <!-- Opens Login; people without an account tap Create an account there -->
      <a href="sign-in.php" class="welcome__cta">Get Started <?= icon('arrow-right') ?></a>
    </div>
  </main>
</body>
</html>
