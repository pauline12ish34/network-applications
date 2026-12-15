# Vulnerable avatar-upload app on PHP + Apache (mod_php executes .php anywhere).
# Build context is the lab root (see docker-compose.yml), so paths below are
# relative to web-security-lab/.
FROM php:8.2-apache

# pdo_sqlite lets seed.php also mirror the flag into an admin.flag table.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libsqlite3-dev \
 && docker-php-ext-install pdo_sqlite \
 && rm -rf /var/lib/apt/lists/*

# App source: vulnerable_upload.php, index.php, uploads/.
COPY vulnerable/src/ /var/www/html/

# Seed script (run by verify_exploit.sh or manually).
COPY seed.php /seed.php

# Apache must be able to write uploads INTO the web root (that is the bug).
RUN mkdir -p /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html/uploads
