<?php

declare(strict_types=1);

namespace App\Services\Import\Connectors;

use InvalidArgumentException;

class ConnectorFactory
{
    private const CONNECTORS = [
        'lamee' => LameeConnector::class,
    ];

    public function make(string $supplierCode): ConnectorInterface
    {
        $class = self::CONNECTORS[$supplierCode] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException(
                "Conector no implementado: '{$supplierCode}'. Disponibles: "
                . implode(', ', array_keys(self::CONNECTORS))
            );
        }

        $config = config("suppliers.{$supplierCode}");

        if ($config === null) {
            throw new InvalidArgumentException(
                "Falta config para '{$supplierCode}' en config/suppliers.php"
            );
        }

        return new $class($config);
    }

    public function availableCodes(): array
    {
        return array_keys(self::CONNECTORS);
    }
}
