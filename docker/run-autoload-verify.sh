#!/usr/bin/env bash
set -euo pipefail

# Build the PHP test image (reuses docker/php/Dockerfile)
IMAGE_NAME=cannarewards-php-test

echo "Building PHP test image (${IMAGE_NAME})..."
docker build -t ${IMAGE_NAME} -f docker/php/Dockerfile .

# Run composer dump-autoload inside container and then grep for removed classes
echo "Running composer dump-autoload inside container..."
docker run --rm -v "$(pwd)":/app -w /app -e COMPOSER_ALLOW_SUPERUSER=1 ${IMAGE_NAME} bash -lc "composer dump-autoload -o"

echo "Verifying no remaining references to removed CQRS classes..."
# Search the repo for the class names
MISSING=$(docker run --rm -v "$(pwd)":/app -w /app ${IMAGE_NAME} bash -lc "grep -R --exclude-dir=vendor -n \"RegisterWithTokenCommand\|RegisterWithTokenCommandHandler\|LoginUserCommand\" . || true")

if [ -z "$MISSING" ]; then
  echo "No references found. Autoload refreshed and verification passed."
  exit 0
else
  echo "Found references (these may be in generated artifacts):"
  echo "$MISSING"
  exit 2
fi
