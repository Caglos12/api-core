# syntax=docker/dockerfile:1.7
#
# Imagen multi-stage de la API
#   development → PHP-FPM + Composer (+ Xdebug opcional), el código se monta como volumen
#   production  → código + vendor sin dependencias de desarrollo, OPcache sin validación
#   nginx       → Nginx con /public de la imagen de producción
#
#   docker build --target production -t api-core/app .
#   docker build --target nginx      -t api-core/nginx .
#
# Los healthchecks se definen en compose (la misma imagen corre app, worker y scheduler).

ARG PHP_VERSION=8.4
ARG NGINX_VERSION=1.29

############################################
# base: PHP-FPM + extensiones comunes
############################################
FROM php:${PHP_VERSION}-fpm-alpine AS base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions \
        bcmath \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_mysql \
        redis \
        zip \
    && apk add --no-cache fcgi tzdata

ENV TZ=America/Mexico_City

WORKDIR /var/www/html

COPY docker/php/conf.d/app.ini           $PHP_INI_DIR/conf.d/zz-app.ini
COPY docker/php/php-fpm.d/zz-www.conf    /usr/local/etc/php-fpm.d/zz-www.conf
COPY --chmod=755 docker/php/entrypoint.sh  /usr/local/bin/entrypoint
COPY --chmod=755 docker/php/healthcheck.sh /usr/local/bin/php-fpm-healthcheck

EXPOSE 9000
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

############################################
# development
############################################
FROM base AS development

ARG HOST_UID=1000
ARG HOST_GID=1000
ARG INSTALL_XDEBUG=false

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN apk add --no-cache git shadow unzip \
    && usermod  -o -u "${HOST_UID}" www-data \
    && groupmod -o -g "${HOST_GID}" www-data \
    && if [ "${INSTALL_XDEBUG}" = "true" ]; then install-php-extensions xdebug; fi \
    && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

COPY docker/php/conf.d/dev.ini $PHP_INI_DIR/conf.d/zz-dev.ini

USER www-data

############################################
# vendor: dependencias de producción (cacheadas por composer.lock)
############################################
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --ignore-platform-reqs

############################################
# production
############################################
FROM base AS production

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/conf.d/opcache-prod.ini $PHP_INI_DIR/conf.d/zz-opcache.ini

COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --chown=www-data:www-data . .

RUN --mount=type=bind,from=composer:2,source=/usr/bin/composer,target=/usr/bin/composer \
       composer dump-autoload --no-dev --optimize --no-interaction \
    && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
                storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

USER www-data

############################################
# nginx
############################################
FROM nginx:${NGINX_VERSION}-alpine AS nginx

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=production /var/www/html/public /var/www/html/public
