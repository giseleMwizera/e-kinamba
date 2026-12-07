<?php
/**
 * E-KINAMBA — landing page (plain PHP, no framework, no build step).
 *
 * Run locally:   php -S 127.0.0.1:8000 -t web
 * Then open:     http://127.0.0.1:8000
 */

declare(strict_types=1);

require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/data.php';
require __DIR__ . '/includes/auth.php';

auth_session_start();
require __DIR__ . '/includes/contact.php';

$contact = contact_handle_request();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>E-KINAMBA — Car Wash Service in Kigali</title>
  <meta name="description" content="Book online, we pick up your car, wash it at a partner car wash and deliver it back. On-demand car wash in Kigali.">
  <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/favicon.svg') ?>">
  <link rel="preload" href="assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
  <script>
    /* Phones see the welcome screen (welcome.php) first, once per visit. */
    try {
      if (window.matchMedia('(max-width: 599px)').matches && !sessionStorage.getItem('ek-welcomed')) location.replace('welcome.php');
    } catch (e) {}
  </script>
  <script src="<?= asset('assets/js/main.js') ?>" defer></script>
</head>
<body>
  <?php partial('header'); ?>

  <main>
    <?php partial('hero'); ?>
    <?php partial('about'); ?>
    <?php partial('packages'); ?>
    <?php partial('how-it-works'); ?>
    <?php partial('cta-banner'); ?>

    <section id="contact" class="section">
      <?php partial('contact', ['contact' => $contact]); ?>
    </section>
  </main>

  <?php partial('footer'); ?>
</body>
</html>
