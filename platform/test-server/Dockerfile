# PHP and a web server in one image. Passwords are never stored in it.
FROM serversideup/php:8.4-frankenphp

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY --chown=www-data:www-data . .
RUN composer dump-autoload --no-dev --optimize
