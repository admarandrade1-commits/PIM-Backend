# PIM Smartcommerce — Backend API

Backend REST para gestión de información de productos (PIM) multi-proveedor, con soporte multiidioma, importación CSV y árbol de categorías jerárquico.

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

## Arquitectura

```
Client
  └─► API Routes (routes/api.php)
        └─► Controllers (Http/Controllers/Api/)
              └─► Services (Services/)
                    └─► Models / Eloquent (Models/)
                          └─► PostgreSQL 16
```

## Stack tecnológico

| Tecnología | Versión | Uso |
|-----------|---------|-----|
| PHP | 8.2 | Runtime |
| Laravel | 10 | Framework |
| PostgreSQL | 16 | Base de datos (ltree + JSONB) |
| pgAdmin 4 | latest | UI para gestionar la BD — `http://localhost:5050` |
| Docker | Compose v2 | Containerización |
| Scribe | 4.38 | Documentación API |
| Laravel Sanctum | 3.3 | Autenticación (preparado) |

## Prerequisitos

- Docker Engine 24+
- Docker Compose v2

## Quick Start

```bash
# 1. Clonar repositorio
git clone <repo-url> && cd PIM-Backend

# 2. Crear .env raíz (secretos para docker-compose)
cp .env.example .env
```

Editar `.env` con los valores reales:

```dotenv
APP_KEY=base64:GENERATE_WITH_php_artisan_key_generate
DB_PASSWORD=mi_password_seguro
```

> Para generar una APP_KEY válida sin tener PHP local:
> ```bash
> docker run --rm php:8.2-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
> ```

```bash
# 3. Levantar servicios
docker compose up -d

## API Docs

Para ver los docs:
```
http://172.22.0.1:3001/docs
# 4. Servicios disponibles:
#    API     → http://localhost:3001
#    pgAdmin → http://localhost:5050
```

> Las tablas y el seed se crean automáticamente la primera vez que arranca PostgreSQL via `server/db/init.sql` y `server/db/seed.sql`.

## Variables de entorno

```bash
cp .env.example .env   # luego editar APP_KEY y DB_PASSWORD
```

| Variable | Descripción |
|----------|------------|
| `APP_KEY` | Clave secreta de Laravel |
| `DB_PASSWORD` | Contraseña de PostgreSQL |
| `PGADMIN_EMAIL` | Email de acceso a pgAdmin |
| `PGADMIN_PASSWORD` | Contraseña de pgAdmin |

### pgAdmin — `http://localhost:5050`

Login con `PGADMIN_EMAIL` / `PGADMIN_PASSWORD` definidos en `.env`.

**Registrar el servidor** (solo la primera vez): **Add New Server**

| Pestaña | Campo | Valor |
|---------|-------|-------|
| General | Name | `pimcommerce` |
| Connection | Host | `postgres` |
| Connection | Port | `5432` |
| Connection | Database | `pimcommerce` |
| Connection | Username | `pim` |
| Connection | Password | valor de `DB_PASSWORD` |

Activar **Save password** → **Save**.

> Backups: el directorio local `backups/` está montado en `/backups` dentro del contenedor. Usar **Tools → Backup** apuntando a `/backups`.

## Endpoints API

Base URL: `http://localhost:3001`

### Productos

| Método | Ruta | Descripción |
|--------|------|-------------|
| `GET` | `/api/products` | Lista de productos. Filtros: `search`, `brand`, `category`, `supplier`, `status` |
| `GET` | `/api/products/{id}` | Detalle completo (traducciones, variantes, media, proveedores) |
| `PUT` | `/api/products/{id}` | Actualización parcial |
| `POST` | `/api/products/{id}/media` | Upload de imágenes (multipart, campo `images[]`, máx. 10 archivos, 5MB c/u) |
| `GET` | `/api/products/{id}/price-history` | Historial de precios (últimos 15 registros) |

#### Body `PUT /api/products/{id}`

```json
{
  "status": "active",
  "pricing_mode": "manual",
  "attributes": { "color": "rojo", "peso": "1.2kg" },
  "descriptions": {
    "es": { "title": "Nombre en español", "description": "Descripción..." },
    "en": { "title": "English name" }
  },
  "winner_supplier_name": "Ingram Micro"
}
```

### Catálogo

| Método | Ruta | Descripción |
|--------|------|-------------|
| `GET` | `/api/brands` | Marcas activas |
| `GET` | `/api/categories` | Árbol de categorías con traducciones |
| `GET` | `/api/suppliers` | Proveedores activos |
| `GET` | `/api/attribute-definitions` | Definiciones de atributos del catálogo |

### Importación CSV

| Método | Ruta | Descripción |
|--------|------|-------------|
| `POST` | `/api/imports/products/upload` | Sube un archivo CSV. Body: `multipart/form-data`, campo `file` |
| `POST` | `/api/imports/products` | Procesa el CSV subido |

#### Body `POST /api/imports/products`

```json
{
  "filename": "import_abc123_products.csv",
  "supplier_id": 1,
  "locale": "es",
  "mappings": [
    { "sourceField": "Referencia",    "targetField": "sku" },
    { "sourceField": "Descripción",   "targetField": "name" },
    { "sourceField": "Precio Coste",  "targetField": "costPrice" },
    { "sourceField": "Stock",         "targetField": "stock" },
    { "sourceField": "Fabricante",    "targetField": "brand" },
    { "sourceField": "Precio Venta",  "targetField": "salePrice" },
    { "sourceField": "EAN",           "targetField": "ean" },
    { "sourceField": "Categoría",     "targetField": "category" }
  ]
}
```

