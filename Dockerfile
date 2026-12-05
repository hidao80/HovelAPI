# syntax=docker/dockerfile:1

# Base stage: FrankenPHP (Caddy + PHP) serving public/ on :8080 as a non-root user
FROM dunglas/frankenphp:1-php8.5-alpine AS base
WORKDIR /app

# Listen on a non-privileged port over plain HTTP (disables automatic HTTPS)
ENV SERVER_NAME=":8080"

# Create a non-root user that can write Caddy's data and config directories
RUN addgroup -g 1001 -S appuser && \
    adduser -u 1001 -S appuser -G appuser && \
    chown -R appuser:appuser /app /data/caddy /config/caddy

EXPOSE 8080

# Development stage: Composer and dev dependencies for running tests in the container
FROM base AS dev
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY --chown=appuser:appuser composer.json composer.lock ./
USER appuser
RUN composer install --no-interaction --no-progress --prefer-dist
COPY --chown=appuser:appuser . .

# Production stage: only the files needed at runtime (vendor/ is not used at runtime)
FROM base AS prod
# Disable the default test:test account (HOVELAPI_AUTH_USER and HOVELAPI_AUTH_PASSWORD_HASH are required)
ENV HOVELAPI_ENV=production
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --chown=appuser:appuser app ./app
COPY --chown=appuser:appuser config ./config
COPY --chown=appuser:appuser public ./public
COPY --chown=appuser:appuser routes ./routes
USER appuser
