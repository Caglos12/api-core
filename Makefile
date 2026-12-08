# Atajos para Docker (desarrollo). Uso: make <tarea>
#   make artisan cmd="migrate:status"
#   make composer cmd="require vendor/paquete"

DC       := docker compose
DC_PROD  := docker compose -f compose.prod.yaml
APP      := $(DC) exec app
export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

.DEFAULT_GOAL := help
.PHONY: help setup build up down restart ps logs sh artisan composer migrate fresh seed test \
        queue-restart docs-export tinker prod-build prod-up prod-down prod-logs

help: ## Muestra esta ayuda
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-15s\033[0m %s\n", $$1, $$2}'

setup: ## Primera vez: construye, levanta, genera APP_KEY, migra y siembra
	@test -f .env || cp .env.example .env
	$(DC) up -d --build
	$(APP) php artisan key:generate --ansi
	$(APP) php artisan migrate:fresh --seed --force
	$(DC) restart worker scheduler

build: ## Reconstruye las imágenes
	$(DC) build

up: ## Levanta el entorno
	$(DC) up -d

down: ## Detiene el entorno (conserva datos)
	$(DC) down

restart: ## Reinicia los contenedores
	$(DC) restart

ps: ## Estado de los contenedores
	$(DC) ps

logs: ## Logs en vivo (make logs s=worker)
	$(DC) logs -f $(s)

sh: ## Shell dentro del contenedor app
	$(APP) sh

artisan: ## php artisan $(cmd)
	$(APP) php artisan $(cmd)

composer: ## composer $(cmd)
	$(APP) composer $(cmd)

tinker: ## php artisan tinker
	$(APP) php artisan tinker

migrate: ## Ejecuta migraciones pendientes
	$(APP) php artisan migrate

fresh: ## Borra la BD, migra y siembra
	$(APP) php artisan migrate:fresh --seed

seed: ## Ejecuta los seeders
	$(APP) php artisan db:seed

test: ## Corre la suite de Pest
	$(APP) php artisan test

queue-restart: ## Reinicia el worker (tras cambiar código)
	$(DC) restart worker

docs-export: ## Exporta el OpenAPI a api.json
	$(APP) php artisan scramble:export

prod-build: ## Construye imágenes de producción
	$(DC_PROD) build

prod-up: ## Levanta producción
	$(DC_PROD) up -d

prod-down: ## Detiene producción
	$(DC_PROD) down

prod-logs: ## Logs de producción
	$(DC_PROD) logs -f $(s)
