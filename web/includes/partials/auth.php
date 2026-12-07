<?php
/*
 * Sign-in / sign-up / forgot-password page body. Needs $mode: 'signin', 'signup' or 'forgot'.
 *
 * Two halves: on the left, the foamy car from the About section on a curved soft-cyan panel;
 * on the right, the form. The link under the button fades one form out and the other in.
 * The sign-in / sign-up form posts to its own page; PHP (includes/auth.php) checks it, calls the API
 * and keeps the token in the session. $auth (from auth_handle_request) carries the typed values,
 * the field errors, one message, and 'done' (first name) after a sign up.
 * The fields and rules match the API (backend AuthController):
 *   sign in  → POST /auth/login     { identifier (phone or email), password }
 *   sign up  → POST /auth/register  { full_name, phone, email (optional), password (6+ chars) }
 * Forgot password is three small steps (send code → enter code → new password). The API has no
 * reset endpoints yet, see PASSWORD_RESET_ENABLED in data.php.
 * Instant checks, show/hide password and the forgot-password steps: assets/js/auth.js.
 */
$isSignup = $mode === 'signup';
$isForgot = $mode === 'forgot';
$preview  = $isForgot && isset($_GET['preview']);
$phoneTel = preg_replace('/[^\d+]/', '', CONTACT_PHONE);

