<?php

declare(strict_types=1);

namespace Domains\Shared\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'SupplierPricingItem',
    properties: [
        new OA\Property(property: 'supplier', type: 'string', example: 'DepauDistribuidor'),
        new OA\Property(property: 'cost', type: 'number', format: 'float', example: 45.50),
        new OA\Property(property: 'price', type: 'number', format: 'float', nullable: true),
        new OA\Property(property: 'stock', type: 'integer', example: 12),
        new OA\Property(property: 'deliveryDays', type: 'integer', nullable: true),
        new OA\Property(property: 'isWinner', type: 'boolean', example: true),
        new OA\Property(property: 'score', type: 'number', format: 'float', nullable: true),
    ]
)]
final class SupplierPricingItem {}
