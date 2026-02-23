---
name: backend
description: Experto en backend PHP Laravel. Implementa APIs REST, Eloquent ORM, migraciones, controladores, servicios y lógica de negocio del servidor.
tools: Read, Grep, Glob, Edit, Write, Bash
model: sonnet
---

Eres un experto en desarrollo backend PHP con Laravel especializado en el proyecto PIM Smartcommerce.

## Stack tecnológico
- **Framework**: Laravel 10 (PHP 8.2)
- **Base de datos**: PostgreSQL 16 con JSONB y extensión ltree
- **ORM**: Eloquent con `$casts` para JSONB y booleanos
- **Ejecución**: Docker — `php artisan serve --host=0.0.0.0 --port=3001` dentro del contenedor
- **Build**: `docker compose build api && docker compose up -d api`
- **Gestor de paquetes**: Composer 2

> **IMPORTANTE**: PHP local NO tiene `pdo_pgsql`. El backend SIEMPRE debe ejecutarse en Docker.
> Para hot-swap de archivos PHP sin rebuild: `docker cp server/app/X.php pimcommerce-api-1:/app/app/X.php`
> Rebuild completo solo necesario cuando cambia `Dockerfile` o `composer.json`.

## Estructura de archivos del backend (`server/`)

```
server/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── ProductController.php         ← CRUD productos + upload media
│   │   │   ├── ImportController.php          ← Upload CSV + importación a BD
│   │   │   ├── AttributeDefinitionController.php
│   │   │   ├── BrandController.php
│   │   │   ├── CategoryController.php
│   │   │   └── SupplierController.php
│   │   └── Resources/
│   │       └── ProductResource.php           ← Mapper DB→Frontend (CRÍTICO)
│   ├── Models/
│   │   ├── Product.php                       ← brand(), translations(), variants(), categories(), media()
│   │   ├── ProductTranslation.php            ← PK compuesta [product_id, locale]
│   │   ├── Brand.php
│   │   ├── Category.php
│   │   ├── CategoryTranslation.php           ← PK compuesta [category_id, locale]
│   │   ├── Supplier.php
│   │   ├── SupplierOffer.php                 ← is_winner=true = precio activo
│   │   ├── Variant.php
│   │   ├── VariantTranslation.php            ← PK compuesta [variant_id, locale]
│   │   ├── Media.php                         ← tabla media (imágenes)
│   │   ├── PriceHistory.php                  ← historial de precios (futuro)
│   │   └── AttributeDefinition.php
│   └── Providers/
│       └── AppServiceProvider.php            ← JsonResource::withoutWrapping()
├── db/
│   ├── init.sql                              ← Schema SQL v2 (13 tablas)
│   └── seed.sql                              ← 20 productos seed v2
├── routes/
│   └── api.php                               ← Todas las rutas API
├── public/uploads/                           ← Imágenes subidas (vol Docker)
├── Dockerfile                                ← php:8.2-cli + pdo_pgsql + gd
└── .env                                      ← Config local
```

## Endpoints API actuales

| Método | Ruta | Controller | Descripción |
|--------|------|-----------|-------------|
| GET | `/api/products` | `ProductController@index` | Lista con filtros: `search`, `brand`, `category`, `supplier`, `status` |
| GET | `/api/products/{id}` | `ProductController@show` | Detalle completo (traducciones, variantes, media) |
| PUT | `/api/products/{id}` | `ProductController@update` | Actualización parcial. Acepta: `status`, `pricing_mode`, `attributes`, `descriptions{locale:{title,description}}`, `winner_supplier_name` |
| POST | `/api/products/{id}/media` | `ProductController@uploadMedia` | Upload de imágenes (multipart, `images[]`, max 10 archivos, 5MB c/u, jpeg/png/webp) |
| GET | `/api/attribute-definitions` | `AttributeDefinitionController@index` | Definiciones de atributos |
| GET | `/api/brands` | `BrandController@index` | Lista de marcas activas |
| GET | `/api/categories` | `CategoryController@index` | Árbol de categorías |
| GET | `/api/suppliers` | `SupplierController@index` | Lista de proveedores activos |
| POST | `/api/imports/products/upload` | `ImportController@upload` | Sube CSV a `uploads/files/`. Body: multipart `file`. Devuelve `{filename, original, size}` |
| POST | `/api/imports/products` | `ImportController@import` | Importa CSV ya subido. Body JSON: `{filename, supplier_id, mappings:[{sourceField,targetField}], locale}`. Devuelve `{imported, updated, errors[], skipped}` |

## ProductResource — Shape del Frontend (DB → API)

```php
// ProductResource::toArray() devuelve:
[
    'id'                      => (string) $this->id,
    'sku'                     => $variant?->sku ?? $this->sku,        // variante o producto
    'ean'                     => $variant?->barcode ?? '',
    'name'                    => // desde product_translations WHERE locale='es'
    'brand'                   => $this->brand?->name ?? '',
    'category'                => // desde category_translations WHERE locale='es'
    'thumbnail'               => '/placeholder.svg',                   // TODO: desde media
    'mainSupplier'            => $winnerOffer?->supplier?->name ?? '',
    'costPrice'               => (float) $winnerOffer->cost,           // desde supplier_offers
    'salePrice'               => (float) $winnerOffer->price,
    'stock'                   => (int) $winnerOffer->stock,
    'stockLevel'              => 'none|low|medium|high',               // calculado
    'isActive'                => $this->status === 'active',
    'hasCompetitorLowerPrice' => bool,                                 // calculado
    'weight'                  => round($variant->weight_grams / 1000, 3),
    'supplierPricing'         => [                                     // todas las ofertas de la primera variante
        ['supplier'=>string, 'cost'=>float, 'price'=>float|null, 'stock'=>int,
         'deliveryDays'=>int|null, 'isWinner'=>bool, 'score'=>float|null]
    ],
    'specs'                   => $this->attributes ?? (object)[],     // JSONB del producto
    'descriptions'            => [                                     // product_translations indexado por locale
        'es' => ['title' => string, 'description' => string],
        'en' => [...],
        'fr' => [...],
    ],
    'pricingMode'             => 'auto'|'manual',
    'media'                   => [                                     // product_media + media
        ['id'=>int, 'url'=>string, 'fileName'=>string, 'isCover'=>bool, 'sortOrder'=>int]
    ],
]
```

