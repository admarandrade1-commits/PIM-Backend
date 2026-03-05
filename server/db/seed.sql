-- ============================================================
-- PIM Smartcommerce - Seed v2
-- Migración de 20 productos al esquema de 14 tablas
-- Orden de inserción respeta las FK
-- ============================================================

-- ============================================================
-- 0. LIMPIEZA (orden inverso a las FK)
-- ============================================================
TRUNCATE TABLE
    price_history,
    supplier_offers,
    product_categories,
    product_translations,
    variants,
    products,
    category_translations,
    categories,
    suppliers,
    attribute_definitions,
    brands
RESTART IDENTITY CASCADE;

-- ============================================================
-- 1. BRANDS  (15 marcas únicas extraídas de los productos)
-- ============================================================
INSERT INTO brands (id, name, slug, is_active) VALUES
  (1,  'Samsung',   'samsung',   TRUE),
  (2,  'Apple',     'apple',     TRUE),
  (3,  'Lenovo',    'lenovo',    TRUE),
  (4,  'HP',        'hp',        TRUE),
  (5,  'Google',    'google',    TRUE),
  (6,  'Dell',      'dell',      TRUE),
  (7,  'Xiaomi',    'xiaomi',    TRUE),
  (8,  'ASUS',      'asus',      TRUE),
  (9,  'OnePlus',   'oneplus',   TRUE),
  (10, 'Razer',     'razer',     TRUE),
  (11, 'Sony',      'sony',      TRUE),
  (12, 'Huawei',    'huawei',    TRUE),
  (13, 'Acer',      'acer',      TRUE),
  (14, 'Nothing',   'nothing',   TRUE),
  (15, 'Microsoft', 'microsoft', TRUE);

-- ============================================================
-- 2. ATTRIBUTE_DEFINITIONS
-- ============================================================
INSERT INTO attribute_definitions (id, code, name, type, options, is_variant, is_filterable, sort_order) VALUES
  (1,  'storage',     '{"es":"Almacenamiento","en":"Storage","fr":"Stockage"}',         'select',
       '[{"code":"128gb","name":{"es":"128 GB","en":"128 GB","fr":"128 Go"}},{"code":"256gb","name":{"es":"256 GB","en":"256 GB","fr":"256 Go"}},{"code":"512gb","name":{"es":"512 GB","en":"512 GB","fr":"512 Go"}},{"code":"1tb","name":{"es":"1 TB","en":"1 TB","fr":"1 To"}}]',
       TRUE, TRUE, 10),

  (2,  'color',       '{"es":"Color","en":"Color","fr":"Couleur"}',                      'select',
       '[{"code":"black","name":{"es":"Negro","en":"Black","fr":"Noir"}},{"code":"white","name":{"es":"Blanco","en":"White","fr":"Blanc"}},{"code":"silver","name":{"es":"Plata","en":"Silver","fr":"Argent"}},{"code":"titanium","name":{"es":"Titanio","en":"Titanium","fr":"Titane"}},{"code":"green","name":{"es":"Verde","en":"Green","fr":"Vert"}}]',
       TRUE, TRUE, 20),

  (3,  'ram',         '{"es":"Memoria RAM","en":"RAM Memory","fr":"Mémoire RAM"}',        'select',
       '[{"code":"8gb","name":{"es":"8 GB","en":"8 GB","fr":"8 Go"}},{"code":"12gb","name":{"es":"12 GB","en":"12 GB","fr":"12 Go"}},{"code":"16gb","name":{"es":"16 GB","en":"16 GB","fr":"16 Go"}},{"code":"18gb","name":{"es":"18 GB","en":"18 GB","fr":"18 Go"}},{"code":"32gb","name":{"es":"32 GB","en":"32 GB","fr":"32 Go"}}]',
       FALSE, TRUE, 30),

  (4,  'screen_size', '{"es":"Tamaño de pantalla","en":"Screen size","fr":"Taille écran"}', 'text',
       NULL,
       FALSE, TRUE, 40),

  (5,  'battery',     '{"es":"Batería","en":"Battery","fr":"Batterie"}',                  'text',
       NULL,
       FALSE, FALSE, 50),

  (6,  'processor',   '{"es":"Procesador","en":"Processor","fr":"Processeur"}',           'text',
       NULL,
       FALSE, FALSE, 60),

  (7,  'gpu',         '{"es":"Tarjeta gráfica","en":"Graphics card","fr":"Carte graphique"}', 'text',
       NULL,
       FALSE, FALSE, 70),

  (8,  'material',    '{"es":"Material","en":"Material","fr":"Matériau"}',                'select',
       '[{"code":"aluminum","name":{"es":"Aluminio","en":"Aluminum","fr":"Aluminium"}},{"code":"titanium","name":{"es":"Titanio","en":"Titanium","fr":"Titane"}},{"code":"plastic","name":{"es":"Plástico","en":"Plastic","fr":"Plastique"}},{"code":"carbon","name":{"es":"Fibra de carbono","en":"Carbon fiber","fr":"Fibre de carbone"}}]',
       FALSE, FALSE, 80),

  (9,  'size',        '{"es":"Talla","en":"Size","fr":"Taille"}',                         'select',
       '[{"code":"xs","name":{"es":"XS","en":"XS","fr":"XS"}},{"code":"s","name":{"es":"S","en":"S","fr":"S"}},{"code":"m","name":{"es":"M","en":"M","fr":"M"}},{"code":"l","name":{"es":"L","en":"L","fr":"L"}},{"code":"xl","name":{"es":"XL","en":"XL","fr":"XL"}}]',
       TRUE, TRUE, 90),

  (10, 'sport',       '{"es":"Deporte","en":"Sport","fr":"Sport"}',                       'select',
       '[{"code":"running","name":{"es":"Running","en":"Running","fr":"Running"}},{"code":"cycling","name":{"es":"Ciclismo","en":"Cycling","fr":"Cyclisme"}},{"code":"fitness","name":{"es":"Fitness","en":"Fitness","fr":"Fitness"}}]',
       FALSE, TRUE, 100),

  (11, 'gender',      '{"es":"Género","en":"Gender","fr":"Genre"}',                       'select',
       '[{"code":"male","name":{"es":"Hombre","en":"Male","fr":"Homme"}},{"code":"female","name":{"es":"Mujer","en":"Female","fr":"Femme"}},{"code":"unisex","name":{"es":"Unisex","en":"Unisex","fr":"Unisex"}}]',
       FALSE, TRUE, 110);

-- ============================================================
-- 3. CATEGORIES  (4 categorías raíz)
-- ============================================================
INSERT INTO categories (id, parent_id, code, path, depth, sort_order, is_active) VALUES
  (1, NULL, 'smartphones', 'smartphones',  0, 10, TRUE),
  (2, NULL, 'laptops',     'laptops',      0, 20, TRUE),
  (3, NULL, 'tablets',     'tablets',      0, 30, TRUE),
  (4, NULL, 'monitores',   'monitores',    0, 40, TRUE);

INSERT INTO category_translations (category_id, locale, name, slug) VALUES
  -- Smartphones
  (1, 'es', 'Smartphones',  'smartphones'),
  (1, 'en', 'Smartphones',  'smartphones'),
  (1, 'fr', 'Smartphones',  'smartphones'),
  -- Laptops
  (2, 'es', 'Portátiles',   'portatiles'),
  (2, 'en', 'Laptops',      'laptops'),
  (2, 'fr', 'Ordinateurs portables', 'ordinateurs-portables'),
  -- Tablets
  (3, 'es', 'Tablets',      'tablets'),
  (3, 'en', 'Tablets',      'tablets'),
  (3, 'fr', 'Tablettes',    'tablettes'),
  -- Monitores
  (4, 'es', 'Monitores',    'monitores'),
  (4, 'en', 'Monitors',     'monitors'),
  (4, 'fr', 'Moniteurs',    'moniteurs');

-- 4. SUPPLIERS
-- ============================================================
-- Fiabilidades derivadas de los datos originales:
--   Ingram:   onTimePercent=96, incidentRate=2.1,  rating=4.5  → reliability=0.96
--   TechData: onTimePercent=91, incidentRate=4.3,  rating=3.8  → reliability=0.91
--   VIP:      onTimePercent=78, incidentRate=8.5,  rating=3.0  → reliability=0.78
INSERT INTO suppliers (id, code, name, api_type, api_config, reliability, is_active, import_frequency) VALUES
  (1, 'ingram',   'Ingram',    'rest_json', '{}', 0.96, FALSE, NULL),
  (2, 'techdata', 'TechData',  'rest_json', '{}', 0.91, FALSE, NULL),
  (3, 'vip',      'VIP',       'csv',       '{}', 0.78, FALSE, NULL),
  -- Lamee: credenciales vacías, activar con UPDATE tras make seed
  (4, 'lamee',    'Lamee',     'rest_json', '{"password":"Discoazul_33.","username":"pedidos@discoazul.com"}', 1.00, TRUE, '*/20 * * * *'), -- cada 20 minutos
  -- Depau: URL pública con token, activar con UPDATE tras make seed
  (5, 'depau',    'Depau',     'csv', '{"url":"https://www.depau.es/webservices/tarifa_completa/e11358dc-72c7-404d-ee2b-dd394d7fabdf/csv"}', 1.00, TRUE, '*/20 * * * *'),
  -- AsEuropa: configurar URL real con UPDATE tras make seed
  (6, 'aseuropa', 'AsEuropa',  'csv', '{"url":"https://www.aseuropa.com/descarga-tarifa?tipo=csv&user=003462&code=620c91551e7cfdd2a027d4e6b3bdef2e"}', 1.00, TRUE, '*/20 * * * *'),
  -- PowerPlanet: CSV público sin auth
  (7, 'powerplanet', 'PowerPlanet', 'csv', '{"url":"https://powerplanetonline.org/storage/distribucion/powerplanetonline_es.csv"}', 1.00, TRUE, '*/20 * * * *');

-- ============================================================
-- 5. PRODUCTS  (20 productos)
-- Mapeo de estado: activo→active, inactivo→inactive, borrador→draft, descatalogado→inactive
-- pricing_mode='auto' en todos (winner determinado por is_winner en supplier_offers)
-- attributes extrae specs relevantes del JSONB original
-- ============================================================

-- brand_id lookup:
--   Samsung=1, Apple=2, Lenovo=3, HP=4, Google=5, Dell=6,
--   Xiaomi=7, ASUS=8, OnePlus=9, Razer=10, Sony=11,
--   Huawei=12, Acer=13, Nothing=14, Microsoft=15

