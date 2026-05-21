<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ListEmptyTitlesCommand extends Command
{
    protected $signature = 'titles:list-empty
                            {--locale=es : Locale a consultar}
                            {--fix : Rellenar el nombre con supplier_sku como fallback temporal}';

    protected $description = 'Lista los productos con nombre vacío. Con --fix los rellena con supplier_sku.';

    public function handle(): int
    {
        $locale = (string) $this->option('locale');
        $fix    = (bool)   $this->option('fix');

        $rows = DB::table('product_translations as pt')
            ->join('products as p', 'p.id', '=', 'pt.product_id')
            ->leftJoin('variants as v', 'v.product_id', '=', 'p.id')
            ->leftJoin('supplier_offers as so', function ($join): void {
                $join->on('so.variant_id', '=', 'v.id')
                    ->where('so.is_winner', true);
            })
            ->where('pt.locale', $locale)
            ->where('pt.name', '')
            ->select(
                'pt.product_id',
                'p.sku as product_sku',
                'v.barcode',
                DB::raw('MIN(so.supplier_sku) as supplier_sku'),
            )
            ->groupBy('pt.product_id', 'p.sku', 'v.barcode')
            ->orderBy('pt.product_id')
            ->get();

        if ($rows->isEmpty()) {
            $this->info('No hay productos con nombre vacío.');
            return self::SUCCESS;
        }

        $this->info(\sprintf('Productos con nombre vacío (locale=%s): %d', $locale, $rows->count()));
        $this->newLine();

        $this->table(
            ['product_id', 'product_sku', 'barcode', 'supplier_sku (fallback)'],
            $rows->map(fn ($r) => [
                $r->product_id,
                $r->product_sku ?? '—',
                $r->barcode    ?? '—',
                $r->supplier_sku ?? '—',
            ])->toArray()
        );

        if (! $fix) {
            $this->newLine();
            $this->line('Ejecuta con --fix para rellenar los nombres vacíos con el supplier_sku de la oferta ganadora.');
            return self::SUCCESS;
        }

        $fixed = 0;
        foreach ($rows as $row) {
            $name = $row->supplier_sku ?? $row->barcode ?? "product-{$row->product_id}";

            DB::table('product_translations')
                ->where('product_id', $row->product_id)
                ->where('locale', $locale)
                ->where('name', '')
                ->update(['name' => $name]);

            $fixed++;
        }

        $this->info(\sprintf('✓ %d producto(s) actualizados. Se sobrescribirán con el título real en la próxima importación.', $fixed));

        return self::SUCCESS;
    }
}
