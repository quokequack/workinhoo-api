#!/bin/sh
set -e

if [ ! -f "vendor/autoload.php" ]; then
    echo "[entrypoint] Installing Composer dependencies..."
    composer install --no-interaction --prefer-dist
fi

is_server_command() {
    [ "${1:-}" = "php" ] && [ "${2:-}" = "artisan" ] && [ "${3:-}" = "serve" ]
}

if [ ! -f ".env" ] && [ -f ".env.example" ]; then
    cp .env.example .env
fi

if is_server_command "$@"; then
    app_key="$(sed -n 's/^APP_KEY=//p' .env | head -n 1 | tr -d '[:space:]')"

    case "$app_key" in
        ""|\"\"|\'\')
            echo "[entrypoint] Generating application key..."
            php artisan key:generate --force
            ;;
    esac

    echo "[entrypoint] Running migrations..."
    php artisan migrate --force

    echo "[entrypoint] Optimizing..."
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

echo "[entrypoint] Ready."

exec "$@"
