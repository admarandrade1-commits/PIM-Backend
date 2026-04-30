<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Domains\Import\Connectors\ConnectorFactory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetSupplierNamesCommand extends Command
{
    protected $signature = 'import:reset-names
                            {code : Código del proveedor (ej: lamee)}
                            {--locale=es : Locale de la traducción a restaurar (default: es)}
                            {--dry-run : Muestra los cambios sin guardarlos}';

    protected $description = 'Restaura los nombres originales del proveedor en product_translations, sobreescribiendo títulos previamente optimizados';

    public function handle(ConnectorFactory $factory): int
    {
        $code = (string) $this->argument('code');
        $locale = (string) $this->option('locale');
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->info('[DRY-RUN] No se guardarán cambios.');
        }

        $this->info("Descargando feed de {$code}...");

        try {
            $offers = $factory->make($code)->fetch();
        } catch (\Throwable $e) {
            $this->error("Error al hacer fetch: {$e->getMessage()}");
            return self::FAILURE;
        }

        // barcode → nombre original del proveedor (primer nombre encontrado por barcode)
        $barcodeToName = [];
        foreach ($offers as $offer) {
            if ($offer->barcode !== null && $offer->name !== null && ! isset($barcodeToName[$offer->barcode])) {
                $barcodeToName[$offer->barcode] = $offer->name;
            }
        }

        $barcodes = array_keys($barcodeToName);

        if (empty($barcodes)) {
            $this->warn('El feed no contiene ofertas con barcode y nombre. Nada que restaurar.');
            return self::SUCCESS;
        }

        // barcode → product_id (vía variants)
        $rows = DB::table('variants')
            ->whereIn('barcode', $barcodes)
            ->select('barcode', 'product_id')
            ->get();

        // Deduplicar por product_id: para productos agrupados (misma product_id, varias variantes),
        // el nombre es el mismo en todas las variantes, así que el primero encontrado es válido.
        $productToName = [];
        foreach ($rows as $row) {
            if (! isset($productToName[$row->product_id])) {
                $productToName[$row->product_id] = $barcodeToName[$row->barcode];
            }
        }

        $total = count($productToName);

        if ($total === 0) {
            $this->warn('Ningún barcode del feed coincide con variantes existentes en BD.');
            return self::SUCCESS;
        }

        $this->info(sprintf('Restaurando nombres de %d producto(s) [locale: %s]...', $total, $locale));

        if ($dryRun) {
            $existing = DB::table('product_translations')
                ->whereIn('product_id', array_keys($productToName))
                ->where('locale', $locale)
                ->pluck('name', 'product_id');

            foreach ($productToName as $productId => $newName) {
                $currentName = $existing[$productId] ?? '(sin traducción)';
                $this->line("  [{$productId}] {$currentName} → {$newName}");
            }

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        foreach ($productToName as $productId => $name) {
            DB::table('product_translations')
                ->where('product_id', $productId)
                ->where('locale', $locale)
                ->update(['name' => $name]);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info(sprintf('✓ %d nombre(s) restaurado(s).', $total));

        return self::SUCCESS;
    }
}
