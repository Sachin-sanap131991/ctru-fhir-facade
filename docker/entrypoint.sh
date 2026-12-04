#!/bin/sh
# Prepares config and the SQLite database, then runs the given command.
set -e

[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force --no-interaction

mkdir -p "$(dirname "$DB_DATABASE")"
touch "$DB_DATABASE"

# Both steps are idempotent: restarts keep the audit trail intact.
php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction

exec "$@"
