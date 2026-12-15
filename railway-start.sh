#!/usr/bin/env bash
set -euo pipefail

if [[ "${RAILWAY_VOLUME_MOUNT_PATH:-}" != "/app/storage/app" ]]; then
    echo "Koppel één permanent volume aan /app/storage/app." >&2
    exit 1
fi

: "${APP_KEY:?Stel een vaste APP_KEY in}"
: "${TRUSTED_PROXIES:?Stel de vertrouwde proxyadressen in}"
[[ "${APP_URL:-}" == https://* ]] || { echo "Stel APP_URL in met https." >&2; exit 1; }
export APP_ENV=production APP_DEBUG=false APP_LOCALE=nl SESSION_SECURE_COOKIE=true SESSION_ENCRYPT=true
export DB_CONNECTION=sqlite DB_DATABASE=/app/storage/app/private/database.sqlite
mkdir -p storage/app/public storage/app/private
chmod 700 storage/app/private
if [[ ! -e "$DB_DATABASE" ]]; then
    (umask 077 && touch "$DB_DATABASE")
fi
php artisan migrate --force --seed --no-interaction
[[ -L public/storage ]] || php artisan storage:link --no-interaction
test -e public/build/manifest.json
php artisan optimize --no-interaction

php artisan schedule:work --no-interaction &
scheduler=$!
docker-php-entrypoint --config /Caddyfile --adapter caddyfile &
web=$!
trap 'kill -TERM "$scheduler" "$web" 2>/dev/null || true' EXIT
trap 'exit 0' TERM INT
wait -n "$scheduler" "$web"
exit 1
