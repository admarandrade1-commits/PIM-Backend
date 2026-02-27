-- ============================================================
-- PIM Smartcommerce - Schema v2
-- 14 tablas: brands, attribute_definitions, products,
-- product_translations, variants, variant_translations,
-- categories, category_translations, product_categories,
-- suppliers, supplier_offers, media, product_media,
-- price_history
-- PostgreSQL 16 + ltree extension
-- ============================================================

CREATE EXTENSION IF NOT EXISTS ltree;

-- ============================================================
-- 1. brands
-- ============================================================
CREATE TABLE brands (
  id         BIGSERIAL PRIMARY KEY,
  name       VARCHAR(255) NOT NULL,
  slug       VARCHAR(255) NOT NULL,
  logo_url   VARCHAR(1024),
  is_active  BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT uq_brands_slug UNIQUE (slug)
);

-- ============================================================
-- 2. attribute_definitions
-- ============================================================
CREATE TABLE attribute_definitions (
  id            BIGSERIAL PRIMARY KEY,
  code          VARCHAR(50)  NOT NULL,
  name          JSONB        NOT NULL,
  type          VARCHAR(20)  NOT NULL CHECK (type IN ('select', 'text', 'number', 'boolean')),
  options       JSONB,
  is_variant    BOOLEAN      NOT NULL DEFAULT FALSE,
  is_filterable BOOLEAN      NOT NULL DEFAULT FALSE,
  sort_order    SMALLINT     NOT NULL DEFAULT 0,
  CONSTRAINT uq_attribute_definitions_code UNIQUE (code)
);

-- ============================================================
-- 3. products
-- ============================================================
CREATE TABLE products (
  id           BIGSERIAL PRIMARY KEY,
  brand_id     BIGINT REFERENCES brands(id) ON DELETE SET NULL,
  sku          VARCHAR(100),
  attributes   JSONB        NOT NULL DEFAULT '{}',
  pricing_mode VARCHAR(10)  NOT NULL DEFAULT 'auto' CHECK (pricing_mode IN ('auto', 'manual')),
  status       VARCHAR(20)  NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'active', 'inactive')),
  created_at   TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  updated_at   TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  CONSTRAINT uq_products_sku UNIQUE (sku)
);

CREATE INDEX idx_products_brand_id ON products(brand_id);
CREATE INDEX idx_products_status_active ON products(id) WHERE status = 'active';
CREATE INDEX idx_products_attributes ON products USING GIN (attributes);

-- ============================================================
-- 4. product_translations
-- ============================================================
CREATE TABLE product_translations (
  product_id        BIGINT       NOT NULL REFERENCES products(id) ON DELETE CASCADE,
  locale            VARCHAR(5)   NOT NULL,
  name              VARCHAR(500) NOT NULL,
  slug              VARCHAR(500) NOT NULL,
  description       TEXT,
  short_description TEXT,
  PRIMARY KEY (product_id, locale),
  CONSTRAINT uq_product_translations_slug_locale UNIQUE (slug, locale)
);

CREATE INDEX idx_product_translations_product_id ON product_translations(product_id);

-- ============================================================
-- 5. variants
-- ============================================================
CREATE TABLE variants (
  id           BIGSERIAL PRIMARY KEY,
  product_id   BIGINT      NOT NULL REFERENCES products(id) ON DELETE CASCADE,
  sku          VARCHAR(100) NOT NULL,
  barcode      VARCHAR(64),
  options      JSONB,
  attributes   JSONB,
  weight_grams INTEGER,
  sort_order   SMALLINT    NOT NULL DEFAULT 0,
  status       VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
  created_at   TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at   TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT uq_variants_sku UNIQUE (sku)
);

CREATE INDEX idx_variants_product_id ON variants(product_id);
CREATE UNIQUE INDEX uq_variants_barcode ON variants(barcode) WHERE barcode IS NOT NULL;
CREATE INDEX idx_variants_options ON variants USING GIN (options) WHERE options IS NOT NULL;
CREATE INDEX idx_variants_attributes ON variants USING GIN (attributes) WHERE attributes IS NOT NULL;

-- ============================================================
-- 6. variant_translations
-- ============================================================
CREATE TABLE variant_translations (
  variant_id  BIGINT      NOT NULL REFERENCES variants(id) ON DELETE CASCADE,
  locale      VARCHAR(5)  NOT NULL,
  name        VARCHAR(500),
  description TEXT,
  PRIMARY KEY (variant_id, locale)
);

CREATE INDEX idx_variant_translations_variant_id ON variant_translations(variant_id);

-- ============================================================
-- 7. categories
-- ============================================================
CREATE TABLE categories (
  id         BIGSERIAL PRIMARY KEY,
  parent_id  BIGINT REFERENCES categories(id) ON DELETE SET NULL,
  code       VARCHAR(100) NOT NULL,
  path       LTREE,
  depth      SMALLINT     NOT NULL DEFAULT 0,
  sort_order SMALLINT     NOT NULL DEFAULT 0,
  is_active  BOOLEAN      NOT NULL DEFAULT TRUE,
  created_at TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  CONSTRAINT uq_categories_code UNIQUE (code)
);

CREATE INDEX idx_categories_path ON categories USING GIST (path);
CREATE INDEX idx_categories_parent_id ON categories(parent_id);

