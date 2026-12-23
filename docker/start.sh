#!/bin/sh
set -e

php artisan migrate --force

if [ ! -f storage/.docker-seeded ]; then
    php artisan db:seed --force
    touch storage/.docker-seeded
fi

exec php artisan serve --host=0.0.0.0 --port=8080 --no-reload
