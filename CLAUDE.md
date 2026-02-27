# PIM Backend — Contexto del agente

## Stack tecnológico

- **Framework**: Laravel 12 (PHP 8.4)
- **Base de datos**: PostgreSQL 16 con JSONB y extensión ltree (via Docker)
- **Search**: Meilisearch (Scout) — `pim-backend-meilisearch-1`
- **Queue**: Laravel Horizon + Redis — `pim-backend-redis-1`
- **API doc**: L5-Swagger (`darkaonline/l5-swagger`) en `/api/docs`
- **Rutas**: `spatie/laravel-route-attributes` — PHP 8 attributes en controllers
- **Testing**: PHPUnit 11 + Laravel Test Helpers
- **Linting**: Laravel Pint

## Estructura DDD

```
server/
├── src/
│   └── Domains/                          ← Namespace: Domains\  (PSR-4)
│       ├── Product/
│       │   ├── Controllers/ProductController.php
│       │   ├── Services/ProductService.php
│       │   ├── Services/ProductSearchService.php
│       │   ├── Services/ProductMergeService.php
│       │   ├── Services/SlugService.php
│       │   ├── Repositories/Contracts/ProductRepositoryInterface.php
│       │   ├── Repositories/Contracts/VariantRepositoryInterface.php
│       │   ├── Repositories/Eloquent/EloquentProductRepository.php
│       │   ├── Repositories/Eloquent/EloquentVariantRepository.php
│       │   ├── Models/Product.php
│       │   ├── Models/Variant.php
│       │   ├── Models/ProductTranslation.php  ← PK compuesta — NUNCA .save()
│       │   ├── Models/VariantTranslation.php  ← PK compuesta — NUNCA .save()
│       │   └── Resources/ProductResource.php
│       ├── Catalog/
│       │   ├── Controllers/BrandController.php
│       │   ├── Controllers/CategoryController.php
│       │   ├── Controllers/AttributeDefinitionController.php
│       │   ├── Services/{Brand,Category,AttributeDefinition}Service.php
│       │   ├── Repositories/Contracts/{Brand,Category,AttributeDefinition}RepositoryInterface.php
│       │   ├── Repositories/Eloquent/Eloquent{Brand,Category,AttributeDefinition}Repository.php
│       │   └── Models/{Brand,Category,CategoryTranslation,AttributeDefinition}.php
│       ├── Pricing/
│       │   ├── Controllers/SupplierController.php
│       │   ├── Services/SupplierService.php
│       │   ├── Repositories/Contracts/{Supplier,SupplierOffer,PriceHistory}RepositoryInterface.php
│       │   ├── Repositories/Eloquent/Eloquent{Supplier,SupplierOffer,PriceHistory}Repository.php
│       │   └── Models/{Supplier,SupplierOffer,PriceHistory}.php
│       ├── Import/
│       │   ├── Controllers/ImportController.php
│       │   ├── Services/{ImportService,OfferProcessor,CsvParser}.php
│       │   ├── Connectors/{ConnectorInterface,ConnectorFactory,LameeConnector,DepauConnector}.php
│       │   └── DTOs/{NormalizedOffer,ImportResultDTO}.php
│       ├── Media/
│       │   ├── Services/MediaService.php
│       │   ├── Repositories/Contracts/MediaRepositoryInterface.php
│       │   ├── Repositories/Eloquent/EloquentMediaRepository.php
│       │   └── Models/Media.php
│       └── Shared/
│           ├── Repositories/Contracts/TranslationRepositoryInterface.php
│           ├── Repositories/Eloquent/EloquentTranslationRepository.php
│           ├── Requests/Product/UpdateProductRequest.php
│           ├── Requests/Import/{UploadCsvRequest,ImportProductsRequest}.php
│           ├── Requests/Media/UploadMediaRequest.php
│           └── OpenApi/Schemas/{Product,PaginatedProductResponse,MediaItem,SupplierPricingItem,ErrorResponse}.php
├── app/
│   ├── Console/Commands/               ← Artisan commands (App\ namespace)
│   ├── Jobs/ImportSupplierJob.php      ← Queue job (App\ namespace)
│   ├── Models/User.php                 ← Auth (App\ namespace, NO mover)
│   └── Providers/
│       ├── AppServiceProvider.php      ← Singleton de servicios Domains\*
│       └── RepositoryServiceProvider.php ← Bindings interfaces → implementaciones
├── bootstrap/
│   ├── app.php                         ← Scheduling, routing, exceptions
│   └── providers.php                   ← RouteAttributesServiceProvider registrado aquí
├── config/
│   ├── route-attributes.php            ← namespace: 'Domains\\', prefix: 'api'
│   └── l5-swagger.php                  ← api route: 'api/docs', scan: src/Domains + app
├── routes/
│   └── api.php                         ← VACÍO — rutas via PHP attributes en controllers
└── database/
    ├── migrations/
    ├── factories/{Brand,Product,Supplier}Factory.php
    └── db/
        ├── init.sql
        └── seed.sql
```

