<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Domains\Product\Services\DescriptionGeneratorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SanitizeTitlesCommand extends Command
{
    protected $signature = 'titles:sanitize
                            {--locale= : Limitar a un locale concreto (ej: es). Por defecto todos}
                            {--dry-run : Muestra los cambios sin guardarlos}';

    protected $description = 'Limpia los títulos de product_translations eliminando HTML y saltos de línea';

    public function handle(): int
    {
        $locale = $this->option('locale');
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->info('[DRY-RUN] No se guardarán cambios.');
        }

        $query = DB::table('product_translations')
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->whereRaw("(name ~ '<[^>]+>' OR name ~ E'[\\r\\n\\t]')");

        if ($locale) {
            $query->where('locale', $locale);
        }

        $rows = $query->get(['product_id', 'locale', 'name']);

        if ($rows->isEmpty()) {
            $this->info('No se encontraron títulos que limpiar.');
            return self::SUCCESS;
        }

        $this->info(sprintf('Encontrados %d título(s) con HTML o saltos de línea.', $rows->count()));

        $ok = 0;

        foreach ($rows as $row) {
            $clean = DescriptionGeneratorService::cleanTitle($row->name);

            if ($dryRun) {
                $this->line(sprintf(
                    '  [%d/%s] "%s" → "%s"',
                    $row->product_id,
                    $row->locale,
                    $row->name,
                    $clean,
                ));
            } else {
                DB::table('product_translations')
                    ->where('product_id', $row->product_id)
                    ->where('locale', $row->locale)
                    ->update(['name' => $clean]);
            }

            $ok++;
        }

        if (! $dryRun) {
            $this->info(sprintf('✓ %d título(s) limpiados.', $ok));
        }

        return self::SUCCESS;
    }
}
