<?php
/**
 * E-KINAMBA — Create an account page. The layout and form live in includes/partials/auth.php,
 * the sending in includes/auth.php (PHP calls the API), instant field checks in assets/js/auth.js.
 */

declare(strict_types=1);

require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/data.php';
require __DIR__ . '/includes/auth.php';

auth_session_start();
$auth = auth_handle_request('signup');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create an account — E-KINAMBA</title>
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/favicon.svg') ?>">
  <link rel="preload" href="assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
  <script src="<?= asset('assets/js/auth.js') ?>" defer></script>
</head>
<body class="auth-page">
  <?php partial('auth', ['mode' => 'signup', 'auth' => $auth]); ?>
</body>
</html>