## Contenedores Docker

| Contenedor | Puerto | Descripción |
|------------|--------|-------------|
| `pim-backend-api-1` | 3001 | Laravel API |
| `pim-backend-postgres-1` | 5432 | PostgreSQL 16 |
| `pim-backend-redis-1` | 6379 | Redis (Horizon) |
| `pim-backend-worker-1` | — | Horizon worker |
| `pim-backend-meilisearch-1` | 7700 | Meilisearch |

## Ejecución

```bash
docker compose up -d

# Artisan en el contenedor
docker compose exec api php artisan migrate
docker compose exec api php artisan test

# Hot-swap de archivos (sin rebuild)
docker cp server/src/ pim-backend-api-1:/app/src/
docker cp server/app/Providers/AppServiceProvider.php pim-backend-api-1:/app/app/Providers/AppServiceProvider.php

# Rebuild (solo necesario si cambia Dockerfile o composer.json)
docker compose build api && docker compose up -d api
```

La API escucha en **http://localhost:3001**.
Todas las rutas llevan el prefijo `/api` (añadido por `config/route-attributes.php`).

## Endpoints API

| Método | Ruta | Controller | Descripción |
|--------|------|-----------|-------------|
| GET | `/api/products` | `ProductController@index` | Lista paginada + filtros |
| GET | `/api/products/{id}` | `ProductController@show` | Detalle completo |
| PUT | `/api/products/{id}` | `ProductController@update` | Actualización parcial |
| GET | `/api/products/{id}/similar` | `ProductController@similar` | Duplicados vía Meilisearch |
| POST | `/api/products/{sourceId}/merge/{targetId}` | `ProductController@merge` | Fusión de duplicados |
| GET | `/api/products/{id}/price-history` | `ProductController@priceHistory` | Historial precios |
| POST | `/api/products/{id}/media` | `ProductController@uploadMedia` | Subir imágenes |
| PATCH | `/api/products/{id}/media/{mediaId}/cover` | `ProductController@setCover` | Portada |
| GET | `/api/brands` | `BrandController@index` | Marcas activas |
| GET | `/api/categories` | `CategoryController@index` | Categorías con traducciones |
| GET | `/api/suppliers` | `SupplierController@index` | Proveedores activos |
| GET | `/api/attribute-definitions` | `AttributeDefinitionController@index` | Definiciones de atributos |
| POST | `/api/import/upload-csv` | `ImportController@uploadCsv` | Subir CSV |
| POST | `/api/import/products` | `ImportController@importProducts` | Importar CSV ya subido |
| GET | `/api/docs` | L5-Swagger | Swagger UI |

## Modelos y relaciones clave

| Modelo (Namespace) | Tabla | Relaciones |
|-------------------|-------|-----------|
| `Domains\Product\Models\Product` | `products` | hasMany Variants, BelongsTo Brand, BelongsToMany Category/Media |
| `Domains\Product\Models\Variant` | `variants` | BelongsTo Product, hasMany SupplierOffers |
| `Domains\Product\Models\ProductTranslation` | `product_translations` | **PK compuesta** [product_id, locale] |
| `Domains\Product\Models\VariantTranslation` | `variant_translations` | **PK compuesta** [variant_id, locale] |
| `Domains\Catalog\Models\Brand` | `brands` | hasMany Products |
| `Domains\Catalog\Models\Category` | `categories` | BelongsToMany Products, hasMany CategoryTranslations |
| `Domains\Catalog\Models\CategoryTranslation` | `category_translations` | **PK compuesta** [category_id, locale] |
| `Domains\Catalog\Models\AttributeDefinition` | `attribute_definitions` | PK string `code` |
| `Domains\Pricing\Models\Supplier` | `suppliers` | hasMany SupplierOffers |
| `Domains\Pricing\Models\SupplierOffer` | `supplier_offers` | BelongsTo Variant, Supplier |
| `Domains\Pricing\Models\PriceHistory` | `price_history` | BelongsTo Product |
| `Domains\Media\Models\Media` | `media` | BelongsToMany Products |

