.PHONY: up down build logs shell migrate migrate-fresh seed reset reload test artisan import import-sync import-dry import-all horizon-status redis-cli pgadmin docs search-index search-reset

up:          ## Arranca los servicios en background
	docker compose up -d

down:        ## Para y elimina contenedores y volúmenes
	docker compose down -v

build:       ## Rebuild de la imagen y arranca
	docker compose build --no-cache && docker compose up -d

logs:        ## Logs en tiempo real del API
	docker compose logs -f api

shell:       ## Bash dentro del contenedor API
	docker compose exec api bash

migrate:     ## Ejecuta migraciones pendientes
	docker compose exec api php artisan migrate

reset:       ## Resetea la BD completa y recarga el seed
	docker compose exec api php artisan migrate:fresh

seed:        ## Carga datos de prueba (seed.sql)
	docker compose exec postgres psql -U pim -d pimcommerce -f /seed.sql

reload:      ## Recarga workers de Octane sin reiniciar el contenedor
	docker compose exec api php artisan octane:reload

test:        ## Ejecuta los tests
	docker compose exec api php artisan test

artisan:     ## Cualquier comando artisan — uso: make artisan cmd="route:list"
	docker compose exec api php artisan $(cmd)

import:      ## Encola importación de un proveedor — uso: make import s=lamee
	docker compose exec api php artisan import:supplier $(s)

import-sync: ## Importa directo sin cola (debug) — uso: make import-sync s=lamee
	docker compose exec api php artisan import:supplier $(s) --sync

import-dry:  ## Stats sin escribir en BD — uso: make import-dry s=lamee
	docker compose exec api php artisan import:supplier $(s) --dry-run

import-all:  ## Encola los proveedores activos
	docker compose exec api php artisan import:supplier --all

horizon-status: ## Estado del worker Horizon
	docker compose exec worker php artisan horizon:status

redis-cli:   ## Consola Redis interactiva
	docker compose exec redis redis-cli

pgadmin:     ## Levanta pgAdmin (solo cuando lo necesites)
	docker compose --profile debug up -d pgadmin

search-index: ## Indexar los productos en Meilisearch
	docker compose exec api php artisan scout:import "Domains\Product\Models\Product"

search-reset: ## Resetear y reindexar Meilisearch (incluye sync de settings)
	docker compose exec api php artisan scout:sync-index-settings
	docker compose exec api php artisan scout:flush "Domains\Product\Models\Product"
	docker compose exec api php artisan scout:import "Domains\Product\Models\Product"

horizon-reset:  ## Resetea Horizon completo (jobs, failed, métricas, logs)
	docker compose exec api php artisan queue:flush
	docker compose exec api php artisan horizon:clear
	docker compose exec api php artisan horizon:terminate
	docker compose exec redis redis-cli FLUSHDB
	docker compose restart worker

recalculate-test: ## Hace un test de recalculate-prices y devuelve los productos que se actualizarian.
	docker compose exec api php artisan pricing:recalculate-auto --dry-run

recalculate-prices: ## Recalcula los precios de los productos basandose en el precio de coste sin tener que hacer importacion desde 0
	docker compose exec api php artisan pricing:recalculate-auto

generate-descriptions-dry: ## Muestra los productos que recibirían descripción IA sin guardar nada
	docker compose exec api php artisan descriptions:generate --dry-run

generate-descriptions: ## Genera descripciones SEO con IA para productos con stock e imagen sin descripción
	docker compose exec api php artisan descriptions:generate

generate-descriptions-titles: ## Genera descripciones SEO + optimiza títulos para productos sin descripción
	docker compose exec api php artisan descriptions:generate --optimize-titles

sanitize-titles-test: ## Ver qué cambiaría sin tocar la BD
	docker compose exec api php artisan titles:sanitize --dry-run

sanitize-titles: ## Limpiar todo
	docker compose exec api php artisan titles:sanitize

fix-broken: ## Arreglar productos que optimizaron mal el titulo como ```html
	docker compose exec api php artisan titles:fix-broken

fix-broken-count: # Ver qué productos están afectados sin tocar nada
	docker compose exec api php artisan titles:fix-broken --dry-run

empty-titles: ## Listar productos con nombre vacío
	docker compose exec api php artisan titles:list-empty

empty-titles-fix: ## Rellenar nombres vacíos con supplier_sku como fallback temporal
	docker compose exec api php artisan titles:list-empty --fix