INSERT INTO products (id, brand_id, sku, attributes, pricing_mode, status) VALUES
  -- 1: Samsung Galaxy S24 Ultra 256GB Negro
  (1,  1,  'SM-S928B',
   '{"ram":"12gb","storage":"256gb","processor":"Snapdragon 8 Gen 3","screen_size":"6.8","battery":"5000mAh"}',
   'auto', 'active'),

  -- 2: iPhone 15 Pro 256GB Titanio Natural
  (2,  2,  'IPHONE15PRO',
   '{"ram":"8gb","storage":"256gb","processor":"A17 Pro","screen_size":"6.1","battery":"3274mAh","material":"titanium"}',
   'auto', 'active'),

  -- 3: Lenovo ThinkPad X1 Carbon Gen 11
  (3,  3,  'LNV-TP-X1C-G11',
   '{"ram":"16gb","storage":"512gb","processor":"Intel Core i7-1365U","screen_size":"14","battery":"57Wh","material":"carbon"}',
   'auto', 'active'),

  -- 4: iPad Pro 12.9" M2 256GB WiFi
  (4,  2,  'IPAD-PRO-12-M2',
   '{"ram":"8gb","storage":"256gb","processor":"Apple M2","screen_size":"12.9","battery":"40.88Wh"}',
   'auto', 'active'),

  -- 5: Samsung Galaxy Tab S9 Ultra 256GB
  (5,  1,  'SM-TAB-S9U',
   '{"ram":"12gb","storage":"256gb","processor":"Snapdragon 8 Gen 2","screen_size":"14.6","battery":"11200mAh"}',
   'auto', 'active'),

  -- 6: HP Spectre x360 14" — inactivo → inactive
  (6,  4,  'HP-SPECTRE-X360-14',
   '{"ram":"16gb","storage":"1tb","processor":"Intel Core i7-1355U","screen_size":"13.5","battery":"66Wh"}',
   'auto', 'inactive'),

  -- 7: Google Pixel 8 Pro 256GB Obsidiana
  (7,  5,  'PIXEL-8-PRO',
   '{"ram":"12gb","storage":"256gb","processor":"Google Tensor G3","screen_size":"6.7","battery":"5050mAh"}',
   'auto', 'active'),

  -- 8: Dell XPS 15 9530 i7 RTX 4060
  (8,  6,  'DELL-XPS-15-9530',
   '{"ram":"32gb","storage":"1tb","processor":"Intel Core i7-13700H","screen_size":"15.6","gpu":"NVIDIA RTX 4060"}',
   'auto', 'active'),

  -- 9: Xiaomi 14 Pro 512GB Negro
  (9,  7,  'XIAOMI-14-PRO',
   '{"ram":"12gb","storage":"512gb","processor":"Snapdragon 8 Gen 3","screen_size":"6.73","battery":"4880mAh"}',
   'auto', 'active'),

  -- 10: ASUS ROG Flow Z13 Gaming Tablet
  (10, 8,  'ASUS-ROG-FLOW-Z13',
   '{"ram":"16gb","storage":"512gb","processor":"Intel Core i9-13900H","screen_size":"13.4","gpu":"NVIDIA RTX 4060"}',
   'auto', 'active'),

  -- 11: OnePlus 12 256GB Verde Silky
  (11, 9,  'ONEPLUS-12',
   '{"ram":"12gb","storage":"256gb","processor":"Snapdragon 8 Gen 3","screen_size":"6.82","battery":"5400mAh"}',
   'auto', 'active'),

  -- 12: MacBook Pro 14" M3 Pro 512GB
  (12, 2,  'MACBOOK-PRO-14-M3',
   '{"ram":"18gb","storage":"512gb","processor":"Apple M3 Pro","screen_size":"14.2","battery":"72.4Wh"}',
   'auto', 'active'),

  -- 13: Samsung Galaxy Z Fold5 512GB
  (13, 1,  'SM-FOLD5',
   '{"ram":"12gb","storage":"512gb","processor":"Snapdragon 8 Gen 2","screen_size":"7.6","battery":"4400mAh"}',
   'auto', 'active'),

  -- 14: Microsoft Surface Pro 9 i7 16GB
  (14, 15, 'SURFACE-PRO-9-I7',
   '{"ram":"16gb","storage":"256gb","processor":"Intel Core i7-1265U","screen_size":"13","battery":"47.7Wh"}',
   'auto', 'active'),

  -- 15: Razer Blade 15 RTX 4080 i9
  (15, 10, 'RAZER-BLADE-15-4080',
   '{"ram":"32gb","storage":"1tb","processor":"Intel Core i9-13950HX","screen_size":"15.6","gpu":"NVIDIA RTX 4080"}',
   'auto', 'active'),

  -- 16: Sony Xperia 1 V 256GB Negro
  (16, 11, 'SONY-XPERIA-1-V',
   '{"ram":"12gb","storage":"256gb","processor":"Snapdragon 8 Gen 2","screen_size":"6.5","battery":"5000mAh"}',
   'auto', 'active'),

  -- 17: Huawei MatePad Pro 13.2" 256GB
  (17, 12, 'HUAWEI-MATEPAD-PRO',
   '{"ram":"12gb","storage":"256gb","processor":"Kirin 9000s","screen_size":"13.2","battery":"10100mAh"}',
   'auto', 'active'),

  -- 18: Acer Swift Go 14 OLED i5
  (18, 13, 'ACER-SWIFT-GO-14',
   '{"ram":"16gb","storage":"512gb","processor":"Intel Core i5-1335U","screen_size":"14","battery":"65Wh"}',
   'auto', 'active'),

  -- 19: Nothing Phone (2) 256GB Blanco
  (19, 14, 'NOTHING-PHONE2',
   '{"ram":"12gb","storage":"256gb","processor":"Snapdragon 8+ Gen 1","screen_size":"6.7","battery":"4700mAh"}',
   'auto', 'active'),

  -- 20: Samsung Odyssey G9 49" DQHD
  (20, 1,  'SAMSUNG-ODYSSEY-G9',
   '{"screen_size":"49","panel":"VA Curvo 1000R","refresh_rate":"240Hz","response_time":"1ms","hdr":"HDR1000"}',
   'auto', 'active');

-- ============================================================
-- 6. PRODUCT_TRANSLATIONS
-- ============================================================
INSERT INTO product_translations (product_id, locale, name, slug, description, short_description) VALUES
  -- 1: Samsung Galaxy S24 Ultra
  (1, 'es', 'Samsung Galaxy S24 Ultra',
   'samsung-galaxy-s24-ultra',
   'El smartphone más potente de Samsung con S Pen integrado y cámara de 200MP.',
   'Flagship Samsung con S Pen y 200MP'),
  (1, 'en', 'Samsung Galaxy S24 Ultra',
   'samsung-galaxy-s24-ultra-en',
   'Samsung''s most powerful smartphone with integrated S Pen and 200MP camera.',
   'Samsung flagship with S Pen and 200MP'),
  (1, 'fr', 'Samsung Galaxy S24 Ultra',
   'samsung-galaxy-s24-ultra-fr',
   'Le smartphone le plus puissant de Samsung avec S Pen intégré et caméra 200MP.',
   'Flagship Samsung avec S Pen et 200MP'),

  -- 2: iPhone 15 Pro
  (2, 'es', 'iPhone 15 Pro',
   'iphone-15-pro',
   'Diseño de titanio, chip A17 Pro y el sistema de cámaras más avanzado de iPhone.',
   'iPhone con titanio y chip A17 Pro'),
  (2, 'en', 'iPhone 15 Pro',
   'iphone-15-pro-en',
   'Titanium design, A17 Pro chip and iPhone''s most advanced camera system.',
   'iPhone with titanium and A17 Pro chip'),
  (2, 'fr', 'iPhone 15 Pro',
   'iphone-15-pro-fr',
   'Design en titane, puce A17 Pro et le système de caméras le plus avancé d''iPhone.',
   'iPhone en titane avec puce A17 Pro'),

  -- 3: ThinkPad X1 Carbon Gen 11
  (3, 'es', 'ThinkPad X1 Carbon Gen 11',
   'thinkpad-x1-carbon-gen-11',
   'Ultrabook empresarial premium con pantalla OLED y hasta 15 horas de batería.',
   'Ultrabook empresarial con OLED'),
  (3, 'en', 'ThinkPad X1 Carbon Gen 11',
   'thinkpad-x1-carbon-gen-11-en',
   'Premium business ultrabook with OLED display and up to 15 hours battery.',
   'Business ultrabook with OLED'),
  (3, 'fr', 'ThinkPad X1 Carbon Gen 11',
   'thinkpad-x1-carbon-gen-11-fr',
   'Ultrabook professionnel premium avec écran OLED et jusqu''à 15h d''autonomie.',
   'Ultrabook professionnel avec écran OLED'),

  -- 4: iPad Pro 12.9" M2
  (4, 'es', 'iPad Pro 12.9" M2',
   'ipad-pro-129-m2',
   'La tablet más potente de Apple con chip M2 y pantalla Liquid Retina XDR.',
   'iPad Pro con chip M2'),
  (4, 'en', 'iPad Pro 12.9" M2',
   'ipad-pro-129-m2-en',
   'Apple''s most powerful tablet with M2 chip and Liquid Retina XDR display.',
   'iPad Pro with M2 chip'),
  (4, 'fr', 'iPad Pro 12.9" M2',
   'ipad-pro-129-m2-fr',
   'La tablette la plus puissante d''Apple avec puce M2 et écran Liquid Retina XDR.',
   'iPad Pro avec puce M2'),

  -- 5: Galaxy Tab S9 Ultra
  (5, 'es', 'Galaxy Tab S9 Ultra',
   'galaxy-tab-s9-ultra',
   'Tablet Android premium con pantalla gigante de 14.6" y S Pen incluido.',
   'Tablet Android 14.6" con S Pen'),
  (5, 'en', 'Galaxy Tab S9 Ultra',
   'galaxy-tab-s9-ultra-en',
   'Premium Android tablet with giant 14.6" display and S Pen included.',
   'Android tablet 14.6" with S Pen'),
  (5, 'fr', 'Galaxy Tab S9 Ultra',
   'galaxy-tab-s9-ultra-fr',
   'Tablette Android premium avec écran géant de 14.6" et S Pen inclus.',
   'Tablette Android 14.6" avec S Pen'),

  -- 6: HP Spectre x360 14"
  (6, 'es', 'HP Spectre x360 14"',
   'hp-spectre-x360-14',
   'Convertible premium con diseño joya y pantalla OLED táctil.',
   'Convertible premium OLED táctil'),
  (6, 'en', 'HP Spectre x360 14"',
   'hp-spectre-x360-14-en',
   'Premium convertible with gem-cut design and OLED touchscreen.',
   'Premium convertible OLED touchscreen'),
  (6, 'fr', 'HP Spectre x360 14"',
   'hp-spectre-x360-14-fr',
   'Convertible premium au design bijou et écran tactile OLED.',
   'Convertible premium avec écran OLED tactile'),

  -- 7: Google Pixel 8 Pro
  (7, 'es', 'Google Pixel 8 Pro',
   'google-pixel-8-pro',
   'El mejor teléfono de Google con IA avanzada y 7 años de actualizaciones.',
   'Google flagship con IA avanzada'),
  (7, 'en', 'Google Pixel 8 Pro',
   'google-pixel-8-pro-en',
   'Google''s best phone with advanced AI and 7 years of updates.',
   'Google flagship with advanced AI'),
  (7, 'fr', 'Google Pixel 8 Pro',
   'google-pixel-8-pro-fr',
   'Le meilleur téléphone de Google avec IA avancée et 7 ans de mises à jour.',
   'Flagship Google avec IA avancée'),

  -- 8: Dell XPS 15 9530
  (8, 'es', 'Dell XPS 15 9530',
   'dell-xps-15-9530',
   'Laptop creator premium con gráfica dedicada RTX 4060 y pantalla OLED.',
   'Laptop creator con RTX 4060'),
  (8, 'en', 'Dell XPS 15 9530',
   'dell-xps-15-9530-en',
   'Premium creator laptop with dedicated RTX 4060 graphics and OLED display.',
   'Creator laptop with RTX 4060'),
  (8, 'fr', 'Dell XPS 15 9530',
   'dell-xps-15-9530-fr',
   'Laptop creator premium avec GPU RTX 4060 et écran OLED.',
   'Laptop creator avec RTX 4060'),

  -- 9: Xiaomi 14 Pro
  (9, 'es', 'Xiaomi 14 Pro',
   'xiaomi-14-pro',
   'Flagship con cámara Leica y carga ultrarrápida de 120W.',
   'Flagship Xiaomi con cámara Leica'),
  (9, 'en', 'Xiaomi 14 Pro',
   'xiaomi-14-pro-en',
   'Flagship with Leica camera and 120W ultra-fast charging.',
   'Xiaomi flagship with Leica camera'),
  (9, 'fr', 'Xiaomi 14 Pro',
   'xiaomi-14-pro-fr',
   'Flagship avec caméra Leica et charge ultra-rapide 120W.',
   'Flagship Xiaomi avec caméra Leica'),

  -- 10: ASUS ROG Flow Z13
  (10, 'es', 'ASUS ROG Flow Z13',
   'asus-rog-flow-z13',
   'Tablet gaming 2-en-1 con potencia de portátil y GPU externa opcional.',
   'Tablet gaming 2-en-1 con GPU externa'),
  (10, 'en', 'ASUS ROG Flow Z13',
   'asus-rog-flow-z13-en',
   '2-in-1 gaming tablet with laptop power and optional external GPU.',
   '2-in-1 gaming tablet with external GPU'),
  (10, 'fr', 'ASUS ROG Flow Z13',
   'asus-rog-flow-z13-fr',
   'Tablette gaming 2-en-1 avec puissance laptop et GPU externe optionnel.',
   'Tablette gaming 2-en-1 avec GPU externe'),

  -- 11: OnePlus 12
  (11, 'es', 'OnePlus 12',
   'oneplus-12',
   'Rendimiento flagship con carga de 100W y cámara Hasselblad.',
   'Flagship OnePlus con cámara Hasselblad'),
  (11, 'en', 'OnePlus 12',
   'oneplus-12-en',
   'Flagship performance with 100W charging and Hasselblad camera.',
   'OnePlus flagship with Hasselblad camera'),
  (11, 'fr', 'OnePlus 12',
   'oneplus-12-fr',
   'Performance flagship avec charge 100W et caméra Hasselblad.',
   'Flagship OnePlus avec caméra Hasselblad'),

  -- 12: MacBook Pro 14" M3 Pro
  (12, 'es', 'MacBook Pro 14" M3 Pro',
   'macbook-pro-14-m3-pro',
   'Potencia pro con chip M3 Pro y hasta 17 horas de batería.',
   'MacBook con chip M3 Pro'),
  (12, 'en', 'MacBook Pro 14" M3 Pro',
   'macbook-pro-14-m3-pro-en',
   'Pro power with M3 Pro chip and up to 17 hours of battery.',
   'MacBook with M3 Pro chip'),
  (12, 'fr', 'MacBook Pro 14" M3 Pro',
   'macbook-pro-14-m3-pro-fr',
   'Puissance pro avec puce M3 Pro et jusqu''à 17h d''autonomie.',
   'MacBook avec puce M3 Pro'),

  -- 13: Galaxy Z Fold5
  (13, 'es', 'Galaxy Z Fold5',
   'galaxy-z-fold5',
   'El plegable más avanzado con S Pen compatible y Flex Mode.',
   'Plegable Samsung con S Pen'),
  (13, 'en', 'Galaxy Z Fold5',
   'galaxy-z-fold5-en',
   'The most advanced foldable with S Pen support and Flex Mode.',
   'Samsung foldable with S Pen'),
  (13, 'fr', 'Galaxy Z Fold5',
   'galaxy-z-fold5-fr',
   'Le pliable le plus avancé avec S Pen compatible et Flex Mode.',
   'Pliable Samsung avec S Pen'),

  -- 14: Surface Pro 9
  (14, 'es', 'Surface Pro 9',
   'surface-pro-9',
   'La tablet que reemplaza tu portátil con Windows 11 y 5G opcional.',
   'Tablet-PC con Windows 11'),
  (14, 'en', 'Surface Pro 9',
   'surface-pro-9-en',
   'The tablet that replaces your laptop with Windows 11 and optional 5G.',
   'Tablet-PC with Windows 11'),
  (14, 'fr', 'Surface Pro 9',
   'surface-pro-9-fr',
   'La tablette qui remplace votre laptop avec Windows 11 et 5G optionnel.',
   'Tablette-PC avec Windows 11'),

  -- 15: Razer Blade 15
  (15, 'es', 'Razer Blade 15',
   'razer-blade-15',
   'Gaming laptop premium con chasis de aluminio unibody y 240Hz.',
   'Gaming laptop premium 240Hz'),
  (15, 'en', 'Razer Blade 15',
   'razer-blade-15-en',
   'Premium gaming laptop with unibody aluminum chassis and 240Hz.',
   'Premium gaming laptop 240Hz'),
  (15, 'fr', 'Razer Blade 15',
   'razer-blade-15-fr',
   'Laptop gaming premium avec châssis aluminium unibody et 240Hz.',
   'Laptop gaming premium 240Hz'),

  -- 16: Sony Xperia 1 V
  (16, 'es', 'Sony Xperia 1 V',
   'sony-xperia-1-v',
   'El smartphone para creadores con pantalla 4K y tecnología Alpha.',
   'Smartphone creativo con pantalla 4K'),
  (16, 'en', 'Sony Xperia 1 V',
   'sony-xperia-1-v-en',
   'The smartphone for creators with 4K display and Alpha technology.',
   'Creator smartphone with 4K display'),
  (16, 'fr', 'Sony Xperia 1 V',
   'sony-xperia-1-v-fr',
   'Le smartphone pour créateurs avec écran 4K et technologie Alpha.',
   'Smartphone créateur avec écran 4K'),

  -- 17: Huawei MatePad Pro 13.2"
  (17, 'es', 'Huawei MatePad Pro 13.2"',
   'huawei-matepad-pro-132',
   'Tablet premium con pantalla OLED gigante y M-Pencil de 3ª generación.',
   'Tablet OLED con M-Pencil'),
  (17, 'en', 'Huawei MatePad Pro 13.2"',
   'huawei-matepad-pro-132-en',
   'Premium tablet with giant OLED display and 3rd gen M-Pencil.',
   'Tablet OLED with M-Pencil'),
  (17, 'fr', 'Huawei MatePad Pro 13.2"',
   'huawei-matepad-pro-132-fr',
   'Tablette premium avec écran OLED géant et M-Pencil 3ème génération.',
   'Tablette OLED avec M-Pencil'),

  -- 18: Acer Swift Go 14
  (18, 'es', 'Acer Swift Go 14',
   'acer-swift-go-14',
   'Ultrabook accesible con pantalla OLED y diseño ultraligero.',
   'Ultrabook OLED ultraligero'),
  (18, 'en', 'Acer Swift Go 14',
   'acer-swift-go-14-en',
   'Affordable ultrabook with OLED display and ultralight design.',
   'Affordable OLED ultrabook'),
  (18, 'fr', 'Acer Swift Go 14',
   'acer-swift-go-14-fr',
   'Ultrabook accessible avec écran OLED et design ultra-léger.',
   'Ultrabook OLED ultra-léger'),

  -- 19: Nothing Phone (2)
  (19, 'es', 'Nothing Phone (2)',
   'nothing-phone-2',
   'Diseño único con interfaz Glyph y Nothing OS minimalista.',
   'Smartphone con interfaz Glyph'),
  (19, 'en', 'Nothing Phone (2)',
   'nothing-phone-2-en',
   'Unique design with Glyph interface and minimalist Nothing OS.',
   'Smartphone with Glyph interface'),
  (19, 'fr', 'Nothing Phone (2)',
   'nothing-phone-2-fr',
   'Design unique avec interface Glyph et Nothing OS minimaliste.',
   'Smartphone avec interface Glyph'),

  -- 20: Samsung Odyssey G9
  (20, 'es', 'Samsung Odyssey G9',
   'samsung-odyssey-g9',
   'Monitor gaming ultra-wide curvo con experiencia inmersiva de 49".',
   'Monitor gaming 49" ultra-wide curvo'),
  (20, 'en', 'Samsung Odyssey G9',
   'samsung-odyssey-g9-en',
   'Curved ultra-wide gaming monitor with 49" immersive experience.',
   'Curved 49" ultra-wide gaming monitor'),
  (20, 'fr', 'Samsung Odyssey G9',
   'samsung-odyssey-g9-fr',
   'Moniteur gaming ultra-wide incurvé avec expérience immersive de 49".',
   'Moniteur gaming 49" ultra-wide incurvé');

