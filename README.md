# PIM Smartcommerce — Backend API

Backend REST para gestión de información de productos (PIM) multi-proveedor, con soporte multiidioma, sincronización automática de precios y stock, y deduplicación inteligente de productos.

---

## Stack tecnológico

| Tecnología | Uso |
|---|---|
| **PHP 8.4 + Laravel 12** | Framework 
| **Laravel Octane (RoadRunner)** | Servidor HTTP 
| **PostgreSQL 18.3** | Base de datos
| **Meilisearch** | Búsqueda full-text 
| **Redis** | Cache + Queue 
| **Laravel Horizon** | Monitor de colas 
| **spatie/route-attributes** | Rutas 
| **L5-Swagger** | Documentación API `OA\Attributes` inline en controllers, spec OpenAPI 3 generada automáticamente 
| **MVC (Model-View-Controller)** | Arquitectura 

---

## Quick Start

**Prerequisitos**: Docker Engine 24+ y Docker Compose v2.

```bash
git clone <repo-url> && cd PIM-Backend
cp .env.example .env        # editar APP_KEY y DB_PASSWORD
make build                  # construye imágenes
make migrate                # ejecuta migraciones
make seed                   # carga datos de prueba (20 productos)
```

> Para generar `APP_KEY` sin PHP local:
> ```bash
> docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
> ```

Servicios disponibles:

| Servicio | URL |
|----------|-----|
| API REST | http://localhost:3001/api |
| Swagger UI | http://localhost:3001/api/docs |
| Horizon Dashboard | http://localhost:3001/horizon |
| pgAdmin (opcional) | http://localhost:5050 (`make pgadmin`) |

### Variables de entorno

| Variable | Descripción |
|----------|------------|
| `APP_KEY` | Clave secreta de Laravel |
| `DB_PASSWORD` | Contraseña de PostgreSQL |
| `MEILISEARCH_KEY` | Master key de Meilisearch |
| `PGADMIN_EMAIL` | Email de acceso a pgAdmin |
| `PGADMIN_PASSWORD` | Contraseña de pgAdmin |

---

## Arquitectura DDD

El proyecto usa Domain-Driven Design con 6 dominios bajo `src/Domains/`:

```
server/src/Domains/
├── Product/          ← Productos, variantes, búsqueda, merge
│   ├── Controllers/  ProductController.php
│   ├── Services/     ProductService, ProductSearchService, ProductMergeService, SlugService
│   ├── Repositories/ Contracts/ + Eloquent/ (Product, Variant)
│   ├── Models/       Product, Variant, ProductTranslation, VariantTranslation
│   └── Resources/    ProductResource.php
│
├── Catalog/          ← Marcas, categorías, definiciones de atributos
│   ├── Controllers/  BrandController, CategoryController, AttributeDefinitionController
│   ├── Services/     BrandService, CategoryService, AttributeDefinitionService
│   ├── Repositories/ Contracts/ + Eloquent/ (Brand, Category, AttributeDefinition)
│   └── Models/       Brand, Category, CategoryTranslation, AttributeDefinition
│
├── Pricing/          ← Proveedores, ofertas, historial de precios
│   ├── Controllers/  SupplierController.php
│   ├── Services/     SupplierService.php
│   ├── Repositories/ Contracts/ + Eloquent/ (Supplier, SupplierOffer, PriceHistory)
│   └── Models/       Supplier, SupplierOffer, PriceHistory
│
├── Import/           ← Conectores, procesamiento de ofertas, DTOs
│   ├── Controllers/  ImportController.php
│   ├── Services/     ImportService, OfferProcessor, CsvParser
│   ├── Connectors/   ConnectorInterface, ConnectorFactory, DepauConnector, LameeConnector
│   └── DTOs/         NormalizedOffer, ImportResultDTO
│
├── Media/            ← Gestión de imágenes y archivos
│   ├── Services/     MediaService.php
│   ├── Repositories/ Contracts/ + Eloquent/ (Media)
│   └── Models/       Media.php
│
└── Shared/           ← Request validations, repositorios transversales
    ├── Requests/     Product/, Catalog/, Import/, Media/
    └── Repositories/ TranslationRepository (PK compuestas)
```

