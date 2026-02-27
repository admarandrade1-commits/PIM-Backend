<?php

declare(strict_types=1);

namespace Domains\Pricing\Controllers;

use App\Http\Controllers\Controller;
use Domains\Pricing\Services\SupplierService;
use Illuminate\Database\Eloquent\Collection;
use OpenApi\Attributes as OA;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Prefix;

#[Prefix('suppliers')]
class SupplierController extends Controller
{
    public function __construct(
        private readonly SupplierService $supplierService,
    ) {}

    #[Get('/')]
    #[OA\Get(
        path: '/suppliers',
        operationId: 'listSuppliers',
        summary: 'List active suppliers',
        tags: ['Suppliers'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Supplier list',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'id', type: 'integer'),
                            new OA\Property(property: 'code', type: 'string'),
                            new OA\Property(property: 'name', type: 'string'),
                            new OA\Property(property: 'reliability', type: 'number', nullable: true),
                            new OA\Property(property: 'is_active', type: 'boolean'),
                        ]
                    )
                )
            ),
        ]
    )]
    public function index(): Collection
    {
        return $this->supplierService->listActive();
    }
}
