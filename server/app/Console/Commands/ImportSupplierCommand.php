<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\ImportSupplierJob;
use Domains\Import\Connectors\ConnectorFactory;
use Domains\Pricing\Models\Supplier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ImportSupplierCommand extends Command
{
    protected $signature = 'import:supplier
        {code?          : Código del proveedor (ej: lamee)}
        {--all          : Importar todos los proveedores activos en BD}
        {--sync         : Ejecutar directo sin cola (útil para debug)}
        {--dry-run      : Solo hacer fetch y mostrar stats, sin escribir en BD}';

    protected $description = 'Importar catálogo de un proveedor de precios';

    public function handle(ConnectorFactory $factory): int
    {
        $codes = $this->resolveCodes($factory);

        if ($codes === null) {
            return self::FAILURE;
        }

        foreach ($codes as $code) {
            if ($this->option('dry-run')) {
                $this->runDryRun($factory, $code);
                continue;
            }

            if ($this->option('sync')) {
                ini_set('memory_limit', '-1');
                $this->info("Ejecutando sync: {$code}");
                try {
                    ImportSupplierJob::dispatchSync($code);
                    $result = Cache::pull("import_result_{$code}", []);
                    $written  = $result['processed'] ?? '?';
                    $created  = $result['created']   ?? '?';
                    $skipped  = $result['skipped']   ?? '?';
                    $time     = $result['time']       ?? '?';
                    $this->info("Completado: {$code} — {$written} escritas, {$created} creadas, {$skipped} sin barcode ({$time}s)");
                } catch (\Throwable $e) {
                    $this->error("Error en {$code}: {$e->getMessage()}");
                }
                continue;
            }

            ImportSupplierJob::dispatch($code);
            $this->info("Encolado: {$code}");
        }

        return self::SUCCESS;
    }

    private function resolveCodes(ConnectorFactory $factory): ?array
    {
        if ($this->option('all')) {
            return Supplier::where('is_active', true)->pluck('code')->toArray();
        }

        $code = $this->argument('code');

        if ($code === null) {
            $this->error('Especifica un código de proveedor o usa --all');
            $this->line('Disponibles: ' . implode(', ', $factory->availableCodes()));
            return null;
        }

        return [$code];
    }

    private function runDryRun(ConnectorFactory $factory, string $code): void
    {
        $this->info("[DRY RUN] Obteniendo: {$code}");

        try {
            $offers = $factory->make($code)->fetch();
        } catch (\Throwable $e) {
            $this->error("Error al hacer fetch: {$e->getMessage()}");
            return;
        }

        $total      = count($offers);
        $withBarcode = collect($offers)->filter(fn($o) => $o->barcode !== null)->count();
        $withStock  = collect($offers)->filter(fn($o) => $o->stock > 0)->count();
        $costs      = collect($offers)->filter(fn($o) => $o->cost > 0)->pluck('cost');

        $this->table(['Métrica', 'Valor'], [
            ['Total ofertas',  $total],
            ['Con EAN',        "{$withBarcode} / {$total}"],
            ['Con stock',      "{$withStock} / {$total}"],
            ['Coste medio',    $costs->isNotEmpty() ? round($costs->avg(), 2) . ' €' : 'N/A'],
            ['Coste mínimo',   $costs->isNotEmpty() ? $costs->min() . ' €' : 'N/A'],
            ['Coste máximo',   $costs->isNotEmpty() ? $costs->max() . ' €' : 'N/A'],
        ]);
    }
}
