.PHONY: *

# serverVersion avoids connecting to the server to detect the platform before the database exists
TEST_DATABASE_URL_postgres := postgresql://easyadmin:easyadmin@127.0.0.1:15432/easyadmin?serverVersion=17&charset=utf8
TEST_DATABASE_URL_mysql := mysql://root:easyadmin@127.0.0.1:13306/easyadmin?serverVersion=8.4.0&charset=utf8mb4
TEST_DATABASE_URL_mariadb := mysql://root:easyadmin@127.0.0.1:13307/easyadmin?serverVersion=11.4.0-MariaDB&charset=utf8mb4

## —— Help ————————————————————————————————————
help: ## Show help
	@grep -E '(^[a-zA-Z0-9_-]+:.*?##.*$$)|(^##)' Makefile | awk 'BEGIN {FS = ":.*?## "}{printf "\033[32m%-30s\033[0m %s\n", $$1, $$2}' | sed -e 's/\[32m##/[33m/'

## —— Tests ———————————————————————————————————
tests: ## Run tests (optional ARGS, e.g. make tests ARGS="tests/Unit/Field/" or ARGS="--filter=testFoo")
	rm -rf $(shell php -r "echo sys_get_temp_dir();")/com.github.easycorp.easyadmin/tests/var/test/cache/*
	php vendor/bin/phpunit $(ARGS)
tests-parallel: ## Run tests in parallel processes (optional ARGS, e.g. make tests-parallel ARGS="--processes=4")
	php vendor/bin/paratest $(ARGS)
tests-db: ## Run the functional tests on a database server of compose.yaml (DB=postgres|mysql|mariadb, optional ARGS)
	@test -n "$(TEST_DATABASE_URL_$(DB))" || { echo 'Set DB to one of: postgres, mysql, mariadb (e.g. make tests-db DB=postgres)'; exit 1; }
	docker compose up -d --wait $(DB)
	EASYADMIN_TEST_DATABASE_URL='$(TEST_DATABASE_URL_$(DB))' php vendor/bin/phpunit --testsuite Functional $(ARGS)
tests-db-down: ## Stop and remove the database servers started by tests-db
	docker compose down
tests-browser: ## Run the browser tests (optional ARGS, e.g. make tests-browser ARGS="tabs --project=webkit")
	npm ci --prefix tests/Browser --no-audit --no-fund --silent
	cd tests/Browser && npx playwright install chromium webkit
	cd tests/Browser && npx playwright test $(ARGS)
tests-coverage: ## Generate test coverage
	rm -rf $(shell php -r "echo sys_get_temp_dir();")/com.github.easycorp.easyadmin/tests/var/test/cache/*
	XDEBUG_MODE=coverage php vendor/bin/phpunit --coverage-html $(shell php -r "echo sys_get_temp_dir();")/com.github.easycorp.easyadmin/tests/var/test/coverage/
tests-coverage-view-in-browser: ## Open the generated HTML coverage in your default browser
	sensible-browser "file://$(shell php -r "echo sys_get_temp_dir();")/com.github.easycorp.easyadmin/tests/var/test/coverage/index.html"

## —— Linters —————————————————————————————————
linter-cs-fixer: ## Lint PHP code (in dry-run mode, does not edit files)
	docker run --rm -it --pull always -w=/app -v "$(shell pwd)":/app oskarstark/php-cs-fixer-ga:latest --diff -vvv --dry-run --using-cache=no
linter-phpstan: ## Lint PHP code (does not edit files)
	php vendor/bin/phpstan analyse
linter-rector: ## Check PHP code with Rector (in dry-run mode, does not edit files)
	php vendor/bin/rector process --dry-run
linter-docs: ## Lint docs
	docker run --rm -it --pull always -e DOCS_DIR='/docs' -v "$(shell pwd)"/doc:/docs ghcr.io/oskarstark/doctor-rst:1.90.0 --short
linter-twig: ## Lint Twig templates (does not edit files)
	./vendor/bin/twig-cs-fixer lint templates/

## —— Development —————————————————————————————
build: ## Initially build the package before development
	composer update
	yarn install

build-assets: ## Rebuild assets after changes in JS or SCSS
	yarn encore production
	php ./src/Resources/bin/fix-assets-manifest-file.php

screenshots: ## Update the screenshots of the docs (optional only=..., e.g. make screenshots only=form-tabs)
	npm ci --prefix tools/screenshots --no-audit --no-fund --silent
	npx --prefix tools/screenshots playwright install chromium
	node tools/screenshots/screenshots.mjs $(only)

checks-before-pr: linter-cs-fixer linter-phpstan linter-rector linter-docs linter-twig tests ## Runs tests and linters which are also run on PRs

## —— Skill ———————————————————————————————————
skill-api-reference: ## Regenerate skills/easyadmin/references/api.md from src/
	php tests/Unit/Skill/Support/generate-api-reference.php
