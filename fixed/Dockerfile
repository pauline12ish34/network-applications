# Hardened avatar-upload app on PHP + Apache.
# Build context is the lab root (see docker-compose.yml).
FROM php:8.2-apache

# FIX 5 needs GD to re-encode (sanitize) uploaded images; pdo_sqlite is for seed.php.
# (fixed_upload.php detects GD automatically and re-encodes when it is present.)
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev libsqlite3-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install gd pdo_sqlite \
 && rm -rf /var/lib/apt/lists/*

# App source: fixed_upload.php, download.php, index.php.
COPY fixed/src/ /var/www/html/
COPY seed.php /seed.php

# Safe storage OUTSIDE the web root, writable by Apache.
RUN mkdir -p /var/uploads \
 && chown -R www-data:www-data /var/uploads
