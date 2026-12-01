# Image PHP 8.5-fpm pour Symfony (dev). Aucun Node.js : front géré par AssetMapper.
# Note : OPcache est intégré d'office à PHP 8.5 (ne plus l'installer via docker-php-ext-install).
FROM php:8.5-fpm

ARG HOST_UID=1000
ARG HOST_GID=1000

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip \
        libicu-dev libzip-dev \
        libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" intl pdo_mysql zip gd \
    && rm -rf /var/lib/apt/lists/*

# Composer depuis l'image officielle
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Utilisateur applicatif avec le même UID/GID que l'utilisateur WSL
RUN (getent group "${HOST_GID}" >/dev/null || groupadd -g "${HOST_GID}" app) \
    && useradd -m -u "${HOST_UID}" -g "${HOST_GID}" -s /bin/bash app

COPY conf.d/ /usr/local/etc/php/conf.d/

WORKDIR /var/www/html
USER app
