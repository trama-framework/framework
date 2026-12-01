# One command per task. Everything runs inside the development image (PHP 8.5).
.PHONY: build install assets check format demo down package

PHP = docker compose run --rm
PACKAGE = $(PHP) -w /app/packages/trama php
NODE = $(PHP) node
DEMO = $(PHP) -w /app/demo php

build:
	docker compose build php

install: build assets
	$(PACKAGE) composer install --no-interaction
	$(DEMO) composer install --no-interaction
	$(DEMO) sh -c "test -f .env || cp .env.example .env; grep -q '^APP_KEY=base64' .env || php artisan key:generate"

# The CSS, the JavaScript and the fonts of a panel, built into packages/trama/dist.
# Run it again after changing anything under resources/ or inherited/.
assets:
	$(NODE) sh -c "npm ci --no-audit --no-fund && npm run build"

# Formatting, static analysis and tests of the framework. The tests need "make assets" first.
check:
	$(PACKAGE) composer check

format:
	$(PACKAGE) composer format

# The demo application, on http://127.0.0.1:4320
demo:
	docker compose up demo

down:
	docker compose down

# The package as it is installed with Composer, written into a folder to be
# looked at: make package TO=/tmp/trama-package
# A version is sent to trama-framework/trama by the Release workflow, never by hand.
package: assets
	docker compose run --rm -v $(abspath $(TO)):/package php sh bin/package.sh /package
