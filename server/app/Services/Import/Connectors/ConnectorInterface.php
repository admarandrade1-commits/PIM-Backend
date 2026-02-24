<?php

declare(strict_types=1);

namespace App\Services\Import\Connectors;

use App\Services\Import\DTOs\NormalizedOffer;

interface ConnectorInterface
{
    /** @return NormalizedOffer[] */
    public function fetch(): array;

    public function getSupplierCode(): string;
}
