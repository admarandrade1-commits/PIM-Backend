<?php

declare(strict_types=1);

namespace Domains\Shared\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'MediaItem',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 5),
        new OA\Property(property: 'url', type: 'string', example: 'http://localhost:3001/uploads/images/1/photo.jpg'),
        new OA\Property(property: 'fileName', type: 'string', example: 'photo.jpg'),
        new OA\Property(property: 'isCover', type: 'boolean', example: true),
        new OA\Property(property: 'sortOrder', type: 'integer', example: 0),
    ]
)]
final class MediaItem {}
