.PHONY: up down build logs shell migrate migrate-fresh reset reload test artisan

up:
	docker compose up -d

down:
	docker compose down -v

build:
	docker compose build && docker compose up -d

logs:
	docker compose logs -f api

shell:
	docker compose exec api bash

migrate:
	docker compose exec api php artisan migrate

migrate-fresh:
	docker compose exec api php artisan migrate:fresh

reset:
	docker compose down -v && docker compose up -d

reload:
	docker compose exec api php artisan octane:reload

test:
	docker compose exec api php artisan test

artisan:
	docker compose exec api php artisan $(cmd)
