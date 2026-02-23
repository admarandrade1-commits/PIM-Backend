# PIM DiscoAzul — Esquema Definitivo

## Reglas Fundamentales

```
1. Todo producto tiene al menos 1 variante. Siempre.
   La variante ES el SKU vendible. Sin excepciones, sin lógica condicional.

2. El PIM es catálogo + proveedores + precios. Nada más.
   Stock operacional, pedidos, facturación → ERP.

3. Atributos en JSONB. Configuración en attribute_definitions.
   Sin tablas pivote de atributos. Un solo sitio donde buscar.

4. Sin denormalización de precios.
   supplier_offers es la única verdad. JOIN con índice parcial es instantáneo.

5. Winner manual o automático por producto.
   pricing_mode decide quién controla el ganador.
```

---

## Diagrama

```
brands ──1:N──► products ──1:N──► variants ──1:N──► supplier_offers ◄──N:1── suppliers
                    │                  │
                    │                  └─ variant_translations
                    │
                    ├─ product_translations
                    ├──N:M──► categories       (product_categories)
                    │             │
                    │             └─ category_translations
                    │
                    └──1:N──► product_media ──► media

                    attribute_definitions (config, no tiene FK a nadie)
```

---

## 1. Marcas

### brands

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGSERIAL PK | |
| name | VARCHAR(255) NOT NULL | Samsung, Nike, Apple |
| slug | VARCHAR(255) UNIQUE NOT NULL | samsung, nike, apple |
| logo_url | VARCHAR(1024) | Nullable |
| is_active | BOOLEAN | Default TRUE |
| created_at | TIMESTAMPTZ | Default NOW() |
| updated_at | TIMESTAMPTZ | Default NOW() |

---

## 2. Configuración de Atributos

### attribute_definitions

Tabla de configuración. Define qué atributos existen y cómo se comportan. No almacena valores de producto.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGSERIAL PK | |
| code | VARCHAR(50) UNIQUE NOT NULL | 'ram', 'color', 'size', 'material' |
| name | JSONB NOT NULL | `{"es": "Color", "en": "Color", "pt": "Cor"}` |
| type | VARCHAR(20) NOT NULL | 'select', 'text', 'number', 'boolean' |
| options | JSONB | `[{"code":"red","name":{"es":"Rojo","en":"Red"}}]` Nullable si type != select |
| is_variant | BOOLEAN NOT NULL DEFAULT FALSE | TRUE = define variantes (talla, color, storage) |
| is_filterable | BOOLEAN NOT NULL DEFAULT FALSE | TRUE = aparece como filtro en frontend |
| sort_order | SMALLINT | Default 0 |

---

## 3. Productos

### products

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGSERIAL PK | |
| brand_id | BIGINT FK → brands SET NULL | Nullable |
| sku | VARCHAR(100) UNIQUE | Nullable, código de modelo base |
| attributes | JSONB | Default '{}'. Filtros: `{"material":"mesh","sport":"running"}` |
| pricing_mode | VARCHAR(10) NOT NULL | Default 'auto'. 'auto' = worker decide winner, 'manual' = tú decides |
| status | VARCHAR(20) NOT NULL | Default 'draft'. 'draft', 'active', 'archived' |
| created_at | TIMESTAMPTZ | Default NOW() |
| updated_at | TIMESTAMPTZ | Default NOW() |

**Índices:**
- `brand_id`
- `status WHERE status = 'active'`
- `attributes GIN`

### product_translations

| Columna | Tipo | Notas |
|---|---|---|
| product_id | BIGINT FK → products CASCADE | PK |
| locale | VARCHAR(5) NOT NULL | PK. 'es', 'en', 'fr', 'pt' |
| name | VARCHAR(500) NOT NULL | |
| slug | VARCHAR(500) NOT NULL | UNIQUE con locale |
| description | TEXT | Nullable |
| short_description | TEXT | Nullable |

---

## 4. Variantes

### variants