### Patrón por dominio

```
Controller (route attributes + OA docs)
  └─► Service (lógica de negocio)
       └─► Repository Interface (contrato)
            └─► Eloquent Implementation (acceso a datos)
                 └─► Model (Eloquent)
```

**Bindings**: `RepositoryServiceProvider` registra 10 interfaces → implementaciones Eloquent como singletons. `AppServiceProvider` registra 11 servicios como singletons.

**PSR-4 autoloading**: `Domains\\` → `src/Domains/` (configurado en `composer.json`).

**Rutas**: `routes/api.php` está vacío. Todas las rutas se registran via PHP 8 attributes (`#[Get]`, `#[Post]`, etc.) en los controllers. Config en `config/route-attributes.php` con `namespace => 'Domains\\'` y `prefix => 'api'`.

---

## Modelo de datos

### Diagrama de relaciones

```
Brand ──1:N──► Product ──1:N──► Variant ──1:N──► SupplierOffer ──N:1──► Supplier
                 │                  │
                 │ attributes       │ options (diferenciadores)
                 │ group_key        │ barcode (EAN)
                 │                  │
                 ├──N:M──► Category    (pivot: is_primary)
                 ├──N:M──► Media       (pivot: is_cover, sort_order)
                 ├──1:N──► ProductTranslation   (PK compuesta: product_id + locale)
                 │         VariantTranslation    (PK compuesta: variant_id + locale)
                 │         CategoryTranslation   (PK compuesta: category_id + locale)
                 │
                 └──1:N──► PriceHistory

AttributeDefinition   (catálogo de referencia independiente)
GroupingDismissals     (pares de productos descartados por el usuario)
```

### Producto vs Variante

| Concepto | Tabla | Campo JSONB | Contenido |
|----------|-------|-------------|-----------|
| **Product** (entidad padre) | `products` | `attributes` | Specs compartidas por todas las variantes: RAM, pantalla, procesador, peso |
| **Variant** (instancia comprable) | `variants` | `options` | Diferenciadores entre variantes: color, almacenamiento, talla |

**Ejemplo real**: el nombre de Depau `"Botella de Tinta Original HP nº31/ Cian"` se descompone en:

| | Valor |
|---|---|
| **Product** | "Botella de Tinta Original HP nº31" |
| `group_key` | `hp:botella-de-tinta-original-hp-no31` |
| **Variant 1** | barcode: `0884962210239`, options: `{"variant": "Cian"}` |
| **Variant 2** | barcode: `0884962210246`, options: `{"variant": "Magenta"}` |
| **Variant 3** | barcode: `0884962210253`, options: `{"variant": "Amarillo"}` |

Un producto sin variantes diferentes (ej: un router) tiene 1 sola variant con `options: null`.

### Definiciones de atributos (`attribute_definitions`)

Catálogo de referencia que define qué atributos existen en el sistema:

| Campo | Descripción | Ejemplo |
|-------|-------------|---------|
| `code` | Identificador único | `storage`, `color`, `ram` |
| `name` | Nombre multiidioma (JSONB) | `{"es": "Almacenamiento", "en": "Storage"}` |
| `type` | Tipo de dato | `select`, `text`, `number`, `boolean`, `multiselect` |
| `options` | Valores predefinidos (JSONB) | `[{"code": "128gb", "name": {"es": "128 GB"}}]` |
| `is_variant` | Diferenciador de variantes | `true` → va en `variant.options` |
| `is_filterable` | Filtrable en frontend | `true` → aparece como filtro |

La bandera **`is_variant`** es clave:
- `is_variant = true` (storage, color) → atributo que **diferencia** variantes. Se almacena en `variants.options`.
- `is_variant = false` (ram, screen_size, processor) → atributo **compartido** por todas las variantes. Se almacena en `products.attributes`.

### Categorías (jerarquía con ltree)

Las categorías usan la extensión PostgreSQL `ltree` para jerarquías eficientes:

