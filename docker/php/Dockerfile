# The development and CI image of Trama: the same PHP on every machine.
ARG PHP_VERSION=8.5
FROM php:${PHP_VERSION}-cli-alpine

# intl formats numbers, money and dates for the locale of the panel.
# mbstring comes with some PHP images and not with others, so it is added when missing.
RUN apk add --no-cache git unzip icu-libs oniguruma \
    && apk add --no-cache --virtual .build-deps icu-dev oniguruma-dev \
    && docker-php-ext-install intl \
    && (php -m | grep -qi '^mbstring$' || docker-php-ext-install mbstring) \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_HOME=/tmp/composer

WORKDIR /app
