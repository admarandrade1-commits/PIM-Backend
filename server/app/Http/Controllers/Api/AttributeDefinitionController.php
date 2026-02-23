<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttributeDefinition;

class AttributeDefinitionController extends Controller
{
    public function index()
    {
        return AttributeDefinition::orderBy('sort_order')->get();
    }
}