```sql
-- Ejemplo de estructura
id=1  code='electronica'  path='electronica'     depth=0
id=2  code='smartphones'  path='electronica.2'   depth=1
id=3  code='apple'        path='electronica.2.3' depth=2
```

La columna `path` es tipo `LTREE` (creada con `DB::statement()` porque Blueprint no lo soporta). Indexada con GIST para queries jerárquicas eficientes.

### Pricing: ofertas y ganadores

Cada variante puede tener ofertas de múltiples proveedores:

```
Variant "Samsung Galaxy S24 Ultra 256GB"
  ├─ SupplierOffer (Ingram)  cost=1089€  stock=145  is_winner=true  ← GANADOR
  ├─ SupplierOffer (TechData) cost=1095€  stock=89   is_winner=false
  └─ SupplierOffer (VIP)      cost=1092€  stock=34   is_winner=false
```

**Winner automático** (`pricing_mode = 'auto'`): tras cada importación se recalcula con:

```sql
ROW_NUMBER() OVER (
    PARTITION BY variant_id
    ORDER BY cost ASC, stock DESC  -- menor coste; desempate por mayor stock
)
-- Solo ofertas con stock > 0
```

**Winner manual** (`pricing_mode = 'manual'`): el admin elige explícitamente el proveedor ganador via API.

### Esquema completo de tablas

#### `products`
| Columna | Tipo | Notas |
|---------|------|-------|
| `id` | BIGSERIAL | PK |
| `brand_id` | BIGINT | FK → brands, nullable, ON DELETE SET NULL |
| `sku` | VARCHAR(100) | Unique, nullable |
| `group_key` | VARCHAR(200) | Unique parcial (WHERE NOT NULL) — clave de agrupación |
| `attributes` | JSONB | Specs compartidas. Índice GIN |
| `pricing_mode` | VARCHAR(10) | CHECK: `auto` \| `manual`. Default: `auto` |
| `status` | VARCHAR(20) | CHECK: `draft` \| `active` \| `inactive`. Default: `draft` |

Índices: `idx_products_status_active` (parcial WHERE status='active'), `idx_products_attributes` (GIN).

#### `variants`
| Columna | Tipo | Notas |
|---------|------|-------|
| `id` | BIGSERIAL | PK |
| `product_id` | BIGINT | FK → products, CASCADE |
| `sku` | VARCHAR(100) | Unique |
| `barcode` | VARCHAR(64) | Unique parcial (WHERE NOT NULL) — EAN/UPC |
| `options` | JSONB | Diferenciadores (color, storage). Índice GIN parcial |
| `weight_grams` | INT | Nullable |
| `sort_order` | SMALLINT | Default: 0 |
| `status` | VARCHAR(20) | CHECK: `active` \| `inactive` |

> **Nota**: el campo `variants.attributes` fue eliminado (migración 000018). Era redundante y siempre estaba vacío.

#### `product_translations` / `variant_translations` / `category_translations`
| Columna | Tipo |
|---------|------|
| `*_id` | BIGINT — **PK compuesta** parte 1 |
| `locale` | VARCHAR(5) — **PK compuesta** parte 2 |
| `name` | VARCHAR(500) |
| `slug` | VARCHAR(500) — unique con locale |
| `description` | TEXT, nullable |

**Sin timestamps**. Locales soportados: `es`, `en`, `fr`.

#### `attribute_definitions`
| Columna | Tipo | Notas |
|---------|------|-------|
| `id` | BIGSERIAL | PK |
| `code` | VARCHAR(50) | Unique |
| `name` | JSONB | Multiidioma |
| `type` | VARCHAR(20) | CHECK: `select` \| `text` \| `number` \| `boolean` |
| `options` | JSONB | Valores predefinidos, nullable |
| `is_variant` | BOOLEAN | Default: false |
| `is_filterable` | BOOLEAN | Default: false |
| `sort_order` | SMALLINT | Default: 0 |

**Sin timestamps** — datos estáticos de catálogo.

#### `categories`
| Columna | Tipo | Notas |
|---------|------|-------|
| `id` | BIGSERIAL | PK |
| `parent_id` | BIGINT | FK → categories, ON DELETE SET NULL |
| `code` | VARCHAR(100) | Unique |
| `path` | LTREE | Ruta jerárquica. Índice GIST |
| `depth` | SMALLINT | Nivel de anidamiento |

