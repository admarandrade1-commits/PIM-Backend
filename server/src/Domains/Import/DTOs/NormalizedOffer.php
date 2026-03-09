<?php

declare(strict_types=1);

namespace Domains\Import\DTOs;

final class NormalizedOffer
{
    public function __construct(
        public readonly string $supplierSku,
        public readonly ?string $barcode,            // EAN — se usa para hacer match con variants.barcode
        public readonly float $cost,                 // Precio de coste (net)
        public readonly int $stock,
        public readonly ?float $price = null,        // PVP recomendado por el proveedor (opcional)
        public readonly string $currency = 'EUR',
        public readonly ?int $deliveryDays = null,
        public readonly ?string $url = null,         // URL ficha del proveedor (opcional)
        public readonly ?string $name = null,        // Nombre del producto (para logs y traducciones)
        public readonly ?string $brand = null,       // Marca/manufacturer del proveedor
        public readonly ?string $category = null,    // Categoría/family del proveedor
        public readonly ?string $subcategory = null, // Subcategoría/type del proveedor
        public readonly ?string $imageUrl = null,    // URL imagen del proveedor
        public readonly ?string $platform = null,    // Plataforma (consola, SO, etc.)
        public readonly ?float $weightKg = null,     // Peso en kg (Depau, etc.)
        public readonly ?string $groupKey = null,    // brand_slug:slug(nombre_base) — agrupación de variantes
        public readonly ?string $variantLabel = null, // texto tras el '/' — "Cian", "128GB", etc.
        public readonly ?array $specs = null,         // key-value de specs técnicas → products.attributes
    ) {}
}