-- ============================================================
-- 7. PRODUCT_CATEGORIES  (pivot)
-- category_id: 1=Smartphones, 2=Laptops, 3=Tablets, 4=Monitores
-- ============================================================
INSERT INTO product_categories (product_id, category_id, is_primary) VALUES
  (1,  1, TRUE),   -- Samsung Galaxy S24 Ultra → Smartphones
  (2,  1, TRUE),   -- iPhone 15 Pro → Smartphones
  (3,  2, TRUE),   -- ThinkPad X1 Carbon → Laptops
  (4,  3, TRUE),   -- iPad Pro 12.9" M2 → Tablets
  (5,  3, TRUE),   -- Galaxy Tab S9 Ultra → Tablets
  (6,  2, TRUE),   -- HP Spectre x360 → Laptops
  (7,  1, TRUE),   -- Google Pixel 8 Pro → Smartphones
  (8,  2, TRUE),   -- Dell XPS 15 → Laptops
  (9,  1, TRUE),   -- Xiaomi 14 Pro → Smartphones
  (10, 3, TRUE),   -- ASUS ROG Flow Z13 → Tablets
  (11, 1, TRUE),   -- OnePlus 12 → Smartphones
  (12, 2, TRUE),   -- MacBook Pro 14" → Laptops
  (13, 1, TRUE),   -- Galaxy Z Fold5 → Smartphones
  (14, 3, TRUE),   -- Surface Pro 9 → Tablets
  (15, 2, TRUE),   -- Razer Blade 15 → Laptops
  (16, 1, TRUE),   -- Sony Xperia 1 V → Smartphones
  (17, 3, TRUE),   -- Huawei MatePad Pro → Tablets
  (18, 2, TRUE),   -- Acer Swift Go 14 → Laptops
  (19, 1, TRUE),   -- Nothing Phone (2) → Smartphones
  (20, 4, TRUE);   -- Samsung Odyssey G9 → Monitores

-- ============================================================
-- 8. VARIANTS  (1 variante por producto — el SKU original es el SKU vendible)
-- weight_grams = weight_kg * 1000
-- options = NULL porque son variantes únicas (sin multi-variante)
-- ============================================================
INSERT INTO variants (id, product_id, sku, barcode, options, attributes, weight_grams, sort_order, status) VALUES
  -- 1: Samsung Galaxy S24 Ultra 256GB Negro
  (1,  1,  'SM-S928B-256-BK',    '8806095373287', NULL,
   '{"color":"black","storage":"256gb"}', 230, 0, 'active'),

  -- 2: iPhone 15 Pro 256GB Titanio Natural
  (2,  2,  'IPHONE15PRO-256-TI', '194253401834',  NULL,
   '{"color":"titanium","storage":"256gb"}', 190, 0, 'active'),

  -- 3: Lenovo ThinkPad X1 Carbon Gen 11
  (3,  3,  'LNV-TP-X1C-G11',     '196802389544',  NULL,
   '{"storage":"512gb"}', 1120, 0, 'active'),

  -- 4: iPad Pro 12.9" M2 256GB WiFi
  (4,  4,  'IPAD-PRO-12-M2-256', '194253265511',  NULL,
   '{"storage":"256gb"}', 680, 0, 'active'),

  -- 5: Samsung Galaxy Tab S9 Ultra 256GB
  (5,  5,  'SM-TAB-S9U-256',     '8806095073149', NULL,
   '{"storage":"256gb"}', 730, 0, 'active'),

  -- 6: HP Spectre x360 14" (inactive)
  (6,  6,  'HP-SPECTRE-X360-14', '196548723844',  NULL,
   '{"storage":"1tb"}', 1360, 0, 'inactive'),

  -- 7: Google Pixel 8 Pro 256GB Obsidiana
  (7,  7,  'PIXEL-8-PRO-256',    '840244702014',  NULL,
   '{"color":"black","storage":"256gb"}', 210, 0, 'active'),

  -- 8: Dell XPS 15 9530 i7 RTX 4060
  (8,  8,  'DELL-XPS-15-9530',   '884116446729',  NULL,
   '{"storage":"1tb"}', 1860, 0, 'active'),

  -- 9: Xiaomi 14 Pro 512GB Negro
  (9,  9,  'XIAOMI-14-PRO-512',  '6941812739013', NULL,
   '{"color":"black","storage":"512gb"}', 220, 0, 'active'),

  -- 10: ASUS ROG Flow Z13 Gaming Tablet
  (10, 10, 'ASUS-ROG-FLOW-Z13',  '195553558549',  NULL,
   '{"storage":"512gb"}', 1180, 0, 'active'),

  -- 11: OnePlus 12 256GB Verde Silky
  (11, 11, 'ONEPLUS-12-256-GR',  '6921815622178', NULL,
   '{"color":"green","storage":"256gb"}', 220, 0, 'active'),

  -- 12: MacBook Pro 14" M3 Pro 512GB
  (12, 12, 'MACBOOK-PRO-14-M3',  '194253943396',  NULL,
   '{"storage":"512gb"}', 1550, 0, 'active'),

  -- 13: Samsung Galaxy Z Fold5 512GB
  (13, 13, 'SM-FOLD5-512-BK',    '8806095193755', NULL,
   '{"color":"black","storage":"512gb"}', 250, 0, 'active'),

  -- 14: Microsoft Surface Pro 9 i7 16GB
  (14, 14, 'SURFACE-PRO-9-I7',   '889842929768',  NULL,
   '{"storage":"256gb"}', 880, 0, 'active'),

  -- 15: Razer Blade 15 RTX 4080 i9
  (15, 15, 'RAZER-BLADE-15-4080','810056140175',  NULL,
   '{"storage":"1tb"}', 2010, 0, 'active'),

  -- 16: Sony Xperia 1 V 256GB Negro
  (16, 16, 'SONY-XPERIA-1-V',    '4549292216936', NULL,
   '{"color":"black","storage":"256gb"}', 190, 0, 'active'),

  -- 17: Huawei MatePad Pro 13.2" 256GB
  (17, 17, 'HUAWEI-MATEPAD-PRO', '6942103118739', NULL,
   '{"storage":"256gb"}', 580, 0, 'active'),

  -- 18: Acer Swift Go 14 OLED i5
  (18, 18, 'ACER-SWIFT-GO-14',   '4711121558429', NULL,
   '{"storage":"512gb"}', 1250, 0, 'active'),

  -- 19: Nothing Phone (2) 256GB Blanco
  (19, 19, 'NOTHING-PHONE2-256', '6934177793806', NULL,
   '{"color":"white","storage":"256gb"}', 200, 0, 'active'),

  -- 20: Samsung Odyssey G9 49" DQHD
  (20, 20, 'SAMSUNG-ODYSSEY-G9', '8806092080379', NULL,
   NULL, 14500, 0, 'active');

