<?php

declare(strict_types=1);

namespace Domains\Import\Controllers;

use App\Http\Controllers\Controller;
use Domains\Import\Services\ImportService;
use Domains\Shared\Requests\Import\ImportProductsRequest;
use Domains\Shared\Requests\Import\UploadCsvRequest;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;

#[Prefix('import')]
class ImportController extends Controller
{
    private const UPLOADS_DIR = 'uploads/files';

    public function __construct(
        private readonly ImportService $importService,
    ) {}

    #[Post('/upload-csv')]
    #[OA\Post(
        path: '/import/upload-csv',
        operationId: 'uploadCsv',
        summary: 'Upload a CSV file for later import',
        tags: ['Import'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    properties: [new OA\Property(property: 'file', type: 'string', format: 'binary')]
                )
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Uploaded file info'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function uploadCsv(UploadCsvRequest $request): JsonResponse
    {
        $uploadsPath = public_path(self::UPLOADS_DIR);
        if (! is_dir($uploadsPath)) {
            mkdir($uploadsPath, 0755, true);
        }

        $uploaded = $request->file('file');
        $original = $uploaded->getClientOriginalName();
        $filename = 'import_'.uniqid().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '_', $original);
        $uploaded->move($uploadsPath, $filename);

        return response()->json([
            'filename' => $filename,
            'original' => $original,
            'size' => filesize("{$uploadsPath}/{$filename}"),
        ]);
    }

    #[Post('/products')]
    #[OA\Post(
        path: '/import/products',
        operationId: 'importProducts',
        summary: 'Import products from a previously uploaded CSV',
        tags: ['Import'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'filename', type: 'string'),
                    new OA\Property(property: 'supplier_id', type: 'integer'),
                    new OA\Property(property: 'mappings', type: 'array', items: new OA\Items(type: 'object')),
                    new OA\Property(property: 'locale', type: 'string', enum: ['es', 'en', 'fr']),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Import result'),
            new OA\Response(response: 404, description: 'File not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function importProducts(ImportProductsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $locale = $data['locale'] ?? 'es';
        $filePath = public_path(self::UPLOADS_DIR.'/'.$data['filename']);

        if (! file_exists($filePath)) {
            return response()->json(['error' => 'Archivo no encontrado: '.$data['filename']], 404);
        }

        try {
            $result = $this->importService->import(
                $filePath,
                (int) $data['supplier_id'],
                $data['mappings'],
                $locale,
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json($result->toArray());
    }
}
