#!/bin/sh
set -e

key_file=storage/docker-app.key

if [ ! -s "$key_file" ]; then
    php artisan key:generate --show --no-ansi > "$key_file"
fi

sed -i "s|^APP_KEY=.*|APP_KEY=$(cat "$key_file")|" .env

exec "$@"