#### `suppliers`
| Columna | Tipo | Notas |
|---------|------|-------|
| `id` | BIGSERIAL | PK |
| `code` | VARCHAR(50) | Unique (`lamee`, `depau`) |
| `name` | VARCHAR(255) | |
| `api_type` | VARCHAR(20) | CHECK: `rest_json` \| `rest_xml` \| `csv` \| `scraping` |
| `api_config` | JSONB | Credenciales y config específicas del proveedor |
| `import_frequency` | VARCHAR(100) | Cron expression (ej: `0 */6 * * *`) o NULL |
| `reliability` | DECIMAL(3,2) | 0.00–1.00, default: 1.00 |

#### `supplier_offers`
| Columna | Tipo | Notas |
|---------|------|-------|
| `id` | BIGSERIAL | PK |
| `variant_id` | BIGINT | FK → variants, CASCADE |
| `supplier_id` | BIGINT | FK → suppliers, RESTRICT |
| `cost` | DECIMAL(10,2) | Precio de compra |
| `price` | DECIMAL(10,2) | PVP sugerido, nullable |
| `stock` | INT | Default: 0 |
| `is_winner` | BOOLEAN | Default: false |
| `score` | DECIMAL(5,3) | Métrica de ranking, nullable |
| `fetched_at` | TIMESTAMPTZ | Última sincronización |

Unique: `(variant_id, supplier_id)`. Índice parcial: `idx_supplier_offers_winner` WHERE `is_winner = true`.

#### `product_categories` (pivot)
`product_id` + `category_id` (PK compuesta). Flag `is_primary` para categoría principal.

#### `product_media` (pivot)
`product_id` + `media_id` (PK compuesta). Flags: `is_cover`, `sort_order`, `variant_id` opcional.

#### `price_history`
Registro histórico: `product_id`, `recorded_at`, `sale_price`, `cost_price`, `competitors` (JSONB).

#### `grouping_dismissals`
`product_id_a` + `product_id_b` (PK compuesta). Pares de productos que el usuario descartó como sugerencia de agrupación.

### GOTCHAS críticos

| Problema | Solución |
|----------|----------|
| **PK compuestas en traducciones** | NUNCA usar `.save()` ni `.update()` en instancias Eloquent. SIEMPRE query builder: `ProductTranslation::where()->update()` |
| **ltree en migraciones** | `DB::statement()` con DDL completo. Blueprint no soporta tipo LTREE |
| **Índices GIN/GIST** | `DB::statement()` con raw SQL. Blueprint no los soporta |
| **Octane + RoadRunner** | Rutas cacheadas en memoria del worker. Cambios de código requieren `make reload` o `docker restart` |
| **Factories en DDD** | Modelos fuera de `App\Models\` necesitan `newFactory()` explícito |

---

## Sistema de importación

### Pipeline completo

```
┌─────────────────────────────────────────────────────────────────────┐
│  Scheduler (cada minuto)                                            │
│  └─ Lee suppliers.import_frequency de BD                           │
│     └─ Despacha ImportSupplierJob('depau') a cola Redis "import"   │
└────────────────────────────────┬────────────────────────────────────┘
                                 │
                                 ▼
