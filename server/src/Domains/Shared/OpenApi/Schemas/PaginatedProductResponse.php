<?php

declare(strict_types=1);

namespace Domains\Shared\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PaginatedProductResponse',
    properties: [
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Product')),
        new OA\Property(property: 'page', type: 'integer', example: 1),
        new OA\Property(property: 'per_page', type: 'integer', example: 50),
        new OA\Property(property: 'total', type: 'integer', example: 240),
        new OA\Property(property: 'total_pages', type: 'integer', example: 5),
        new OA\Property(property: 'has_more', type: 'boolean', example: true),
    ]
)]
final class PaginatedProductResponse {}
