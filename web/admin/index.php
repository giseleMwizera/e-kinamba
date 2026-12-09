<?php
/**
 * E-KINAMBA — Admin dashboard (design stage, plain PHP).
 *
 * One entry point: ?page=overview | bookings | booking&id= | customers | drivers |
 * car-washes | packages | payments | reviews | staff
 *
 * DESIGN MODE: everything shown comes from admin/includes/sample.php (sample data shaped like the
 * backend tables) and no action is saved.
 * SIGN-IN IS LIVE: only someone signed in through the website's sign-in.php with an admin role
 * (includes/auth.php, PHP session) can open these pages; anyone else is sent to sign in.
 * auth_token() is the API token to send with the admin's API calls once they are connected:
 * bookings from GET /api/bookings, assign via POST /api/bookings/{id}/assign, status via PATCH /api/bookings/{id}/status.
 * The other sections need endpoints the backend partner will add.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/data.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/includes/sample.php';
require __DIR__ . '/includes/api.php';
require __DIR__ . '/includes/ui.php';

auth_session_start();
if (!auth_is_admin()) {
    if (isset($_GET['partial'])) {          // admin.js then does a normal load, which lands here again
        http_response_code(401);
        exit;
    }
    header('Location: ../sign-in.php', true, 303);
    exit;
}
// Fresh account details on every full page load: a suspended account is signed out at once, and a changed
// role (its sections) applies straight away. Partial loads (admin.js) reuse the session copy.
if (API_CONNECTED && !isset($_GET['partial'])) {
    $res = admin_api('GET', '/me');
    if ($res['status'] === 401) {
        auth_sign_out();
        header('Location: ../sign-in.php', true, 303);
        exit;
    }
    if ($res['status'] === 200 && !empty($res['body']['data']['user'])) {
        $_SESSION['ek_user'] = $res['body']['data']['user'];
    }
}
$me = auth_user();

$page = (string) ($_GET['page'] ?? 'overview');
$nav = admin_nav();
if (!$nav) {
    http_response_code(403);
    exit('Your role does not open any admin section yet. Ask an Admin to give it some.');
}
if ($page === 'login') {            // old link: there is one sign-in, on the website
    header('Location: ../sign-in.php');
    exit;
}
if ($page === 'booking' && !isset($nav['bookings'])) {
    $page = '';
}
if ($page !== 'booking' && !isset($nav[$page])) {
    $page = array_key_first($nav);   // overview, or the first section their role opens
}


$title = $page === 'booking' ? 'Booking' : $nav[$page]['label'];

/* Content only (no sidebar): admin.js fetches ?page=…&partial=1 and swaps it into <main>,
   so moving between sections never reloads the page or the sidebar. */
if (isset($_GET['partial'])) {
    header('X-Page-Title: ' . rawurlencode($title));
    require __DIR__ . '/partials/content.php';
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> — E-KINAMBA Admin</title>
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/svg+xml" href="<?= admin_asset('assets/img/favicon.svg') ?>">
  <link rel="stylesheet" href="<?= admin_asset('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= admin_asset('assets/css/admin.css') ?>">
  <script src="<?= admin_asset('assets/js/admin.js') ?>" defer></script>
  <script>try { if (localStorage.getItem('ek-admin-collapsed') === '1') document.documentElement.classList.add('adm-collapsed'); } catch (e) {}</script>
</head>
<body class="adm-page">
  <div class="adm" data-admin>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

    <div class="adm__body">
      <main class="adm__main" id="adm-main" data-admin-main data-page="<?= h($page === 'booking' ? 'bookings' : $page) ?>">
        <?php require __DIR__ . '/partials/content.php'; ?>
      </main>
    </div>
  </div>
  <?php require __DIR__ . '/partials/search.php'; ?>
</body>
</html>
