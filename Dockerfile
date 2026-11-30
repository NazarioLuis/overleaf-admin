FROM php:8.3-apache-bookworm AS php-base
ARG MONGODB_EXTENSION_VERSION=2.5.8
RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libsqlite3-dev libonig-dev libxml2-dev libssl-dev pkg-config unzip curl openssh-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath intl mbstring pdo_sqlite zip gd opcache \
    && pecl install mongodb-${MONGODB_EXTENSION_VERSION} && docker-php-ext-enable mongodb \
    && a2enmod rewrite headers remoteip \
    && rm -rf /var/lib/apt/lists/* /tmp/pear
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html

FROM php-base AS dependencies
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY app app
COPY database database
RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts

FROM node:22-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY resources resources
COPY vite.config.js ./
# Tailwind scans pagination templates supplied by PHP dependencies.
COPY --from=dependencies /var/www/html/vendor vendor
RUN npm run build

FROM php-base AS production
ENV APP_ENV=production APP_DEBUG=false
COPY . .
COPY --from=dependencies /var/www/html/vendor vendor
COPY --from=frontend /app/public/build public/build
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/manager.ini
COPY docker/entrypoint.sh /usr/local/bin/manager-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/manager-entrypoint \
    && chmod +x /usr/local/bin/manager-entrypoint \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD curl -fsS http://127.0.0.1/up || exit 1
EXPOSE 80
ENTRYPOINT ["manager-entrypoint"]
CMD ["apache2-foreground"]
