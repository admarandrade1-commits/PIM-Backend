<?php

declare(strict_types=1);

namespace Domains\Catalog\Controllers;

use App\Http\Controllers\Controller;
use Domains\Catalog\Services\CategoryService;
use Illuminate\Support\Collection;
use OpenApi\Attributes as OA;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Prefix;

#[Prefix('categories')]
class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    #[Get('/')]
    #[OA\Get(
        path: '/categories',
        operationId: 'listCategories',
        summary: 'List active categories with translations',
        tags: ['Categories'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Category list',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'id', type: 'integer'),
                            new OA\Property(property: 'code', type: 'string'),
                            new OA\Property(property: 'path', type: 'string'),
                            new OA\Property(property: 'depth', type: 'integer'),
                            new OA\Property(property: 'translations', type: 'object'),
                        ]
                    )
                )
            ),
        ]
    )]
    public function index(): Collection
    {
        return $this->categoryService->listActive();
    }
}
