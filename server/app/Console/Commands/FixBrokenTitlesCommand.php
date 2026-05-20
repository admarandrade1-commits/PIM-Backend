<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixBrokenTitlesCommand extends Command
{
    protected $signature = 'titles:fix-broken
                            {--dry-run : Muestra los productos afectados sin guardar nada}
                            {--locale= : Locale concreto a limpiar (por defecto todos)}';

    protected $description = 'Vacía los títulos rotos (```html) para que la próxima importación los restaure';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $locale = $this->option('locale') ? (string) $this->option('locale') : null;

        if ($dryRun) {
            $this->info('[DRY-RUN] No se guardarán cambios.');
        }

        $query = DB::table('product_translations')
            ->where('name', 'LIKE', '```%');

        if ($locale !== null) {
            $query->where('locale', $locale);
        }

        $rows = $query->select('product_id', 'locale', 'name')->get();

        if ($rows->isEmpty()) {
            $this->info('No se encontraron títulos rotos.');
            return self::SUCCESS;
        }

        $this->info(\sprintf('Encontradas %d traducción(es) con título roto.', $rows->count()));

        foreach ($rows as $row) {
            $this->line(\sprintf('  [%d][%s] %s', $row->product_id, $row->locale, $row->name));
        }

        if ($dryRun) {
            return self::SUCCESS;
        }

        $updated = DB::table('product_translations')
            ->where('name', 'LIKE', '```%')
            ->when($locale !== null, fn ($q) => $q->where('locale', $locale))
            ->update(['name' => '']);

        $this->info(\sprintf('✓ %d título(s) vaciados. Se restaurarán en la próxima importación.', $updated));

        return self::SUCCESS;
    }
}
