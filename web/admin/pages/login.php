<?php
/*
 * Admin sign in (staff only). DESIGN MODE: the form just opens the dashboard.
 * Later: POST /api/auth/login, then allow only staff roles (super_admin, operations_manager,
 * dispatcher, finance_officer, customer_support, driver_manager, partner_manager).
 */
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in — E-KINAMBA Admin</title>
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/svg+xml" href="<?= admin_asset('assets/img/favicon.svg') ?>">
  <link rel="stylesheet" href="<?= admin_asset('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= admin_asset('assets/css/admin.css') ?>">
</head>
<body class="adm-login-page">
  <main class="adm-login">
    <div class="adm-login__card">
      <div class="adm-login__brand"><?php partial('logo'); ?><span class="adm-side__tag">Admin</span></div>
      <h1 class="adm-login__title">Staff sign in</h1>
      <p class="adm-login__text">For E-KINAMBA operations staff only.</p>

      <form class="adm-login__form" action="./" method="get">
        <input type="hidden" name="page" value="overview">
        <label class="adm-field">
          <span>Phone or email</span>
          <input class="input" name="identifier" autocomplete="username" placeholder="admin@ekinamba.rw">
        </label>
        <label class="adm-field">
          <span>Password</span>
          <input class="input" type="password" name="password" autocomplete="current-password" placeholder="Your password">
        </label>
        <button type="submit" class="auth__submit adm-login__btn"><span>Sign in</span><span class="auth__submit-icon"><?= icon('arrow-right') ?></span></button>
      </form>
      <p class="adm-login__note"><?= icon('eye') ?>Design preview: no password is checked yet.</p>
    </div>
  </main>
</body>
</html>
