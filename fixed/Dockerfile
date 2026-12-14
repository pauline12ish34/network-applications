# Hardened avatar-upload app on PHP + Apache.
# Build context is the lab root (see docker-compose.yml).
FROM php:8.2-apache

# NOTE ON IMAGE RE-ENCODING (FIX 5):
#   The strongest fix re-encodes uploads through GD. GD needs system image
#   libraries installed via apt. If your Debian mirror is reachable, enable it
#   by UNCOMMENTING the block below and rebuilding (docker compose build fixed):
#
# RUN apt-get update \
#  && apt-get install -y --no-install-recommends \
#       libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev libsqlite3-dev \
#  && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
#  && docker-php-ext-install gd pdo_sqlite \
#  && rm -rf /var/lib/apt/lists/*
#
#   fixed_upload.php detects GD automatically: when present it re-encodes; when
#   absent it still validates magic bytes (built-in fileinfo), enforces the
#   extension allowlist, and stores files OUTSIDE the web root -- so the
#   web-shell exploit is blocked either way.

# App source: fixed_upload.php, download.php, index.php.
COPY fixed/src/ /var/www/html/
COPY seed.php /seed.php

# Safe storage OUTSIDE the web root, writable by Apache.
RUN mkdir -p /var/uploads \
 && chown -R www-data:www-data /var/uploads
