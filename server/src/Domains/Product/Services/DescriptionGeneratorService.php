<?php

declare(strict_types=1);

namespace Domains\Product\Services;

use Domains\Product\Models\Product;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class DescriptionGeneratorService
{
    private const MAX_POLL_ATTEMPTS = 20;

    private const POLL_INTERVAL_SECONDS = 1;

    private const LOCALE_NAMES = [
        'es' => 'español',
        'en' => 'inglés',
        'fr' => 'francés',
    ];

    private string $erpBaseUrl;

    public function __construct()
    {
        $this->erpBaseUrl = rtrim((string) config('services.erp.base_url', 'https://www.discoazul.com/admin_512/api_v2'), '/');
    }

    /**
     * Generates an SEO-oriented product description in the given locale via the ERP API.
     */
    public function generateDescription(Product $product, string $locale): string
    {
        $product->loadMissing(['brand', 'categories.translations']);

        $translation = $product->translations->firstWhere('locale', $locale);
        $title       = $translation?->name ?: $product->sku;

        $langName = self::LOCALE_NAMES[$locale] ?? $locale;

        $lines = [
            "Redacta en {$langName} la descripción HTML de este producto (~450 palabras). Usa <h2>, <h3>, <ul>/<ol>. Prohibido: mencionar SEO, testimonios inventados, conclusión final.",
            "Nombre: {$title}",
        ];

        if ($brand = $product->brand?->name) {
            $lines[] = "Marca: {$brand}";
        }

        $primaryCategory = $product->categories
            ->sortByDesc(fn ($c) => $c->pivot->is_primary)
            ->first();
        $categoryName = $primaryCategory?->translations->firstWhere('locale', $locale)?->name
            ?? $primaryCategory?->translations->firstWhere('locale', 'es')?->name;
        if ($categoryName) {
            $lines[] = "Categoría: {$categoryName}";
        }

        if (!empty($product->attributes)) {
            $specs = collect($product->attributes)
                ->filter(fn ($v) => \is_scalar($v) && $v !== '' && $v !== null)
                ->map(fn ($v, $k) => "{$k}: {$v}")
                ->implode(' · ');
            if ($specs) {
                $lines[] = "Especificaciones: {$specs}";
            }
        }

        if ($existing = $translation?->description) {
            $lines[] = "Mejora esta descripción existente: {$existing}";
        } else {
            foreach (array_diff(['es', 'en', 'fr'], [$locale]) as $refLocale) {
                if ($ref = $product->translations->firstWhere('locale', $refLocale)?->description) {
                    $lines[] = "Referencia en otro idioma: {$ref}";
                    break;
                }
            }
        }

        $response = Http::withoutVerifying()
            ->timeout(30)
            ->post("{$this->erpBaseUrl}/gpt/gptRequest", [
                'prompt' => implode("\n", $lines),
                'type'   => 'Basic',
                'producto_id' => null,
            ]);

        $result = self::stripMarkdownFence(trim((string) ($response->json('result') ?? '')));

        if ($result === '') {
            throw new RuntimeException("ERP /gpt/gptRequest returned an empty result for product {$product->id}.");
        }

        return $result;
    }

    /**
     * Generates a single SEO-optimized product title via the ERP generic GPT endpoint.
     *
     * @param string|null $generatedDescription Pass the freshly generated description so the title
     *                                          prompt has full context even before the DB is updated.
     */
    public function optimizeTitle(Product $product, string $locale, ?string $generatedDescription = null): string
    {
        $translation = $product->translations->firstWhere('locale', $locale);
        $productName = $translation?->name ?: $product->sku;

        $descriptionContext = $generatedDescription ?? $translation?->description;

        $langName = self::LOCALE_NAMES[$locale] ?? $locale;

        $lines = [
            "Responde ÚNICAMENTE con el título optimizado, sin explicaciones ni formato adicional.",
            "Tarea: optimiza este título de producto para SEO en {$langName}. Reglas: conserva nombres propios y modelo exactos · elimina códigos alfanuméricos internos · reordena palabras clave al inicio · máximo 80 caracteres · sin eslóganes tras guion o barra · sin comillas.",
            "Título actual: {$productName}",
        ];

        if ($descriptionContext) {
            // Strip tags so the context doesn't overwhelm the instruction
            $plainContext = mb_substr(strip_tags($descriptionContext), 0, 300);
            $lines[] = "Contexto del producto (solo para referencia): {$plainContext}";
        }

        $prompt = implode("\n", $lines);

        $response = Http::withoutVerifying()
            ->timeout(30)
            ->post("{$this->erpBaseUrl}/gpt/gptRequest", [
                'prompt' => $prompt,
                'type' => 'Basic',
                'producto_id' => null,
            ]);

        $result = $this->sanitizeTitle((string) ($response->json('result') ?? ''));

        if ($result === '') {
            throw new RuntimeException("ERP /gpt/gptRequest returned an empty result for product {$product->id}.");
        }

        return $result;
    }

    public static function cleanTitle(string $title): string
    {
        $title = strip_tags($title);
        $title = (string) preg_replace('/[\r\n\t]+/', ' ', $title);
        $title = (string) preg_replace('/\s{2,}/', ' ', $title);

        return trim($title);
    }

    private static function stripMarkdownFence(string $text): string
    {
        return (string) preg_replace('/^```[a-z]*\r?\n(.*?)\r?\n?```$/s', '$1', $text);
    }

    private function sanitizeTitle(string $raw): string
    {
        $raw = self::stripMarkdownFence(trim($raw));

        // Extract only the first non-empty line — guards against the model returning a full description
        // Also skip markdown fence lines (```html, ```, etc.) in case stripMarkdownFence missed an unclosed fence
        $firstLine = '';
        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);
            if ($line !== '' && !str_starts_with($line, '```')) {
                $firstLine = $line;
                break;
            }
        }

        $title = self::cleanTitle($firstLine ?: $raw);

        // Hard-cap at 490 chars to stay safely under the varchar(500) DB limit
        return mb_substr($title, 0, 490);
    }

    private function callErpAndPoll(string $chatId, array $payload): string
    {
        Http::withoutVerifying()
            ->timeout(10)
            ->post("{$this->erpBaseUrl}/gpt/generateDesc", $payload, ['chatId' => $chatId]);

        $productId = urlencode((string) $payload['productId']);

        for ($attempt = 1; $attempt <= self::MAX_POLL_ATTEMPTS; $attempt++) {
            try {
                $response = Http::withoutVerifying()
                    ->timeout(10)
                    ->get("{$this->erpBaseUrl}/gpt/getDesc/{$productId}");

                $value = trim((string) ($response->json('value') ?? ''));

                if ($value !== '') {
                    return $value;
                }
            } catch (\Throwable) {
                // 404/202 are expected while generation is in progress — keep polling
            }

            if ($attempt < self::MAX_POLL_ATTEMPTS) {
                sleep(self::POLL_INTERVAL_SECONDS);
            }
        }

        throw new RuntimeException("ERP did not return a description after " . self::MAX_POLL_ATTEMPTS . " attempts.");
    }
}
