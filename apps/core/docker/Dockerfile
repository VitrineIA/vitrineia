# syntax=docker/dockerfile:1.7
FROM php:8.4-cli-bookworm AS base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions swoole pdo_pgsql intl zip opcache pcntl \
 && apt-get update && apt-get install -y --no-install-recommends git unzip \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/core
ENV APP_RUNTIME=Runtime\\Swoole\\Runtime

# ---- dev: código montado por volume ----
FROM base AS dev
RUN install-php-extensions xdebug && rm -f /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
COPY docker/php/dev.ini /usr/local/etc/php/conf.d/zz-dev.ini
EXPOSE 8000
CMD ["php", "public/index.php"]

# ---- prod: imagem imutável ----
FROM base AS prod
ENV APP_ENV=prod APP_DEBUG=0
COPY docker/php/prod.ini /usr/local/etc/php/conf.d/zz-prod.ini
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress
COPY . .
RUN composer dump-autoload --classmap-authoritative --no-dev \
 && php bin/console cache:warmup
EXPOSE 8000
CMD ["php", "public/index.php"]
