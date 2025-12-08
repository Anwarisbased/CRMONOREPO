#!/usr/bin/env bash
set -euo pipefail

# Run tests with MySQL using Docker Compose
# Usage: ./docker/run-tests-mysql.sh [phpunit-filter]

FILTER=${1:-}

echo "Starting MySQL test environment..."
docker-compose -f docker-compose.test.yml up -d mysql-test

echo "Waiting for MySQL to be healthy..."
docker-compose -f docker-compose.test.yml up -d --wait mysql-test

echo "Running tests..."
if [ -n "${FILTER}" ]; then
  docker-compose -f docker-compose.test.yml run --rm php-test bash -c "\
    export COMPOSER_ALLOW_SUPERUSER=1 && \
    git config --global --add safe.directory /app && \
    composer install --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-reqs || true && \
    composer dump-autoload -o && \
    php artisan key:generate --ansi && \
    php artisan migrate:fresh --force && \
    ./vendor/bin/phpunit --filter ${FILTER}"
else
  docker-compose -f docker-compose.test.yml run --rm php-test bash -c "\
    export COMPOSER_ALLOW_SUPERUSER=1 && \
    git config --global --add safe.directory /app && \
    composer install --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-reqs || true && \
    composer dump-autoload -o && \
    php artisan key:generate --ansi && \
    php artisan migrate:fresh --force && \
    ./vendor/bin/phpunit"
fi

EXIT_CODE=$?

echo "Cleaning up..."
docker-compose -f docker-compose.test.yml down -v

exit $EXIT_CODE
