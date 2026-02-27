<?php

declare(strict_types=1);

namespace Domains\Import\Services;

final class CsvParser
{
    /**
     * @return array{headers: string[], handle: resource}
     *
     * @throws \RuntimeException
     */
    public function parse(string $filePath, array $requiredColumns): array
    {
        if (! file_exists($filePath)) {
            throw new \RuntimeException("Archivo no encontrado: {$filePath}");
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new \RuntimeException("No se pudo abrir: {$filePath}");
        }

        // Strip BOM
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headers = fgetcsv($handle);
        if ($headers === false || empty($headers)) {
            fclose($handle);
            throw new \RuntimeException('CSV vacío o sin cabecera');
        }

        $headers = array_map('trim', $headers);

        $missing = array_diff($requiredColumns, $headers);
        if (! empty($missing)) {
            fclose($handle);
            throw new \RuntimeException(
                'Columnas del CSV no encontradas: '.implode(', ', array_values($missing))
            );
        }

        return ['headers' => $headers, 'handle' => $handle];
    }
}
