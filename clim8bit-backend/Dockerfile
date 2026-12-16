# syntax=docker/dockerfile:1

# Stage 1: compile the React frontend
FROM node:24-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js tsconfig.json tailwind.config.js ./
COPY resources ./resources
RUN npm run build

# Stage 2: the PHP runtime shared by the next two stages
FROM php:8.3-apache AS runtime
RUN docker-php-ext-install pdo_mysql opcache \
    && a2enmod rewrite \
    && sed -i 's#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n</Directory>\nServerName localhost\n' \
        > /etc/apache2/conf-enabled/clim8bit.conf \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /var/www/html

# Stage 3: install PHP packages, without development tools
FROM runtime AS packages
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --optimize

# Stage 4: the final image, holding only what is needed to run
FROM runtime
COPY --from=packages /var/www/html ./
COPY --from=frontend /app/public/build ./public/build
COPY docker/entrypoint.sh /usr/local/bin/clim8bit-entrypoint
RUN chmod +x /usr/local/bin/clim8bit-entrypoint \
    && mkdir -p storage/app storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && php artisan package:discover \
    && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 80
HEALTHCHECK --interval=15s --timeout=5s --start-period=40s CMD curl -fsS http://localhost/up > /dev/null || exit 1
ENTRYPOINT ["clim8bit-entrypoint"]
CMD ["apache2-foreground"]
