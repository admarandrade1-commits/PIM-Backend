<?php

declare(strict_types=1);

namespace App\DTOs\Import;

final class ImportResultDTO
{
    public function __construct(
        public readonly int $imported,
        public readonly int $updated,
        public readonly int $skipped,
        public readonly array $errors,
    ) {}

    public function toArray(): array
    {
        return [
            'imported' => $this->imported,
            'updated'  => $this->updated,
            'skipped'  => $this->skipped,
            'errors'   => $this->errors,
        ];
    }
}
