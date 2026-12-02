# The development and CI image of Trama: the same PHP on every machine.
ARG PHP_VERSION=8.5
FROM php:${PHP_VERSION}-cli AS php

# intl formats numbers, money and dates for the locale of the panel.
# sockets is what the browser tests talk to the browser through.
# mbstring comes with some PHP images and not with others, so it is added when missing.
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libonig-dev \
    && docker-php-ext-install intl sockets \
    && (php -m | grep -qi '^mbstring$' || docker-php-ext-install mbstring) \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_HOME=/tmp/composer

WORKDIR /app

# The same image with a browser in it, for the tests that open the gallery and
# compare each story with its kept picture. The pictures are only ever taken
# here, so that fonts and smoothing are the same on every machine.
FROM php AS browser

COPY --from=node:24-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-slim /usr/local/lib/node_modules /usr/local/lib/node_modules

# The same version as "playwright" in packages/trama/package.json.
ENV PLAYWRIGHT_BROWSERS_PATH=/opt/playwright

# gd reads the pictures, to count the pixels that changed.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpng-dev \
    && docker-php-ext-install gd \
    && rm -rf /var/lib/apt/lists/*

RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && npx --yes playwright@1.65.2 install --with-deps chromium \
    && rm -rf /var/lib/apt/lists/* /root/.npm
