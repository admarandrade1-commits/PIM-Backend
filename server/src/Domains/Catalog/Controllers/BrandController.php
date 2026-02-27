<?php

declare(strict_types=1);

namespace Domains\Catalog\Controllers;

use App\Http\Controllers\Controller;
use Domains\Catalog\Services\BrandService;
use Illuminate\Database\Eloquent\Collection;
use OpenApi\Attributes as OA;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Prefix;

#[Prefix('brands')]
class BrandController extends Controller
{
    public function __construct(
        private readonly BrandService $brandService,
    ) {}

    #[Get('/')]
    #[OA\Get(
        path: '/brands',
        operationId: 'listBrands',
        summary: 'List active brands',
        tags: ['Brands'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Brand list',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'id', type: 'integer'),
                            new OA\Property(property: 'name', type: 'string'),
                            new OA\Property(property: 'slug', type: 'string'),
                            new OA\Property(property: 'logo_url', type: 'string', nullable: true),
                            new OA\Property(property: 'is_active', type: 'boolean'),
                        ]
                    )
                )
            ),
        ]
    )]
    public function index(): Collection
    {
        return $this->brandService->listActive();
    }
}