┌─────────────────────────────────────────────────────────────────────┐
│  Horizon Worker (cola "import", max 3 procesos)                     │
│  └─ WithoutOverlapping: previene imports concurrentes del mismo     │
│     proveedor                                                       │
│                                                                     │
│  1. ConnectorFactory::make('depau')                                │
│     └─ Lee Supplier.api_config de BD                               │
│     └─ Instancia DepauConnector con config                         │
│                                                                     │
│  2. Connector::fetch() → NormalizedOffer[]                         │
│     └─ Descarga CSV/API, parsea, normaliza                         │
│                                                                     │
│  3. OfferProcessor::process()                                      │
│     ├─ Mapea barcodes → variant IDs (preload)                     │
│     ├─ Batches de 500 en transacción DB                            │
│     ├─ Por cada oferta:                                            │
│     │   ├─ groupKey != null → createGroupedProduct (Product padre) │
│     │   └─ groupKey == null → createStandalone (1 product = 1 EAN)│
│     │                                                              │
│     ├─ Upsert SupplierOffer (cost, stock, price, fetched_at)      │
│     ├─ recalculateWinners() → ROW_NUMBER por coste ASC            │
│     └─ reindexForSearch() → Meilisearch                           │
└─────────────────────────────────────────────────────────────────────┘
```

### Dos modos de importación

| Modo | Trigger | Flujo |
|------|---------|-------|
| **Automática** | Scheduler + Horizon | `ImportSupplierJob` → Connector → OfferProcessor |
| **Manual (CSV)** | API: `POST /import/upload-csv` + `POST /import/products` | Sube CSV, mapea columnas, procesa fila a fila |

### Conectores implementados

#### Depau (CSV)

- **Formato**: CSV tab-delimited, encoding ISO-8859-1 (auto-convertido a UTF-8)
- **Columnas**: `Codigo`, `Articulo`, `Precio con canon`, `Stock`, `EAN13`, `EAN`, `Imagen`, `Fabricante`, `Nombre Grupo Familia Ventas`, `Peso`, `Tiempo estimado de entrega (dias)`
- **Agrupación por variantes**: el nombre del producto se divide por el último `/`:
  ```
  "Botella de Tinta Original HP nº31/ Cian"
       ↓ splitVariantName()
  baseName     = "Botella de Tinta Original HP nº31"
  variantLabel = "Cian"
  groupKey     = "hp:botella-de-tinta-original-hp-no31"
  ```
  Todos los productos con el mismo `groupKey` se agrupan bajo un mismo Product padre.

- **Números europeos**: `1.250,99` → `1250.99` (puntos como separador de miles, coma decimal)
- **EAN en notación científica**: `8,43560E+12` → `8435600000000` (el CSV de Excel a veces exporta así)

#### Lamee (REST API)

- **Autenticación**: POST `/integration/customer/token` con username/password → Bearer token
- **Feed**: GET `/feed/product/simple` → JSON array
- **Stock textual**: `"en existencias"` → 10, `"pocas unidades"` → 3, `"fuera de existencias"` → 0
- **Sin agrupación de variantes** (`groupKey` siempre null): cada EAN es un producto independiente
- **Campo extra**: `platform` (ej: "Xbox", "PlayStation") → se guarda en `product.attributes`

### Agrupación automática (Depau)

Cuando `groupKey != null`:

1. Busca Product existente por `group_key`
2. Si no existe: crea Product con `sku = null`, `group_key = groupKey`
3. Crea Variant con `options = {"variant": "Cian"}` y `sku = cian-{barcode}`

Cuando `groupKey == null` (Lamee u otros):

1. Busca Product por `sku = "EAN-{barcode}"`
2. Si no existe: crea Product con `sku = "EAN-{barcode}"`
3. Crea Variant con `options = null` y `sku = "EAN-{barcode}"`

### Añadir un nuevo proveedor

**1. Crear el conector** en `server/src/Domains/Import/Connectors/`:

```php
class NuevoConnector implements ConnectorInterface
{
    public function __construct(array $config) { /* $config viene de supplier.api_config */ }
    public function getSupplierCode(): string { return 'nuevo'; }
    public function fetch(): array { /* llamar API, devolver NormalizedOffer[] */ }
}
```

**2. Registrarlo** en `ConnectorFactory::CONNECTORS`:

```php
private const CONNECTORS = [
    'lamee' => LameeConnector::class,
    'depau' => DepauConnector::class,
    'nuevo' => NuevoConnector::class,
];
```

**3. Insertar en BD** (credenciales en `api_config`):

```sql
INSERT INTO suppliers (code, name, api_type, api_config, import_frequency, is_active, created_at, updated_at)
VALUES (
    'nuevo',
    'Nombre Proveedor',
    'rest_json',
    '{"username": "user", "password": "pass"}',
    '0 */6 * * *',   -- cada 6 horas; NULL = desactivado
    TRUE,
    NOW(), NOW()
);
```

El scheduler lo detecta automáticamente. Sin tocar Docker ni config.

**4. Probar:**

```bash
make import-dry  s=nuevo   # stats sin escribir en BD
make import-sync s=nuevo   # importación directa (debug, sin cola)
make import      s=nuevo   # encolar en Horizon
```

---

## Workers y colas

### Horizon (2 supervisores)

| Supervisor | Cola | Workers | Timeout | Retries |
|------------|------|---------|---------|---------|
| `supervisor-import` | `import` | 3 (local) / 5 (prod) | 300s | 2 |
| `supervisor-default` | `default` | 2 (local) / 3 (prod) | 60s | 3 |

### Contenedor worker

```yaml
# docker-compose.yml
worker:
  command: >
    sh -c "php artisan horizon &
           while true; do php artisan schedule:run --no-interaction; sleep 60; done"
