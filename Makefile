PHP = docker compose run --rm php

.PHONY: up down install test stan cs

up:
	docker compose up -d --build

down:
	docker compose down

install:
	$(PHP) composer install

test:
	$(PHP) bin/phpunit

stan:
	$(PHP) vendor/bin/phpstan analyse --memory-limit=512M

cs:
	$(PHP) vendor/bin/php-cs-fixer fix
