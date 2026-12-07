<?php
/**
 * E-KINAMBA — Sign out: PHP revokes the token at the API, clears the session and goes to sign in.
 */

declare(strict_types=1);

require __DIR__ . '/includes/data.php';
require __DIR__ . '/includes/auth.php';

auth_session_start();
auth_sign_out();

header('Location: sign-in.php', true, 303);
exit;
