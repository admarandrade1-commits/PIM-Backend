<?php

declare(strict_types=1);

use Domains\Product\Models\Product;

return [
    'driver' => env('SCOUT_DRIVER', 'meilisearch'),

    'prefix' => env('SCOUT_PREFIX', ''),

    'queue' => env('SCOUT_QUEUE', false),

    'after_commit' => false,

    'chunk' => [
        'searchable'   => 500,
        'unsearchable' => 500,
    ],

    'soft_delete' => false,

    'identify' => env('SCOUT_IDENTIFY', false),

    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://localhost:7700'),
        'key'  => env('MEILISEARCH_KEY'),
        'index-settings' => [
            Product::class => [
                'filterableAttributes' => [
                    'status', 'brand_slug', 'category_slugs',
                    'supplier_codes', 'eans', 'cost', 'stock', 'has_images',
                ],
                'sortableAttributes'   => ['name', 'cost'],
                'searchableAttributes' => ['name', 'sku', 'eans', 'brand'],
                'typoTolerance'        => [
                    'enabled' => true,
                    'minWordSizeForTypos' => ['oneTypo' => 5, 'twoTypos' => 9],
                ],
            ],
        ],
    ],
];
