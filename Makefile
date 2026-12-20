export UID := $(shell id -u)
export GID := $(shell id -g)

DC       := docker compose
APP      := $(DC) exec -u www-data app
NODE     := $(DC) run --rm --no-deps node

.DEFAULT_GOAL := help
.PHONY: help build up down restart ps logs shell laravel install composer artisan npm \
        migrate fresh test coverage mutate stan pint lint vitest vitest-coverage browser

help: ## Lista os comandos
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

## --- Containers ---
build: ## Builda as imagens
	$(DC) build

up: ## Sobe o ambiente
	$(DC) up -d

down: ## Derruba o ambiente
	$(DC) down

restart: down up ## Reinicia o ambiente

ps: ## Status dos containers
	$(DC) ps

logs: ## Logs (make logs s=app)
	$(DC) logs -f $(s)

shell: ## Shell no container app
	$(APP) bash

## --- Projeto ---
laravel: ## Cria o projeto Laravel 13 na raiz (só uma vez; não sobrescreve arquivos existentes)
	$(DC) run --rm --no-deps -u www-data app sh -c '\
		composer create-project laravel/laravel /tmp/laravel "^13.0" --no-interaction \
		&& cp -rn /tmp/laravel/. /var/www/html/ \
		&& rm -rf /tmp/laravel'

install: ## Instala dependências PHP e JS
	$(APP) composer install
	$(NODE) npm install

composer: ## Composer (make composer c="require foo/bar")
	$(APP) composer $(c)

artisan: ## Artisan (make artisan c="migrate:status")
	$(APP) php artisan $(c)

npm: ## npm (make npm c="run build")
	$(NODE) npm $(c)

migrate: ## Roda as migrations
	$(APP) php artisan migrate

fresh: ## Recria o banco com seeders
	$(APP) php artisan migrate:fresh --seed

## --- Qualidade ---
test: ## Testes Pest (make test c="--filter=Post")
	$(APP) ./vendor/bin/pest $(c)

coverage: ## Testes com cobertura mínima de 90%
	$(APP) ./vendor/bin/pest --coverage --min=90

mutate: ## Mutation testing (make mutate c="--class=App\\Models\\User")
	$(APP) ./vendor/bin/pest --mutate --everything --covered-only --parallel $(c)

stan: ## Larastan
	$(APP) ./vendor/bin/phpstan analyse --memory-limit=1G

pint: ## Formata o código
	$(APP) ./vendor/bin/pint

lint: ## Verifica formatação + análise estática
	$(APP) ./vendor/bin/pint --test
	$(APP) ./vendor/bin/phpstan analyse --memory-limit=1G

vitest: ## Testes JS (make vitest c="--watch")
	$(NODE) npm run test -- $(c)

vitest-coverage: ## Testes JS com cobertura mínima de 90%
	$(NODE) npm run test:coverage

browser: ## Browser tests (Pest + Playwright) — make browser c="--filter=Home"; usam o build: rode `make npm c="run build"` após mudar CSS/JS
	$(APP) ./vendor/bin/pest tests/Browser $(c)
