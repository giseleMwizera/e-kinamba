<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class PackageController
{
    /** GET /api/packages — active service packages (public). */
    public function index(Request $r): void
    {
        $rows = Database::select(
            'SELECT id, name, description, price, duration_minutes
             FROM packages WHERE is_active = 1 ORDER BY sort_order, price'
        );
        Response::ok(['packages' => $rows]);
    }
}
