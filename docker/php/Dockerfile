FROM php:8.3-fpm-alpine

RUN apk add --no-cache icu-dev poppler-utils \
    && docker-php-ext-install pdo_mysql intl

COPY uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV TZ=America/Fortaleza
WORKDIR /var/www/html