Siempre existe al menos 1 por producto.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGSERIAL PK | |
| product_id | BIGINT FK → products CASCADE | |
| sku | VARCHAR(100) UNIQUE NOT NULL | SKU vendible |
| barcode | VARCHAR(64) | Nullable. EAN-8, EAN-13, UPC |
| options | JSONB | `{"size":"42","color":"black"}` NULL si variante única |
| attributes | JSONB | `{"ram":"8gb","screen":"6.2"}` NULL si hereda del producto |
| weight_grams | INTEGER | Nullable |
| sort_order | SMALLINT | Default 0 |
| status | VARCHAR(20) NOT NULL | Default 'active'. 'active', 'inactive' |
| created_at | TIMESTAMPTZ | Default NOW() |
| updated_at | TIMESTAMPTZ | Default NOW() |

**Índices:**
- `product_id`
- `barcode WHERE barcode IS NOT NULL`
- `options GIN`
- `attributes GIN`

### variant_translations

Nullable: si no hay fila, el frontend hereda del producto padre.

| Columna | Tipo | Notas |
|---|---|---|
| variant_id | BIGINT FK → variants CASCADE | PK |
| locale | VARCHAR(5) NOT NULL | PK |
| name | VARCHAR(500) | Nullable |
| description | TEXT | Nullable |

---

## 5. Categorías

### categories

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGSERIAL PK | |
| parent_id | BIGINT FK → categories SET NULL | Auto-referencial |
| code | VARCHAR(100) UNIQUE NOT NULL | Referencia inmutable |
| path | LTREE | Requiere extensión ltree |
| depth | SMALLINT | Default 0 |
| sort_order | SMALLINT | Default 0 |
| is_active | BOOLEAN | Default TRUE |
| created_at | TIMESTAMPTZ | Default NOW() |
| updated_at | TIMESTAMPTZ | Default NOW() |

**Índices:** `path GIST`, `parent_id`

### category_translations

| Columna | Tipo | Notas |
|---|---|---|
| category_id | BIGINT FK → categories CASCADE | PK |
| locale | VARCHAR(5) NOT NULL | PK |
| name | VARCHAR(255) NOT NULL | |
| slug | VARCHAR(255) NOT NULL | UNIQUE con locale |

### product_categories

| Columna | Tipo | Notas |
|---|---|---|
| product_id | BIGINT FK → products CASCADE | PK |
| category_id | BIGINT FK → categories CASCADE | PK |
| is_primary | BOOLEAN | Default FALSE |

**Índice:** `category_id`

---

## 6. Proveedores y Ofertas

### suppliers

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGSERIAL PK | |
| code | VARCHAR(50) UNIQUE NOT NULL | Identificador interno: 'ingram', 'vip', 'techdata' |
| name | VARCHAR(255) NOT NULL | Nombre visible |
| api_type | VARCHAR(20) | 'rest_json', 'rest_xml', 'csv', 'scraping' |
| api_config | JSONB | Default '{}'. Endpoints, credenciales (cifrado en app) |
| rate_limit_rpm | INTEGER | Peticiones por minuto |
| reliability | NUMERIC(3,2) | Default 1.00. 0.00 a 1.00 |
| is_active | BOOLEAN | Default TRUE |
| created_at | TIMESTAMPTZ | Default NOW() |
| updated_at | TIMESTAMPTZ | Default NOW() |

### supplier_offers

Cada fila = "este proveedor vende esta variante a este precio". La fuente de verdad del precio.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGSERIAL PK | |
| variant_id | BIGINT FK → variants CASCADE | |
| supplier_id | BIGINT FK → suppliers RESTRICT | |
| supplier_sku | VARCHAR(100) | SKU del proveedor |
| cost | NUMERIC(10,2) NOT NULL | Precio de compra |
| price | NUMERIC(10,2) | Precio de venta calculado. Nullable |
| currency | VARCHAR(3) NOT NULL | Default 'EUR' |
| stock | INTEGER NOT NULL | Default 0 |
| delivery_days | SMALLINT | Nullable |
| url | VARCHAR(1024) | Nullable, link al producto en el proveedor |
| is_winner | BOOLEAN | Default FALSE |
| score | NUMERIC(5,3) | Nullable, scoring calculado (auto mode) |
| fetched_at | TIMESTAMPTZ | Última obtención del proveedor |
| created_at | TIMESTAMPTZ | Default NOW() |
| updated_at | TIMESTAMPTZ | Default NOW() |

