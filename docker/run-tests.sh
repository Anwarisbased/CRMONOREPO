#!/usr/bin/env bash
set -euo pipefail

# Simple helper to build a PHP test container and run PHPUnit inside it.
# Usage: ./docker/run-tests.sh [phpunit-filter]

IMAGE_NAME=cannarewards-php-test
FILTER=${1:-}

echo "Building docker image ${IMAGE_NAME}..."
docker build -t ${IMAGE_NAME} -f docker/php/Dockerfile .

CMD="composer install --no-interaction --prefer-dist --optimize-autoloader && "
# Refresh composer autoload to ensure classmaps are up-to-date after code changes
CMD+="composer dump-autoload -o && "
# Ensure an app key exists (harmless if already set)
CMD+="php artisan key:generate --ansi || true && "
# Ensure sqlite database file exists (some tests may use sqlite)
CMD+="mkdir -p database && touch database/database.sqlite && "
# Run migrations if configured (best-effort)
CMD+="php artisan migrate --force || true && "
# Run phpunit (optionally with filter)
if [ -n "${FILTER}" ]; then
  CMD+="./vendor/bin/phpunit --filter ${FILTER}"
else
  CMD+="./vendor/bin/phpunit"
fi

echo "Running tests inside container..."
docker run --rm -v "$(pwd)":/app -w /app -e COMPOSER_ALLOW_SUPERUSER=1 ${IMAGE_NAME} bash -lc "${CMD}"
