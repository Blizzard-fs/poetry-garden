.DEFAULT_GOAL := test
PHP ?= php
PYTHON ?= python
COMPOSER ?= composer
NPM ?= npm
SMOKE_URL ?= http://127.0.0.1:8765

.PHONY: install test lint feature test-revisions build smoke smoke-url serve
install:
	$(COMPOSER) install --prefer-dist --no-interaction
	$(NPM) ci --no-audit --no-fund

test: lint feature smoke

lint:
	$(COMPOSER) validate --strict --no-check-publish
	$(PHP) vendor/bin/pint --test app bootstrap/app.php bootstrap/providers.php database routes tests

feature:
	$(PHP) artisan test

test-revisions:
	$(PHP) artisan test tests/Feature/PoemRevisionTest.php

build:
	$(NPM) run build

smoke: build
	$(PYTHON) tests/run_smoke.py "$(PHP)"

smoke-url:
	$(PYTHON) tests/smoke.py "$(SMOKE_URL)"

serve:
	$(PHP) artisan serve --host=127.0.0.1 --port=8765
