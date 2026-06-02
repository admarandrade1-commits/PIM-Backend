<?php
declare(strict_types=1);
namespace Domains\Import\DTOs;
final class NormalizedOffer
{
    public function __construct(
        public readonly string $supplierSku,
        public readonly ?string $barcode,
        public readonly float $cost,
        public readonly int $stock,
        public readonly ?float $price = null,
        public readonly string $currency = 'EUR',
        public readonly ?int $deliveryDays = null,
        public readonly ?string $url = null,
        public readonly ?string $name = null,
        public readonly ?string $brand = null,
        public readonly ?string $category = null,
        public readonly ?string $subcategory = null,
        public readonly ?string $imageUrl = null,
        public readonly array $imageUrls = [],
        public readonly ?string $platform = null,
        public readonly ?float $weightKg = null,
        public readonly ?string $groupKey = null,
        public readonly ?string $variantLabel = null,
        public readonly ?array $specs = null,
    ) {}
}
