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

    private string $erpBaseUrl;

    public function __construct()
    {
        $this->erpBaseUrl = rtrim((string) config('services.erp.base_url', 'https://www.discoazul.com/admin_512/api_v2'), '/');
    }

    /**
     * Generates an SEO-oriented product description in the given locale via the ERP API.
     * Replicates the prompt logic from ProductContent.tsx::requestGeneratedDescription.
     */
    public function generateDescription(Product $product, string $locale): string
    {
        $translation = $product->translations->firstWhere('locale', $locale);
        $title = $translation?->name ?: $product->sku;
        $existingDescription = $translation?->description;

        $promptLines = [
            "Genera una descripcion de producto en {$locale} orientada a SEO, clara, con subtitulos y listas.",
            "Nombre del producto: {$title}",
            $existingDescription
                ? "Tomar como base: {$existingDescription}"
                : 'Crear contenido desde cero.',
            'Entregar contenido en HTML simple y limpio.',
        ];

        $response = Http::withoutVerifying()
            ->timeout(30)
            ->post("{$this->erpBaseUrl}/gpt/gptRequest", [
                'prompt' => implode("\n", $promptLines),
                'type' => 'Basic',
                'producto_id' => null,
            ]);

        $result = trim((string) ($response->json('result') ?? ''));

        if ($result === '') {
            throw new RuntimeException("ERP /gpt/gptRequest returned an empty result for product {$product->id}.");
        }

        return $result;
    }

    /**
     * Generates a single SEO-optimized product title via the ERP generic GPT endpoint.
     */
    public function optimizeTitle(Product $product, string $locale): string
    {
        $translation = $product->translations->firstWhere('locale', $locale);
        $productName = $translation?->name ?: $product->sku;

        $existingDescription = $translation?->description;

        $promptLines = [
            "Actúa como un experto en copywriting y posicionamiento en buscadores (SEM/SEO).",
            "Optimiza el título SEO de este producto en idioma '{$locale}'.",
            "Título actual: {$productName}",
            $existingDescription
                ? "Descripción del producto (úsala como contexto): {$existingDescription}"
                : '',
            "El nuevo título debe ser atractivo, memorable, incluir palabras clave relevantes, "
                . "orientado a conversión y no exceder los 60 caracteres.",
            "No añadas coletillas, eslóganes ni frases de marketing después de un guion o barra vertical (ejemplos prohibidos: '- Envío Gratis', '- Calidad Garantizada', '| Oferta').",
            "Devuelve únicamente el título final, sin comillas, sin markdown, sin HTML y sin texto adicional.",
        ];

        $prompt = implode("\n", array_filter($promptLines));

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

    private function sanitizeTitle(string $raw): string
    {
        return self::cleanTitle($raw);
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
