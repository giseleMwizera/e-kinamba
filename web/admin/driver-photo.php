<?php
/**
 * E-KINAMBA admin — a driver's passport photo: <img src="driver-photo.php?id=12&v=…">.
 *
 * The photos are not public files: the API keeps them in backend/storage/uploads and gives them only to admins
 * (GET /api/drivers/{id}/photo). This page checks the admin is signed in and fetches the photo with their token
 * from the PHP session, so the token never reaches the browser. v= changes when the photo changes, so the
 * browser may keep it for a day.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/data.php';
require __DIR__ . '/../includes/auth.php';

auth_session_start();
$token = auth_token();
$ok = API_CONNECTED && auth_is_admin() && $token;
session_write_close();

$id = (int) ($_GET['id'] ?? 0);
if (!$ok || $id <= 0) {
    http_response_code($ok ? 404 : 401);
    exit;
}

$ch = curl_init(rtrim(API_URL, '/') . '/drivers/' . $id . '/photo');
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 15,
]);
$body = curl_exec($ch);
$status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
$type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if ($body === false || $status !== 200 || !in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code($status === 404 ? 404 : 502);
    exit;
}
header('Content-Type: ' . $type);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
echo $body;