**Índices:**
- `(variant_id, supplier_id) UNIQUE` — un proveedor, una oferta por variante
- `variant_id WHERE is_winner = TRUE` — precio de venta instantáneo
- `supplier_id` — ofertas por proveedor
- `fetched_at` — detectar datos obsoletos

---

## 7. Media

### media

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGSERIAL PK | |
| type | VARCHAR(20) NOT NULL | 'image', 'video', 'document' |
| file_name | VARCHAR(255) NOT NULL | |
| mime_type | VARCHAR(100) | 'image/jpeg', 'video/mp4' |
| file_size | BIGINT | Nullable, bytes |
| url | VARCHAR(1024) NOT NULL | URL del CDN |
| width | INTEGER | Nullable |
| height | INTEGER | Nullable |
| created_at | TIMESTAMPTZ | Default NOW() |

### product_media

| Columna | Tipo | Notas |
|---|---|---|
| product_id | BIGINT FK → products CASCADE | PK |
| media_id | BIGINT FK → media CASCADE | PK |
| variant_id | BIGINT FK → variants SET NULL | Nullable. Para fotos específicas de variante |
| is_cover | BOOLEAN | Default FALSE |
| sort_order | SMALLINT | Default 0 |

**Índice:** `(product_id, sort_order)`

---

## Resumen: 14 tablas

| Grupo | Tablas | Cant. |
|---|---|---|
| Marcas | `brands` | 1 |
| Config | `attribute_definitions` | 1 |
| Productos | `products`, `product_translations` | 2 |
| Variantes | `variants`, `variant_translations` | 2 |
| Categorías | `categories`, `category_translations`, `product_categories` | 3 |
| Proveedores | `suppliers`, `supplier_offers` | 2 |
| Media | `media`, `product_media` | 2 |
| **Total** | | **14** |

---

## Extensiones PostgreSQL

```sql
CREATE EXTENSION IF NOT EXISTS ltree;
```

---

## Flujo de pricing: auto vs manual

```
pricing_mode = 'auto':
  1. Worker importa ofertas de proveedores → INSERT/UPDATE supplier_offers
  2. Worker calcula score por oferta (precio + stock + fiabilidad)
  3. Worker asigna is_winner = TRUE al mejor score
  4. Frontend lee JOIN con WHERE is_winner = TRUE

pricing_mode = 'manual':
  1. Worker importa ofertas → INSERT/UPDATE supplier_offers
  2. Worker NO toca is_winner
  3. Admin ve TODAS las ofertas en el panel
  4. Admin decide y pone is_winner manualmente
  5. Frontend lee igual: JOIN con WHERE is_winner = TRUE
```

---

## Queries de referencia

### Frontend: ficha de producto con precio

```sql
SELECT
    p.id,
    p.attributes,
    pt.name,
    pt.slug,
    pt.description,
    b.name AS brand_name,
    b.slug AS brand_slug,
    v.id AS variant_id,
    v.sku,
    v.barcode,
    v.options,
    v.attributes AS variant_attributes,
    COALESCE(vt.name, pt.name) AS variant_name,
    so.cost,
    so.price,
    so.stock
FROM products p
JOIN product_translations pt ON pt.product_id = p.id AND pt.locale = 'es'
LEFT JOIN brands b ON b.id = p.brand_id
JOIN variants v ON v.product_id = p.id AND v.status = 'active'
LEFT JOIN variant_translations vt ON vt.variant_id = v.id AND vt.locale = 'es'
LEFT JOIN supplier_offers so ON so.variant_id = v.id AND so.is_winner = TRUE
WHERE p.id = 1;
```

### Admin: todas las ofertas de una variante

```sql
SELECT
    s.name AS proveedor,
    s.code,
    so.supplier_sku,
    so.cost,
    so.price,
    so.stock,
    so.delivery_days,
    so.score,
    so.is_winner,
    so.fetched_at
FROM supplier_offers so
JOIN suppliers s ON s.id = so.supplier_id
WHERE so.variant_id = 123
ORDER BY so.cost ASC;
```

