<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Pricing\Models\Supplier;
use InvalidArgumentException;

class ConnectorFactory
{
    private const CONNECTORS = [
        'lamee'    => LameeConnector::class,
        'depau'    => DepauConnector::class,
        'aseuropa' => AsEuropaConnector::class,
        'dmi'         => DMIConnector::class,
        'powerplanet' => PowerPlanetConnector::class,
        'ocioglobal'  => OcioGlobalConnector::class,
        'inforpor'    => InforporConnector::class,
        'desyman'     => DesymanConnector::class,
        'b2b'         => B2BConnector::class,
    ];

    public function make(string $supplierCode): ConnectorInterface
    {
        $class = self::CONNECTORS[$supplierCode] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException(
                "Conector no implementado: '{$supplierCode}'. Disponibles: "
                .implode(', ', array_keys(self::CONNECTORS))
            );
        }

        $supplier = Supplier::where('code', $supplierCode)->first();

        if ($supplier === null) {
            throw new InvalidArgumentException(
                "Proveedor '{$supplierCode}' no encontrado en BD"
            );
        }

        $config = $supplier->api_config ?? [];

        return new $class($config);
    }

    public function availableCodes(): array
    {
        return array_keys(self::CONNECTORS);
    }
}
