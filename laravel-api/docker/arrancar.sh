#!/bin/sh
set -e

export PORT="${PORT:-8000}"
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:$PORT}}"

# Render genera la clave en base64, pero sin el prefijo que espera Laravel.
case "$APP_KEY" in
    "") APP_KEY="$(php artisan key:generate --show)" ;;
    base64:*) ;;
    *) APP_KEY="base64:$APP_KEY" ;;
esac
export APP_KEY

php artisan storage:link --force

if [ "$APP_DEMO" = "true" ]; then
    # La demo vuelve a sus datos de ejemplo cada vez que arranca.
    [ "$DB_CONNECTION" = "sqlite" ] || { echo "La demo solo funciona con SQLite: borra todos los datos al arrancar." >&2; exit 1; }
    touch "$DB_DATABASE"
    php artisan migrate:fresh --seed --force
else
    php artisan migrate --force
fi

php artisan config:cache
php artisan route:cache
chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
