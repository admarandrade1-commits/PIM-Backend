<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\SupplierOffer;
use Illuminate\Console\Command;

class CleanupOffersCommand extends Command
{
    protected $signature   = 'offers:cleanup {--days=7 : Días sin actualizar para considerar una oferta caducada}';
    protected $description = 'Poner stock a 0 en ofertas que el proveedor no ha reportado en N días';

    private const CHUNK_SIZE = 1000;

    public function handle(): int
    {
        $days    = (int) $this->option('days');
        $cutoff  = now()->subDays($days);
        $total   = 0;

        // Procesa en chunks para evitar locks largos en tabla con >100k filas
        do {
            $ids = SupplierOffer::where('fetched_at', '<', $cutoff)
                ->where('stock', '>', 0)
                ->limit(self::CHUNK_SIZE)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $affected = SupplierOffer::whereIn('id', $ids)->update([
                'stock'     => 0,
                'is_winner' => false,
            ]);

            $total += $affected;
        } while ($ids->count() === self::CHUNK_SIZE);

        $this->info("Ofertas limpiadas: {$total} (sin actualizar en {$days} días)");

        return self::SUCCESS;
    }
}
