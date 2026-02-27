<?php

declare(strict_types=1);

namespace Domains\Shared\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ErrorResponse',
    properties: [
        new OA\Property(property: 'error', type: 'string', example: 'Resource not found'),
    ]
)]
final class ErrorResponse {}
