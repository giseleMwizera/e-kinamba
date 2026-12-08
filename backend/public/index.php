<?php
/**
 * E-KINAMBA API — front controller.
 * All /api/* requests are routed here.
 */

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use App\Core\Log;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\PackageController;
use App\Controllers\VehicleController;
use App\Controllers\BookingController;
use App\Controllers\DriverController;
use App\Controllers\CarWashController;
use App\Controllers\CustomerController;
use App\Controllers\AdminController;
use App\Controllers\EventController;

// --- CORS (open in dev; lock down the origin in production) ---
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// --- Any uncaught error -> safe JSON. The real error (SQL, file, line) goes to storage/logs/,
//     never to the user. The answer carries an error_id that matches the log line. ---
set_exception_handler(function (\Throwable $e) {
    Log::fail($e, 'uncaught');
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

// --- Admin lists (Phase 1). Any admin role reads; car wash add/edit needs car_wash.manage ---
$router->get('/api/drivers', [new DriverController(), 'index']);

$carWashes = new CarWashController();
$router->get('/api/car-washes',        [$carWashes, 'index']);
$router->post('/api/car-washes',       [$carWashes, 'store']);
$router->patch('/api/car-washes/{id}', [$carWashes, 'update']);

$customers = new CustomerController();
$router->get('/api/customers',      [$customers, 'index']);
$router->get('/api/customers/{id}', [$customers, 'show']);

$router->get('/api/admin/overview', [new AdminController(), 'overview']);

// --- Live updates (Server-Sent Events) for the admin; needs Apache / nginx, not php -S ---
$router->get('/api/events', [new EventController(), 'stream']);

$router->dispatch($request);
