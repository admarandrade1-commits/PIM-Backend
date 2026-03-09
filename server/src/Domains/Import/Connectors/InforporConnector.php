<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InforporConnector implements ConnectorInterface
{
    private const SOAP_ACTION = 'http://www.inforpor.com/ServiciosWeb/ListaProd';
    private const ENDPOINT    = 'http://www.inforpor.com/serviciosweb/webinforpor.asmx';

    private string $cif;
    private string $user;
    private string $clave;
    private ?string $fecha;
    private ?string $fechafin;

    public function __construct(array $config)
    {
        $this->cif   = $config['cif']   ?? throw new \InvalidArgumentException('[inforpor] Falta cif en api_config');
        $this->user  = $config['user']  ?? throw new \InvalidArgumentException('[inforpor] Falta user en api_config');
        $this->clave = $config['clave'] ?? throw new \InvalidArgumentException('[inforpor] Falta clave en api_config');
        $this->fecha    = $config['fecha'] ?? null;
        $this->fechafin = $config['fechafin'] ?? null;
    }

    public function getSupplierCode(): string
    {
        return 'inforpor';
    }

    /** @return NormalizedOffer[] */
    public function fetch(): array
    {
        $fecha = $this->fecha ?? now()->subDays(365)->format('d/m/Y');
        $fechafin = $this->fechafin ?? now()->format('d/m/Y');

        $soapBody = $this->buildSoapEnvelope($fecha, $fechafin);

        $response = Http::withHeaders([
                'Content-Type' => 'text/xml; charset=utf-8',
                'SOAPAction'   => self::SOAP_ACTION,
            ])
            ->timeout(180)
            ->retry(2, 5000, throw: false)
            ->withBody($soapBody, 'text/xml; charset=utf-8')
            ->post(self::ENDPOINT);

        $body = $response->body();

        if ($response->failed()) {
            $fault = $this->extractSoapFault($body);

            throw new \RuntimeException("[inforpor] SOAP Fault (HTTP {$response->status()}): {$fault}");
        }

        return $this->parseSoapResponse($body);
    }

    private function buildSoapEnvelope(string $fecha, string $fechafin): string
    {
        $cif   = htmlspecialchars($this->cif, ENT_XML1, 'UTF-8');
        $user  = htmlspecialchars($this->user, ENT_XML1, 'UTF-8');
        $clave = htmlspecialchars($this->clave, ENT_XML1, 'UTF-8');
        $f     = htmlspecialchars($fecha, ENT_XML1, 'UTF-8');
        $ff    = htmlspecialchars($fechafin, ENT_XML1, 'UTF-8');

        return <<<XML
<?xml version="1.0" encoding="utf-8"?>
<soap:Envelope xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
               xmlns:xsd="http://www.w3.org/2001/XMLSchema"
               xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
  <soap:Body>
    <ListaProd xmlns="http://www.inforpor.com/ServiciosWeb/">
      <CIF>{$cif}</CIF>
      <User>{$user}</User>
      <Clave>{$clave}</Clave>
      <fecha>{$f}</fecha>
      <fechafin>{$ff}</fechafin>
    </ListaProd>
  </soap:Body>
</soap:Envelope>
XML;
    }

    private function extractSoapFault(string $xml): string
    {
        $cleaned = preg_replace('/(<\/?)(\w+):(\w+)/', '$1$2_$3', $xml);
        $doc = @simplexml_load_string($cleaned, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);

        if ($doc === false) {
            return 'Unknown SOAP error (unparseable response)';
        }

        $faultNodes = $doc->xpath('//faultstring');

        if (!empty($faultNodes)) {
            return (string) $faultNodes[0];
        }

        return 'Unknown SOAP error';
    }

    /** @return NormalizedOffer[] */
    private function parseSoapResponse(string $xml): array
    {
        $xml = preg_replace('/(<\/?)(\w+):(\w+)/', '$1$2_$3', $xml);

        $doc = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);

        if ($doc === false) {
            throw new \RuntimeException('[inforpor] Error al parsear respuesta SOAP XML');
        }

        $body = $doc->soap_Body ?? $doc->{'soap:Body'} ?? null;

        if ($body === null) {
            $allChildren = $doc->children();
            foreach ($allChildren as $child) {
                $body = $child;
                break;
            }
        }

        $products = $this->extractProducts($doc);

        if (empty($products)) {
            Log::channel('import')->warning('[inforpor] No se encontraron productos en la respuesta');

            return [];
        }

        $offers = [];

        foreach ($products as $index => $product) {
            try {
                $offer = $this->parseProduct($product);

                if ($offer !== null) {
                    $offers[] = $offer;
                }
            } catch (\Throwable $e) {
                Log::channel('import')->warning("[inforpor] Producto #{$index} saltado: {$e->getMessage()}");
            }
        }

        return $offers;
    }

    /**
     * Extract ProdProm nodes from the SOAP response regardless of namespace handling.
     *
     * @return \SimpleXMLElement[]
     */
    private function extractProducts(\SimpleXMLElement $doc): array
    {
        $products = [];

        // Try xpath patterns (namespaces are replaced with underscores by the regex above)
        $candidates = $doc->xpath('//ProdProm');

        if (!empty($candidates)) {
            return $candidates;
        }

        // Fallback: walk the tree to find ProdProm nodes
        $this->findNodes($doc, 'ProdProm', $products);

        return $products;
    }

    private function findNodes(\SimpleXMLElement $node, string $name, array &$results): void
    {
        if ($node->getName() === $name) {
            $results[] = $node;

            return;
        }

        foreach ($node->children() as $child) {
            $this->findNodes($child, $name, $results);
        }
    }

    private function parseProduct(\SimpleXMLElement $product): ?NormalizedOffer
    {
        $get = fn (string $field): string => trim((string) ($product->{$field} ?? ''));

        $codErr = $get('CodErr');

        if ($codErr !== '0' && $codErr !== '') {
            return null;
        }

        $sku = $get('Cod');

        if ($sku === '') {
            return null;
        }

        $cost = $this->parseDecimal($get('Precio'));

        if ($cost <= 0) {
            return null;
        }

        $stock = max(0, (int) $get('Stock'));
        $barcode = $this->parseEan($get('ean'));
        $name = $get('Descripcion') ?: null;
        $brand = $get('fabricante') ?: null;
        $category = $get('gama') ?: null;
        $subcategory = $get('familia') ?: null;
        $imageUrl = $get('Imagen') ?: null;

        $weightRaw = $get('peso');
        $weightKg = null;

        if ($weightRaw !== '' && is_numeric($weightRaw)) {
            $weightGrams = (float) $weightRaw;

            if ($weightGrams > 0) {
                $weightKg = $weightGrams / 1000;
            }
        }

        $groupKey = ($brand !== null && $name !== null)
            ? Str::slug($brand) . ':' . Str::slug($name)
            : null;

        return new NormalizedOffer(
            supplierSku: $sku,
            barcode: $barcode,
            cost: $cost,
            stock: $stock,
            name: $name,
            brand: $brand,
            category: $category,
            subcategory: $subcategory,
            imageUrl: $imageUrl,
            weightKg: $weightKg,
            currency: 'EUR',
            groupKey: $groupKey,
        );
    }

    private function parseDecimal(string $value): float
    {
        $value = trim($value);

        if ($value === '') {
            return 0.0;
        }

        // European format: 1.234,56 → 1234.56
        if (str_contains($value, ',')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        }

        return (float) $value;
    }

    private function parseEan(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $clean = preg_replace('/[^0-9]/', '', trim($value));

        if ($clean !== null && $clean !== '' && strlen($clean) >= 8) {
            return $clean;
        }

        return null;
    }
}