-- ============================================================
-- 9. SUPPLIER_OFFERS
-- supplier_id: 1=Ingram, 2=TechData, 3=VIP
-- is_winner = TRUE para el proveedor que era "proveedor" principal en el seed antiguo
-- score calculado:  reliability * (1 / delivery_days) * 10  (0–10, redondeado a 3 decimales)
--   Ingram:   score ≈ reliability(0.96) × (1/delivery_days) × 10
--   TechData: score ≈ reliability(0.91) × (1/delivery_days) × 10
--   VIP:      score ≈ reliability(0.78) × (1/delivery_days) × 10
-- price = pvp original solo en el winner (los competidores no tienen PVP asignado)
-- ============================================================

-- ----- Producto 1: SM-S928B-256-BK  (winner: Ingram) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (1,  1, 1, 'SM-S928B-256-BK', 1089.00, 1399.00, 145, 1, TRUE,  ROUND(0.96 * (1.0/1) * 10, 3)),
  (2,  1, 2, NULL,               1095.00, NULL,     89,  2, FALSE, ROUND(0.91 * (1.0/2) * 10, 3)),
  (3,  1, 3, NULL,               1092.00, NULL,     34,  3, FALSE, ROUND(0.78 * (1.0/3) * 10, 3));

-- ----- Producto 2: IPHONE15PRO-256-TI  (winner: TechData) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (4,  2, 1, NULL,               1145.00, NULL,     45,  2, FALSE, ROUND(0.96 * (1.0/2) * 10, 3)),
  (5,  2, 2, 'IPHONE15PRO-256',  1149.00, 1319.00,  67,  1, TRUE,  ROUND(0.91 * (1.0/1) * 10, 3)),
  (6,  2, 3, NULL,               1142.00, NULL,     12,  4, FALSE, ROUND(0.78 * (1.0/4) * 10, 3));

-- ----- Producto 3: LNV-TP-X1C-G11  (winner: Ingram) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (7,  3, 1, 'LNV-TP-X1C-G11',  1589.00, 1899.00,  23,  2, TRUE,  ROUND(0.96 * (1.0/2) * 10, 3)),
  (8,  3, 2, NULL,               1599.00, NULL,     15,  3, FALSE, ROUND(0.91 * (1.0/3) * 10, 3)),
  (9,  3, 3, NULL,               1595.00, NULL,      8,  5, FALSE, ROUND(0.78 * (1.0/5) * 10, 3));

-- ----- Producto 4: IPAD-PRO-12-M2-256  (winner: VIP) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (10, 4, 1, NULL,               1195.00, NULL,     12,  2, FALSE, ROUND(0.96 * (1.0/2) * 10, 3)),
  (11, 4, 2, NULL,               1205.00, NULL,      5,  3, FALSE, ROUND(0.91 * (1.0/3) * 10, 3)),
  (12, 4, 3, 'IPAD-PRO-12-M2',  1199.00, 1449.00,   8,  1, TRUE,  ROUND(0.78 * (1.0/1) * 10, 3));

-- ----- Producto 5: SM-TAB-S9U-256  (winner: TechData) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (13, 5, 1, NULL,               1105.00, NULL,     22,  2, FALSE, ROUND(0.96 * (1.0/2) * 10, 3)),
  (14, 5, 2, 'SM-TAB-S9U-256',  1099.00, 1299.00,  34,  1, TRUE,  ROUND(0.91 * (1.0/1) * 10, 3)),
  (15, 5, 3, NULL,               1110.00, NULL,     15,  3, FALSE, ROUND(0.78 * (1.0/3) * 10, 3));

-- ----- Producto 6: HP-SPECTRE-X360-14  (winner: Ingram) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (16, 6, 1, 'HP-SPECTRE-X360-14', 1349.00, 1599.00, 0,  7, TRUE,  ROUND(0.96 * (1.0/7) * 10, 3)),
  (17, 6, 2, NULL,                 1355.00, NULL,     0, 10, FALSE, ROUND(0.91 * (1.0/10) * 10, 3)),
  (18, 6, 3, NULL,                 1360.00, NULL,     0, 14, FALSE, ROUND(0.78 * (1.0/14) * 10, 3));

-- ----- Producto 7: PIXEL-8-PRO-256  (winner: VIP) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (19, 7, 1, NULL,               905.00, NULL,     33,  2, FALSE, ROUND(0.96 * (1.0/2) * 10, 3)),
  (20, 7, 2, NULL,               910.00, NULL,     28,  2, FALSE, ROUND(0.91 * (1.0/2) * 10, 3)),
  (21, 7, 3, 'PIXEL-8-PRO-256', 899.00, 1099.00,  56,  1, TRUE,  ROUND(0.78 * (1.0/1) * 10, 3));

-- ----- Producto 8: DELL-XPS-15-9530  (winner: TechData) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (22, 8, 1, NULL,               1785.00, NULL,     8,  3, FALSE, ROUND(0.96 * (1.0/3) * 10, 3)),
  (23, 8, 2, 'DELL-XPS-15-9530',1799.00, 2199.00, 12,  2, TRUE,  ROUND(0.91 * (1.0/2) * 10, 3)),
  (24, 8, 3, NULL,               1810.00, NULL,     5,  4, FALSE, ROUND(0.78 * (1.0/4) * 10, 3));

-- ----- Producto 9: XIAOMI-14-PRO-512  (winner: Ingram) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (25, 9, 1, 'XIAOMI-14-PRO-512', 799.00, 999.00,  89,  1, TRUE,  ROUND(0.96 * (1.0/1) * 10, 3)),
  (26, 9, 2, NULL,                805.00, NULL,     45,  2, FALSE, ROUND(0.91 * (1.0/2) * 10, 3)),
  (27, 9, 3, NULL,                810.00, NULL,     67,  2, FALSE, ROUND(0.78 * (1.0/2) * 10, 3));

-- ----- Producto 10: ASUS-ROG-FLOW-Z13  (winner: VIP) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (28, 10, 1, NULL,               1510.00, NULL,    3,  4, FALSE, ROUND(0.96 * (1.0/4) * 10, 3)),
  (29, 10, 2, NULL,               1505.00, NULL,    4,  3, FALSE, ROUND(0.91 * (1.0/3) * 10, 3)),
  (30, 10, 3, 'ASUS-ROG-FLOW-Z13',1499.00,1849.00, 5,  2, TRUE,  ROUND(0.78 * (1.0/2) * 10, 3));

-- ----- Producto 11: ONEPLUS-12-256-GR  (winner: TechData) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (31, 11, 1, NULL,               745.00, NULL,    28,  2, FALSE, ROUND(0.96 * (1.0/2) * 10, 3)),
  (32, 11, 2, 'ONEPLUS-12-256',   749.00, 899.00,  42,  1, TRUE,  ROUND(0.91 * (1.0/1) * 10, 3)),
  (33, 11, 3, NULL,               755.00, NULL,    35,  2, FALSE, ROUND(0.78 * (1.0/2) * 10, 3));

-- ----- Producto 12: MACBOOK-PRO-14-M3  (winner: Ingram) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (34, 12, 1, 'MACBOOK-PRO-14-M3',1899.00, 2299.00, 19,  1, TRUE,  ROUND(0.96 * (1.0/1) * 10, 3)),
  (35, 12, 2, NULL,                1915.00, NULL,   12,  2, FALSE, ROUND(0.91 * (1.0/2) * 10, 3)),
  (36, 12, 3, NULL,                1920.00, NULL,    8,  3, FALSE, ROUND(0.78 * (1.0/3) * 10, 3));

-- ----- Producto 13: SM-FOLD5-512-BK  (winner: Ingram) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (37, 13, 1, 'SM-FOLD5-512-BK', 1599.00, 1899.00, 15,  2, TRUE,  ROUND(0.96 * (1.0/2) * 10, 3)),
  (38, 13, 2, NULL,               1610.00, NULL,    8,  3, FALSE, ROUND(0.91 * (1.0/3) * 10, 3)),
  (39, 13, 3, NULL,               1605.00, NULL,    6,  3, FALSE, ROUND(0.78 * (1.0/3) * 10, 3));

-- ----- Producto 14: SURFACE-PRO-9-I7  (winner: TechData) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (40, 14, 1, NULL,               1439.00, NULL,    5,  3, FALSE, ROUND(0.96 * (1.0/3) * 10, 3)),
  (41, 14, 2, 'SURFACE-PRO-9-I7',1449.00, 1749.00, 7,  2, TRUE,  ROUND(0.91 * (1.0/2) * 10, 3)),
  (42, 14, 3, NULL,               1455.00, NULL,    3,  4, FALSE, ROUND(0.78 * (1.0/4) * 10, 3));

-- ----- Producto 15: RAZER-BLADE-15-4080  (winner: VIP) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (43, 15, 1, NULL,               2920.00, NULL,    2,  5, FALSE, ROUND(0.96 * (1.0/5) * 10, 3)),
  (44, 15, 2, NULL,               2910.00, NULL,    2,  4, FALSE, ROUND(0.91 * (1.0/4) * 10, 3)),
  (45, 15, 3, 'RAZER-BLADE-15',  2899.00, 3499.00, 3,  3, TRUE,  ROUND(0.78 * (1.0/3) * 10, 3));

-- ----- Producto 16: SONY-XPERIA-1-V  (winner: Ingram) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (46, 16, 1, 'SONY-XPERIA-1-V', 1199.00, 1399.00, 11,  2, TRUE,  ROUND(0.96 * (1.0/2) * 10, 3)),
  (47, 16, 2, NULL,               1210.00, NULL,    6,  3, FALSE, ROUND(0.91 * (1.0/3) * 10, 3)),
  (48, 16, 3, NULL,               1205.00, NULL,    4,  4, FALSE, ROUND(0.78 * (1.0/4) * 10, 3));

-- ----- Producto 17: HUAWEI-MATEPAD-PRO  (winner: TechData) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (49, 17, 1, NULL,               905.00, NULL,    18,  3, FALSE, ROUND(0.96 * (1.0/3) * 10, 3)),
  (50, 17, 2, 'HUAWEI-MATEPAD',  899.00, 1099.00, 28,  2, TRUE,  ROUND(0.91 * (1.0/2) * 10, 3)),
  (51, 17, 3, NULL,               910.00, NULL,    15,  3, FALSE, ROUND(0.78 * (1.0/3) * 10, 3));

