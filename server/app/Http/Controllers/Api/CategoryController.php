<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with('translations')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return $categories->map(function (Category $category): array {
            $translations = [];
            foreach ($category->translations as $t) {
                $translations[$t->locale] = [
                    'name' => $t->name,
                    'slug' => $t->slug,
                ];
            }

            return [
                'id'           => $category->id,
                'code'         => $category->code,
                'path'         => $category->path,
                'depth'        => $category->depth,
                'translations' => $translations,
            ];
        })->values();
    }
}
