.PHONY: up down logs setup seed smoke test lint backup tools

up:            ## Start WordPress + MariaDB + Mailpit
	docker compose up -d
tools:         ## Start optional tools (phpMyAdmin)
	docker compose --profile tools up -d
down:          ## Stop containers (volumes preserved)
	docker compose down
logs:
	docker compose logs -f wordpress
setup:         ## First-time WordPress install + theme/plugin activation + demo content
	bash infrastructure/scripts/setup.sh
seed:
	docker compose run --rm wpcli wp eval-file /scripts/seed-demo.php
smoke:         ## Integration smoke test inside WordPress
	docker compose run --rm wpcli wp eval-file /scripts/smoke-test.php
test:          ## Unit tests (requires host PHP 8.2 + composer, or use composer container)
	cd plugins/tourism-core && composer install --no-interaction && composer test
lint:
	cd plugins/tourism-core && composer phpcs && composer phpstan
backup:
	bash infrastructure/scripts/backup.sh
