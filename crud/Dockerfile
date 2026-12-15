# Vulnerable CRUD app (login + admin dashboard + avatar upload) on PHP + Apache.
# Build context is the lab root (see docker-compose.yml).
FROM php:8.2-apache

# pdo_sqlite for the users database.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libsqlite3-dev \
 && docker-php-ext-install pdo_sqlite \
 && rm -rf /var/lib/apt/lists/*

COPY crud/src/ /var/www/html/

# Writable upload dir (web root) and data dir (SQLite + stolen-cookie log).
RUN mkdir -p /var/www/html/uploads /var/data \
 && chown -R www-data:www-data /var/www/html/uploads /var/data
