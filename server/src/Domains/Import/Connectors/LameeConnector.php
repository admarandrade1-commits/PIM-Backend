<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LameeConnector implements ConnectorInterface
{
    private const BASE_URL = 'https://www.lameesoftware.com/rest/V1';

    private const LOGIN_PATH = '/integration/customer/token';

    private const FEED_PATH = '/feed/product/simple';

    private const STOCK_MAP = [
        'en existencias' => 10,
        'pocas unidades' => 3,
        'fuera de existencias' => 0,
        'próximamente' => 0,
    ];

    private string $username;

    private string $password;

    public function __construct(array $config)
    {
        $this->username = $config['username'] ?? throw new \InvalidArgumentException('[lamee] Falta username en api_config');
        $this->password = $config['password'] ?? throw new \InvalidArgumentException('[lamee] Falta password en api_config');
    }

    public function getSupplierCode(): string
    {
        return 'lamee';
    }

    public function fetch(): array
    {
        $token = $this->login();
        $items = $this->fetchFeed($token);
        $offers = [];

        foreach ($items as $item) {
            try {
                $name  = $item['description'] ?? null;
                $brand = $item['manufacturer'] ?? null;

                $offers[] = new NormalizedOffer(
                    supplierSku: (string) ($item['sku'] ?? ''),
                    barcode: isset($item['ean']) && $item['ean'] !== '' ? (string) $item['ean'] : null,
                    cost: (float) ($item['price'] ?? 0),
                    stock: $this->normalizeStock($item['stock'] ?? ''),
                    price: isset($item['pvpr']) && $item['pvpr'] !== '' ? (float) $item['pvpr'] : null,
                    currency: 'EUR',
                    url: $item['product_link'] ?? null,
                    name: $name,
                    brand: $brand,
                    category: $item['family'] ?? null,
                    subcategory: $item['type'] ?? null,
                    imageUrl: $item['image_link'] ?? null,
                    platform: $item['platform'] ?? null,
                    groupKey: ($brand !== null && $name !== null)
                        ? Str::slug($brand) . ':' . Str::slug($name)
                        : null,
                );
            } catch (\Throwable $e) {
                Log::channel('import')->warning('[lamee] Producto saltado: '.$e->getMessage(), [
                    'sku' => $item['sku'] ?? 'unknown',
                ]);
            }
        }

        return $offers;
    }

    private function login(): string
    {
        $response = Http::timeout(15)
            ->retry(2, 1000)
            ->post(self::BASE_URL.self::LOGIN_PATH, [
                'username' => $this->username,
                'password' => $this->password,
            ]);

        $response->throw();

        return trim($response->body(), '"');
    }

    private function fetchFeed(string $token): array
    {
        $response = Http::withToken($token)
            ->timeout(120)
            ->retry(2, 2000)
            ->get(self::BASE_URL.self::FEED_PATH);

        $response->throw();

        return $response->json() ?? [];
    }

    private function normalizeStock(string $raw): int
    {
        $key = strtolower(trim($raw));

        return self::STOCK_MAP[$key] ?? (is_numeric($raw) ? max(0, (int) $raw) : 0);
    }
}
