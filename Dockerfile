FROM node:24-alpine AS assets
WORKDIR /app
RUN apk upgrade --no-cache
COPY package.json pnpm-lock.yaml .npmrc ./
RUN corepack enable && pnpm install --frozen-lockfile
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
COPY public ./public
RUN pnpm run build

FROM php:8.4-cli-alpine
WORKDIR /var/www/html

RUN apk upgrade --no-cache \
    && apk add --no-cache freetype libjpeg-turbo libpng libwebp libzip \
    && apk add --no-cache --virtual .build $PHPIZE_DEPS freetype-dev libjpeg-turbo-dev libpng-dev libwebp-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd pcntl pdo_mysql zip \
    && apk del .build

COPY docker/php.ini /usr/local/etc/php/conf.d/kejapad.ini
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN chown www-data:www-data /var/www/html
USER www-data

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --no-scripts --no-autoloader \
    && composer clear-cache \
    && find vendor -mindepth 3 \( -name composer.lock -o -name .github \) -prune -exec rm -rf {} +

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data docker/app.env .env
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
RUN composer dump-autoload --no-interaction && php artisan storage:link

EXPOSE 8080
ENTRYPOINT ["sh", "docker/entrypoint.sh"]
CMD ["sh", "docker/start.sh"]
