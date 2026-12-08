<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Listing;
use App\Core\Log;
use App\Core\Request;
use App\Core\Response;

/**
 * Partner car washes (car_washes table).
 * List: any admin role. Add / edit: permission car_wash.manage (config 'permissions').
 */
final class CarWashController
{
    /** Booking states where the car is at (or on its way to / from) the car wash. */
    private const AT_WASH = ['collected', 'in_transit', 'washing', 'inspected', 'ready_for_delivery'];

    /** GET /api/car-washes — ?q= (name, contact, address), ?status=active|inactive, ?page=&per_page=. */
    public function index(Request $r): void
    {
        $user = Auth::require($r);
        if (!Auth::isAdmin($user)) {
            Response::error('Forbidden', 403);
        }

        $select = self::select();
        $from = 'FROM car_washes w';
        $where = [];
        $params = [];

        Listing::search($r, ['w.name', 'w.contact_name', 'w.address', 'w.phone'], $where, $params);
        $status = (string) $r->query('status', '');
        if (in_array($status, ['active', 'inactive'], true)) {
            $where[] = 'w.status = ?';
            $params[] = $status;
        }

        Listing::send($r, 'car_washes', $select, $from, $where, $params, 'w.name ASC', '', [self::class, 'shape']);
    }

    /** POST /api/car-washes — add a partner. Needs car_wash.manage. */
    public function store(Request $r): void
    {
        $user = Auth::requirePermission($r, 'car_wash.manage');
        [$data, $errors] = $this->validate($r, true);
        $errors += $this->nameTaken($data, 0);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        try {
            $cols = array_keys($data);
            $id = Database::insert(
                'INSERT INTO car_washes (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')',
                array_values($data)
            );
        } catch (\Throwable $e) {
            Log::fail($e, 'carWash.store');
        }

        Response::created(['car_wash' => $this->find($id)], 'Car wash added');
    }

    /** PATCH /api/car-washes/{id} — edit any of the fields, or set status active|inactive. Needs car_wash.manage. */
    public function update(Request $r, array $args): void
    {
        $user = Auth::requirePermission($r, 'car_wash.manage');
        $id = (int) $args['id'];
        if (!Database::selectOne('SELECT id FROM car_washes WHERE id = ?', [$id])) {
            Response::error('Car wash not found', 404);
        }

        [$data, $errors] = $this->validate($r, false);
        $errors += $this->nameTaken($data, $id);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }
        if (!$data) {
            Response::error('Nothing to change.', 422);
        }

        try {
            $set = implode(', ', array_map(fn ($c) => "{$c} = ?", array_keys($data)));
            Database::execute("UPDATE car_washes SET {$set} WHERE id = ?", [...array_values($data), $id]);
        } catch (\Throwable $e) {
            Log::fail($e, 'carWash.update');
        }

        Response::ok(['car_wash' => $this->find($id)], 'Car wash saved');
    }

    /**
     * Read and check the fields that were sent. $creating: name is required.
     * Returns [columns => values, errors].
     */
    private function validate(Request $r, bool $creating): array
    {
        $data = [];
        $errors = [];
        $has = fn (string $k) => $r->input($k) !== null;

        if ($creating || $has('name')) {
            $name = trim((string) $r->input('name', ''));
            if ($name === '') $errors['name'] = 'Name is required.';
            elseif (mb_strlen($name) > 150) $errors['name'] = 'Name is too long (150 characters at most).';
            else $data['name'] = $name;
        }
        foreach (['contact_name' => 120, 'phone' => 30, 'address' => 255] as $k => $max) {
            if ($has($k)) {
                $v = trim((string) $r->input($k));
                if (mb_strlen($v) > $max) $errors[$k] = "Too long ({$max} characters at most).";
                else $data[$k] = $v === '' ? null : $v;
            }
        }
        foreach (['lat' => 90, 'lng' => 180] as $k => $max) {
            if ($has($k)) {
                $v = $r->input($k);
                if ($v === '') $data[$k] = null;
                elseif (!is_numeric($v) || abs((float) $v) > $max) $errors[$k] = "{$k} must be a number between -{$max} and {$max}.";
                else $data[$k] = round((float) $v, 7);
            }
        }
        if ($has('base_cost')) {
            $v = $r->input('base_cost');
            if (!is_numeric($v) || (float) $v < 0) $errors['base_cost'] = 'Cost per wash must be 0 or more.';
            else $data['base_cost'] = round((float) $v, 2);
        }
        if ($has('status')) {
            $v = (string) $r->input('status');
            if (!in_array($v, ['active', 'inactive'], true)) $errors['status'] = 'Status must be active or inactive.';
            else $data['status'] = $v;
        }
        return [$data, $errors];
    }

    /** ['name' => message] when another car wash already has this name (not case-sensitive), else []. */
    private function nameTaken(array $data, int $exceptId): array
    {
        if (!isset($data['name'])) {
            return [];
        }
        $other = Database::selectOne(
            'SELECT id FROM car_washes WHERE LOWER(name) = LOWER(?) AND id <> ? LIMIT 1',
            [$data['name'], $exceptId]
        );
        return $other ? ['name' => 'Another car wash already has this name.'] : [];
    }

    private function find(int $id): ?array
    {
        $row = Database::selectOne(self::select() . ' FROM car_washes w WHERE w.id = ?', [$id]);
        return $row ? self::shape($row) : null;
    }

    /** Car wash columns plus jobs_done (delivered/completed) and cars_now (car at the wash right now). */
    private static function select(): string
    {
        $atWash = "'" . implode("','", self::AT_WASH) . "'";
        return "SELECT w.*,
                       (SELECT COUNT(*) FROM bookings b WHERE b.car_wash_id = w.id
                           AND b.status IN ('delivered', 'completed')) AS jobs_done,
                       (SELECT COUNT(*) FROM bookings b WHERE b.car_wash_id = w.id
                           AND b.status IN ({$atWash})) AS cars_now";
    }

    /** One car wash as the API returns it. */
    public static function shape(array $w): array
    {
        return [
            'id'           => (int) $w['id'],
            'name'         => $w['name'],
            'contact_name' => $w['contact_name'],
            'phone'        => $w['phone'],
            'address'      => $w['address'],
            'lat'          => $w['lat'] !== null ? (float) $w['lat'] : null,
            'lng'          => $w['lng'] !== null ? (float) $w['lng'] : null,
            'base_cost'    => (float) $w['base_cost'],
            'rating'       => (float) $w['rating'],
            'status'       => $w['status'],
            'jobs_done'    => (int) $w['jobs_done'],
            'cars_now'     => (int) $w['cars_now'],
            'created_at'   => $w['created_at'],
        ];
    }
}
