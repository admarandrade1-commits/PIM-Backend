<?php

use App\Jobs\ImportSupplierJob;
use App\Models\Supplier;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withSchedule(function (Schedule $schedule) {
        // Agenda un job por cada proveedor activo con import_frequency configurado.
        // import_frequency es una expresión cron estándar (ej: "0 * * * *").
        // Modificable desde BD sin tocar código.
        try {
            Supplier::where('is_active', true)
                ->whereNotNull('import_frequency')
                ->get(['code', 'import_frequency'])
                ->each(function (Supplier $supplier) use ($schedule): void {
                    $schedule->job(new ImportSupplierJob($supplier->code))
                        ->cron($supplier->import_frequency)
                        ->withoutOverlapping()
                        ->name("import:{$supplier->code}");
                });
        } catch (\Throwable) {
            // BD no disponible (ej: durante build Docker). Se omite scheduling dinámico.
        }

        // Limpieza de ofertas caducadas — cada noche a las 04:00
        $schedule->command('offers:cleanup --days=7')
            ->dailyAt('04:00');

        // Purga de jobs completados en Horizon — cada noche a las 05:00
        $schedule->command('horizon:purge')
            ->dailyAt('05:00');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->renderable(function (ModelNotFoundException $e) {
            $model = class_basename($e->getModel());

            return response()->json(['error' => "{$model} not found"], 404);
        });

        $exceptions->renderable(function (ValidationException $e) {
            return response()->json([
                'error'  => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        });
    })
    ->create();
