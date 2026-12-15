# mallory's own server (the attacker's machine): collector + loot dashboard.
# Build context is the lab root (see docker-compose.yml).
FROM php:8.2-apache
COPY attacker/src/ /var/www/html/
RUN mkdir -p /var/data && chown -R www-data:www-data /var/data
