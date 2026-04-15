<?php

declare(strict_types=1);

namespace Domains\Pricing\Services;

/**
 * Calcula el precio de venta aplicando un margen escalonado sobre el coste.
 *
 * Tramos:
 *  < 5 €        → 20 %
 *  5 – 15 €     → 18 %
 *  15 – 50 €    → 15 %
 *  50 – 100 €   → 12 %
 *  100 – 200 €  → 10 %
 *  200 – 500 €  →  7 %
 *  > 500 €      →  4 %
 */
final class SalePriceCalculator
{
    /** @var array<array{limit: float|null, margin: float}> Tramos ordenados de menor a mayor */
    private const TIERS = [
        ['limit' =>    5.0, 'margin' => 0.20],
        ['limit' =>   15.0, 'margin' => 0.18],
        ['limit' =>   50.0, 'margin' => 0.15],
        ['limit' =>  100.0, 'margin' => 0.12],
        ['limit' =>  200.0, 'margin' => 0.10],
        ['limit' =>  500.0, 'margin' => 0.07],
        ['limit' =>   null, 'margin' => 0.04],
    ];

    public function calculate(float $cost): float
    {
        $margin = $this->marginForCost($cost);

        return round($cost * (1 + $margin), 2);
    }

    public function marginForCost(float $cost): float
    {
        foreach (self::TIERS as $tier) {
            if ($tier['limit'] === null || $cost < $tier['limit']) {
                return $tier['margin'];
            }
        }

        // Nunca debería llegar aquí, pero por seguridad devolvemos el mínimo
        return 0.04;
    }
}