$auth   = $auth ?? ['values' => [], 'errors' => [], 'message' => '', 'done' => null];
$val    = fn (string $k): string => h($auth['values'][$k] ?? '');
$err    = fn (string $k): string => h($auth['errors'][$k] ?? '');
$errCls = fn (string $k): string => isset($auth['errors'][$k]) ? ' has-error" aria-invalid="true' : '';
$done   = $auth['done'] ?? null;
?>
<div class="auth" data-auth="<?= h($mode) ?>"
     <?php if ($isForgot): ?>data-reset-enabled="<?= PASSWORD_RESET_ENABLED || $preview ? '1' : '0' ?>"<?php endif; ?>>
  <!-- Left: the car -->
  <aside class="auth__side">
    <?php partial('logo'); ?>

    <div class="auth__side-copy">
      <p class="auth__eyebrow">On-demand car wash for Kigali</p>
      <p class="auth__side-title">Book. We pick.<br>We wash. <span>We deliver.</span></p>
    </div>

    <div class="auth__car">
      <img src="<?= asset('assets/img/car-wash.jpg') ?>" alt="Black SUV covered in soap foam with a green wash sponge on the bonnet"
           width="1536" height="1024">
    </div>

  </aside>

  <!-- Right: the form -->
  <main class="auth__main">
    <a href="./" class="auth__home" data-href-phone="welcome.php" aria-label="Back"><?= icon('arrow-right', 'auth__home-icon') ?><span>Back to home</span></a>

    <div class="auth__box">
    <?php if (!$isForgot): ?>
      <div data-auth-form-wrap<?= $done !== null ? ' hidden' : '' ?>>
        <div class="auth__enter">
          <h1 class="auth__title">
            <span class="auth__title-wide"><?= $isSignup ? 'Create your account' : 'Welcome back' ?></span>
            <span class="auth__title-phone"><?= $isSignup ? 'Join E-KINAMBA' : 'Login to E-KINAMBA' ?></span>
          </h1>
          <p class="auth__lead">
            <?= $isSignup
                ? 'Sign up to book a wash and follow your car from pickup to delivery.'
                : 'Sign in with your phone number or email to book and follow your washes.' ?>
          </p>

          <form class="auth__form" method="post" action="<?= $isSignup ? 'sign-up.php' : 'sign-in.php' ?>" novalidate data-auth-form>
            <input type="hidden" name="csrf" value="<?= h(auth_csrf_token()) ?>">
            <?php if ($isSignup): ?>
              <div class="auth-field">
                <label for="a-name">Full name</label>
                <div class="auth-field__box"><?= icon('user', 'auth-field__icon') ?><input id="a-name" name="full_name" value="<?= $val('full_name') ?>" class="input<?= $errCls('full_name') ?>" autocomplete="name" placeholder="Jean Habimana" data-ph-phone="Full name" required></div>
                <p class="auth-field__error" data-error-for="full_name"><?= $err('full_name') ?></p>
              </div>
              <div class="auth-field">
                <label for="a-phone">Phone number</label>
                <div class="auth-field__box"><svg class="auth-field__icon auth-field__flag" viewBox="0 0 30 20" aria-hidden="true" focusable="false"><rect width="30" height="10" fill="#00a1de"/><rect y="10" width="30" height="5" fill="#fad201"/><rect y="15" width="30" height="5" fill="#20603d"/><circle cx="24" cy="5" r="2.4" fill="#e5be01"/></svg><input id="a-phone" name="phone" value="<?= $val('phone') ?>" type="tel" class="input<?= $errCls('phone') ?>" autocomplete="tel" placeholder="078 123 4567" data-ph-phone="Phone number" required></div>
                <p class="auth-field__error" data-error-for="phone"><?= $err('phone') ?></p>
              </div>
              <div class="auth-field">
                <label for="a-email">Email <span>(optional)</span></label>
                <div class="auth-field__box"><?= icon('mail', 'auth-field__icon') ?><input id="a-email" name="email" value="<?= $val('email') ?>" type="email" class="input<?= $errCls('email') ?>" autocomplete="email" placeholder="you@example.com" data-ph-phone="Email (optional)"></div>
                <p class="auth-field__error" data-error-for="email"><?= $err('email') ?></p>
              </div>
            <?php else: ?>
              <div class="auth-field">
                <label for="a-id">Phone or email</label>
                <div class="auth-field__box"><?= icon('user', 'auth-field__icon') ?><input id="a-id" name="identifier" value="<?= $val('identifier') ?>" class="input<?= $errCls('identifier') ?>" autocomplete="username" placeholder="078 123 4567 or you@example.com" data-ph-phone="Phone or email" required></div>
                <p class="auth-field__error" data-error-for="identifier"><?= $err('identifier') ?></p>
              </div>
            <?php endif; ?>

            <div class="auth-field">
              <label for="a-pass">Password <?php if ($isSignup): ?><span>(at least 6 characters)</span><?php endif; ?></label>
              <div class="auth-field__pass auth-field__box">
                <?= icon('lock', 'auth-field__icon') ?>
                <input id="a-pass" name="password" type="password" class="input<?= $errCls('password') ?>" required
                       autocomplete="<?= $isSignup ? 'new-password' : 'current-password' ?>" placeholder="Your password" data-ph-phone="<?= $isSignup ? 'Password (6+ characters)' : 'Password' ?>">
                <button type="button" class="auth-field__toggle" data-toggle-pass aria-label="Show password" aria-pressed="false"><?= icon('eye') ?></button>
              </div>
              <p class="auth-field__error" data-error-for="password"><?= $err('password') ?></p>
              <?php if (!$isSignup): ?><a href="forgot-password.php" class="auth__forgot">Forgot password?</a><?php endif; ?>
            </div>

            <p class="auth__message" role="alert" data-auth-message<?= $auth['message'] === '' ? ' hidden' : '' ?>><?= h($auth['message']) ?></p>

            <button type="submit" class="auth__submit">
              <span data-submit-label><?= $isSignup ? 'Create account' : 'Login' ?></span>
              <span class="auth__submit-icon"><?= icon('arrow-right') ?></span>
            </button>
          </form>

          <!-- Link to the other page: the form fades out, the next one fades in (auth.js) -->
          <p class="auth__switch">
            <?php if ($isSignup): ?>
              Already have an account? <a href="sign-in.php" data-switch-to="signin">Login</a>
            <?php else: ?>
              New to E-KINAMBA? <a href="sign-up.php" data-switch-to="signup">Create an account</a>
            <?php endif; ?>
          </p>
        </div>
      </div>

      <!-- Shown after a successful sign up (sign-up.php?done=1). A sign in goes straight to admin/ or get-the-app.php. -->
      <div class="auth__done" data-auth-done<?= $done === null ? ' hidden' : '' ?>>
        <span class="auth__done-icon"><?= icon('check') ?></span>
        <p class="auth__done-title" data-done-title><?= $done !== null ? 'Welcome' . ($done !== '' ? ', ' . h($done) : '') . '!' : '' ?></p>
        <p class="auth__done-text"><?= $isSignup ? 'Your account is ready.' : 'You are signed in.' ?></p>
        <a href="./" class="auth__submit">Back to home <span class="auth__submit-icon"><?= icon('arrow-right') ?></span></a>
      </div>

    <?php else: ?>
      <!-- Forgot password: one step at a time, sliding from right to left (auth.js) -->
      <div class="reset" data-reset>
        <!-- 1 · Phone or email -->
        <section class="reset__step is-current" data-step="request">
          <h1 class="reset__title">Forgot password?</h1>
          <p class="reset__text">Enter the phone number or email on your account. We&rsquo;ll send you a 6-digit code.</p>
          <form class="reset__form" novalidate data-reset-form="request">
            <input name="identifier" class="input reset__input" autocomplete="username"
                   placeholder="078 123 4567 or you@example.com" aria-label="Phone or email" required>
            <p class="auth-field__error" data-error-for="identifier"></p>
            <div class="reset__notice" role="status" data-reset-notice hidden>
              Password reset isn&rsquo;t available online yet. Call us on
              <a href="tel:<?= h($phoneTel) ?>"><?= h(CONTACT_PHONE) ?></a> and we&rsquo;ll help you get back in.
            </div>
            <button type="submit" class="auth__submit">Send code <span class="auth__submit-icon"><?= icon('arrow-right') ?></span></button>
          </form>
          <a href="sign-in.php" class="reset__back"><?= icon('arrow-right', 'reset__back-icon') ?>Back to login</a>
        </section>

        <!-- 2 · Code -->
        <section class="reset__step" data-step="code" hidden>
          <h1 class="reset__title">Enter the code</h1>
          <p class="reset__text">We sent a 6-digit code to <strong data-reset-to>your phone</strong>.</p>
          <form class="reset__form" novalidate data-reset-form="code">
            <div class="otp" data-otp role="group" aria-label="6-digit code">
              <?php for ($i = 1; $i <= 6; $i++): ?>
                <input class="otp__box" inputmode="numeric" autocomplete="<?= $i === 1 ? 'one-time-code' : 'off' ?>" maxlength="1" aria-label="Digit <?= $i ?>">
              <?php endfor; ?>
            </div>
            <p class="auth-field__error reset__center" data-error-for="code"></p>
            <button type="submit" class="auth__submit">Verify <span class="auth__submit-icon"><?= icon('arrow-right') ?></span></button>
          </form>
          <p class="reset__resend">
            Didn&rsquo;t get it? <button type="button" class="reset__link" data-resend disabled>Resend in <span data-resend-time>0:30</span></button>
          </p>
          <button type="button" class="reset__back" data-go="request"><?= icon('arrow-right', 'reset__back-icon') ?>Change phone or email</button>
        </section>

        <!-- 3 · New password -->
        <section class="reset__step" data-step="password" hidden>
          <h1 class="reset__title">Set a new password</h1>
          <p class="reset__text">Choose a password you&rsquo;ll remember and don&rsquo;t use anywhere else.</p>
          <form class="reset__form" novalidate data-reset-form="password">
            <label class="reset__field-label" for="r-pass">New password</label>
            <div class="auth-field__pass">
              <input id="r-pass" name="password" type="password" class="input reset__input" autocomplete="new-password" placeholder="At least 6 characters" required>
              <button type="button" class="auth-field__toggle" data-toggle-pass aria-label="Show password" aria-pressed="false"><?= icon('eye') ?></button>
            </div>
            <p class="auth-field__error" data-error-for="password"></p>
            <label class="reset__field-label" for="r-confirm">Confirm password</label>
            <input id="r-confirm" name="confirm" type="password" class="input reset__input" autocomplete="new-password" placeholder="Type it again" required>
            <p class="auth-field__error" data-error-for="confirm"></p>
            <ul class="reset__rules" data-rules>
              <li data-rule="len"><span><?= icon('check') ?></span>At least 6 characters</li>
              <li data-rule="match"><span><?= icon('check') ?></span>Both passwords match</li>
            </ul>
            <button type="submit" class="auth__submit">Save password <span class="auth__submit-icon"><?= icon('arrow-right') ?></span></button>
          </form>
        </section>

        <!-- 4 · Done -->
        <section class="reset__step" data-step="done" hidden>
          <h1 class="reset__title">Password updated</h1>
          <p class="reset__text">You can now log in with your new password.</p>
          <a href="sign-in.php" class="auth__submit">Login <span class="auth__submit-icon"><?= icon('arrow-right') ?></span></a>
        </section>

      </div>
    <?php endif; ?>
    </div>
  </main>
</div>
