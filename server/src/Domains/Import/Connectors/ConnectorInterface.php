<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Import\DTOs\NormalizedOffer;

interface ConnectorInterface
{
    /** @return NormalizedOffer[] */
    public function fetch(): array;

    public function getSupplierCode(): string;
}
