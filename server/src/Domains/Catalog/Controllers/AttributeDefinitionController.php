<?php

declare(strict_types=1);

namespace Domains\Catalog\Controllers;

use App\Http\Controllers\Controller;
use Domains\Catalog\Services\AttributeDefinitionService;
use Domains\Shared\Requests\Catalog\StoreAttributeDefinitionRequest;
use Domains\Shared\Requests\Catalog\UpdateAttributeDefinitionRequest;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;
use Spatie\RouteAttributes\Attributes\Put;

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

    #[Post('/')]
    #[OA\Post(
        path: '/attribute-definitions',
        operationId: 'createAttributeDefinition',
        summary: 'Create a new attribute definition',
        tags: ['Attributes'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(type: 'object')
        ),
        responses: [
            new OA\Response(response: 201, description: 'Created attribute definition'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(StoreAttributeDefinitionRequest $request): JsonResponse
    {
        $definition = $this->attributeDefinitionService->create($request->validated());

        return response()->json($definition, 201);
    }

    #[Put('/{code}')]
    #[OA\Put(
        path: '/attribute-definitions/{code}',
        operationId: 'updateAttributeDefinition',
        summary: 'Update an attribute definition by code',
        tags: ['Attributes'],
        parameters: [new OA\Parameter(name: 'code', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(type: 'object')
        ),
        responses: [
            new OA\Response(response: 200, description: 'Updated attribute definition'),
            new OA\Response(response: 404, description: 'Not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function update(UpdateAttributeDefinitionRequest $request, string $code): JsonResponse
    {
        $definition = $this->attributeDefinitionService->update($code, $request->validated());

        return response()->json($definition);
    }

    #[Delete('/{code}')]
    #[OA\Delete(
        path: '/attribute-definitions/{code}',
        operationId: 'deleteAttributeDefinition',
        summary: 'Delete an attribute definition by code',
        tags: ['Attributes'],
        parameters: [new OA\Parameter(name: 'code', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'Deleted successfully'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function destroy(string $code): JsonResponse
    {
        $this->attributeDefinitionService->delete($code);

        return response()->json(['deleted' => true]);
    }
}
