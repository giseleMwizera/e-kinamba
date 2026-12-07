<?php
/**
 * Sign in / sign up / sign out, done by PHP on the server.
 *
 * The form posts to its own page (sign-in.php or sign-up.php). PHP checks the fields, sends them
 * to the E-KINAMBA API (API_URL in data.php) and keeps the token it gets back in the PHP session.
 * The token never reaches the browser: the browser only holds the session cookie.
 *   sign in  → POST {API}/auth/login     { identifier, password, device_name }
 *   sign up  → POST {API}/auth/register  { full_name, phone, email?, password, device_name }
 *   sign out → POST {API}/auth/logout    (Bearer token), then the session is cleared
 *
 * After a sign in, the role decides where to go: admin roles → admin/, everyone else →
 * get-the-app.php (customers and drivers use the phone apps). After a sign up the page shows
 * "Your account is ready". Both use Post/Redirect/Get, so refreshing never sends the form twice.
 *
 * DESIGN MODE: while API_CONNECTED is false (data.php) the API is NOT called; see
 * auth_design_response() below. The rest (checks, session, redirects) works the same.
 */

declare(strict_types=1);

/** Roles that may open the admin dashboard (users.role in backend/database/schema.sql). */
const AUTH_ADMIN_ROLES = [
    'super_admin', 'operations_manager', 'dispatcher',
    'finance_officer', 'customer_support', 'driver_manager', 'partner_manager',
];

/** Start the PHP session with a cookie scripts can't read. */
function auth_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/**
 * Call the E-KINAMBA API with JSON.
 * Returns ['status' => HTTP status (0 = could not reach the API), 'body' => decoded JSON or []].
 */
function api_request(string $method, string $path, array $data = [], ?string $token = null): array
{
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $ch = curl_init(rtrim(API_URL, '/') . $path);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 15,
    ]);
    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $raw = curl_exec($ch);
    $status = $raw === false ? 0 : (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    $body = is_string($raw) ? json_decode($raw, true) : null;
    return ['status' => $status, 'body' => is_array($body) ? $body : []];
}

/** The signed-in user (id, role, full_name, email, phone…) or null. */
function auth_user(): ?array
{
    return $_SESSION['ek_user'] ?? null;
}

function auth_token(): ?string
{
    return $_SESSION['ek_token'] ?? null;
}

function auth_is_admin(?array $user = null): bool
{
    $user = $user ?? auth_user();
    return $user !== null && in_array($user['role'] ?? '', AUTH_ADMIN_ROLES, true);
}

