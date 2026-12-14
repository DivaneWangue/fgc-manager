FROM php:8.4-fpm-alpine

RUN apk add --no-cache icu-dev libzip-dev postgresql-dev \
    && docker-php-ext-install bcmath intl opcache pdo_pgsql zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APP_ENV=prod
WORKDIR /var/www/html

# Dépendances d'abord, pour profiter du cache Docker
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --classmap-authoritative --no-dev \
    && php bin/console cache:warmup \
    && mkdir -p var/storage \
    && chown -R www-data:www-data var

EXPOSE 9000
CMD ["php-fpm", "-F"]
