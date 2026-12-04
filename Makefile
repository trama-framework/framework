# One command per task. Everything runs inside the development image (PHP 8.5).
.PHONY: build install assets check format bench upstream icons browser screenshots demo down package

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

# Measures how long a table and a form take to draw and how much HTML they
# are, against a budget, and writes packages/trama/tests/Bench/results.md.
bench:
	$(PACKAGE) composer bench

# Says which inherited files changed in Filament since they were last read,
# and the security advisories published since. It fails when there is
# something to read. The tag read up to is in packages/trama/inherited/reviewed-up-to.
upstream:
	$(PACKAGE) php bin/upstream.php

# Writes the Icon enum again from the icons of Heroicons that are installed.
# Run it after the version of blade-ui-kit/blade-heroicons changes. The enum is never edited by hand.
icons:
	$(PACKAGE) php bin/icons.php

# Opens every story of the gallery in a browser and compares it with its kept
# picture, in light and in dark. It runs in an image of its own, with the browser.
browser:
	docker compose run --rm browser composer test:browser

# Takes the pictures again, after a look was changed on purpose. The new
# pictures show in the commit, next to the change that caused them.
screenshots:
	docker compose run --rm -e TAKE_PICTURES=1 browser composer test:browser

# The demo application, on http://127.0.0.1:4320, and the API it talks to, on http://127.0.0.1:4324
demo:
	docker compose up demo

down:
	docker compose down

# The package as it is installed with Composer, written into a folder to be
# looked at: make package TO=/tmp/trama-package
# A version is sent to trama-framework/trama by the Release workflow, never by hand.
package: assets
	docker compose run --rm -v $(abspath $(TO)):/package php sh bin/package.sh /package
