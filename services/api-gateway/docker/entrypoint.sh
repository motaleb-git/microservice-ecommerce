#!/bin/sh
set -e

if [ -z "$APP_KEY" ]; then
  php artisan key:generate --force --no-interaction
fi

php artisan config:cache --no-interaction

exec php artisan serve --host=0.0.0.0 --port=8000
