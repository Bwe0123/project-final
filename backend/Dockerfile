# The website in a container: PHP 8.3 + Apache + the PostgreSQL driver.
# Used by docker-compose.yml (local run) and by hostings that build Docker images (e.g. Render).

FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && a2enmod rewrite \
 && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
 && rm -rf /var/lib/apt/lists/*

COPY . /var/www/html/

# a hosting sets PORT itself; locally the site listens on 80
ENV PORT=80 \
    APP_ENV=production

EXPOSE 80
