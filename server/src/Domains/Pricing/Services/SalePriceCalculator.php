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
 * 
 * CAMBIADO TODO A 3% TEMPORALMENTE
 */
final class SalePriceCalculator
{
    /** @var array<array{limit: float|null, margin: float}> Tramos ordenados de menor a mayor */
    private const TIERS = [
        ['limit' =>    5.0, 'margin' => 0.10],
        ['limit' =>   15.0, 'margin' => 0.10],
        ['limit' =>   50.0, 'margin' => 0.10],
        ['limit' =>  100.0, 'margin' => 0.10],
        ['limit' =>  200.0, 'margin' => 0.10],
        ['limit' =>  500.0, 'margin' => 0.10],
        ['limit' =>   null, 'margin' => 0.10],
    ];

    public function calculate(float $cost): float
    {
        $margin     = $this->marginForCost($cost);
        $withMargin = $cost * (1 + $margin);
        $withVat    = $withMargin * 1.21;   // +21% IVA

        // Redondeo al .99 superior más cercano.
        // Paso 1: restamos 0.99 para que el siguiente .99 quede justo en un entero.
        // Paso 2: ceil() sube al entero superior (si ya era entero exacto, no cambia).
        // Paso 3: volvemos a sumar 0.99.
        // Ejemplo: 3.20 → 3.20 - 0.99 = 2.21 → ceil(2.21) = 3 → 3 + 0.99 = 3.99
        // Ejemplo: 4.00 → 4.00 - 0.99 = 3.01 → ceil(3.01) = 4 → 4 + 0.99 = 4.99
        // Ejemplo: 3.99 → 3.99 - 0.99 = 3.00 → ceil(3.00) = 3 → 3 + 0.99 = 3.99 (exacto, no sube)
        return (float) ((int) ceil($withVat - 0.99) + 0.99);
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
