FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-dev --no-scripts

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY public ./public
COPY vite.config.js ./
RUN npm run build

FROM php:8.3-fpm-alpine AS app
WORKDIR /var/www

RUN apk add --no-cache bash mysql-client nginx supervisor wget icu-dev oniguruma-dev libzip-dev \
    && docker-php-ext-install pdo pdo_mysql mbstring intl zip pcntl

# Все pool-файлы: FPM слушает только localhost (Nginx в том же контейнере)
RUN set -eux; \
    for f in /usr/local/etc/php-fpm.d/*.conf; do \
      [ -f "$$f" ] || continue; \
      grep -q '^listen[[:space:]]*=' "$$f" 2>/dev/null && sed -i 's/^listen[[:space:]]*=.*/listen = 127.0.0.1:9000/' "$$f" || true; \
    done

COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/supervisor/supervisord.conf /etc/supervisord.conf
COPY docker/php/wait-php-fpm.sh /usr/local/bin/wait-php-fpm.sh
RUN sed -i 's/\r$//' /usr/local/bin/wait-php-fpm.sh \
    && chmod +x /usr/local/bin/wait-php-fpm.sh \
    && mkdir -p /var/www/public \
    && mkdir -p /var/lib/nginx/tmp/client_body /var/log/nginx /run/nginx \
    && nginx -t

COPY . /var/www
COPY --from=vendor /app/vendor /var/www/vendor
COPY --from=assets /app/public/build /var/www/public/build
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh

ENV APP_KEY=base64:dGhpc2lzYXBvbmZvc2hvbHZlZGJ1aWxkb25seWludGVybWVkaWF0ZQ==

RUN rm -f bootstrap/cache/packages.php bootstrap/cache/services.php \
    && php artisan package:discover --ansi --no-interaction

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/bin/sh", "-c", "exec supervisord -n -c /etc/supervisord.conf"]
