<?php
/**
 * Contact form: validation, CSRF protection and Post/Redirect/Get.
 *
 * NOT CONNECTED YET: the E-KINAMBA backend has no contact endpoint, so
 * send_contact_message() only accepts the message. When the backend adds one
 * (e.g. POST /api/contact), send the data there — everything else already works.
 */

declare(strict_types=1);

/** Send a validated message. Return false if delivery failed. */
function send_contact_message(array $message): bool
{
    // TODO: deliver to the backend once it has a contact endpoint.
    return true;
}

function contact_csrf_token(): string
{
    if (empty($_SESSION['contact_csrf'])) {
        $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['contact_csrf'];
}

/** Same rules as the browser-side check in assets/js/main.js. */
function contact_validate(array $v): array
{
    $errors = [];
    if (trim($v['full_name']) === '') {
        $errors['full_name'] = 'Required';
    }

    $phone = preg_replace('/[\s-]/', '', $v['phone']) ?? '';
    if ($phone === '') {
        $errors['phone'] = 'Required';
    } elseif (!preg_match('/^(\+?250|0)7\d{8}$/', $phone)) {
        $errors['phone'] = 'Use format 07X XXX XXXX';
    }

    $email = trim($v['email']);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email';
    }

    if (mb_strlen(trim($v['message'])) < 10) {
        $errors['message'] = 'At least 10 characters';
    }

    $subjects = array_column(CONTACT_SUBJECTS, 'value');
    if (!in_array($v['subject'], $subjects, true)) {
        $errors['subject'] = 'Choose a subject';
    }
    return $errors;
}

/**
 * Handle the form for this request and return what the template needs:
 * ['values' => [...], 'errors' => [...], 'status' => 'idle'|'sent'|'failed', 'sent' => [...]]
 */
function contact_handle_request(): array
{
    $values = [
        'full_name' => '',
        'phone'     => '',
        'email'     => '',
        'subject'   => CONTACT_SUBJECTS[0]['value'],
        'message'   => '',
    ];
    $state = ['values' => $values, 'errors' => [], 'status' => 'idle', 'sent' => null];

    // After a successful send we redirected here (?sent=1); show the thank-you once.
    if (isset($_GET['sent']) && isset($_SESSION['contact_sent'])) {
        $state['status'] = 'sent';
        $state['sent'] = $_SESSION['contact_sent'];
        unset($_SESSION['contact_sent']);
        return $state;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || ($_POST['form'] ?? '') !== 'contact') {
        return $state;
    }

    foreach (array_keys($values) as $key) {
        $state['values'][$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (!hash_equals(contact_csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        $state['status'] = 'failed';
        return $state;
    }

    $state['errors'] = contact_validate($state['values']);
    if ($state['errors']) {
        return $state;
    }

    if (!send_contact_message($state['values'])) {
        $state['status'] = 'failed';
        return $state;
    }

    // Post/Redirect/Get: refreshing the page can't send the message twice.
    $_SESSION['contact_sent'] = [
        'first_name' => explode(' ', $state['values']['full_name'])[0],
        'phone'      => $state['values']['phone'],
    ];
    $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
    header('Location: ' . $path . '?sent=1#contact', true, 303);
    exit;
}
