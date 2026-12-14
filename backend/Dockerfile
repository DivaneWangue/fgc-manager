FROM php:8.4-fpm-alpine

RUN apk add --no-cache icu-dev libzip-dev postgresql-dev \
    && docker-php-ext-install bcmath intl opcache pdo_pgsql zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .

EXPOSE 9000
CMD ["php-fpm", "-F"]
