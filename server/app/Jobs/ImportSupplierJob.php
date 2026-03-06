<?php

declare(strict_types=1);

namespace App\Jobs;

use Domains\Import\Connectors\ConnectorFactory;
use Domains\Import\Services\OfferProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ImportSupplierJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;
    public int $tries   = 3;

    public function __construct(
        public readonly string $supplierCode,
    ) {
        $this->onQueue('import');
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping($this->supplierCode))->expireAfter(600)];
    }

    public function handle(ConnectorFactory $factory, OfferProcessor $processor): void
    {
        // Import jobs can process large catalogs (several MB of JSON) — remove PHP memory cap
        ini_set('memory_limit', '-1');

        $start = microtime(true);
        Log::channel('import')->info("=== Inicio: {$this->supplierCode} ===");

        Log::channel('import')->info("[{$this->supplierCode}] Creando conector...");
        $connector = $factory->make($this->supplierCode);

        Log::channel('import')->info("[{$this->supplierCode}] Iniciando fetch...");
        $offers    = $connector->fetch();
        $fetchTime = round(microtime(true) - $start, 1);

        Log::channel('import')->info("[{$this->supplierCode}] Obtenidas " . count($offers) . " ofertas en {$fetchTime}s");

        if (empty($offers)) {
            Log::channel('import')->warning("[{$this->supplierCode}] Feed vacío — abortando");
            return;
        }

        Log::channel('import')->info("[{$this->supplierCode}] Procesando ofertas...");
        $result    = $processor->process($this->supplierCode, $offers);
        $totalTime = round(microtime(true) - $start, 1);

        Log::channel('import')->info(
            "[{$this->supplierCode}] Fin: {$result['processed']} escritas, "
            . "{$result['created']} creadas, {$result['skipped']} sin barcode, {$totalTime}s total"
        );

        Cache::put("import_result_{$this->supplierCode}", $result + ['time' => $totalTime], 120);
    }

    public function failed(\Throwable $exception): void
    {
        Log::channel('import')->critical(
            "[{$this->supplierCode}] FALLIDO: {$exception->getMessage()}",
            ['exception' => $exception]
        );
    }
}
