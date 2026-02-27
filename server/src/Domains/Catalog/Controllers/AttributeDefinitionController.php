<?php

declare(strict_types=1);

namespace Domains\Catalog\Controllers;

use App\Http\Controllers\Controller;
use Domains\Catalog\Services\AttributeDefinitionService;
use Illuminate\Database\Eloquent\Collection;
use OpenApi\Attributes as OA;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Prefix;

#[Prefix('attribute-definitions')]
class AttributeDefinitionController extends Controller
{
    public function __construct(
        private readonly AttributeDefinitionService $attributeDefinitionService,
    ) {}

    #[Get('/')]
    #[OA\Get(
        path: '/attribute-definitions',
        operationId: 'listAttributeDefinitions',
        summary: 'List all attribute definitions ordered by sort_order',
        tags: ['Attributes'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Attribute definition list',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(type: 'object'))
            ),
        ]
    )]
    public function index(): Collection
    {
        return $this->attributeDefinitionService->listOrdered();
    }
}
