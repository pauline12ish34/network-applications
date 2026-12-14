# Vulnerable avatar-upload app on PHP + Apache (mod_php executes .php anywhere).
# Build context is the lab root (see docker-compose.yml), so paths below are
# relative to web-security-lab/.
FROM php:8.2-apache

# (seed.php writes the flag to a file; its optional SQLite mirror is skipped
#  automatically when pdo_sqlite is absent, so this image needs no extra build.)

# App source: vulnerable_upload.php, index.php, uploads/.
COPY vulnerable/src/ /var/www/html/

# Seed script (run by verify_exploit.sh or manually).
COPY seed.php /seed.php

# Apache must be able to write uploads INTO the web root (that is the bug).
RUN mkdir -p /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html/uploads