**Campos obligatorios en mappings**: `sku`, `name`, `costPrice`, `stock`, `brand`

**Campos opcionales**: `salePrice`, `ean`, `category`

**Respuesta**:

```json
{
  "imported": 18,
  "updated": 5,
  "skipped": 2,
  "errors": [
    { "row": 7, "message": "costPrice inválido: 'N/A'" }
  ]
}
```

## Esquema de base de datos

14 tablas en PostgreSQL 16 con extensión `ltree`:

```
brands ─────────────────── products ──────── product_translations (PK: product_id, locale)
                               │                       (es/en/fr)
                               ├── variants ─── variant_translations (PK: variant_id, locale)
                               │       └─── supplier_offers ── suppliers
                               ├── product_categories ── categories ── category_translations
                               ├── product_media ──────── media
                               └── price_history

attribute_definitions (catálogo independiente)
```

### Tablas principales

| Tabla | Descripción |
|-------|-------------|
| `products` | Modelo base del producto. Tiene `brand_id`, `sku`, `attributes` JSONB, `pricing_mode`, `status` |
| `variants` | SKU vendible. Tiene `barcode` (EAN), `options` JSONB, `weight_grams` |
| `supplier_offers` | Fuente de verdad del precio. `UNIQUE(variant_id, supplier_id)`. `is_winner=true` = precio activo |
| `product_translations` | Nombre/descripción multiidioma. **PK compuesta** `(product_id, locale)` |
| `categories` | Árbol jerárquico con `path LTREE` y auto-referencial via `parent_id` |
| `media` | Imágenes con metadatos (dimensiones, mime type) |
| `price_history` | Historial de precios del producto |

## Migraciones

```bash
# Ejecutar dentro del contenedor
docker compose exec api php artisan migrate

# Reset completo (recrea todas las tablas)
docker compose exec api php artisan migrate:fresh
```

## Tests

> Los tests requieren una base de datos PostgreSQL separada (`pimcommerce_test`).

```bash
# Crear la BD de tests en PostgreSQL
docker compose exec postgres psql -U pim -c "CREATE DATABASE pimcommerce_test;"

# Ejecutar todos los tests
docker compose exec api php artisan test

# Ejecutar solo tests de Feature
docker compose exec api php artisan test --testsuite=Feature
```

## Estructura de directorios

```
PIM-Backend/
├── .env.example                    ← Variables de entorno del proyecto
├── docker-compose.yml              ← Orquestación Docker
├── uploads/                        ← Volumen para imágenes subidas (persistente)
└── server/                         ← Aplicación Laravel
    ├── app/
    │   ├── DTOs/
    │   │   └── Import/ImportResultDTO.php
    │   ├── Exceptions/Handler.php   ← Respuestas JSON consistentes
    │   ├── Http/
    │   │   ├── Controllers/Api/     ← Controladores delgados
    │   │   ├── Requests/            ← Validación de entrada (FormRequests)
    │   │   │   ├── Import/
    │   │   │   ├── Media/
    │   │   │   └── Product/
    │   │   └── Resources/ProductResource.php
    │   ├── Models/                  ← 13 modelos Eloquent
    │   ├── Providers/AppServiceProvider.php
    │   └── Services/                ← Lógica de negocio
    │       ├── Import/
    │       │   ├── CsvParser.php
    │       │   └── ImportService.php
    │       ├── Media/MediaService.php
    │       └── Product/
    │           ├── ProductService.php
    │           └── SlugService.php
    ├── database/
    │   ├── factories/               ← Factories para tests
    │   └── migrations/              ← 15 migraciones (14 tablas + extensión ltree)
    ├── db/
    │   ├── init.sql                 ← Schema SQL (inicialización Docker)
    │   └── seed.sql                 ← Datos de prueba
    └── tests/
        ├── Feature/                 ← Tests de integración HTTP
        └── Unit/                    ← Tests unitarios
```

## Comandos útiles

```bash
# --- Setup inicial ---
cp .env.example .env                        # copiar secretos (editar APP_KEY y DB_PASSWORD)

# --- Ciclo de vida ---
docker compose up -d                        # arrancar todo
docker compose down                         # parar contenedores
docker compose logs -f api                  # ver logs en tiempo real

# --- Rebuild (solo si cambia Dockerfile o composer.json) ---
docker compose build api && docker compose up -d api

# --- Hot-swap PHP sin rebuild (desarrollo ágil) ---
docker cp server/app/Services/Import/ImportService.php \
  pimcommerce-api-1:/app/app/Services/Import/ImportService.php

# --- Artisan ---
docker compose exec api php artisan cache:clear
docker compose exec api php artisan route:list
docker compose exec api php artisan migrate          # ejecutar migraciones pendientes
docker compose exec api php artisan migrate:fresh    # reset completo de la BD

# --- Resetear la BD y volver a sembrar ---
docker compose down -v && docker compose up -d       # borra volumen pgdata y re-ejecuta init.sql + seed.sql
```

## Dominio de negocio

- **`pricing_mode`**: `auto` (el worker elige el proveedor ganador por score) | `manual` (admin elige explícitamente)
- **`products.status`**: `draft` | `active` | `archived`
- **Ganador manual**: `is_winner=true` en `supplier_offers` + `pricing_mode='manual'` en `products`
- **Locales soportados**: `es` (español), `en` (inglés), `fr` (francés)

> **⚠️ GOTCHA**: Las tablas `product_translations`, `category_translations` y `variant_translations` tienen clave primaria compuesta. Nunca usar `.save()` o `.update()` en instancias de estos modelos — usar siempre el query builder: `ProductTranslation::where()->update([...])`.