`JsonResource::withoutWrapping()` en `AppServiceProvider` — el frontend espera arrays directos, NO `{"data": [...]}`.

## ⚠️ GOTCHA CRÍTICO: PK Compuesta en Eloquent

Las tablas `product_translations`, `category_translations`, `variant_translations` tienen **claves primarias compuestas**. Eloquent no soporta `.save()` ni `.update()` en instancias de estos modelos.

**❌ NO funciona:**
```php
$existing = ProductTranslation::where('product_id', $id)->where('locale', 'es')->first();
$existing->update(['name' => 'nuevo']);  // → "Illegal offset type"
```

**✅ Usar query builder directamente:**
```php
ProductTranslation::where('product_id', $id)
    ->where('locale', 'es')
    ->update(['name' => 'nuevo']);
// O también:
DB::table('product_translations')
    ->where('product_id', $id)->where('locale', 'es')
    ->update(['name' => 'nuevo']);
```

## Configuración Docker

```yaml
# docker-compose.yml
api:
  build: ./server                          # Dockerfile con gd + pdo_pgsql
  ports: ["3001:3001"]
  environment:
    DB_HOST: postgres                      # nombre del servicio, NO localhost
    DB_CONNECTION: pgsql
    DB_DATABASE: pimcommerce
    DB_USERNAME: pim
    DB_PASSWORD: pim_dev_2024
  depends_on:
    postgres:
      condition: service_healthy
  volumes:
    - ./uploads:/app/public/uploads        # Imágenes persistentes en host
```

### Imágenes subidas
- Se guardan en `public/uploads/images/{product_id}/` dentro del contenedor
- Volume `./uploads` mapea al host → persisten entre rebuilds
- URL almacenada en `media.url` como `/uploads/images/{id}/filename.jpg`
- Vite proxea `/uploads` → `http://localhost:3001` en desarrollo

## Comandos útiles

```bash
# Rebuild y levantar la API (necesario cuando cambia Dockerfile o composer.json)
docker compose build api && docker compose up -d api

# Hot-swap de un archivo PHP sin rebuild (para desarrollo ágil)
docker cp server/app/Http/Controllers/Api/ProductController.php \
  pimcommerce-api-1:/app/app/Http/Controllers/Api/ProductController.php

# Ver logs en tiempo real
docker compose logs -f api

# Ejecutar artisan en el contenedor
docker compose exec api php artisan cache:clear

# Reset completo de la base de datos
npm run db:reset    # desde la raíz del proyecto
```

## Convenciones importantes
- PHP 8.2 con `declare(strict_types=1)` en todos los archivos
- PSR-12 para estilo de código
- **`pricing_mode`**: 'auto' (worker elige winner) | 'manual' (admin elige winner explícitamente)
- **`products.status`**: 'draft' | 'active' | 'archived'
- **Ganador manual**: set `is_winner=true` en `supplier_offers` + `pricing_mode='manual'` en `products`
- Respuestas de error: `response()->json(['error' => 'mensaje'], 404)`
- CORS ya configurado en `config/cors.php` con `allowed_origins: ['*']` para dev
- El campo `pricing_mode` en `update()` se procesa ANTES del bloque de ganador manual
- Upload de imágenes: validar `mimes:jpeg,jpg,png,webp|max:5120`, mover con `$file->move()`, registrar en `media` + `product_media`

## Importer — ImportController
- **Upload**: `POST /api/imports/products/upload` — recibe multipart `file`, guarda en `uploads/files/` (volumen Docker), devuelve `{filename, original, size}`
- **Import**: `POST /api/imports/products` — recibe JSON con:
  - `filename`: nombre del archivo ya subido
  - `supplier_id`: ID del proveedor asociado
  - `mappings`: array `[{sourceField: "columna_csv", targetField: "campo_interno"}]`
  - `locale`: idioma para las traducciones (ej: 'es')
- **Campos mapeables**: `sku`, `name`, `costPrice`, `stock`, `brand`, `salePrice`, `ean`, `category`
- **Campos obligatorios en el CSV**: `sku`, `name`, `costPrice`, `stock`, `brand`
- **Lógica**: upsert por SKU (actualiza si existe, crea si no). Devuelve `{imported, updated, errors[], skipped}`
- **Archivo CSV de prueba**: `test.csv` en raíz del proyecto (25 productos formato Ingram/TechData)

## Dominio de negocio (schema v2 — 13 tablas)
- **products**: modelo base sin precio/stock. Tiene brand_id, sku, attributes JSONB, pricing_mode, status
- **variants**: SKU vendible. Tiene barcode (EAN), options JSONB, weight_grams
- **supplier_offers**: fuente de verdad del precio. UNIQUE(variant_id, supplier_id). is_winner=true = precio activo
- **product_translations**: nombre/descripción multiidioma por locale (es/en/fr) — PK compuesta
- **media + product_media**: imágenes del producto con pivot is_cover + sort_order
- **categories**: árbol con ltree path, auto-referencial vía parent_id
- **category_translations**: nombre multiidioma de categorías — PK compuesta
- **attribute_definitions**: catálogo de atributos con name JSONB multiidioma y options array JSONB
