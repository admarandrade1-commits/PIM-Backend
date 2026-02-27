<?php

declare(strict_types=1);

namespace Domains\Shared\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Product',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'sku', type: 'string', example: 'ABC-123'),
        new OA\Property(property: 'ean', type: 'string', example: '8435600012345'),
        new OA\Property(property: 'name', type: 'string', example: 'Teclado mecánico'),
        new OA\Property(property: 'brand', type: 'string', example: 'Logitech'),
        new OA\Property(property: 'category', type: 'string', example: 'Periféricos'),
        new OA\Property(property: 'thumbnail', type: 'string', nullable: true),
        new OA\Property(property: 'mainSupplier', type: 'string', example: 'DepauDistribuidor'),
        new OA\Property(property: 'costPrice', type: 'number', format: 'float', example: 45.50),
        new OA\Property(property: 'salePrice', type: 'number', format: 'float', nullable: true),
        new OA\Property(property: 'stock', type: 'integer', example: 12),
        new OA\Property(property: 'stockLevel', type: 'string', enum: ['high', 'medium', 'low', 'none']),
        new OA\Property(property: 'isActive', type: 'boolean', example: true),
        new OA\Property(property: 'hasCompetitorLowerPrice', type: 'boolean', example: false),
        new OA\Property(property: 'weight', type: 'number', format: 'float', nullable: true),
        new OA\Property(property: 'supplierPricing', type: 'array', items: new OA\Items(ref: '#/components/schemas/SupplierPricingItem')),
        new OA\Property(property: 'specs', type: 'object'),
        new OA\Property(property: 'descriptions', type: 'object'),
        new OA\Property(property: 'pricingMode', type: 'string', enum: ['auto', 'manual']),
        new OA\Property(property: 'media', type: 'array', items: new OA\Items(ref: '#/components/schemas/MediaItem')),
    ]
)]
final class Product {}
