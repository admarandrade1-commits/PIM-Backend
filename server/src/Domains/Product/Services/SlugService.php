<?php

declare(strict_types=1);

namespace Domains\Product\Services;

use Illuminate\Support\Facades\DB;

final class SlugService
{
    public function uniqueSlug(
        string $table,
        string $base,
        string $column = 'slug',
        array $extraWhere = []
    ): string {
        $slug = $base;
        $counter = 2;

        while (true) {
            $query = DB::table($table)->where($column, $slug);
            foreach ($extraWhere as $col => $val) {
                $query->where($col, $val);
            }
            if (! $query->exists()) {
                break;
            }
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
