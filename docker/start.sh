#!/bin/sh
set -e

php artisan migrate --force

if [ ! -f storage/.docker-seeded ]; then
    php artisan db:seed --force
    touch storage/.docker-seeded
fi

exec apache2-foreground