-- ----- Producto 18: ACER-SWIFT-GO-14  (winner: Ingram) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (52, 18, 1, 'ACER-SWIFT-GO-14', 749.00, 899.00,  45,  1, TRUE,  ROUND(0.96 * (1.0/1) * 10, 3)),
  (53, 18, 2, NULL,                755.00, NULL,   32,  2, FALSE, ROUND(0.91 * (1.0/2) * 10, 3)),
  (54, 18, 3, NULL,                745.00, NULL,   20,  3, FALSE, ROUND(0.78 * (1.0/3) * 10, 3));

-- ----- Producto 19: NOTHING-PHONE2-256  (winner: VIP) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (55, 19, 1, NULL,               555.00, NULL,    40,  2, FALSE, ROUND(0.96 * (1.0/2) * 10, 3)),
  (56, 19, 2, NULL,               560.00, NULL,    35,  2, FALSE, ROUND(0.91 * (1.0/2) * 10, 3)),
  (57, 19, 3, 'NOTHING-PHONE2',  549.00, 699.00,  67,  1, TRUE,  ROUND(0.78 * (1.0/1) * 10, 3));

-- ----- Producto 20: SAMSUNG-ODYSSEY-G9  (winner: Ingram) -----
INSERT INTO supplier_offers (id, variant_id, supplier_id, supplier_sku, cost, price, stock, delivery_days, is_winner, score) VALUES
  (58, 20, 1, 'SAMSUNG-ODYSSEY-G9',1099.00, 1349.00, 9,  3, TRUE,  ROUND(0.96 * (1.0/3) * 10, 3)),
  (59, 20, 2, NULL,                 1110.00, NULL,   5,  4, FALSE, ROUND(0.91 * (1.0/4) * 10, 3)),
  (60, 20, 3, NULL,                 1105.00, NULL,   4,  5, FALSE, ROUND(0.78 * (1.0/5) * 10, 3));

