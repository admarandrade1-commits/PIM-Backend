# PIM Smartcommerce — Backend API

Backend REST para gestión de información de productos (PIM) multi-proveedor, con soporte multiidioma y sincronización automática de precios con proveedores externos.

## Stack

| Tecnología | Uso |
|-----------|-----|
| PHP 8.4 + Laravel 10 | Framework |
| Laravel Octane (RoadRunner) | Servidor de alta performance |
| Laravel Horizon | Monitor y gestión de colas |
| Redis | Cache + colas de jobs |
| PostgreSQL 16 | BD (ltree + JSONB) |
| Docker Compose | Orquestación |

## Quick Start

**Prerequisitos**: Docker Engine 24+ y Docker Compose v2

```bash
git clone <repo-url> && cd PIM-Backend
cp .env.example .env        # editar APP_KEY y DB_PASSWORD
make build                  # construye las imágenes
make up                     # arranca todos los servicios
make migrate                # ejecuta las migraciones
```

> Para generar `APP_KEY` sin PHP local:
> ```bash
> docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
> ```

Servicios disponibles:
- API → `http://localhost:3001`
- Horizon → `http://localhost:3001/horizon`
- pgAdmin (no se levanta por defecto, make pgadmin) → `http://localhost:5050`

## Variables de entorno

| Variable | Descripción |
|----------|------------|
| `APP_KEY` | Clave secreta de Laravel |
| `DB_PASSWORD` | Contraseña de PostgreSQL |
| `PGADMIN_EMAIL` | Email de acceso a pgAdmin |
| `PGADMIN_PASSWORD` | Contraseña de pgAdmin |

## Comandos (Makefile)

```bash
make up / down / build      # ciclo de vida
make logs                   # logs del API en tiempo real
make shell                  # bash dentro del contenedor API
make migrate                # migraciones pendientes
make seed                   # cargar datos de prueba
make reset                  # reset completo de BD (borra volumen)
make reload                 # recargar workers Octane
make test                   # ejecutar tests
make artisan cmd="..."      # cualquier comando artisan
make redis-cli              # consola Redis
make horizon-status         # estado del worker Horizon
```

## Endpoints API

Base URL: `http://localhost:3001/api`

### Productos

| Método | Ruta | Descripción |
|--------|------|-------------|
| `GET` | `/products` | Lista. Filtros: `search`, `brand`, `category`, `supplier`, `status` |
| `GET` | `/products/{id}` | Detalle completo |
| `PUT` | `/products/{id}` | Actualización parcial |
| `POST` | `/products/{id}/media` | Upload imágenes (`images[]`, máx. 10 × 5MB) |
| `GET` | `/products/{id}/price-history` | Historial de precios |

#### Body `PUT /products/{id}`

```json
{
  "status": "active",
  "pricing_mode": "manual",
  "attributes": { "color": "rojo" },
  "descriptions": {
    "es": { "title": "Nombre", "description": "Descripción" }
  },
  "winner_supplier_name": "Lamee"
}
```

### Catálogo

| Método | Ruta | Descripción |
|--------|------|-------------|
| `GET` | `/brands` | Marcas activas |
| `GET` | `/categories` | Árbol de categorías con traducciones |
| `GET` | `/suppliers` | Proveedores |
| `GET` | `/attribute-definitions` | Definiciones de atributos |

### Importación CSV

| Método | Ruta | Descripción |
|--------|------|-------------|
| `POST` | `/imports/products/upload` | Sube CSV (`multipart`, campo `file`) |
| `POST` | `/imports/products` | Procesa el CSV subido |

## Sincronización con proveedores

El sistema sincroniza automáticamente precios y stock con proveedores externos via jobs en background.

### Cómo funciona

```
Scheduler (cada minuto)
  └─► dispatch ImportSupplierJob('lamee')   ← según import_frequency en BD
         │
         ▼
  Redis Queue (cola "import")
         │
         ▼
  Horizon Worker
    1. LameeConnector::fetch()   → login + descarga catálogo
    2. OfferProcessor::process() → match por EAN, upsert supplier_offers
    3. WinnerCalculator          → elige proveedor ganador (menor coste, stock > 0)
```

El **ganador** (`is_winner = true`) es el proveedor cuya oferta se usa como precio de venta. En modo `auto` se recalcula en cada importación; en modo `manual` lo elige el admin.

### Añadir un proveedor nuevo

**1. Crear el conector** en `server/app/Services/Import/Connectors/`:

```php
class NuevoConnector implements ConnectorInterface
{
    public function __construct(array $config) { /* leer config */ }
    public function getSupplierCode(): string { return 'nuevo'; }
    public function fetch(): array { /* llamar API, devolver NormalizedOffer[] */ }
}
```

**2. Registrarlo** en `ConnectorFactory::CONNECTORS`:

```php
private const CONNECTORS = [
    'lamee' => LameeConnector::class,
    'nuevo' => NuevoConnector::class,
];
```

**3. Añadirlo a la BD** (las credenciales van en `api_config`):

```sql
INSERT INTO suppliers (code, name, api_type, api_config, import_frequency)
VALUES (
    'nuevo',
    'Nombre Proveedor',
    'rest_json',
    '{"username": "user", "password": "pass"}',
    '0 * * * *'   -- cada hora; NULL = desactivado
);
```

El scheduler lo detectará automáticamente en la siguiente ejecución. Sin tocar código ni Docker.

**Probar antes de activar:**
```bash
make import-dry s=nuevo    # stats del feed sin escribir en BD
make import-sync s=nuevo   # importación real sin cola (debug)
```

## pgAdmin

Login en `http://localhost:5050` con `PGADMIN_EMAIL` / `PGADMIN_PASSWORD`.

**Registrar servidor** (solo la primera vez): Add New Server → Connection → Host: `postgres`, Port: `5432`, Database: `pimcommerce`, Username: `pim`, Password: valor de `DB_PASSWORD`.

> Backups: `backups/` local está montado en `/backups` dentro del contenedor.

## Desarrollo

### Octane y hot-swap

Octane mantiene la app en memoria. Para propagar cambios:

| Cambio | Acción |
|--------|--------|
| Código PHP | `docker cp server/app/X.php pimcommerce-api-1:/app/app/X.php` |
| Config / rutas | `make reload` |
| `Dockerfile` / `composer.json` | `make build` |
| Reset de BD | `make reset` |

**Hot-swap** de un archivo PHP:
```bash
docker cp server/app/Services/Import/ImportService.php \
  pimcommerce-api-1:/app/app/Services/Import/ImportService.php
```

## Dominio de negocio

- **`pricing_mode`**: `auto` (el worker elige el proveedor ganador por score) | `manual` (admin elige explícitamente)
- **`products.status`**: `draft` | `active` | `archived`
- **Ganador manual**: `is_winner=true` en `supplier_offers` + `pricing_mode='manual'` en `products`
- **Locales soportados**: `es` (español), `en` (inglés), `fr` (francés)

> **⚠️ GOTCHA**: Las tablas `product_translations`, `category_translations` y `variant_translations` tienen clave primaria compuesta. Nunca usar `.save()` o `.update()` en instancias de estos modelos — usar siempre el query builder: `ProductTranslation::where()->update([...])`.
