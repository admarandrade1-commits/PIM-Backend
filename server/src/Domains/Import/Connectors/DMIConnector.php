<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DMIConnector implements ConnectorInterface
{
    private const BASE_URL = 'https://api.dmi.es/api/v2';

    private const LOGIN_PATH = '/users/authenticate';

    private const CATALOG_PATH = '/products/GetAllProducts';

    private const STOCK_PRICE_PATH = '/products/StockPrice';

    private string $username;

    private string $password;

    public function __construct(array $config)
    {
        $this->username = $config['username'] ?? throw new \InvalidArgumentException('[dmi] Falta username en api_config');
        $this->password = $config['password'] ?? throw new \InvalidArgumentException('[dmi] Falta password en api_config');
    }

    public function getSupplierCode(): string
    {
        return 'dmi';
    }

    /** @return NormalizedOffer[] */
    public function fetch(): array
    {
        $token = $this->login();

        if ($this->isFirstImport()) {
            Log::channel('import')->info('[dmi] Primera importación — descargando catálogo completo');

            return $this->fetchCatalog($token);
        }

        Log::channel('import')->info('[dmi] Importación incremental — actualizando stock y precio');

        return $this->fetchStockPrice($token);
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

        $body = $response->body();

        // DMI can return either a JSON object {"token":"..."} or a bare JSON string "eyJ..."
        $decoded = json_decode($body, true);

        if (is_array($decoded)) {
            $token = $decoded['token'] ?? $decoded['accessToken'] ?? $decoded['access_token'] ?? null;

            if ($token === null) {
                throw new \RuntimeException('[dmi] No se pudo extraer token del login response: '.substr($body, 0, 200));
            }

            Log::channel('import')->debug('[dmi] Token extraído de objeto JSON (clave: '.implode('/',array_keys($decoded)).')');

            return $token;
        }

        // Bare JSON string "eyJ..." or plain string
        return trim($body, '"');
    }

    private function isFirstImport(): bool
    {
        return ! DB::table('supplier_offers')
            ->join('suppliers', 'suppliers.id', '=', 'supplier_offers.supplier_id')
            ->where('suppliers.code', $this->getSupplierCode())
            ->exists();
    }

    /** @return NormalizedOffer[] */
    private function fetchCatalog(string $token): array
    {
        $response = Http::withToken($token)
            ->timeout(180)
            ->retry(2, 2000)
            ->get(self::BASE_URL.self::CATALOG_PATH);

        $response->throw();

        $items = $response->json() ?? [];
        $offers = [];

        // Unset each source item after processing to release memory progressively
        foreach ($items as $key => $item) {
            try {
                $offers[] = $this->normalizeCatalogItem($item);
            } catch (\Throwable $e) {
                Log::channel('import')->warning('[dmi] Producto de catálogo saltado: '.$e->getMessage(), [
                    'productId' => $item['productId'] ?? 'unknown',
                ]);
            } finally {
                unset($items[$key]);
            }
        }

        return $offers;
    }

    /** @return NormalizedOffer[] */
    private function fetchStockPrice(string $token): array
    {
        $response = Http::withToken($token)
            ->timeout(120)
            ->retry(2, 2000)
            ->post(self::BASE_URL.self::STOCK_PRICE_PATH, [
                'productsIds' => [],
            ]);

        $response->throw();

        $items = $response->json() ?? [];
        $skuToBarcode = $this->buildSkuToBarcodeMap();
        $offers = [];

        foreach ($items as $item) {
            $productId = (string) ($item['productId'] ?? '');

            if ($productId === '' || ! isset($skuToBarcode[$productId])) {
                continue;
            }

            try {
                $offers[] = $this->normalizeStockPriceItem($item, $skuToBarcode[$productId]);
            } catch (\Throwable $e) {
                Log::channel('import')->warning('[dmi] StockPrice item saltado: '.$e->getMessage(), [
                    'productId' => $productId,
                ]);
            }
        }

        return $offers;
    }

    /** @return array<string, string> supplierSku → barcode */
    private function buildSkuToBarcodeMap(): array
    {
        return DB::table('supplier_offers')
            ->join('variants', 'variants.id', '=', 'supplier_offers.variant_id')
            ->join('suppliers', 'suppliers.id', '=', 'supplier_offers.supplier_id')
            ->where('suppliers.code', $this->getSupplierCode())
            ->whereNotNull('variants.barcode')
            ->whereNotNull('supplier_offers.supplier_sku')
            ->pluck('variants.barcode', 'supplier_offers.supplier_sku')
            ->all();
    }

    private function normalizeCatalogItem(array $item): NormalizedOffer
    {
        // Free heavy fields we never use before extracting useful data
        unset($item['extra'], $item['marketingText'], $item['taxes'], $item['logistics']);

        $priceData = $item['price'][0] ?? [];
        $imageData = $item['mainImage'][0] ?? [];

        $imageUrl = $imageData['largePhoto']
            ?? $imageData['smallPhoto']
            ?? $imageData['thumbnail']
            ?? null;

        $ean = isset($item['ean']) && $item['ean'] !== '' ? (string) $item['ean'] : null;
        $cost = isset($priceData['wholesalePrice']) ? (float) $priceData['wholesalePrice'] : 0.0;
        $retailPrice = isset($priceData['retailPrice']) ? (float) $priceData['retailPrice'] : null;

        return new NormalizedOffer(
            supplierSku: (string) ($item['productId'] ?? ''),
            barcode: $ean,
            cost: $cost,
            stock: max(0, (int) ($item['stock'] ?? 0)),
            price: $retailPrice,
            currency: 'EUR',
            url: $item['url'] ?? null,
            name: $item['name'] ?? null,
            brand: $item['manufacturer'] ?? null,
            category: $item['category'] ?? null,
            subcategory: $item['subCategory'] ?? null,
            imageUrl: $imageUrl,
        );
    }

    private function normalizeStockPriceItem(array $item, string $barcode): NormalizedOffer
    {
        $estimatedShippingHours = (int) ($item['estimatedShippingTime'] ?? 0);
        $deliveryDays = $estimatedShippingHours > 0
            ? (int) ceil($estimatedShippingHours / 24)
            : null;

        $pvp = isset($item['pvp']) && $item['pvp'] > 0 ? (float) $item['pvp'] : null;

        return new NormalizedOffer(
            supplierSku: (string) ($item['productId'] ?? ''),
            barcode: $barcode,
            cost: (float) ($item['price'] ?? 0),
            stock: max(0, (int) ($item['stock'] ?? 0)),
            price: $pvp,
            deliveryDays: $deliveryDays,
        );
    }
}
