<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Import\ImportProductsRequest;
use App\Http\Requests\Import\UploadCsvRequest;
use App\Services\Import\ImportService;
use Illuminate\Http\JsonResponse;

class ImportController extends Controller
{
    private const UPLOADS_DIR = 'uploads/files';

    public function __construct(
        private readonly ImportService $importService,
    ) {}

    public function uploadCsv(UploadCsvRequest $request): JsonResponse
    {
        $uploadsPath = public_path(self::UPLOADS_DIR);
        if (!is_dir($uploadsPath)) {
            mkdir($uploadsPath, 0755, true);
        }

        $uploaded = $request->file('file');
        $original = $uploaded->getClientOriginalName();
        $filename = 'import_' . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $original);
        $uploaded->move($uploadsPath, $filename);

        return response()->json([
            'filename' => $filename,
            'original' => $original,
            'size'     => filesize("{$uploadsPath}/{$filename}"),
        ]);
    }

    public function importProducts(ImportProductsRequest $request): JsonResponse
    {
        $data     = $request->validated();
        $locale   = $data['locale'] ?? 'es';
        $filePath = public_path(self::UPLOADS_DIR . '/' . $data['filename']);

        if (!file_exists($filePath)) {
            return response()->json(['error' => 'Archivo no encontrado: ' . $data['filename']], 404);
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
