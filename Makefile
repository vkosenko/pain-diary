# Pain Diary – Developer Commands
# Usage: make <target>   (make help shows all targets)

DOCKER_COMP = docker compose
PHP_CONT    = $(DOCKER_COMP) exec $(if $(CI),-T,) php
CONSOLE     = $(PHP_CONT) bin/console
COMPOSER    = $(PHP_CONT) composer

# Arguments for composer/console, e.g. make console c="cache:clear"
c ?=

.DEFAULT_GOAL := help
.PHONY: help build up start down logs sh composer console migration migrate perms cert fixtures

## —— Help ————————————————————————————————————————————————————————————
help: ## Show this help
	@grep -E '(^[a-zA-Z_-]+:.*?##.*$$)|(^##)' $(MAKEFILE_LIST) \
		| awk 'BEGIN {FS = ":.*?## "}{printf "\033[32m%-15s\033[0m %s\n", $$1, $$2}' \
		| sed -e 's/\[32m##/[33m/'

## —— Docker ——————————————————————————————————————————————————————————
build: ## Build images (pull fresh base images)
	@$(DOCKER_COMP) build --pull

up: ## Start containers in background and wait until healthy
	@$(DOCKER_COMP) up --detach --wait

start: build up ## Build and start

down: ## Stop and remove containers
	@$(DOCKER_COMP) down --remove-orphans

logs: ## Follow container logs
	@$(DOCKER_COMP) logs --tail=100 --follow

sh: ## Shell inside the php container
	@$(PHP_CONT) bash

## —— Composer / Symfony ——————————————————————————————————————————————
composer: ## Run composer, e.g. make composer c="require symfony/orm-pack"
	@$(COMPOSER) $(c)

console: ## Run bin/console, e.g. make console c="cache:clear"
	@$(CONSOLE) $(c)

## —— Database ————————————————————————————————————————————————————————
migration: ## Generate a migration from entity changes
	@$(CONSOLE) doctrine:migrations:diff

migrate: ## Run pending migrations
	@$(CONSOLE) doctrine:migrations:migrate --no-interaction

fixtures: ## Load demo data (purges the database!)
	@$(CONSOLE) doctrine:fixtures:load --no-interaction

## —— Helpers —————————————————————————————————————————————————————————
perms: ## Give files created inside the container back to the host user
	@$(DOCKER_COMP) run --rm --no-deps --entrypoint "" php chown -R $(shell id -u):$(shell id -g) .

cert: ## Export local Caddy root CA (import into Windows trust store, do not commit)
	@$(DOCKER_COMP) cp php:/data/caddy/pki/authorities/local/root.crt ./caddy-root.crt
	@echo "-> caddy-root.crt exported. Import into 'Trusted Root Certification Authorities'."

## —— Tests ———————————————————————————————————————————————————————————
test: ## Run the test suite, e.g. make test c="--filter=EntryTest"
	@$(CONSOLE) doctrine:database:create --env=test --if-not-exists --no-interaction
	@$(CONSOLE) doctrine:migrations:migrate --env=test --no-interaction --allow-no-migration
	@$(PHP_CONT) bin/phpunit $(c)

stan: ## Run static analysis (PHPStan)
	@$(PHP_CONT) vendor/bin/phpstan analyse --memory-limit=512M