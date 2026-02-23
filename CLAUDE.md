# PIM-back — Contexto del agente

## Stack tecnológico

- **Framework**: Laravel 10 (PHP 8.1)
- **Base de datos**: PostgreSQL 16 (via Docker Compose)
- **API doc**: Scribe 4 (`knuckleswtf/scribe`)
- **Testing**: PHPUnit 10
- **Linting**: Laravel Pint

## Estructura del proyecto

```
PIM-back/
├── docker-compose.yml        # Postgres 16 (puerto 5432) + API (puerto 3001)
└── server/
    ├── app/
    │   ├── Http/
    │   │   ├── Controllers/Api/   # Controladores REST
    │   │   └── Resources/         # ProductResource (JSON mapping)
    │   └── Models/                # Eloquent models
    ├── routes/api.php             # Rutas de la API
    └── database/
        ├── migrations/
        └── db/                    # init.sql + seed.sql
```

## Ejecución

```bash
# Levantar base de datos y API
cd PIM-back
docker compose up -d

# Artisan desde el contenedor
docker compose exec api php artisan migrate
docker compose exec api php artisan db:seed
```

La API escucha en **http://localhost:3001**.
Las rutas llevan el prefijo `/api` (configurado en `bootstrap/app.php`).

## Endpoints de productos

| Método | Ruta                             | Descripción                        |
|--------|----------------------------------|------------------------------------|
| GET    | `/api/products`                  | Lista paginada/completa            |
| GET    | `/api/products/{id}`             | Detalle de un producto             |
| PUT    | `/api/products/{id}`             | Actualizar producto                |
| POST   | `/api/products/{id}/media`       | Subir imágenes (multipart)         |
| GET    | `/api/products/{id}/price-history` | Historial de precios             |

## Modelos clave

| Modelo              | Tabla               | Relaciones principales                          |
|---------------------|---------------------|-------------------------------------------------|
| `Product`           | `products`          | hasMany Variants, belongsToMany Categories, belongsTo Brand, belongsToMany Media |
| `Variant`           | `variants`          | belongsTo Product, hasMany SupplierOffers       |
| `SupplierOffer`     | `supplier_offers`   | belongsTo Variant, belongsTo Supplier           |
| `ProductTranslation`| `product_translations` | belongsTo Product (locale: es/en/fr)         |
| `Brand`             | `brands`            | hasMany Products                                |
| `Category`          | `categories`        | belongsToMany Products, hasMany CategoryTranslations |
| `Media`             | `media`             | belongsToMany Products (pivot: is_cover, sort_order) |
| `PriceHistory`      | `price_history`     | belongsTo Product                               |

## ProductResource — shape del JSON

```json
{
  "id": "string",
  "sku": "string",
  "ean": "string",
  "name": "string (traducción es)",
  "brand": "string",
  "category": "string (traducción es)",
  "thumbnail": "string|null (URL absoluta)",
  "mainSupplier": "string (oferta ganadora)",
  "costPrice": "float",
  "salePrice": "float",
  "stock": "int",
  "stockLevel": "high|medium|low|none",
  "isActive": "bool (status === 'active')",
  "hasCompetitorLowerPrice": "bool",
  "weight": "float (kg)",
  "supplierPricing": [
    { "supplier": "string", "cost": "float", "price": "float|null",
      "stock": "int", "deliveryDays": "int|null", "isWinner": "bool", "score": "float|null" }
  ],
  "specs": "object (attributes JSON)",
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
- Colecciones devueltas por `ProductResource::collection()` sí usan la envoltura `data:`
- CORS ya configurado para `localhost:8080` (front dev)
- Las URLs de imágenes se construyen como absolutas usando `APP_URL` (http://localhost:3001)
- El campo `status` en la BD es `active|inactive|draft`; `isActive` en el JSON es booleano
- `pricing_mode` en BD: `auto|manual`

## Variables de entorno clave (docker-compose)

```
APP_URL=http://localhost:3001
DB_HOST=postgres
DB_DATABASE=pimcommerce
DB_USERNAME=pim
DB_PASSWORD=pim_dev_2024
```
