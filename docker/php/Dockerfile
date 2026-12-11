FROM composer:2 AS vendor
WORKDIR /build
COPY backend/composer.* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs

FROM php:8.4-fpm-alpine AS app
# pdo_pgsql (Postgres), pcntl (queue/reverb), intl (datas e números em pt_AO), zip (exportações), bcmath, opcache e redis.
RUN apk add --no-cache postgresql-dev libzip-dev icu-dev \
 && docker-php-ext-install pdo_pgsql pcntl bcmath zip intl opcache \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS && pecl install redis && docker-php-ext-enable redis && apk del .build
WORKDIR /var/www/html
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY docker/php/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-pool.conf
# O Makefile (make setup / make composer) corre o Composer dentro deste contentor.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY backend/ ./
COPY --from=vendor /build/vendor ./vendor
# O autoload só é gerado aqui porque precisa das pastas modules/ (PSR-4 dos módulos).
# resources/views não existe no repositório (API sem Blade), mas o 'artisan optimize' exige-a.
RUN mkdir -p resources/views \
 && composer dump-autoload --optimize --no-dev --no-scripts \
 && chown -R www-data:www-data storage bootstrap/cache
# Os serviços (php-fpm, queue, scheduler, reverb) correm sem privilégios de root.
USER www-data

# Proxy de produção: Next (interface), PHP-FPM (API) e Reverb (WebSocket).
FROM nginx:stable-alpine AS web-proxy
COPY docker/nginx/prod.conf /etc/nginx/conf.d/default.conf
COPY docker/nginx/security-headers.conf /etc/nginx/snippets/security-headers.conf