```

Ejecuta Horizon (cola de jobs) en background y el scheduler cada 60s en el mismo contenedor.

### Scheduler dinámico

Los imports se programan desde la BD, sin tocar código:

```php
// bootstrap/app.php
Supplier::where('is_active', true)->each(function ($supplier) use ($schedule) {
    $schedule->job(new ImportSupplierJob($supplier->code))
        ->cron($supplier->import_frequency)
        ->withoutOverlapping()
        ->name("import:{$supplier->code}");
});
```

Cambiar `import_frequency` en la tabla `suppliers` es suficiente para reprogramar.

### Prevención de concurrencia

`ImportSupplierJob` usa middleware `WithoutOverlapping($supplierCode)->expireAfter(600)`:
- Si un import de "depau" ya está corriendo, el segundo se descarta.
- Lock expira a los 10 minutos como safety net.

---

## Búsqueda (Meilisearch + Scout)

### Campos indexados

El modelo `Product` define `toSearchableArray()`:

```php
[
    'id'             => int,
    'name'           => string,     // concatenación de todas las traducciones
    'sku'            => string,
    'eans'           => string[],   // barcodes de todas las variantes
    'brand'          => string,
    'brand_slug'     => string,
    'category_slugs' => string[],
    'supplier_codes' => string[],
    'status'         => string,     // draft | active | inactive
    'cost'           => float,      // coste del ganador
    'stock'          => int,        // stock del ganador
]
```

### Configuración del índice

```php
// config/scout.php
'filterableAttributes' => ['status', 'brand_slug', 'category_slugs', 'supplier_codes', 'eans', 'cost', 'stock'],
'sortableAttributes'   => ['name', 'cost'],
'searchableAttributes' => ['name', 'sku', 'eans', 'brand'],
'typoTolerance' => ['enabled' => true, 'minWordSizeForTypos' => ['oneTypo' => 5, 'twoTypos' => 9]],
```

### Sugerencias de agrupación

`GET /api/products/grouping-suggestions` usa Meilisearch para detectar duplicados:

1. Selecciona productos candidatos: `status = draft`, `group_key IS NULL`, exactamente 1 variante
2. Por cada candidato, busca similares con `_rankingScore >= 0.85`
3. Agrupa transitivamente con **Union-Find**: si A~B y B~C → grupo {A, B, C}
4. Excluye pares descartados (tabla `grouping_dismissals`)
5. Devuelve grupos con ≥ 2 productos y un nombre sugerido (el más corto del grupo)

---

## API Reference

Base URL: `http://localhost:3001/api`

### Productos

