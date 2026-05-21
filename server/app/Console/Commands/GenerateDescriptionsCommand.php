<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Domains\Product\Models\Product;
use Domains\Product\Services\DescriptionGeneratorService;
use Domains\Shared\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateDescriptionsCommand extends Command
{
    protected $signature = 'descriptions:generate
                            {--dry-run : Muestra los productos que se procesarían sin guardar nada}
                            {--locale=es : Locale de la descripción a generar (default: es)}
                            {--force : Procesa también productos que ya tienen descripción}
                            {--limit=30 : Máximo de productos a procesar por ejecución (0 = sin límite)}
                            {--optimize-titles : Optimiza también el título SEO de cada producto}
                            {--supplier= : Filtra solo productos cuya oferta ganadora pertenece a este supplier_id}
                            {--newest-first : Procesa los productos de mayor a menor id}';

    protected $description = 'Genera descripciones SEO con IA para productos con stock e imagen que no tienen descripción';

    public function handle(
        DescriptionGeneratorService $generator,
        TranslationRepositoryInterface $translations,
    ): int {
        $dryRun = $this->option('dry-run');
        $locale = (string) $this->option('locale');
        $force = $this->option('force');
        $limit = max(0, (int) $this->option('limit'));
        $optimizeTitles = $this->option('optimize-titles');
        $supplierId = $this->option('supplier') !== null ? (int) $this->option('supplier') : null;
        $newestFirst = $this->option('newest-first');

        if ($dryRun) {
            $this->info('[DRY-RUN] No se guardarán cambios.');
        }

        $query = DB::table('products')
            ->join('variants', 'variants.product_id', '=', 'products.id')
            ->join('product_media', 'product_media.product_id', '=', 'products.id')
            ->select('products.id')
            ->distinct();

        if ($supplierId !== null) {
            // Filtrar por proveedor: cualquier oferta suya para la variante,
            // independientemente de si es ganadora. Stock se revisa globalmente.
            $query->join('supplier_offers', function ($join) use ($supplierId): void {
                $join->on('supplier_offers.variant_id', '=', 'variants.id')
                    ->where('supplier_offers.supplier_id', $supplierId);
            });
            $query->whereExists(function ($sub): void {
                $sub->from('supplier_offers as so_stock')
                    ->whereColumn('so_stock.variant_id', 'variants.id')
                    ->where('so_stock.stock', '>', 0);
            });
        } else {
            $query->join('supplier_offers', function ($join): void {
                $join->on('supplier_offers.variant_id', '=', 'variants.id')
                    ->where('supplier_offers.is_winner', true)
                    ->where('supplier_offers.stock', '>', 0);
            });
        }

        if (! $force) {
            // Excluir productos que ya tienen descripción en el locale dado
            $query->whereNotExists(function ($sub) use ($locale): void {
                $sub->from('product_translations')
                    ->whereColumn('product_translations.product_id', 'products.id')
                    ->where('product_translations.locale', $locale)
                    ->whereNotNull('product_translations.description')
                    ->where('product_translations.description', '!=', '');
            });
        }

        $query->orderBy('products.id', $newestFirst ? 'desc' : 'asc');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $productIds = $query->pluck('products.id')->all();

        if (empty($productIds)) {
            $this->info('No hay productos pendientes de descripción.');
            return self::SUCCESS;
        }

        $count = count($productIds);
        $this->info(sprintf(
            'Procesando %d producto(s) [locale: %s%s%s]...',
            $count,
            $locale,
            $supplierId !== null ? ", supplier: {$supplierId}" : '',
            $optimizeTitles ? ' + títulos' : ''
        ));

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $ok = 0;
        $failed = 0;

        foreach ($productIds as $productId) {
            $product = Product::with('translations')->find((int) $productId);

            if (! $product) {
                $bar->advance();
                continue;
            }

            if ($dryRun) {
                $name = $product->translations->firstWhere('locale', 'es')?->name ?? $product->sku;
                $this->newLine();
                $this->line("  → [{$product->id}] {$name}");
                $bar->advance();
                $ok++;
                continue;
            }

            try {
                $description = $generator->generateDescription($product, $locale);

                $exists = $translations->productTranslationExists((int) $productId, $locale);
                $esName = $product->translations->firstWhere('locale', 'es')?->name ?? $product->sku;

                if ($exists) {
                    $translations->updateProductTranslation((int) $productId, $locale, [
                        'description' => $description,
                    ]);
                } else {
                    $translations->upsertProductTranslation(
                        (int) $productId,
                        $locale,
                        $esName,
                        \Illuminate\Support\Str::slug($esName) . '-' . $productId,
                        $description
                    );
                }

                if ($optimizeTitles) {
                    $title = $generator->optimizeTitle($product, $locale, $description);
                    $translations->updateProductTranslation((int) $productId, $locale, ['name' => $title]);
                }

                $ok++;
            } catch (\Throwable $e) {
                $failed++;
                $this->newLine();
                $this->warn("  ✗ Producto {$productId}: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        $verb = $dryRun ? 'se procesarían' : 'procesados';
        $this->info(sprintf('✓ %d producto(s) %s.', $ok, $verb));

        if ($failed > 0) {
            $this->warn(sprintf('✗ %d producto(s) fallaron.', $failed));
        }

        return self::SUCCESS;
    }
}
