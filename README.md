## Levantar los dockers

docker compose up -d

## Rebuild rápido (aplicar cambios)

```bash
docker compose up -d --build
```

Para un servicio concreto (ej. solo la API):
```bash
docker compose up -d --build api
```

## Reimportar base de datos (init + seed)

Los SQLs se ejecutan al arrancar postgres con el volumen vacío. Para forzar una reimportación limpia:
```bash
docker compose down -v && docker compose up -d
```

> `-v` elimina el volumen `pgdata`, por lo que postgres ejecutará `init.sql` y `seed.sql` al volver a arrancar.

## API Docs

Para ver los docs:
```
http://172.22.0.1:3001/docs
```

Para regenerar los docs:
```
docker compose exec api php artisan scribe:generate
```

## API Endpoints

| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/api/products` | Lista con filtros: `search`, `brand`, `category`, `supplier`, `status` |
| GET | `/api/products/{id}` | Detalle completo (traducciones, variantes, media, precios) |
| PUT | `/api/products/{id}` | Actualizar: `status`, `pricing_mode`, `attributes`, `descriptions`, `winner_supplier_name` |
| POST | `/api/products/{id}/media` | Upload imágenes (`images[]`, max 10, 5MB c/u, jpeg/png/webp) |
| GET | `/api/brands` | Lista de marcas |
| GET | `/api/categories` | Árbol de categorías |
| GET | `/api/suppliers` | Lista de proveedores |
| GET | `/api/attribute-definitions` | Definiciones de atributos (multiidioma) |
| POST | `/api/imports/products/upload` | Sube CSV → devuelve `{filename, original, size}` |
| POST | `/api/imports/products` | Importa CSV con mappings → devuelve `{imported, updated, errors[], skipped}` |


## Base de datos — Schema v2 (13 tablas)

```
brands                  → marcas de productos
products                → modelo base (sku, brand_id, attributes JSONB, pricing_mode, status)
product_translations    → nombre/descripción multiidioma (es/en/fr) — PK compuesta
variants                → SKU vendible (barcode/EAN, options JSONB, weight_grams)
variant_translations    → traducciones de variante — PK compuesta
categories              → árbol de categorías (ltree)
category_translations   → nombre de categoría multiidioma — PK compuesta
product_categories      → pivot productos↔categorías (is_primary)
suppliers               → proveedores (Ingram, TechData, VIP...)
supplier_offers         → FUENTE DE VERDAD del precio (cost, price, stock, is_winner)
attribute_definitions   → catálogo de atributos con opciones multiidioma
media                   → archivos multimedia
product_media           → pivot productos↔media (is_cover, sort_order)
```


## Variables de entorno (Docker)

```env
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_DATABASE=pimcommerce
DB_USERNAME=pim
DB_PASSWORD=pim_dev_2024
```