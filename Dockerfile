# syntax=docker/dockerfile:1

FROM php:8.3-cli-alpine

# PDO drivers for SQLite (default) and MySQL (optional).
RUN docker-php-ext-install pdo pdo_mysql \
    && apk add --no-cache --virtual .build-deps sqlite-dev \
    && docker-php-ext-install pdo_sqlite \
    && apk del .build-deps

# Composer.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Install dependencies first to leverage Docker layer caching.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader --no-scripts

# Application source.
COPY . .

# Runtime data directory (SQLite file, DI cache).
RUN mkdir -p storage/cache storage/logs && chmod -R 0777 storage

ENV APP_ENV=production \
    APP_DEBUG=false \
    DB_DRIVER=sqlite \
    DB_SQLITE_PATH=storage/database.sqlite

EXPOSE 8080

# PHP's built-in server is enough for this take-home; the router file forwards
# non-existent paths (e.g. /api/...) to public/index.php.
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "public/router.php"]
