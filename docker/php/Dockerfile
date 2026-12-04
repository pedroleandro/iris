FROM php:8.3-fpm-alpine

RUN apk add --no-cache icu-dev \
    && docker-php-ext-install pdo_mysql intl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV TZ=America/Fortaleza
WORKDIR /var/www/html