### Admin: cambiar winner manualmente

```sql
BEGIN;
UPDATE supplier_offers SET is_winner = FALSE WHERE variant_id = 123;
UPDATE supplier_offers SET is_winner = TRUE WHERE variant_id = 123 AND supplier_id = 2;
COMMIT;
```

### Frontend: filtrar por atributo

```sql
-- Productos con material = mesh
SELECT p.id FROM products p
WHERE p.attributes->>'material' = 'mesh' AND p.status = 'active';

-- Variantes con ram = 8gb
SELECT v.id FROM variants v
WHERE v.attributes->>'ram' = '8gb' AND v.status = 'active';

-- Variantes color negro Y storage 256gb
SELECT v.id FROM variants v
WHERE v.options->>'color' = 'black' AND v.options->>'storage' = '256gb';
```

### Frontend: productos por categoría

```sql
SELECT p.id, pt.name, pt.slug
FROM products p
JOIN product_categories pc ON pc.product_id = p.id
JOIN product_translations pt ON pt.product_id = p.id AND pt.locale = 'es'
WHERE pc.category_id = 5 AND p.status = 'active'
ORDER BY p.created_at DESC;
```

---

## Ejemplos de datos

### Producto con variantes (tecnología)

```
products: id=1, brand_id=1(Samsung), status='active', pricing_mode='auto'
  attributes: {"type": "smartphone", "range": "high"}
  product_translations: {locale:'es', name:'Samsung Galaxy S24', slug:'samsung-galaxy-s24'}

  variants:
    id=10, sku='SM-S24-128-BK', barcode='8806095464'
      options: {"storage": "128gb", "color": "black"}
      attributes: {"ram": "8gb", "screen": "6.2", "battery": "4000mah"}
      variant_translations: {locale:'es', name:'S24 128GB Negro'}
      supplier_offers:
        Ingram  → cost:620, price:799, stock:45, is_winner:true
        VIPTech → cost:635, price:809, stock:12

    id=11, sku='SM-S24-256-BK', barcode='8806095465'
      options: {"storage": "256gb", "color": "black"}
      attributes: {"ram": "8gb", "screen": "6.2", "battery": "4000mah"}
      variant_translations: {locale:'es', name:'S24 256GB Negro'}
      supplier_offers:
        Ingram   → cost:720, price:899, stock:30
        TechData → cost:710, price:879, stock:8, is_winner:true
```

### Producto simple (1 variante)

```
products: id=2, brand_id=NULL, status='active', pricing_mode='manual'
  attributes: {"type": "cable", "connector": "usb-c"}
  product_translations: {locale:'es', name:'Cable USB-C 1m', slug:'cable-usb-c-1m'}

  variants:
    id=20, sku='CABLE-USBC-1M', barcode='8412345678901'
      options: NULL
      attributes: NULL
      variant_translations: (sin filas, hereda del producto)
      supplier_offers:
        Ingram  → cost:1.80, price:4.99, stock:500
        VIPTech → cost:2.10, price:5.49, stock:200
        → Admin decide winner manualmente
```

### Producto con variantes simples (ropa)

```
products: id=3, brand_id=2(Nike), status='active', pricing_mode='auto'
  attributes: {"sport": "running", "gender": "unisex", "material": "mesh"}
  product_translations: {locale:'es', name:'Nike Air Max 90', slug:'nike-air-max-90'}

  variants:
    id=30, sku='NAM90-42-BK', barcode='1234567890001'
      options: {"size": "42", "color": "black"}
      attributes: NULL (hereda del producto)
      variant_translations: (sin filas, hereda del producto)
      supplier_offers:
        Ingram → cost:65, price:139, stock:8, is_winner:true

    id=31, sku='NAM90-42-WH', barcode='1234567890002'
      options: {"size": "42", "color": "white"}
      attributes: NULL
      variant_translations: (sin filas, hereda del producto)
      supplier_offers:
        VIPTech → cost:68, price:139, stock:5, is_winner:true
```