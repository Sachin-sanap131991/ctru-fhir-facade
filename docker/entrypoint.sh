#!/bin/sh
# Prepares config and the SQLite database, then runs the given command.
set -e

[ -f .env ] || cp .env.example .env

# `artisan serve` starts the web server without the container's environment,
# so copy the compose settings into .env where every process can see them.
for name in APP_URL DB_CONNECTION DB_DATABASE; do
    value=$(printenv "$name" || true)
    [ -n "$value" ] || continue
    sed -i "/^#* *$name=/d" .env
    echo "$name=$value" >> .env
done
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force --no-interaction

mkdir -p "$(dirname "$DB_DATABASE")"
touch "$DB_DATABASE"

# Both steps are idempotent: restarts keep the audit trail intact.
php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction

exec "$@"
