<?php
/**
 * E-KINAMBA — Admin dashboard (vanilla PHP, server-rendered, session auth).
 *
 * Single entry point. ?page=login|dashboard|bookings|logout
 * Only admin/operations roles may sign in here.
 */

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use App\Core\Database;

session_start();

const ADMIN_ROLES = [
    'super_admin', 'operations_manager', 'dispatcher',
    'finance_officer', 'customer_support', 'driver_manager', 'partner_manager',
];

$page = $_GET['page'] ?? 'dashboard';

// ---- Auth actions -----------------------------------------------------------
if ($page === 'logout') {
    session_destroy();
    header('Location: ?page=login');
    exit;
}

$loginError = null;
if ($page === 'login' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $id   = trim((string) ($_POST['identifier'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    $user = Database::selectOne(
        'SELECT * FROM users WHERE (phone = ? OR email = ?) LIMIT 1',
        [$id, $id]
    );
    if ($user && password_verify($pass, $user['password_hash'])
        && in_array($user['role'], ADMIN_ROLES, true)) {
        $_SESSION['admin_id']   = (int) $user['id'];
        $_SESSION['admin_name'] = $user['full_name'];
        $_SESSION['admin_role'] = $user['role'];
        header('Location: ?page=dashboard');
        exit;
    }
    $loginError = 'Invalid credentials, or this account is not an admin.';
}

$isAuthed = isset($_SESSION['admin_id']);
if (!$isAuthed && $page !== 'login') {
    header('Location: ?page=login');
    exit;
}

// ---- Rendering helpers ------------------------------------------------------
function e(?string $v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function rwf($n): string { return number_format((float) $n) . ' RWF'; }

function layout_top(string $title): void {
    $name = $_SESSION['admin_name'] ?? '';
    $role = $_SESSION['admin_role'] ?? '';
    ?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · E-KINAMBA Admin</title>
<style>
  :root{--bg:#0f172a;--panel:#1e293b;--muted:#94a3b8;--line:#334155;--accent:#38bdf8;--ok:#22c55e;--warn:#f59e0b;--text:#e2e8f0}
  *{box-sizing:border-box}body{margin:0;font:14px/1.5 -apple-system,Segoe UI,Roboto,sans-serif;background:var(--bg);color:var(--text)}
  header{display:flex;align-items:center;justify-content:space-between;padding:14px 22px;background:var(--panel);border-bottom:1px solid var(--line)}
  header .brand{font-weight:700;letter-spacing:.5px}.brand span{color:var(--accent)}
  nav a{color:var(--muted);text-decoration:none;margin-right:18px}nav a:hover{color:var(--text)}
  .wrap{max-width:1100px;margin:28px auto;padding:0 22px}
  .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;margin-bottom:26px}
  .card{background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:18px}
  .card .n{font-size:28px;font-weight:700}.card .l{color:var(--muted);font-size:12px;text-transform:uppercase;letter-spacing:.6px}
  table{width:100%;border-collapse:collapse;background:var(--panel);border:1px solid var(--line);border-radius:12px;overflow:hidden}
  th,td{padding:11px 14px;text-align:left;border-bottom:1px solid var(--line)}th{color:var(--muted);font-size:12px;text-transform:uppercase;letter-spacing:.5px}
  tr:last-child td{border-bottom:none}
  .badge{display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;background:#0b2a3a;color:var(--accent)}
  .badge.done{background:#06301a;color:var(--ok)}.badge.cancel{background:#3a0b0b;color:#f87171}
  .pay{color:var(--warn)}.pay.paid{color:var(--ok)}
  h1{font-size:20px;margin:0 0 18px}
</style></head><body>
<header>
  <div class="brand">E-<span>KINAMBA</span> · Admin</div>
  <nav>
    <a href="?page=dashboard">Dashboard</a>
    <a href="?page=bookings">Bookings</a>
    <span style="color:var(--muted)"><?= e($name) ?> (<?= e($role) ?>)</span>
    <a href="?page=logout" style="color:#f87171">Logout</a>
  </nav>
</header><div class="wrap"><?php
}
function layout_bottom(): void { echo '</div></body></html>'; }

function status_badge(string $s): string {
    $cls = $s === 'completed' ? 'done' : ($s === 'cancelled' ? 'cancel' : '');
    return '<span class="badge ' . $cls . '">' . e(str_replace('_', ' ', $s)) . '</span>';
}

// ---- Pages ------------------------------------------------------------------
if ($page === 'login') {
    ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1"><title>E-KINAMBA Admin · Login</title>
    <style>
      body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0f172a;color:#e2e8f0;font:14px -apple-system,Segoe UI,Roboto,sans-serif}
      .box{background:#1e293b;border:1px solid #334155;border-radius:14px;padding:30px;width:340px}
      h1{font-size:20px;margin:0 0 4px}.sub{color:#94a3b8;margin:0 0 20px;font-size:13px}
      label{display:block;font-size:12px;color:#94a3b8;margin:12px 0 4px}
      input{width:100%;padding:10px;border-radius:8px;border:1px solid #334155;background:#0f172a;color:#e2e8f0}
      button{width:100%;margin-top:18px;padding:11px;border:0;border-radius:8px;background:#38bdf8;color:#04222f;font-weight:700;cursor:pointer}
      .err{background:#3a0b0b;color:#f87171;padding:9px 12px;border-radius:8px;margin-bottom:14px;font-size:13px}
      .brand{font-weight:700;letter-spacing:.5px}.brand span{color:#38bdf8}
    </style></head><body>
    <form class="box" method="post" action="?page=login">
      <h1 class="brand">E-<span>KINAMBA</span></h1>
      <p class="sub">Admin & operations sign in</p>
      <?php if ($loginError): ?><div class="err"><?= e($loginError) ?></div><?php endif; ?>
      <label>Email or phone</label>
      <input name="identifier" autofocus value="<?= e($_POST['identifier'] ?? '') ?>">
      <label>Password</label>
      <input name="password" type="password">
      <button type="submit">Sign in</button>
    </form></body></html><?php
    exit;
}

if ($page === 'bookings') {
    $rows = Database::select(
        'SELECT b.id, b.reference, b.status, b.payment_status, b.total_amount, b.created_at,
                cu.full_name AS customer, dr.full_name AS driver
         FROM bookings b
         JOIN users cu ON cu.id = b.customer_id
         LEFT JOIN users dr ON dr.id = b.driver_id
         ORDER BY b.created_at DESC LIMIT 100'
    );
    layout_top('Bookings');
    echo '<h1>All bookings</h1><table><tr><th>Ref</th><th>Customer</th><th>Driver</th><th>Status</th><th>Payment</th><th>Total</th><th>Created</th></tr>';
    foreach ($rows as $b) {
        $payCls = $b['payment_status'] === 'paid' ? 'pay paid' : 'pay';
        echo '<tr>'
           . '<td>' . e($b['reference']) . '</td>'
           . '<td>' . e($b['customer']) . '</td>'
           . '<td>' . e($b['driver'] ?? '—') . '</td>'
           . '<td>' . status_badge($b['status']) . '</td>'
           . '<td class="' . $payCls . '">' . e($b['payment_status']) . '</td>'
           . '<td>' . rwf($b['total_amount']) . '</td>'
           . '<td>' . e($b['created_at']) . '</td>'
           . '</tr>';
    }
    if (!$rows) echo '<tr><td colspan="7" style="color:#94a3b8">No bookings yet.</td></tr>';
    echo '</table>';
    layout_bottom();
    exit;
}

// ---- Dashboard (default) ----
$stats = [
    'bookings'  => (int) (Database::selectOne('SELECT COUNT(*) c FROM bookings')['c'] ?? 0),
    'active'    => (int) (Database::selectOne('SELECT COUNT(*) c FROM bookings WHERE status NOT IN ("completed","cancelled")')['c'] ?? 0),
    'completed' => (int) (Database::selectOne('SELECT COUNT(*) c FROM bookings WHERE status = "completed"')['c'] ?? 0),
    'drivers'   => (int) (Database::selectOne('SELECT COUNT(*) c FROM users WHERE role = "driver"')['c'] ?? 0),
    'customers' => (int) (Database::selectOne('SELECT COUNT(*) c FROM users WHERE role = "customer"')['c'] ?? 0),
    'revenue'   => (float) (Database::selectOne('SELECT COALESCE(SUM(total_amount),0) s FROM bookings WHERE payment_status = "paid"')['s'] ?? 0),
];
$recent = Database::select(
    'SELECT b.reference, b.status, b.total_amount, cu.full_name AS customer
     FROM bookings b JOIN users cu ON cu.id = b.customer_id
     ORDER BY b.created_at DESC LIMIT 8'
);

layout_top('Dashboard');
echo '<h1>Overview</h1><div class="cards">';
foreach ([
    ['Total bookings', $stats['bookings']],
    ['Active now', $stats['active']],
    ['Completed', $stats['completed']],
    ['Drivers', $stats['drivers']],
    ['Customers', $stats['customers']],
    ['Paid revenue', rwf($stats['revenue'])],
] as [$label, $num]) {
    echo '<div class="card"><div class="n">' . e((string) $num) . '</div><div class="l">' . e($label) . '</div></div>';
}
echo '</div><h1>Recent bookings</h1><table><tr><th>Ref</th><th>Customer</th><th>Status</th><th>Total</th></tr>';
foreach ($recent as $b) {
    echo '<tr><td>' . e($b['reference']) . '</td><td>' . e($b['customer']) . '</td><td>'
       . status_badge($b['status']) . '</td><td>' . rwf($b['total_amount']) . '</td></tr>';
}
if (!$recent) echo '<tr><td colspan="4" style="color:#94a3b8">No bookings yet.</td></tr>';
echo '</table>';
layout_bottom();
