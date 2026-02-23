<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;

class BrandController extends Controller
{
    public function index()
    {
        return Brand::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'logo_url', 'is_active']);
    }
}
