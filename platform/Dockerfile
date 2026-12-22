# The container that Vercel builds and runs. This image already has PHP, the FrankenPHP
# web server and the PostgreSQL driver. Only /tmp can be written to while it runs. Settings and passwords are never stored in it.
FROM serversideup/php:8.4-frankenphp

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PORT=8080 \
    PHP_OPCACHE_ENABLE=1 \
    PHP_POST_MAX_SIZE=20M \
    PHP_UPLOAD_MAX_FILE_SIZE=20M \
    SHOW_WELCOME_MESSAGE=false \
    TRUSTED_PROXY=off \
    VIEW_COMPILED_PATH=/tmp/views

WORKDIR /var/www/html

# Installed before the rest, so that changing a page does not download everything again.
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY --chown=www-data:www-data . .
RUN composer dump-autoload --no-dev --optimize
