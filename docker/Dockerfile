# Local development image for Nataye LMS: PHP 8.3 with the extensions the
# app needs, Composer and Node. The code is mounted from the host.
FROM php:8.3-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libicu-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
        default-mysql-client fonts-noto-core \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd intl zip bcmath pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

COPY docker/php.ini /usr/local/etc/php/conf.d/nataye.ini
COPY docker/start.sh /usr/local/bin/nataye-start
RUN chmod +x /usr/local/bin/nataye-start

WORKDIR /var/www/html
EXPOSE 8000
CMD ["nataye-start"]
