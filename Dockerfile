# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Base: shared by dev and prod
# ---------------------------------------------------------------------------
FROM dunglas/frankenphp:1-php8.5 AS base

WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends curl git unzip \
    && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions \
    @composer \
    apcu \
    intl \
    opcache \
    pdo_mysql \
    zip

ENV COMPOSER_ALLOW_SUPERUSER=1
RUN git config --system --add safe.directory /app

COPY --link frankenphp/conf.d/10-app.ini $PHP_INI_DIR/conf.d/
COPY --link frankenphp/Caddyfile /etc/frankenphp/Caddyfile
COPY --link --chmod=755 frankenphp/docker-entrypoint.sh /usr/local/bin/docker-entrypoint

ENTRYPOINT ["docker-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

# Caddy admin API (only reachable inside the container)
HEALTHCHECK --start-period=60s --interval=10s CMD curl -fs http://localhost:2019/metrics > /dev/null || exit 1

# ---------------------------------------------------------------------------
# Dev: source code is bind-mounted, Xdebug available (off by default)
# ---------------------------------------------------------------------------
FROM base AS dev

ENV APP_ENV=dev

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions xdebug

COPY --link frankenphp/conf.d/20-app.dev.ini $PHP_INI_DIR/conf.d/

# ---------------------------------------------------------------------------
# Prod: code baked into the image, worker mode, no dev dependencies
# ---------------------------------------------------------------------------
FROM base AS prod

ENV APP_ENV=prod
ENV FRANKENPHP_CONFIG="worker ./public/index.php"

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --link frankenphp/conf.d/20-app.prod.ini $PHP_INI_DIR/conf.d/

# Install dependencies first to make use of the layer cache
COPY --link composer.* symfony.* ./
RUN composer install --no-cache --prefer-dist --no-dev --no-autoloader --no-scripts --no-progress

COPY --link . ./
RUN rm -rf frankenphp/ \
    && mkdir -p var/cache var/log \
    && composer dump-autoload --classmap-authoritative --no-dev \
    && composer dump-env prod \
    && composer run-script --no-dev post-install-cmd \
    && php bin/console asset-map:compile \
    && chmod +x bin/console \
    && sync