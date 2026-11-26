<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class VehicleController
{
    /** GET /api/vehicles — current customer's vehicles. */
    public function index(Request $r): void
    {
        $user = Auth::require($r);
        $rows = Database::select(
            'SELECT id, make, model, plate_number, vehicle_type, color, created_at
             FROM vehicles WHERE user_id = ? ORDER BY created_at DESC',
            [$user['id']]
        );
        Response::ok(['vehicles' => $rows]);
    }

    /** POST /api/vehicles — add a vehicle. */
    public function store(Request $r): void
    {
        $user = Auth::require($r);

        $make  = trim((string) $r->input('make', ''));
        $model = trim((string) $r->input('model', ''));
        $plate = trim((string) $r->input('plate_number', ''));
        $type  = (string) $r->input('vehicle_type', 'sedan');
        $color = trim((string) $r->input('color', '')) ?: null;

        $allowedTypes = ['sedan', 'suv', 'pickup', 'van', 'other'];
        $errors = [];
        if ($make === '')  $errors['make'] = 'Make is required.';
        if ($model === '') $errors['model'] = 'Model is required.';
        if ($plate === '') $errors['plate_number'] = 'Plate number is required.';
        if (!in_array($type, $allowedTypes, true)) $errors['vehicle_type'] = 'Invalid vehicle type.';
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $id = Database::insert(
            'INSERT INTO vehicles (user_id, make, model, plate_number, vehicle_type, color)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$user['id'], $make, $model, $plate, $type, $color]
        );

        $vehicle = Database::selectOne('SELECT * FROM vehicles WHERE id = ?', [$id]);
        Response::created(['vehicle' => $vehicle], 'Vehicle added');
    }
}