| Método | Ruta | Descripción |
|--------|------|-------------|
| `GET` | `/products` | Lista paginada. Query: `search`, `brand`, `category`, `supplier`, `status`, `ean`, `sku`, `min_price`, `max_price`, `in_stock`, `page`, `per_page` (max 200) |
| `GET` | `/products/{id}` | Detalle completo (incluye array `variants` con pricing por variante) |
| `PUT` | `/products/{id}` | Actualización: status, pricing_mode, attributes, descriptions, winner |
| `GET` | `/products/{id}/similar` | Duplicados via Meilisearch (score + nombre + brand + ean) |
| `POST` | `/products/{sourceId}/merge/{targetId}` | Fusión: mueve variantes, traducciones y categorías del source al target. Elimina source |
| `GET` | `/products/{id}/price-history` | Últimos 15 registros de precio |
| `POST` | `/products/{id}/media` | Upload imágenes (max 10 files × 5MB, `images[]`) |
| `PATCH` | `/products/{id}/media/{mediaId}/cover` | Establecer portada |
| `GET` | `/products/grouping-suggestions` | Sugerencias automáticas de agrupación (Meilisearch ≥ 0.85 + Union-Find) |
| `POST` | `/products/grouping-suggestions/dismiss` | Descartar par: `{ product_id_a, product_id_b }` |
| `PATCH` | `/products/{id}/variants/{variantId}` | Actualizar options de variante: `{ options: {...} }` |

#### Body `PUT /products/{id}`

```json
{
  "status": "active",
  "pricing_mode": "manual",
  "attributes": { "ram": "8gb", "screen_size": "6.2\"" },
  "descriptions": {
    "es": { "title": "Samsung Galaxy S24", "description": "Descripción..." },
    "en": { "title": "Samsung Galaxy S24", "description": "Description..." }
  },
  "winner_supplier_name": "Ingram",
  "cost_price": 1089.00,
  "sale_price": 1399.00
}
```

### Catálogo

| Método | Ruta | Descripción |
|--------|------|-------------|
| `GET` | `/brands` | Marcas activas |
| `GET` | `/categories` | Categorías con traducciones |
| `GET` | `/suppliers` | Proveedores activos |
| `GET` | `/attribute-definitions` | Lista ordenada por sort_order |
| `POST` | `/attribute-definitions` | Crear definición. Body: `{ code, name: {es: "..."}, type, options?, is_variant?, is_filterable?, sort_order? }` |
| `PUT` | `/attribute-definitions/{code}` | Actualizar definición por código |
| `DELETE` | `/attribute-definitions/{code}` | Eliminar definición |

### Importación

| Método | Ruta | Descripción |
|--------|------|-------------|
| `POST` | `/import/upload-csv` | Subir CSV (`file`, max 20MB) |
| `POST` | `/import/products` | Procesar CSV: `{ filename, supplier_id, mappings: [{sourceField, targetField}], locale? }` |

### Respuesta de producto (JSON shape)

```json
{
  "id": "42",
  "sku": "SM-S928B-256-BK",
  "ean": "8806095373287",
  "name": "Samsung Galaxy S24 Ultra",
  "brand": "Samsung",
  "category": "Smartphones",
  "thumbnail": "http://localhost:3001/uploads/galaxy-s24.jpg",
  "mainSupplier": "Ingram",
  "costPrice": 1089.00,
  "salePrice": 1399.00,
  "stock": 145,
  "stockLevel": "high",
  "isActive": true,
  "status": "active",
  "hasCompetitorLowerPrice": false,
  "weight": 0.23,
  "supplierPricing": [
    { "supplier": "Ingram", "cost": 1089, "price": 1399, "stock": 145, "deliveryDays": 1, "isWinner": true, "score": 9.6 },
    { "supplier": "TechData", "cost": 1095, "price": null, "stock": 89, "deliveryDays": 2, "isWinner": false, "score": 4.55 }
  ],
  "specs": { "ram": "12gb", "screen_size": "6.8\"", "processor": "Snapdragon 8 Gen 3" },
  "descriptions": {
    "es": { "title": "Samsung Galaxy S24 Ultra", "description": "..." },
    "en": { "title": "Samsung Galaxy S24 Ultra", "description": "..." }
  },
  "pricingMode": "auto",
  "media": [
    { "id": 1, "url": "http://localhost:3001/uploads/galaxy-s24.jpg", "fileName": "galaxy-s24.jpg", "isCover": true, "sortOrder": 0 }
  ],
  "variants": [
    {
      "id": 1,
      "sku": "SM-S928B-256-BK",
      "ean": "8806095373287",
      "options": { "storage": "256GB", "color": "Black" },
      "weightKg": 0.23,
      "stock": 145,
      "stockLevel": "high",
      "supplierPricing": [
        { "supplier": "Ingram", "cost": 1089, "price": 1399, "stock": 145, "deliveryDays": 1, "isWinner": true, "score": 9.6 }
      ]
    }
  ]
}
```

