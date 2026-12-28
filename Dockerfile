FROM php:8.3-apache
# Ekstensi mongodb 1.20.1 agar cocok dengan library mongodb/mongodb 1.20.0
RUN apt-get update && apt-get install -y --no-install-recommends libcurl4-openssl-dev pkg-config unzip git \
    && pecl install mongodb-1.20.1 \
    && docker-php-ext-enable mongodb \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json ./
RUN composer install --no-dev --no-interaction --prefer-dist
COPY . .
RUN chown -R www-data:www-data /var/www/html
# Render/Railway memberi PORT lewat environment; Apache mendengarkan port itu.
CMD ["sh", "-c", "sed -i \"s/Listen 80/Listen ${PORT:-80}/\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \*:80>/<VirtualHost *:${PORT:-80}>/\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
