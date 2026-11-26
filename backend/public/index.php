<?php
/**
 * E-KINAMBA API — front controller.
 * All /api/* requests are routed here.
 */

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\PackageController;
use App\Controllers\VehicleController;
use App\Controllers\BookingController;

// --- CORS (open in dev; lock down the origin in production) ---
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// --- Fatal error -> JSON (don't leak HTML stack traces) ---
set_exception_handler(function (\Throwable $e) {
    $debug = (bool) ek_config('app.debug', false);
    Response::error(
        $debug ? $e->getMessage() : 'Internal server error',
        500,
        $debug ? ['trace' => explode("\n", $e->getTraceAsString())] : []
    );
});

$router  = new Router();
$request = new Request();

// --- Health check ---
$router->get('/', function () {
    Response::ok(['service' => ek_config('app.name'), 'status' => 'up', 'time' => date('c')]);
});
$router->get('/api', function () {
    Response::ok(['service' => ek_config('app.name'), 'status' => 'up']);
});

// --- Auth ---
$auth = new AuthController();
$router->post('/api/auth/register', [$auth, 'register']);
$router->post('/api/auth/login',    [$auth, 'login']);
$router->post('/api/auth/logout',   [$auth, 'logout']);
$router->get('/api/me',             [$auth, 'me']);

// --- Packages ---
$router->get('/api/packages', [new PackageController(), 'index']);

// --- Vehicles ---
$vehicles = new VehicleController();
$router->get('/api/vehicles',  [$vehicles, 'index']);
$router->post('/api/vehicles', [$vehicles, 'store']);

// --- Bookings ---
$bookings = new BookingController();
$router->get('/api/bookings',              [$bookings, 'index']);
$router->post('/api/bookings',             [$bookings, 'store']);
$router->get('/api/bookings/{id}',         [$bookings, 'show']);
$router->patch('/api/bookings/{id}/status',[$bookings, 'updateStatus']);
$router->post('/api/bookings/{id}/assign', [$bookings, 'assign']);

$router->dispatch($request);