-- ============================================================
-- 8. category_translations
-- ============================================================
CREATE TABLE category_translations (
  category_id BIGINT       NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
  locale      VARCHAR(5)   NOT NULL,
  name        VARCHAR(255) NOT NULL,
  slug        VARCHAR(255) NOT NULL,
  PRIMARY KEY (category_id, locale),
  CONSTRAINT uq_category_translations_slug_locale UNIQUE (slug, locale)
);

CREATE INDEX idx_category_translations_category_id ON category_translations(category_id);

-- ============================================================
-- 9. product_categories  (pivot)
-- ============================================================
CREATE TABLE product_categories (
  product_id  BIGINT  NOT NULL REFERENCES products(id) ON DELETE CASCADE,
  category_id BIGINT  NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
  is_primary  BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (product_id, category_id)
);

CREATE INDEX idx_product_categories_category_id ON product_categories(category_id);

-- ============================================================
-- 10. suppliers
-- ============================================================
CREATE TABLE suppliers (
  id             BIGSERIAL PRIMARY KEY,
  code           VARCHAR(50)   NOT NULL,
  name           VARCHAR(255)  NOT NULL,
  api_type       VARCHAR(20)   CHECK (api_type IN ('rest_json', 'rest_xml', 'csv', 'scraping')),
  api_config     JSONB         NOT NULL DEFAULT '{}',
  rate_limit_rpm INTEGER,
  reliability    NUMERIC(3,2)  NOT NULL DEFAULT 1.00 CHECK (reliability >= 0.00 AND reliability <= 1.00),
  is_active         BOOLEAN       NOT NULL DEFAULT TRUE,
  import_frequency  VARCHAR(100)  NULL,
  created_at        TIMESTAMPTZ   NOT NULL DEFAULT NOW(),
  updated_at        TIMESTAMPTZ   NOT NULL DEFAULT NOW(),
  CONSTRAINT uq_suppliers_code UNIQUE (code)
);

-- ============================================================
-- 11. supplier_offers
-- ============================================================
CREATE TABLE supplier_offers (
  id           BIGSERIAL    PRIMARY KEY,
  variant_id   BIGINT       NOT NULL REFERENCES variants(id) ON DELETE CASCADE,
  supplier_id  BIGINT       NOT NULL REFERENCES suppliers(id) ON DELETE RESTRICT,
  supplier_sku VARCHAR(100),
  cost         NUMERIC(10,2) NOT NULL,
  price        NUMERIC(10,2),
  currency     VARCHAR(3)   NOT NULL DEFAULT 'EUR',
  stock        INTEGER      NOT NULL DEFAULT 0,
  delivery_days SMALLINT,
  url          VARCHAR(1024),
  is_winner    BOOLEAN      NOT NULL DEFAULT FALSE,
  score        NUMERIC(5,3),
  fetched_at   TIMESTAMPTZ,
  created_at   TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  updated_at   TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  CONSTRAINT uq_supplier_offers_variant_supplier UNIQUE (variant_id, supplier_id)
);

CREATE INDEX idx_supplier_offers_variant_id ON supplier_offers(variant_id);
CREATE INDEX idx_supplier_offers_winner ON supplier_offers(variant_id) WHERE is_winner = TRUE;
CREATE INDEX idx_supplier_offers_supplier_id ON supplier_offers(supplier_id);
CREATE INDEX idx_supplier_offers_fetched_at ON supplier_offers(fetched_at);

-- ============================================================
-- 12. media
-- ============================================================
CREATE TABLE media (
  id         BIGSERIAL    PRIMARY KEY,
  type       VARCHAR(20)  NOT NULL CHECK (type IN ('image', 'video', 'document')),
  file_name  VARCHAR(255) NOT NULL,
  mime_type  VARCHAR(100),
  file_size  BIGINT,
  url        VARCHAR(1024) NOT NULL,
  width      INTEGER,
  height     INTEGER,
  created_at TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

-- ============================================================
-- 13. product_media  (pivot)
-- ============================================================
CREATE TABLE product_media (
  product_id BIGINT  NOT NULL REFERENCES products(id) ON DELETE CASCADE,
  media_id   BIGINT  NOT NULL REFERENCES media(id) ON DELETE CASCADE,
  variant_id BIGINT  REFERENCES variants(id) ON DELETE SET NULL,
  is_cover   BOOLEAN NOT NULL DEFAULT FALSE,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (product_id, media_id)
);

CREATE INDEX idx_product_media_sort ON product_media(product_id, sort_order);

-- ============================================================
-- 14. price_history
-- Registra el historial de precios del producto (máx. 15 por producto)
-- sale_price = precio de venta del winner en ese momento
-- cost_price = coste del winner en ese momento
-- competitors = JSONB con precios de competidores opcionales
--   Ej: {"amazon": 1350.00, "pcComponentes": 1420.00}
-- ============================================================
CREATE TABLE price_history (
  id           BIGSERIAL     PRIMARY KEY,
  product_id   BIGINT        NOT NULL REFERENCES products(id) ON DELETE CASCADE,
  recorded_at  TIMESTAMPTZ   NOT NULL DEFAULT NOW(),
  sale_price   NUMERIC(10,2) NOT NULL,
  cost_price   NUMERIC(10,2) NOT NULL,
  competitors  JSONB         NOT NULL DEFAULT '{}'
);

CREATE INDEX idx_price_history_product_recorded ON price_history(product_id, recorded_at DESC);
