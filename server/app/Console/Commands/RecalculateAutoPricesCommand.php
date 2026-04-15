<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Domains\Pricing\Services\SalePriceCalculator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalculateAutoPricesCommand extends Command
{
    protected $signature = 'pricing:recalculate-auto
                            {--dry-run : Muestra los cambios sin aplicarlos}';

    protected $description = 'Recalcula el precio de venta automático (sale_price_mode=auto) para todos los productos';

    public function handle(SalePriceCalculator $calculator): int
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->info('[DRY-RUN] No se aplicarán cambios.');
        }

        // Productos en modo auto con oferta ganadora
        $withWinner = DB::table('products')
            ->join('variants', 'variants.product_id', '=', 'products.id')
            ->join('supplier_offers', function ($join): void {
                $join->on('supplier_offers.variant_id', '=', 'variants.id')
                    ->where('supplier_offers.is_winner', true);
            })
            ->where('products.sale_price_mode', 'auto')
            ->select('products.id as product_id', 'supplier_offers.cost', 'products.price as current_price')
            ->get();

        $updates = [];
        foreach ($withWinner as $row) {
            $updates[(int) $row->product_id] = (float) $row->cost;
        }

        // Fallback: productos en modo auto SIN ganador (todo stock=0) → oferta más barata
        $coveredIds = array_keys($updates);

        $withCheapest = DB::table('products')
            ->join('variants', 'variants.product_id', '=', 'products.id')
            ->join('supplier_offers', 'supplier_offers.variant_id', '=', 'variants.id')
            ->where('products.sale_price_mode', 'auto')
            ->when(! empty($coveredIds), fn ($q) => $q->whereNotIn('products.id', $coveredIds))
            ->select('products.id as product_id', DB::raw('MIN(supplier_offers.cost) as cost'))
            ->groupBy('products.id')
            ->get();

        foreach ($withCheapest as $row) {
            $updates[(int) $row->product_id] = (float) $row->cost;
        }

        if (empty($updates)) {
            $this->warn('No hay productos en modo auto con ofertas disponibles.');
            return self::SUCCESS;
        }

        $this->info(sprintf('Recalculando precios para %d producto(s)...', count($updates)));

        $bar = $this->output->createProgressBar(count($updates));
        $bar->start();

        $changed = 0;
        foreach ($updates as $productId => $cost) {
            $newPrice = $calculator->calculate($cost);

            if (! $dryRun) {
                DB::table('products')
                    ->where('id', $productId)
                    ->update(['price' => $newPrice]);
            }

            $changed++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        $verb = $dryRun ? 'se actualizarían' : 'actualizados';
        $this->info(sprintf('✓ %d producto(s) %s.', $changed, $verb));

        return self::SUCCESS;
    }
}
