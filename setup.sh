#!/usr/bin/env bash

# From a fresh clone to a running, migrated and seeded app. Needs only Docker.
# Safe to run again.

set -euo pipefail
cd "$(dirname "$0")"

if ! docker info > /dev/null 2>&1; then
    echo "Docker is not running, or you do not have permission to use it." >&2
    exit 1
fi

if ! docker compose version > /dev/null 2>&1; then
    echo "Docker Compose v2 is required." >&2
    exit 1
fi

if [ ! -f .env ]; then
    cp .env.example .env
fi

# Sail and its Dockerfile live in vendor/, so the first install needs a plain Composer image.
# Its PHP version can differ from ours, so platform checks and scripts wait for the install below.
if [ ! -f vendor/bin/sail ]; then
    docker run --rm \
        --user "$(id -u):$(id -g)" \
        --env COMPOSER_HOME=/tmp/composer \
        --volume "$(pwd):/app" \
        composer:2 install --ignore-platform-reqs --no-scripts --no-interaction
fi

# The queue and scheduler reuse the app image, so build it before anything starts.
./vendor/bin/sail build laravel.test
./vendor/bin/sail up -d

./vendor/bin/sail composer install --no-interaction

if ! grep -q '^APP_KEY=.' .env; then
    ./vendor/bin/sail artisan key:generate
fi

./vendor/bin/sail artisan migrate --seed --force

# Without this, the worker could wait up to a minute for Docker's next restart attempt.
./vendor/bin/sail restart queue scheduler

echo
echo "The app is running at $(grep '^APP_URL=' .env | cut -d= -f2-)"