## ProductResource — shape del JSON

```json
{
  "id": "string",
  "sku": "string",
  "ean": "string",
  "name": "string (traducción es)",
  "brand": "string",
  "category": "string (traducción es, is_primary primero)",
  "thumbnail": "string|null (URL absoluta)",
  "mainSupplier": "string (oferta ganadora)",
  "costPrice": "float",
  "salePrice": "float",
  "stock": "int",
  "stockLevel": "high|medium|low|none",
  "isActive": "bool",
  "status": "active|inactive|draft",
  "hasCompetitorLowerPrice": "bool",
  "weight": "float (kg, weight_grams/1000)",
  "supplierPricing": [
    { "supplier": "string", "cost": "float", "price": "float|null",
      "stock": "int", "deliveryDays": "int|null", "isWinner": "bool", "score": "float|null" }
  ],
  "specs": "object (attributes JSONB)",
  "descriptions": {
    "es": { "title": "string", "description": "string" },
    "en": { "title": "string", "description": "string" },
    "fr": { "title": "string", "description": "string" }
  },
  "pricingMode": "auto|manual",
  "media": [
    { "id": "int", "url": "string", "fileName": "string", "isCover": "bool", "sortOrder": "int" }
  ]
}
```

## Convenciones

- `ProductResource::$wrap = null` — sin envoltura `data:` en respuestas individuales
- Colecciones con `ProductResource::collection()` sí usan `data:`
- URLs de imágenes absolutas vía `APP_URL` (http://localhost:3001)
- `status` en BD: `active|inactive|draft`; `isActive` en JSON es booleano
- `pricing_mode` en BD: `auto|manual`
- CORS configurado para `localhost:8080` (front dev)

## GOTCHAS CRÍTICOS

### PK Compuesta en Eloquent
Las tablas `product_translations`, `category_translations`, `variant_translations` tienen PK compuesta.
**NUNCA** usar `->save()` o `->update()` en instancias Eloquent.
**SIEMPRE** usar query builder:

```php
// MAL
$t = ProductTranslation::where('product_id', $id)->where('locale', 'es')->first();
$t->update(['name' => 'nuevo']); // → ERROR

// BIEN
ProductTranslation::where('product_id', $id)->where('locale', 'es')
    ->update(['name' => 'nuevo']);
// O:
DB::table('product_translations')
    ->where('product_id', $id)->where('locale', 'es')
    ->update(['name' => 'nuevo']);
```

### ltree en migraciones
La columna `LTREE` en `categories` NO se puede crear con Blueprint de Laravel.
Usar `DB::statement()` con DDL completo.

### Índices GIN/GIST y CHECK constraints
También requieren `DB::statement()` — Blueprint no los soporta.

### Route Attributes — namespace
El `config/route-attributes.php` debe tener `'namespace' => 'Domains\\'` explícito.
Sin él, spatie intenta resolver `App\Domains\...\Controller` y falla silenciosamente.

### Factories en modelos DDD
Los modelos en `Domains\*` declaran `newFactory()` explícito porque Laravel no resuelve
factories por convención cuando el modelo no está en `App\Models\`:

```php
protected static function newFactory(): BrandFactory
{
    return BrandFactory::new();
}
```

## Variables de entorno clave (docker-compose)

```
APP_URL=http://localhost:3001
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_DATABASE=pimcommerce
DB_USERNAME=pim
DB_PASSWORD=pim_dev_2024
REDIS_HOST=redis
SCOUT_DRIVER=meilisearch
MEILISEARCH_HOST=http://meilisearch:7700
```