-- ============================================================
-- 10. PRICE_HISTORY  (15 registros por producto — últimos 15 días)
-- sale/cost varían ±2.5% sobre el precio base del winner
-- competitors: amazon ≈ sale*0.97, pcComponentes ≈ sale*1.02
-- ============================================================
INSERT INTO price_history (product_id, recorded_at, sale_price, cost_price, competitors) VALUES
  (1, '2026-02-06 10:00:00+00', 1364.02, 1072.66, '{"amazon": 1316.28, "pcComponentes": 1394.03}'),
  (1, '2026-02-07 10:00:00+00', 1371.02, 1078.11, '{"amazon": 1334.00, "pcComponentes": 1394.33}'),
  (1, '2026-02-08 10:00:00+00', 1378.01, 1083.56, '{"amazon": 1333.91, "pcComponentes": 1411.08}'),
  (1, '2026-02-09 10:00:00+00', 1385.01, 1089.00, '{"amazon": 1349.00, "pcComponentes": 1409.94}'),
  (1, '2026-02-10 10:00:00+00', 1392.00, 1094.44, '{"amazon": 1346.06, "pcComponentes": 1424.02}'),
  (1, '2026-02-11 10:00:00+00', 1399.00, 1094.44, '{"amazon": 1359.83, "pcComponentes": 1421.38}'),
  (1, '2026-02-12 10:00:00+00', 1405.99, 1089.00, '{"amazon": 1358.19, "pcComponentes": 1436.92}'),
  (1, '2026-02-13 10:00:00+00', 1412.99, 1083.56, '{"amazon": 1374.84, "pcComponentes": 1437.01}'),
  (1, '2026-02-14 10:00:00+00', 1419.98, 1089.00, '{"amazon": 1374.54, "pcComponentes": 1454.06}'),
  (1, '2026-02-15 10:00:00+00', 1412.99, 1094.44, '{"amazon": 1376.25, "pcComponentes": 1438.42}'),
  (1, '2026-02-16 10:00:00+00', 1405.99, 1094.44, '{"amazon": 1359.59, "pcComponentes": 1438.33}'),
  (1, '2026-02-17 10:00:00+00', 1399.00, 1089.00, '{"amazon": 1359.83, "pcComponentes": 1421.38}'),
  (1, '2026-02-18 10:00:00+00', 1392.00, 1083.56, '{"amazon": 1344.67, "pcComponentes": 1422.62}'),
  (1, '2026-02-19 10:00:00+00', 1405.99, 1089.00, '{"amazon": 1368.03, "pcComponentes": 1429.89}'),
  (1, '2026-02-20 10:00:00+00', 1412.99, 1094.44, '{"amazon": 1367.77, "pcComponentes": 1446.90}'),
  (2, '2026-02-06 10:00:00+00', 1286.02, 1131.76, '{"amazon": 1241.01, "pcComponentes": 1314.31}'),
  (2, '2026-02-07 10:00:00+00', 1292.62, 1137.51, '{"amazon": 1257.72, "pcComponentes": 1314.59}'),
  (2, '2026-02-08 10:00:00+00', 1299.21, 1143.25, '{"amazon": 1257.64, "pcComponentes": 1330.39}'),
  (2, '2026-02-09 10:00:00+00', 1305.81, 1149.00, '{"amazon": 1271.86, "pcComponentes": 1329.31}'),
  (2, '2026-02-10 10:00:00+00', 1312.40, 1154.74, '{"amazon": 1269.09, "pcComponentes": 1342.59}'),
  (2, '2026-02-11 10:00:00+00', 1319.00, 1154.74, '{"amazon": 1282.07, "pcComponentes": 1340.10}'),
  (2, '2026-02-12 10:00:00+00', 1325.59, 1149.00, '{"amazon": 1280.52, "pcComponentes": 1354.75}'),
  (2, '2026-02-13 10:00:00+00', 1332.19, 1143.25, '{"amazon": 1296.22, "pcComponentes": 1354.84}'),
  (2, '2026-02-14 10:00:00+00', 1338.78, 1149.00, '{"amazon": 1295.94, "pcComponentes": 1370.91}'),
  (2, '2026-02-15 10:00:00+00', 1332.19, 1154.74, '{"amazon": 1297.55, "pcComponentes": 1356.17}'),
  (2, '2026-02-16 10:00:00+00', 1325.59, 1154.74, '{"amazon": 1281.85, "pcComponentes": 1356.08}'),
  (2, '2026-02-17 10:00:00+00', 1319.00, 1149.00, '{"amazon": 1282.07, "pcComponentes": 1340.10}'),
  (2, '2026-02-18 10:00:00+00', 1312.40, 1143.25, '{"amazon": 1267.78, "pcComponentes": 1341.27}'),
  (2, '2026-02-19 10:00:00+00', 1325.59, 1149.00, '{"amazon": 1289.80, "pcComponentes": 1348.13}'),
  (2, '2026-02-20 10:00:00+00', 1332.19, 1154.74, '{"amazon": 1289.56, "pcComponentes": 1364.16}'),
  (3, '2026-02-06 10:00:00+00', 1851.52, 1565.16, '{"amazon": 1786.72, "pcComponentes": 1892.25}'),
  (3, '2026-02-07 10:00:00+00', 1861.02, 1573.11, '{"amazon": 1810.77, "pcComponentes": 1892.66}'),
  (3, '2026-02-08 10:00:00+00', 1870.51, 1581.06, '{"amazon": 1810.65, "pcComponentes": 1915.40}'),
  (3, '2026-02-09 10:00:00+00', 1880.01, 1589.00, '{"amazon": 1831.13, "pcComponentes": 1913.85}'),
  (3, '2026-02-10 10:00:00+00', 1889.50, 1596.94, '{"amazon": 1827.15, "pcComponentes": 1932.96}'),
  (3, '2026-02-11 10:00:00+00', 1899.00, 1596.94, '{"amazon": 1845.83, "pcComponentes": 1929.38}'),
  (3, '2026-02-12 10:00:00+00', 1908.49, 1589.00, '{"amazon": 1843.60, "pcComponentes": 1950.48}'),
  (3, '2026-02-13 10:00:00+00', 1917.99, 1581.06, '{"amazon": 1866.20, "pcComponentes": 1950.60}'),
  (3, '2026-02-14 10:00:00+00', 1927.48, 1589.00, '{"amazon": 1865.80, "pcComponentes": 1973.74}'),
  (3, '2026-02-15 10:00:00+00', 1917.99, 1596.94, '{"amazon": 1868.12, "pcComponentes": 1952.51}'),
  (3, '2026-02-16 10:00:00+00', 1908.49, 1596.94, '{"amazon": 1845.51, "pcComponentes": 1952.39}'),
  (3, '2026-02-17 10:00:00+00', 1899.00, 1589.00, '{"amazon": 1845.83, "pcComponentes": 1929.38}'),
  (3, '2026-02-18 10:00:00+00', 1889.50, 1581.06, '{"amazon": 1825.26, "pcComponentes": 1931.07}'),
  (3, '2026-02-19 10:00:00+00', 1908.49, 1589.00, '{"amazon": 1856.96, "pcComponentes": 1940.93}'),
  (3, '2026-02-20 10:00:00+00', 1917.99, 1596.94, '{"amazon": 1856.61, "pcComponentes": 1964.02}'),
  (4, '2026-02-06 10:00:00+00', 1412.77, 1181.01, '{"amazon": 1363.32, "pcComponentes": 1443.85}'),
  (4, '2026-02-07 10:00:00+00', 1420.02, 1187.01, '{"amazon": 1381.68, "pcComponentes": 1444.16}'),
  (4, '2026-02-08 10:00:00+00', 1427.26, 1193.00, '{"amazon": 1381.59, "pcComponentes": 1461.51}'),
  (4, '2026-02-09 10:00:00+00', 1434.51, 1199.00, '{"amazon": 1397.21, "pcComponentes": 1460.33}'),
  (4, '2026-02-10 10:00:00+00', 1441.75, 1204.99, '{"amazon": 1394.17, "pcComponentes": 1474.91}'),
  (4, '2026-02-11 10:00:00+00', 1449.00, 1204.99, '{"amazon": 1408.43, "pcComponentes": 1472.18}'),
  (4, '2026-02-12 10:00:00+00', 1456.24, 1199.00, '{"amazon": 1406.73, "pcComponentes": 1488.28}'),
  (4, '2026-02-13 10:00:00+00', 1463.49, 1193.00, '{"amazon": 1423.98, "pcComponentes": 1488.37}'),
  (4, '2026-02-14 10:00:00+00', 1470.73, 1199.00, '{"amazon": 1423.67, "pcComponentes": 1506.03}'),
  (4, '2026-02-15 10:00:00+00', 1463.49, 1204.99, '{"amazon": 1425.44, "pcComponentes": 1489.83}'),
  (4, '2026-02-16 10:00:00+00', 1456.24, 1204.99, '{"amazon": 1408.18, "pcComponentes": 1489.73}'),
  (4, '2026-02-17 10:00:00+00', 1449.00, 1199.00, '{"amazon": 1408.43, "pcComponentes": 1472.18}'),
  (4, '2026-02-18 10:00:00+00', 1441.75, 1193.00, '{"amazon": 1392.73, "pcComponentes": 1473.47}'),
  (4, '2026-02-19 10:00:00+00', 1456.24, 1199.00, '{"amazon": 1416.92, "pcComponentes": 1481.00}'),
  (4, '2026-02-20 10:00:00+00', 1463.49, 1204.99, '{"amazon": 1416.66, "pcComponentes": 1498.61}'),
  (5, '2026-02-06 10:00:00+00', 1266.52, 1082.51, '{"amazon": 1222.19, "pcComponentes": 1294.38}'),
  (5, '2026-02-07 10:00:00+00', 1273.02, 1088.01, '{"amazon": 1238.65, "pcComponentes": 1294.66}'),
  (5, '2026-02-08 10:00:00+00', 1279.51, 1093.50, '{"amazon": 1238.57, "pcComponentes": 1310.22}'),
  (5, '2026-02-09 10:00:00+00', 1286.01, 1099.00, '{"amazon": 1252.57, "pcComponentes": 1309.16}'),
  (5, '2026-02-10 10:00:00+00', 1292.50, 1104.49, '{"amazon": 1249.85, "pcComponentes": 1322.23}'),
  (5, '2026-02-11 10:00:00+00', 1299.00, 1104.49, '{"amazon": 1262.63, "pcComponentes": 1319.78}'),
  (5, '2026-02-12 10:00:00+00', 1305.49, 1099.00, '{"amazon": 1261.10, "pcComponentes": 1334.21}'),
  (5, '2026-02-13 10:00:00+00', 1311.99, 1093.50, '{"amazon": 1276.57, "pcComponentes": 1334.29}'),
  (5, '2026-02-14 10:00:00+00', 1318.48, 1099.00, '{"amazon": 1276.29, "pcComponentes": 1350.12}'),
  (5, '2026-02-15 10:00:00+00', 1311.99, 1104.49, '{"amazon": 1277.88, "pcComponentes": 1335.61}'),
  (5, '2026-02-16 10:00:00+00', 1305.49, 1104.49, '{"amazon": 1262.41, "pcComponentes": 1335.52}'),
  (5, '2026-02-17 10:00:00+00', 1299.00, 1099.00, '{"amazon": 1262.63, "pcComponentes": 1319.78}'),
  (5, '2026-02-18 10:00:00+00', 1292.50, 1093.50, '{"amazon": 1248.56, "pcComponentes": 1320.93}'),
  (5, '2026-02-19 10:00:00+00', 1305.49, 1099.00, '{"amazon": 1270.24, "pcComponentes": 1327.68}'),
  (5, '2026-02-20 10:00:00+00', 1311.99, 1104.49, '{"amazon": 1270.01, "pcComponentes": 1343.48}'),
  (6, '2026-02-06 10:00:00+00', 1559.02, 1328.76, '{"amazon": 1504.45, "pcComponentes": 1593.32}'),
  (6, '2026-02-07 10:00:00+00', 1567.02, 1335.51, '{"amazon": 1524.71, "pcComponentes": 1593.66}'),
  (6, '2026-02-08 10:00:00+00', 1575.01, 1342.25, '{"amazon": 1524.61, "pcComponentes": 1612.81}'),
  (6, '2026-02-09 10:00:00+00', 1583.01, 1349.00, '{"amazon": 1541.85, "pcComponentes": 1611.50}'),
  (6, '2026-02-10 10:00:00+00', 1591.00, 1355.74, '{"amazon": 1538.50, "pcComponentes": 1627.59}'),
  (6, '2026-02-11 10:00:00+00', 1599.00, 1355.74, '{"amazon": 1554.23, "pcComponentes": 1624.58}'),
  (6, '2026-02-12 10:00:00+00', 1606.99, 1349.00, '{"amazon": 1552.35, "pcComponentes": 1642.34}'),
  (6, '2026-02-13 10:00:00+00', 1614.99, 1342.25, '{"amazon": 1571.39, "pcComponentes": 1642.44}'),
  (6, '2026-02-14 10:00:00+00', 1622.98, 1349.00, '{"amazon": 1571.04, "pcComponentes": 1661.93}'),
  (6, '2026-02-15 10:00:00+00', 1614.99, 1355.74, '{"amazon": 1573.00, "pcComponentes": 1644.06}'),
  (6, '2026-02-16 10:00:00+00', 1606.99, 1355.74, '{"amazon": 1553.96, "pcComponentes": 1643.95}'),
  (6, '2026-02-17 10:00:00+00', 1599.00, 1349.00, '{"amazon": 1554.23, "pcComponentes": 1624.58}'),
  (6, '2026-02-18 10:00:00+00', 1591.00, 1342.25, '{"amazon": 1536.91, "pcComponentes": 1626.00}'),
  (6, '2026-02-19 10:00:00+00', 1606.99, 1349.00, '{"amazon": 1563.60, "pcComponentes": 1634.31}'),
  (6, '2026-02-20 10:00:00+00', 1614.99, 1355.74, '{"amazon": 1563.31, "pcComponentes": 1653.75}'),
  (7, '2026-02-06 10:00:00+00', 1071.52, 885.51, '{"amazon": 1034.02, "pcComponentes": 1095.09}'),
  (7, '2026-02-07 10:00:00+00', 1077.02, 890.01, '{"amazon": 1047.94, "pcComponentes": 1095.33}'),
  (7, '2026-02-08 10:00:00+00', 1082.51, 894.50, '{"amazon": 1047.87, "pcComponentes": 1108.49}'),
  (7, '2026-02-09 10:00:00+00', 1088.01, 899.00, '{"amazon": 1059.72, "pcComponentes": 1107.59}'),
  (7, '2026-02-10 10:00:00+00', 1093.50, 903.49, '{"amazon": 1057.41, "pcComponentes": 1118.65}'),
  (7, '2026-02-11 10:00:00+00', 1099.00, 903.49, '{"amazon": 1068.23, "pcComponentes": 1116.58}'),
  (7, '2026-02-12 10:00:00+00', 1104.49, 899.00, '{"amazon": 1066.94, "pcComponentes": 1128.79}'),
  (7, '2026-02-13 10:00:00+00', 1109.99, 894.50, '{"amazon": 1080.02, "pcComponentes": 1128.86}'),
  (7, '2026-02-14 10:00:00+00', 1115.48, 899.00, '{"amazon": 1079.78, "pcComponentes": 1142.25}'),
  (7, '2026-02-15 10:00:00+00', 1109.99, 903.49, '{"amazon": 1081.13, "pcComponentes": 1129.97}'),
  (7, '2026-02-16 10:00:00+00', 1104.49, 903.49, '{"amazon": 1068.04, "pcComponentes": 1129.89}'),
  (7, '2026-02-17 10:00:00+00', 1099.00, 899.00, '{"amazon": 1068.23, "pcComponentes": 1116.58}'),
  (7, '2026-02-18 10:00:00+00', 1093.50, 894.50, '{"amazon": 1056.32, "pcComponentes": 1117.56}'),
  (7, '2026-02-19 10:00:00+00', 1104.49, 899.00, '{"amazon": 1074.67, "pcComponentes": 1123.27}'),
  (7, '2026-02-20 10:00:00+00', 1109.99, 903.49, '{"amazon": 1074.47, "pcComponentes": 1136.63}'),
  (8, '2026-02-06 10:00:00+00', 2144.03, 1772.01, '{"amazon": 2068.99, "pcComponentes": 2191.20}'),
  (8, '2026-02-07 10:00:00+00', 2155.02, 1781.01, '{"amazon": 2096.83, "pcComponentes": 2191.66}'),
  (8, '2026-02-08 10:00:00+00', 2166.01, 1790.00, '{"amazon": 2096.70, "pcComponentes": 2217.99}'),
  (8, '2026-02-09 10:00:00+00', 2177.01, 1799.00, '{"amazon": 2120.41, "pcComponentes": 2216.20}'),
  (8, '2026-02-10 10:00:00+00', 2188.01, 1807.99, '{"amazon": 2115.81, "pcComponentes": 2238.33}'),
  (8, '2026-02-11 10:00:00+00', 2199.00, 1807.99, '{"amazon": 2137.43, "pcComponentes": 2234.18}'),
  (8, '2026-02-12 10:00:00+00', 2209.99, 1799.00, '{"amazon": 2134.85, "pcComponentes": 2258.61}'),
  (8, '2026-02-13 10:00:00+00', 2220.99, 1790.00, '{"amazon": 2161.02, "pcComponentes": 2258.75}'),
  (8, '2026-02-14 10:00:00+00', 2231.98, 1799.00, '{"amazon": 2160.56, "pcComponentes": 2285.55}'),
  (8, '2026-02-15 10:00:00+00', 2220.99, 1807.99, '{"amazon": 2163.24, "pcComponentes": 2260.97}'),
  (8, '2026-02-16 10:00:00+00', 2209.99, 1807.99, '{"amazon": 2137.06, "pcComponentes": 2260.82}'),
  (8, '2026-02-17 10:00:00+00', 2199.00, 1799.00, '{"amazon": 2137.43, "pcComponentes": 2234.18}'),
  (8, '2026-02-18 10:00:00+00', 2188.01, 1790.00, '{"amazon": 2113.62, "pcComponentes": 2236.15}'),
  (8, '2026-02-19 10:00:00+00', 2209.99, 1799.00, '{"amazon": 2150.32, "pcComponentes": 2247.56}'),
  (8, '2026-02-20 10:00:00+00', 2220.99, 1807.99, '{"amazon": 2149.92, "pcComponentes": 2274.29}'),
  (9, '2026-02-06 10:00:00+00', 974.02, 787.01, '{"amazon": 939.93, "pcComponentes": 995.45}'),
  (9, '2026-02-07 10:00:00+00', 979.02, 791.01, '{"amazon": 952.59, "pcComponentes": 995.66}'),
  (9, '2026-02-08 10:00:00+00', 984.01, 795.00, '{"amazon": 952.52, "pcComponentes": 1007.63}'),
  (9, '2026-02-09 10:00:00+00', 989.01, 799.00, '{"amazon": 963.30, "pcComponentes": 1006.81}'),
  (9, '2026-02-10 10:00:00+00', 994.00, 802.99, '{"amazon": 961.20, "pcComponentes": 1016.86}'),
  (9, '2026-02-11 10:00:00+00', 999.00, 802.99, '{"amazon": 971.03, "pcComponentes": 1014.98}'),
  (9, '2026-02-12 10:00:00+00', 1003.99, 799.00, '{"amazon": 969.85, "pcComponentes": 1026.08}'),
  (9, '2026-02-13 10:00:00+00', 1008.99, 795.00, '{"amazon": 981.75, "pcComponentes": 1026.14}'),
  (9, '2026-02-14 10:00:00+00', 1013.98, 799.00, '{"amazon": 981.53, "pcComponentes": 1038.32}'),
  (9, '2026-02-15 10:00:00+00', 1008.99, 802.99, '{"amazon": 982.76, "pcComponentes": 1027.15}'),
  (9, '2026-02-16 10:00:00+00', 1003.99, 802.99, '{"amazon": 970.86, "pcComponentes": 1027.08}'),
  (9, '2026-02-17 10:00:00+00', 999.00, 799.00, '{"amazon": 971.03, "pcComponentes": 1014.98}'),
  (9, '2026-02-18 10:00:00+00', 994.00, 795.00, '{"amazon": 960.20, "pcComponentes": 1015.87}'),
  (9, '2026-02-19 10:00:00+00', 1003.99, 799.00, '{"amazon": 976.88, "pcComponentes": 1021.06}'),
  (9, '2026-02-20 10:00:00+00', 1008.99, 802.99, '{"amazon": 976.70, "pcComponentes": 1033.21}'),
  (10, '2026-02-06 10:00:00+00', 1802.77, 1476.51, '{"amazon": 1739.67, "pcComponentes": 1842.43}'),
  (10, '2026-02-07 10:00:00+00', 1812.02, 1484.01, '{"amazon": 1763.10, "pcComponentes": 1842.82}'),
  (10, '2026-02-08 10:00:00+00', 1821.26, 1491.50, '{"amazon": 1762.98, "pcComponentes": 1864.97}'),
  (10, '2026-02-09 10:00:00+00', 1830.51, 1499.00, '{"amazon": 1782.92, "pcComponentes": 1863.46}'),
  (10, '2026-02-10 10:00:00+00', 1839.75, 1506.49, '{"amazon": 1779.04, "pcComponentes": 1882.06}'),
  (10, '2026-02-11 10:00:00+00', 1849.00, 1506.49, '{"amazon": 1797.23, "pcComponentes": 1878.58}'),
  (10, '2026-02-12 10:00:00+00', 1858.24, 1499.00, '{"amazon": 1795.06, "pcComponentes": 1899.12}'),
  (10, '2026-02-13 10:00:00+00', 1867.49, 1491.50, '{"amazon": 1817.07, "pcComponentes": 1899.24}'),
  (10, '2026-02-14 10:00:00+00', 1876.73, 1499.00, '{"amazon": 1816.67, "pcComponentes": 1921.77}'),
  (10, '2026-02-15 10:00:00+00', 1867.49, 1506.49, '{"amazon": 1818.94, "pcComponentes": 1901.10}'),
  (10, '2026-02-16 10:00:00+00', 1858.24, 1506.49, '{"amazon": 1796.92, "pcComponentes": 1900.98}'),
  (10, '2026-02-17 10:00:00+00', 1849.00, 1499.00, '{"amazon": 1797.23, "pcComponentes": 1878.58}'),
  (10, '2026-02-18 10:00:00+00', 1839.75, 1491.50, '{"amazon": 1777.20, "pcComponentes": 1880.22}'),
  (10, '2026-02-19 10:00:00+00', 1858.24, 1499.00, '{"amazon": 1808.07, "pcComponentes": 1889.83}'),
  (10, '2026-02-20 10:00:00+00', 1867.49, 1506.49, '{"amazon": 1807.73, "pcComponentes": 1912.31}'),
  (11, '2026-02-06 10:00:00+00', 876.52, 737.76, '{"amazon": 845.84, "pcComponentes": 895.80}'),
  (11, '2026-02-07 10:00:00+00', 881.02, 741.51, '{"amazon": 857.23, "pcComponentes": 896.00}'),
  (11, '2026-02-08 10:00:00+00', 885.51, 745.25, '{"amazon": 857.17, "pcComponentes": 906.76}'),
  (11, '2026-02-09 10:00:00+00', 890.01, 749.00, '{"amazon": 866.87, "pcComponentes": 906.03}'),
  (11, '2026-02-10 10:00:00+00', 894.50, 752.74, '{"amazon": 864.98, "pcComponentes": 915.07}'),
  (11, '2026-02-11 10:00:00+00', 899.00, 752.74, '{"amazon": 873.83, "pcComponentes": 913.38}'),
  (11, '2026-02-12 10:00:00+00', 903.49, 749.00, '{"amazon": 872.77, "pcComponentes": 923.37}'),
  (11, '2026-02-13 10:00:00+00', 907.99, 745.25, '{"amazon": 883.47, "pcComponentes": 923.43}'),
  (11, '2026-02-14 10:00:00+00', 912.48, 749.00, '{"amazon": 883.28, "pcComponentes": 934.38}'),
  (11, '2026-02-15 10:00:00+00', 907.99, 752.74, '{"amazon": 884.38, "pcComponentes": 924.33}'),
  (11, '2026-02-16 10:00:00+00', 903.49, 752.74, '{"amazon": 873.67, "pcComponentes": 924.27}'),
  (11, '2026-02-17 10:00:00+00', 899.00, 749.00, '{"amazon": 873.83, "pcComponentes": 913.38}'),
  (11, '2026-02-18 10:00:00+00', 894.50, 745.25, '{"amazon": 864.09, "pcComponentes": 914.18}'),
  (11, '2026-02-19 10:00:00+00', 903.49, 749.00, '{"amazon": 879.10, "pcComponentes": 918.85}'),
  (11, '2026-02-20 10:00:00+00', 907.99, 752.74, '{"amazon": 878.93, "pcComponentes": 929.78}'),
  (12, '2026-02-06 10:00:00+00', 2241.53, 1870.51, '{"amazon": 2163.08, "pcComponentes": 2290.84}'),
  (12, '2026-02-07 10:00:00+00', 2253.02, 1880.01, '{"amazon": 2192.19, "pcComponentes": 2291.32}'),
  (12, '2026-02-08 10:00:00+00', 2264.51, 1889.50, '{"amazon": 2192.05, "pcComponentes": 2318.86}'),
  (12, '2026-02-09 10:00:00+00', 2276.01, 1899.00, '{"amazon": 2216.83, "pcComponentes": 2316.98}'),
  (12, '2026-02-10 10:00:00+00', 2287.51, 1908.49, '{"amazon": 2212.02, "pcComponentes": 2340.12}'),
  (12, '2026-02-11 10:00:00+00', 2299.00, 1908.49, '{"amazon": 2234.63, "pcComponentes": 2335.78}'),
  (12, '2026-02-12 10:00:00+00', 2310.49, 1899.00, '{"amazon": 2231.93, "pcComponentes": 2361.32}'),
  (12, '2026-02-13 10:00:00+00', 2321.99, 1889.50, '{"amazon": 2259.30, "pcComponentes": 2361.46}'),
  (12, '2026-02-14 10:00:00+00', 2333.48, 1899.00, '{"amazon": 2258.81, "pcComponentes": 2389.48}'),
  (12, '2026-02-15 10:00:00+00', 2321.99, 1908.49, '{"amazon": 2261.62, "pcComponentes": 2363.79}'),
  (12, '2026-02-16 10:00:00+00', 2310.49, 1908.49, '{"amazon": 2234.24, "pcComponentes": 2363.63}'),
  (12, '2026-02-17 10:00:00+00', 2299.00, 1899.00, '{"amazon": 2234.63, "pcComponentes": 2335.78}'),
  (12, '2026-02-18 10:00:00+00', 2287.51, 1889.50, '{"amazon": 2209.73, "pcComponentes": 2337.84}'),
  (12, '2026-02-19 10:00:00+00', 2310.49, 1899.00, '{"amazon": 2248.11, "pcComponentes": 2349.77}'),
  (12, '2026-02-20 10:00:00+00', 2321.99, 1908.49, '{"amazon": 2247.69, "pcComponentes": 2377.72}'),
  (13, '2026-02-06 10:00:00+00', 1851.52, 1575.01, '{"amazon": 1786.72, "pcComponentes": 1892.25}'),
  (13, '2026-02-07 10:00:00+00', 1861.02, 1583.01, '{"amazon": 1810.77, "pcComponentes": 1892.66}'),
  (13, '2026-02-08 10:00:00+00', 1870.51, 1591.00, '{"amazon": 1810.65, "pcComponentes": 1915.40}'),
  (13, '2026-02-09 10:00:00+00', 1880.01, 1599.00, '{"amazon": 1831.13, "pcComponentes": 1913.85}'),
  (13, '2026-02-10 10:00:00+00', 1889.50, 1606.99, '{"amazon": 1827.15, "pcComponentes": 1932.96}'),
  (13, '2026-02-11 10:00:00+00', 1899.00, 1606.99, '{"amazon": 1845.83, "pcComponentes": 1929.38}'),
  (13, '2026-02-12 10:00:00+00', 1908.49, 1599.00, '{"amazon": 1843.60, "pcComponentes": 1950.48}'),
  (13, '2026-02-13 10:00:00+00', 1917.99, 1591.00, '{"amazon": 1866.20, "pcComponentes": 1950.60}'),
  (13, '2026-02-14 10:00:00+00', 1927.48, 1599.00, '{"amazon": 1865.80, "pcComponentes": 1973.74}'),
  (13, '2026-02-15 10:00:00+00', 1917.99, 1606.99, '{"amazon": 1868.12, "pcComponentes": 1952.51}'),
  (13, '2026-02-16 10:00:00+00', 1908.49, 1606.99, '{"amazon": 1845.51, "pcComponentes": 1952.39}'),
  (13, '2026-02-17 10:00:00+00', 1899.00, 1599.00, '{"amazon": 1845.83, "pcComponentes": 1929.38}'),
  (13, '2026-02-18 10:00:00+00', 1889.50, 1591.00, '{"amazon": 1825.26, "pcComponentes": 1931.07}'),
  (13, '2026-02-19 10:00:00+00', 1908.49, 1599.00, '{"amazon": 1856.96, "pcComponentes": 1940.93}'),
  (13, '2026-02-20 10:00:00+00', 1917.99, 1606.99, '{"amazon": 1856.61, "pcComponentes": 1964.02}'),
  (14, '2026-02-06 10:00:00+00', 1705.27, 1427.26, '{"amazon": 1645.59, "pcComponentes": 1742.79}'),
  (14, '2026-02-07 10:00:00+00', 1714.02, 1434.51, '{"amazon": 1667.74, "pcComponentes": 1743.16}'),
  (14, '2026-02-08 10:00:00+00', 1722.76, 1441.75, '{"amazon": 1667.63, "pcComponentes": 1764.11}'),
  (14, '2026-02-09 10:00:00+00', 1731.51, 1449.00, '{"amazon": 1686.49, "pcComponentes": 1762.68}'),
  (14, '2026-02-10 10:00:00+00', 1740.25, 1456.24, '{"amazon": 1682.82, "pcComponentes": 1780.28}'),
  (14, '2026-02-11 10:00:00+00', 1749.00, 1456.24, '{"amazon": 1700.03, "pcComponentes": 1776.98}'),
  (14, '2026-02-12 10:00:00+00', 1757.74, 1449.00, '{"amazon": 1697.98, "pcComponentes": 1796.41}'),
  (14, '2026-02-13 10:00:00+00', 1766.49, 1441.75, '{"amazon": 1718.79, "pcComponentes": 1796.52}'),
  (14, '2026-02-14 10:00:00+00', 1775.23, 1449.00, '{"amazon": 1718.42, "pcComponentes": 1817.84}'),
  (14, '2026-02-15 10:00:00+00', 1766.49, 1456.24, '{"amazon": 1720.56, "pcComponentes": 1798.29}'),
  (14, '2026-02-16 10:00:00+00', 1757.74, 1456.24, '{"amazon": 1699.73, "pcComponentes": 1798.17}'),
  (14, '2026-02-17 10:00:00+00', 1749.00, 1449.00, '{"amazon": 1700.03, "pcComponentes": 1776.98}'),
  (14, '2026-02-18 10:00:00+00', 1740.25, 1441.75, '{"amazon": 1681.08, "pcComponentes": 1778.54}'),
  (14, '2026-02-19 10:00:00+00', 1757.74, 1449.00, '{"amazon": 1710.28, "pcComponentes": 1787.62}'),
  (14, '2026-02-20 10:00:00+00', 1766.49, 1456.24, '{"amazon": 1709.96, "pcComponentes": 1808.89}'),
  (15, '2026-02-06 10:00:00+00', 3411.53, 2855.51, '{"amazon": 3292.13, "pcComponentes": 3486.58}'),
  (15, '2026-02-07 10:00:00+00', 3429.02, 2870.01, '{"amazon": 3336.44, "pcComponentes": 3487.31}'),
  (15, '2026-02-08 10:00:00+00', 3446.51, 2884.51, '{"amazon": 3336.22, "pcComponentes": 3529.23}'),
  (15, '2026-02-09 10:00:00+00', 3464.01, 2899.00, '{"amazon": 3373.95, "pcComponentes": 3526.36}'),
  (15, '2026-02-10 10:00:00+00', 3481.51, 2913.49, '{"amazon": 3366.62, "pcComponentes": 3561.58}'),
  (15, '2026-02-11 10:00:00+00', 3499.00, 2913.49, '{"amazon": 3401.03, "pcComponentes": 3554.98}'),
  (15, '2026-02-12 10:00:00+00', 3516.49, 2899.00, '{"amazon": 3396.93, "pcComponentes": 3593.85}'),
  (15, '2026-02-13 10:00:00+00', 3533.99, 2884.51, '{"amazon": 3438.57, "pcComponentes": 3594.07}'),
  (15, '2026-02-14 10:00:00+00', 3551.48, 2899.00, '{"amazon": 3437.83, "pcComponentes": 3636.72}'),
  (15, '2026-02-15 10:00:00+00', 3533.99, 2913.49, '{"amazon": 3442.11, "pcComponentes": 3597.60}'),
  (15, '2026-02-16 10:00:00+00', 3516.49, 2913.49, '{"amazon": 3400.45, "pcComponentes": 3597.37}'),
  (15, '2026-02-17 10:00:00+00', 3499.00, 2899.00, '{"amazon": 3401.03, "pcComponentes": 3554.98}'),
  (15, '2026-02-18 10:00:00+00', 3481.51, 2884.51, '{"amazon": 3363.14, "pcComponentes": 3558.10}'),
  (15, '2026-02-19 10:00:00+00', 3516.49, 2899.00, '{"amazon": 3421.54, "pcComponentes": 3576.27}'),
  (15, '2026-02-20 10:00:00+00', 3533.99, 2913.49, '{"amazon": 3420.90, "pcComponentes": 3618.81}'),
  (16, '2026-02-06 10:00:00+00', 1364.02, 1181.01, '{"amazon": 1316.28, "pcComponentes": 1394.03}'),
  (16, '2026-02-07 10:00:00+00', 1371.02, 1187.01, '{"amazon": 1334.00, "pcComponentes": 1394.33}'),
  (16, '2026-02-08 10:00:00+00', 1378.01, 1193.00, '{"amazon": 1333.91, "pcComponentes": 1411.08}'),
  (16, '2026-02-09 10:00:00+00', 1385.01, 1199.00, '{"amazon": 1349.00, "pcComponentes": 1409.94}'),
  (16, '2026-02-10 10:00:00+00', 1392.00, 1204.99, '{"amazon": 1346.06, "pcComponentes": 1424.02}'),
  (16, '2026-02-11 10:00:00+00', 1399.00, 1204.99, '{"amazon": 1359.83, "pcComponentes": 1421.38}'),
  (16, '2026-02-12 10:00:00+00', 1405.99, 1199.00, '{"amazon": 1358.19, "pcComponentes": 1436.92}'),
  (16, '2026-02-13 10:00:00+00', 1412.99, 1193.00, '{"amazon": 1374.84, "pcComponentes": 1437.01}'),
  (16, '2026-02-14 10:00:00+00', 1419.98, 1199.00, '{"amazon": 1374.54, "pcComponentes": 1454.06}'),
  (16, '2026-02-15 10:00:00+00', 1412.99, 1204.99, '{"amazon": 1376.25, "pcComponentes": 1438.42}'),
  (16, '2026-02-16 10:00:00+00', 1405.99, 1204.99, '{"amazon": 1359.59, "pcComponentes": 1438.33}'),
  (16, '2026-02-17 10:00:00+00', 1399.00, 1199.00, '{"amazon": 1359.83, "pcComponentes": 1421.38}'),
  (16, '2026-02-18 10:00:00+00', 1392.00, 1193.00, '{"amazon": 1344.67, "pcComponentes": 1422.62}'),
  (16, '2026-02-19 10:00:00+00', 1405.99, 1199.00, '{"amazon": 1368.03, "pcComponentes": 1429.89}'),
  (16, '2026-02-20 10:00:00+00', 1412.99, 1204.99, '{"amazon": 1367.77, "pcComponentes": 1446.90}'),
  (17, '2026-02-06 10:00:00+00', 1071.52, 885.51, '{"amazon": 1034.02, "pcComponentes": 1095.09}'),
  (17, '2026-02-07 10:00:00+00', 1077.02, 890.01, '{"amazon": 1047.94, "pcComponentes": 1095.33}'),
  (17, '2026-02-08 10:00:00+00', 1082.51, 894.50, '{"amazon": 1047.87, "pcComponentes": 1108.49}'),
  (17, '2026-02-09 10:00:00+00', 1088.01, 899.00, '{"amazon": 1059.72, "pcComponentes": 1107.59}'),
  (17, '2026-02-10 10:00:00+00', 1093.50, 903.49, '{"amazon": 1057.41, "pcComponentes": 1118.65}'),
  (17, '2026-02-11 10:00:00+00', 1099.00, 903.49, '{"amazon": 1068.23, "pcComponentes": 1116.58}'),
  (17, '2026-02-12 10:00:00+00', 1104.49, 899.00, '{"amazon": 1066.94, "pcComponentes": 1128.79}'),
  (17, '2026-02-13 10:00:00+00', 1109.99, 894.50, '{"amazon": 1080.02, "pcComponentes": 1128.86}'),
  (17, '2026-02-14 10:00:00+00', 1115.48, 899.00, '{"amazon": 1079.78, "pcComponentes": 1142.25}'),
  (17, '2026-02-15 10:00:00+00', 1109.99, 903.49, '{"amazon": 1081.13, "pcComponentes": 1129.97}'),
  (17, '2026-02-16 10:00:00+00', 1104.49, 903.49, '{"amazon": 1068.04, "pcComponentes": 1129.89}'),
  (17, '2026-02-17 10:00:00+00', 1099.00, 899.00, '{"amazon": 1068.23, "pcComponentes": 1116.58}'),
  (17, '2026-02-18 10:00:00+00', 1093.50, 894.50, '{"amazon": 1056.32, "pcComponentes": 1117.56}'),
  (17, '2026-02-19 10:00:00+00', 1104.49, 899.00, '{"amazon": 1074.67, "pcComponentes": 1123.27}'),
  (17, '2026-02-20 10:00:00+00', 1109.99, 903.49, '{"amazon": 1074.47, "pcComponentes": 1136.63}'),
  (18, '2026-02-06 10:00:00+00', 876.52, 737.76, '{"amazon": 845.84, "pcComponentes": 895.80}'),
  (18, '2026-02-07 10:00:00+00', 881.02, 741.51, '{"amazon": 857.23, "pcComponentes": 896.00}'),
  (18, '2026-02-08 10:00:00+00', 885.51, 745.25, '{"amazon": 857.17, "pcComponentes": 906.76}'),
  (18, '2026-02-09 10:00:00+00', 890.01, 749.00, '{"amazon": 866.87, "pcComponentes": 906.03}'),
  (18, '2026-02-10 10:00:00+00', 894.50, 752.74, '{"amazon": 864.98, "pcComponentes": 915.07}'),
  (18, '2026-02-11 10:00:00+00', 899.00, 752.74, '{"amazon": 873.83, "pcComponentes": 913.38}'),
  (18, '2026-02-12 10:00:00+00', 903.49, 749.00, '{"amazon": 872.77, "pcComponentes": 923.37}'),
  (18, '2026-02-13 10:00:00+00', 907.99, 745.25, '{"amazon": 883.47, "pcComponentes": 923.43}'),
  (18, '2026-02-14 10:00:00+00', 912.48, 749.00, '{"amazon": 883.28, "pcComponentes": 934.38}'),
  (18, '2026-02-15 10:00:00+00', 907.99, 752.74, '{"amazon": 884.38, "pcComponentes": 924.33}'),
  (18, '2026-02-16 10:00:00+00', 903.49, 752.74, '{"amazon": 873.67, "pcComponentes": 924.27}'),
  (18, '2026-02-17 10:00:00+00', 899.00, 749.00, '{"amazon": 873.83, "pcComponentes": 913.38}'),
  (18, '2026-02-18 10:00:00+00', 894.50, 745.25, '{"amazon": 864.09, "pcComponentes": 914.18}'),
  (18, '2026-02-19 10:00:00+00', 903.49, 749.00, '{"amazon": 879.10, "pcComponentes": 918.85}'),
  (18, '2026-02-20 10:00:00+00', 907.99, 752.74, '{"amazon": 878.93, "pcComponentes": 929.78}'),
  (19, '2026-02-06 10:00:00+00', 681.52, 540.76, '{"amazon": 657.67, "pcComponentes": 696.51}'),
  (19, '2026-02-07 10:00:00+00', 685.02, 543.51, '{"amazon": 666.52, "pcComponentes": 696.67}'),
  (19, '2026-02-08 10:00:00+00', 688.51, 546.25, '{"amazon": 666.48, "pcComponentes": 705.03}'),
  (19, '2026-02-09 10:00:00+00', 692.01, 549.00, '{"amazon": 674.02, "pcComponentes": 704.47}'),
  (19, '2026-02-10 10:00:00+00', 695.50, 551.74, '{"amazon": 672.55, "pcComponentes": 711.50}'),
  (19, '2026-02-11 10:00:00+00', 699.00, 551.74, '{"amazon": 679.43, "pcComponentes": 710.18}'),
  (19, '2026-02-12 10:00:00+00', 702.49, 549.00, '{"amazon": 678.61, "pcComponentes": 717.94}'),
  (19, '2026-02-13 10:00:00+00', 705.99, 546.25, '{"amazon": 686.93, "pcComponentes": 717.99}'),
  (19, '2026-02-14 10:00:00+00', 709.48, 549.00, '{"amazon": 686.78, "pcComponentes": 726.51}'),
  (19, '2026-02-15 10:00:00+00', 705.99, 551.74, '{"amazon": 687.63, "pcComponentes": 718.70}'),
  (19, '2026-02-16 10:00:00+00', 702.49, 551.74, '{"amazon": 679.31, "pcComponentes": 718.65}'),
  (19, '2026-02-17 10:00:00+00', 699.00, 549.00, '{"amazon": 679.43, "pcComponentes": 710.18}'),
  (19, '2026-02-18 10:00:00+00', 695.50, 546.25, '{"amazon": 671.85, "pcComponentes": 710.80}'),
  (19, '2026-02-19 10:00:00+00', 702.49, 549.00, '{"amazon": 683.52, "pcComponentes": 714.43}'),
  (19, '2026-02-20 10:00:00+00', 705.99, 551.74, '{"amazon": 683.40, "pcComponentes": 722.93}'),
  (20, '2026-02-06 10:00:00+00', 1315.27, 1082.51, '{"amazon": 1269.24, "pcComponentes": 1344.21}'),
  (20, '2026-02-07 10:00:00+00', 1322.02, 1088.01, '{"amazon": 1286.33, "pcComponentes": 1344.49}'),
  (20, '2026-02-08 10:00:00+00', 1328.76, 1093.50, '{"amazon": 1286.24, "pcComponentes": 1360.65}'),
  (20, '2026-02-09 10:00:00+00', 1335.51, 1099.00, '{"amazon": 1300.79, "pcComponentes": 1359.55}'),
  (20, '2026-02-10 10:00:00+00', 1342.25, 1104.49, '{"amazon": 1297.96, "pcComponentes": 1373.12}'),
  (20, '2026-02-11 10:00:00+00', 1349.00, 1104.49, '{"amazon": 1311.23, "pcComponentes": 1370.58}'),
  (20, '2026-02-12 10:00:00+00', 1355.74, 1099.00, '{"amazon": 1309.64, "pcComponentes": 1385.57}'),
  (20, '2026-02-13 10:00:00+00', 1362.49, 1093.50, '{"amazon": 1325.70, "pcComponentes": 1385.65}'),
  (20, '2026-02-14 10:00:00+00', 1369.23, 1099.00, '{"amazon": 1325.41, "pcComponentes": 1402.09}'),
  (20, '2026-02-15 10:00:00+00', 1362.49, 1104.49, '{"amazon": 1327.07, "pcComponentes": 1387.01}'),
  (20, '2026-02-16 10:00:00+00', 1355.74, 1104.49, '{"amazon": 1311.00, "pcComponentes": 1386.92}'),
  (20, '2026-02-17 10:00:00+00', 1349.00, 1099.00, '{"amazon": 1311.23, "pcComponentes": 1370.58}'),
  (20, '2026-02-18 10:00:00+00', 1342.25, 1093.50, '{"amazon": 1296.61, "pcComponentes": 1371.78}'),
  (20, '2026-02-19 10:00:00+00', 1355.74, 1099.00, '{"amazon": 1319.14, "pcComponentes": 1378.79}'),
  (20, '2026-02-20 10:00:00+00', 1362.49, 1104.49, '{"amazon": 1318.89, "pcComponentes": 1395.19}');

-- ============================================================
-- 10. RESET SEQUENCES
-- ============================================================
SELECT setval('brands_id_seq',              (SELECT MAX(id) FROM brands));
SELECT setval('attribute_definitions_id_seq',(SELECT MAX(id) FROM attribute_definitions));
SELECT setval('products_id_seq',            (SELECT MAX(id) FROM products));
SELECT setval('variants_id_seq',            (SELECT MAX(id) FROM variants));
SELECT setval('categories_id_seq',          (SELECT MAX(id) FROM categories));
SELECT setval('suppliers_id_seq',           (SELECT MAX(id) FROM suppliers));
SELECT setval('supplier_offers_id_seq',     (SELECT MAX(id) FROM supplier_offers));
SELECT setval('price_history_id_seq',       (SELECT MAX(id) FROM price_history));
