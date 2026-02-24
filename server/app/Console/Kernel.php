<?php

declare(strict_types=1);

namespace App\Console;

use App\Jobs\ImportSupplierJob;
use App\Models\Supplier;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Agenda un job por cada proveedor activo con import_frequency configurado.
        // import_frequency es una expresión cron estándar (ej: "0 * * * *").
        // Modificable desde BD sin tocar código.
        Supplier::where('is_active', true)
            ->whereNotNull('import_frequency')
            ->get(['code', 'import_frequency'])
            ->each(function (Supplier $supplier) use ($schedule): void {
                $schedule->job(new ImportSupplierJob($supplier->code))
                    ->cron($supplier->import_frequency)
                    ->withoutOverlapping()
                    ->name("import:{$supplier->code}");
            });

        // Limpieza de ofertas caducadas — cada noche a las 04:00
        $schedule->command('offers:cleanup --days=7')
            ->dailyAt('04:00');

        // Purga de jobs completados en Horizon — cada noche a las 05:00
        $schedule->command('horizon:purge')
            ->dailyAt('05:00');
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
