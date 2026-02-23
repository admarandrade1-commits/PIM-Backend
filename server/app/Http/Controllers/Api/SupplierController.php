<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;

class SupplierController extends Controller
{
    public function index()
    {
        return Supplier::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'reliability', 'is_active']);
    }
}
