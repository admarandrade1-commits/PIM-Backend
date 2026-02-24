<?php

declare(strict_types=1);

namespace App\Services\Import\DTOs;

final class NormalizedOffer
{
    public function __construct(
        public readonly string  $supplierSku,
        public readonly ?string $barcode,       // EAN — se usa para hacer match con variants.barcode
        public readonly float   $cost,          // Precio de coste (net)
        public readonly int     $stock,
        public readonly ?float  $price = null,  // PVP recomendado por el proveedor (opcional)
        public readonly string  $currency = 'EUR',
        public readonly ?int    $deliveryDays = null,
        public readonly ?string $url = null,    // URL ficha del proveedor (opcional)
        public readonly ?string $name = null,   // Nombre del producto (para logs)
    ) {}
}
