<?php
/**
 * E-KINAMBA — Set your password (from an invitation email).
 * The link is set-password.php?token=…  PHP asks the API who the invite is for (GET /api/invites/{token}),
 * then saves the password (POST /api/auth/set-password). After that the person signs in on sign-in.php.
 */

declare(strict_types=1);

require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/data.php';
require __DIR__ . '/includes/auth.php';

auth_session_start();
$token = preg_replace('/[^a-f0-9]/', '', (string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$errors = [];
$message = '';
$done = false;
$invite = null;

if (!API_CONNECTED) {
    $message = 'Setting a password needs the E-KINAMBA API, which is not connected here.';
} elseif ($token === '') {
    $message = 'This link is not complete. Open the link from your invitation email again.';
} else {
    $res = api_request('GET', '/invites/' . $token);
    if ($res['status'] === 200) {
        $invite = $res['body']['data']['invite'] ?? null;
        if (($invite['state'] ?? '') === 'used') {
            $message = 'You already set your password with this link. Sign in with your email and password.';
            $invite = null;
        } elseif (($invite['state'] ?? '') === 'expired') {
            $message = 'This link has expired. Ask the admin who invited you to send a new one.';
            $invite = null;
        }
    } else {
        $message = $res['status'] === 0 ? 'We couldn’t reach E-KINAMBA right now. Please try again in a moment.'
            : (string) ($res['body']['message'] ?? 'This link is not valid.');
    }
}

if ($invite && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $pass = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');
    if (!hash_equals(auth_csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        $message = 'The page was open too long. Please try again.';
    } elseif (strlen($pass) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    } elseif ($pass !== $confirm) {
        $errors['confirm'] = 'The two passwords are not the same.';
    } else {
        $res = api_request('POST', '/auth/set-password', ['token' => $token, 'password' => $pass]);
        if ($res['status'] === 200) {
            $done = true;
        } else {
            $errors = array_map(fn ($t) => is_array($t) ? (string) reset($t) : (string) $t, $res['body']['errors'] ?? []);
            if (!$errors) {
                $message = (string) ($res['body']['message'] ?? 'Something went wrong. Please try again.');
            }
        }
    }
}
$first = $invite ? explode(' ', trim((string) $invite['full_name']))[0] : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Set your password — E-KINAMBA</title>
  <meta name="robots" content="noindex">
  <meta name="referrer" content="no-referrer">
  <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/favicon.svg') ?>">
  <link rel="preload" href="assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
  <script src="<?= asset('assets/js/auth.js') ?>" defer></script>
</head>
<body class="auth-page">
<div class="auth" data-auth="setpass">
  <aside class="auth__side">
    <?php partial('logo'); ?>
    <div class="auth__side-copy">
      <p class="auth__eyebrow">E-KINAMBA team</p>
      <p class="auth__side-title">Welcome to<br>the <span>team.</span></p>
    </div>
    <div class="auth__car">
      <img src="<?= asset('assets/img/car-wash.jpg') ?>" alt="Black SUV covered in soap foam with a green wash sponge on the bonnet" width="1536" height="1024">
    </div>
  </aside>

  <main class="auth__main">
    <a href="./" class="auth__home" aria-label="Back"><?= icon('arrow-right', 'auth__home-icon') ?><span>Back to home</span></a>
    <div class="auth__box">
      <div class="reset">
        <?php if ($done): ?>
          <section class="reset__step is-current">
            <h1 class="reset__title">Your password is set</h1>
            <p class="reset__text">Sign in with <strong><?= h((string) $invite['email']) ?></strong> and your new password.</p>
            <a href="sign-in.php" class="auth__submit">Login <span class="auth__submit-icon"><?= icon('arrow-right') ?></span></a>
          </section>
        <?php elseif ($invite): ?>
          <section class="reset__step is-current">
            <h1 class="reset__title">Hello <?= h($first) ?>, set your password</h1>
            <p class="reset__text">You were invited to the E-KINAMBA admin. You&rsquo;ll sign in with <strong><?= h((string) $invite['email']) ?></strong>.</p>
            <form class="reset__form" method="post" action="set-password.php" novalidate>
              <input type="hidden" name="csrf" value="<?= h(auth_csrf_token()) ?>">
              <input type="hidden" name="token" value="<?= h($token) ?>">
              <label class="reset__field-label" for="s-pass">New password</label>
              <div class="auth-field__pass">
                <input id="s-pass" name="password" type="password" class="input reset__input<?= isset($errors['password']) ? ' has-error' : '' ?>" autocomplete="new-password" placeholder="At least 6 characters" required minlength="6">
                <button type="button" class="auth-field__toggle" data-toggle-pass aria-label="Show password" aria-pressed="false"><?= icon('eye') ?></button>
              </div>
              <p class="auth-field__error"><?= h($errors['password'] ?? '') ?></p>
              <label class="reset__field-label" for="s-confirm">Confirm password</label>
              <input id="s-confirm" name="confirm" type="password" class="input reset__input<?= isset($errors['confirm']) ? ' has-error' : '' ?>" autocomplete="new-password" placeholder="Type it again" required>
              <p class="auth-field__error"><?= h($errors['confirm'] ?? '') ?></p>
              <?php if ($message !== ''): ?><p class="auth__message" role="alert"><?= h($message) ?></p><?php endif; ?>
              <button type="submit" class="auth__submit">Save password <span class="auth__submit-icon"><?= icon('arrow-right') ?></span></button>
            </form>
          </section>
        <?php else: ?>
          <section class="reset__step is-current">
            <h1 class="reset__title">This link can&rsquo;t be used</h1>
            <p class="reset__text"><?= h($message) ?></p>
            <a href="sign-in.php" class="auth__submit">Go to login <span class="auth__submit-icon"><?= icon('arrow-right') ?></span></a>
          </section>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
</body>
</html>