> **Nota**: `variants` solo aparece en `GET /products/{id}` (detalle). En la lista paginada no se incluye para mantener el payload ligero.

---

## Comandos (Makefile)

```bash
# Ciclo de vida
make up                     # docker compose up -d
make down                   # docker compose down -v (destruye volúmenes)
make build                  # docker compose build --no-cache + up
make logs                   # logs API en tiempo real
make shell                  # bash dentro del contenedor API
make reload                 # recargar workers Octane (hot-swap)

# Base de datos
make migrate                # migraciones pendientes
make reset                  # migrate:fresh (borra todo)
make seed                   # cargar datos de prueba

# Import
make import      s=depau    # encolar en Horizon
make import-sync s=depau    # ejecución directa (debug)
make import-dry  s=depau    # preview sin escribir en BD
make import-all             # todos los proveedores activos

# Búsqueda
make search-index           # indexar productos en Meilisearch
make search-reset           # flush + reimport completo

# Monitoring
make horizon-status         # estado Horizon
make horizon-reset          # flush colas + reiniciar worker
make redis-cli              # consola Redis interactiva
make pgadmin                # levantar pgAdmin en :5050

# Dev
make test                   # PHPUnit
make artisan cmd="..."      # cualquier comando artisan
```

---

## Docker

### Servicios (5 contenedores)

| Contenedor | Puerto | Descripción |
|------------|--------|-------------|
| `pim-backend-api-1` | 3001 | Laravel Octane (RoadRunner) |
| `pim-backend-postgres-1` | 5432 | PostgreSQL 16 (ltree + JSONB) |
| `pim-backend-redis-1` | 6379 | Redis 7 (cache + queue) |
| `pim-backend-worker-1` | — | Horizon + Scheduler |
| `pim-backend-meilisearch-1` | 7700 | Meilisearch v1.12 |

### Dockerfile (API)

```
PHP 8.4-cli + extensiones: pdo_pgsql, gd, pcntl, sockets, redis (PECL)
Composer 2 → install --no-dev
RoadRunner binary descargado en build
EXPOSE 3001
CMD: php artisan octane:start --server=roadrunner --host=0.0.0.0 --port=3001
```

---

## Desarrollo

### Hot-swap (sin rebuild)

```bash
# Copiar archivos PHP modificados
docker cp server/src/ pim-backend-api-1:/app/src/

# Si cambiaste providers, config o rutas
make reload

# Si cambiaste Dockerfile o composer.json
make build
```

### Tests

```bash
make test
# Ejecuta PHPUnit 11 con factories para Brand, Product, Supplier
```

### Verificación completa

```bash
# 1. Infraestructura
make build && make migrate && make seed

# 2. API
curl http://localhost:3001/api/products        # lista paginada
curl http://localhost:3001/api/products/1       # detalle con variants
curl http://localhost:3001/api/brands           # marcas
curl http://localhost:3001/api/categories       # categorías
curl http://localhost:3001/api/attribute-definitions  # atributos

# 3. Búsqueda
make search-reset
curl "http://localhost:3001/api/products?search=samsung"

# 4. Import (configurar URL/credenciales en suppliers primero)
make import-dry  s=depau
make import-sync s=depau

# 5. Sugerencias de agrupación
curl http://localhost:3001/api/products/grouping-suggestions

# 6. Horizon
open http://localhost:3001/horizon

# 7. Swagger
open http://localhost:3001/api/docs #php artisan l5-swagger:generate en caso de error
```

---

## pgAdmin

**Levantar**: `make pgadmin` → http://localhost:5050

**Login**: usar `PGADMIN_EMAIL` / `PGADMIN_PASSWORD` del `.env`.

**Registrar servidor** (primera vez): Add New Server → Connection:
- Host: `postgres`
- Port: `5432`
- Database: `pimcommerce`
- Username: `pim`
- Password: valor de `DB_PASSWORD`