function auth_csrf_token(): string
{
    if (empty($_SESSION['auth_csrf'])) {
        $_SESSION['auth_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['auth_csrf'];
}

/** Where a user goes after signing in. Paths are relative to the web root. */
function auth_home_for(array $user): string
{
    return auth_is_admin($user) ? 'admin/' : 'get-the-app.php';
}

/** Same rules as backend/src/Controllers/AuthController.php (and the instant checks in auth.js). */
function auth_validate(string $mode, array $v): array
{
    $errors = [];
    if ($mode === 'signup') {
        if ($v['full_name'] === '') $errors['full_name'] = 'Full name is required.';
        if ($v['phone'] === '')     $errors['phone'] = 'Phone is required.';
        if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email is invalid.';
        }
        if (strlen($v['password']) < 6) $errors['password'] = 'Password must be at least 6 characters.';
    } else {
        if ($v['identifier'] === '') $errors['identifier'] = 'Enter your phone number or email.';
        if ($v['password'] === '')   $errors['password'] = 'Enter your password.';
    }
    return $errors;
}

/**
 * Handle the sign-in / sign-up form for this request and return what the template needs:
 * ['values' => [...], 'errors' => [field => text], 'message' => string, 'done' => first name|null]
 * On success it redirects and does not return.
 */
function auth_handle_request(string $mode): array
{
    $fields = $mode === 'signup' ? ['full_name', 'phone', 'email', 'password'] : ['identifier', 'password'];
    $state = ['values' => array_fill_keys($fields, ''), 'errors' => [], 'message' => '', 'done' => null];

    // After a sign up we redirected here (?done=1): show "Your account is ready" once.
    if ($mode === 'signup' && isset($_GET['done'], $_SESSION['auth_done'])) {
        $state['done'] = $_SESSION['auth_done'];
        unset($_SESSION['auth_done']);
        return $state;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return $state;
    }

    foreach ($fields as $key) {
        $value = (string) ($_POST[$key] ?? '');
        $state['values'][$key] = $key === 'password' ? $value : trim($value);
    }

    if (!hash_equals(auth_csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        $state['message'] = 'Your session expired. Please try again.';
        $state['values']['password'] = '';
        return $state;
    }

    $state['errors'] = auth_validate($mode, $state['values']);
    if ($state['errors']) {
        $state['values']['password'] = '';
        return $state;
    }

    $payload = $state['values'] + ['device_name' => 'web'];
    if ($mode === 'signup' && $payload['email'] === '') {
        unset($payload['email']);
    }
    $res = API_CONNECTED
        ? api_request('POST', $mode === 'signup' ? '/auth/register' : '/auth/login', $payload)
        : auth_design_response($mode, $state['values']);
    $state['values']['password'] = '';   // never send the password back to the page

    $data = $res['body']['data'] ?? [];
    if ($res['status'] >= 200 && $res['status'] < 300 && array_key_exists('token', $data) && !empty($data['user'])) {
        session_regenerate_id(true);
        $_SESSION['ek_token'] = $data['token'] === null ? null : (string) $data['token'];
        $_SESSION['ek_user']  = $data['user'];
        unset($_SESSION['auth_csrf']);

        if ($mode === 'signup') {
            $_SESSION['auth_done'] = explode(' ', trim((string) $data['user']['full_name']))[0];
            header('Location: sign-up.php?done=1', true, 303);
        } else {
            header('Location: ' . auth_home_for($data['user']), true, 303);
        }
        exit;
    }

    // Field errors from the API (422), otherwise one message.
    foreach (($res['body']['errors'] ?? []) as $key => $text) {
        if (in_array($key, $fields, true)) {
            $state['errors'][$key] = is_array($text) ? (string) reset($text) : (string) $text;
        }
    }
    if (!$state['errors']) {
        if ($res['status'] === 0 || $res['status'] >= 500) {
            // Down or a server error: never show the API's technical message to visitors.
            $state['message'] = 'We couldn’t reach E-KINAMBA right now. Please try again in a moment.';
        } elseif ($res['status'] === 401 && $mode === 'signin') {
            $state['message'] = 'That phone/email and password don’t match. Please try again.';
        } else {
            $state['message'] = (string) ($res['body']['message'] ?? 'Something went wrong. Please try again.');
        }
    }
    return $state;
}

/**
 * DESIGN MODE (API_CONNECTED = false): answer like the API would, without calling it.
 * Any password works. Sign in with something starting with "admin" (e.g. admin@ekinamba.rw) opens
 * the admin dashboard; anything else is a customer and goes to get-the-app.php. There is no token.
 */
function auth_design_response(string $mode, array $v): array
{
    if ($mode === 'signup') {
        $user = ['id' => 0, 'role' => 'customer', 'full_name' => $v['full_name'], 'phone' => $v['phone'], 'email' => $v['email'] ?: null];
    } elseif (str_starts_with(strtolower(preg_replace('/\s+/', '', $v['identifier'])), 'admin')) {
        $user = ['id' => 0, 'role' => 'super_admin', 'full_name' => 'E-KINAMBA Admin', 'email' => $v['identifier']];
    } else {
        $user = ['id' => 0, 'role' => 'customer', 'full_name' => 'Customer', 'email' => $v['identifier']];
    }
    return ['status' => 200, 'body' => ['data' => ['token' => null, 'user' => $user]]];
}

/** Sign out: revoke the token at the API (if it can be reached) and clear the session. */
function auth_sign_out(): void
{
    if ($token = auth_token()) {
        api_request('POST', '/auth/logout', [], $token);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
            'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}
