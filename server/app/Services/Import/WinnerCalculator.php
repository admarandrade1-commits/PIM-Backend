<?php

declare(strict_types=1);

namespace App\Services\Import;

use Illuminate\Support\Facades\DB;

class WinnerCalculator
{
    /**
     * Recalcula el winner entre todas las variantes afectadas por el proveedor.
     * Solo actúa sobre productos en modo 'auto'.
     * Criterio: menor coste con stock > 0; el stock se usa como desempate (más stock gana).
     */
    public function recalculate(int $supplierId): void
    {
        DB::transaction(function () use ($supplierId): void {
            DB::statement("
                UPDATE supplier_offers so
                SET is_winner = FALSE
                FROM variants v
                JOIN products p ON p.id = v.product_id
                WHERE so.variant_id = v.id
                  AND p.pricing_mode = 'auto'
                  AND EXISTS (
                      SELECT 1 FROM supplier_offers so2
                      WHERE so2.variant_id = v.id
                        AND so2.supplier_id = ?
                  )
            ", [$supplierId]);

            DB::statement("
                WITH ranked AS (
                    SELECT
                        so.id,
                        ROW_NUMBER() OVER (
                            PARTITION BY so.variant_id
                            ORDER BY so.cost ASC, so.stock DESC
                        ) AS rnk
                    FROM supplier_offers so
                    JOIN variants v ON v.id = so.variant_id
                    JOIN products p ON p.id = v.product_id
                    WHERE p.pricing_mode = 'auto'
                      AND so.stock > 0
                      AND EXISTS (
                          SELECT 1 FROM supplier_offers so2
                          WHERE so2.variant_id = v.id
                            AND so2.supplier_id = ?
                      )
                )
                UPDATE supplier_offers
                SET is_winner = TRUE
                FROM ranked
                WHERE supplier_offers.id = ranked.id
                  AND ranked.rnk = 1
            ", [$supplierId]);
        });
    }
}
