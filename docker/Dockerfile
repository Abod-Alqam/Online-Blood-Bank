
FROM php:8.5-apache

RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mysqli mbstring \
    && rm -rf /var/lib/apt/lists/*

RUN php -r "exit(extension_loaded('curl') ? 0 : 1);"

WORKDIR /var/www/html/online_blood_bank

COPY config/ ./config/
COPY frontend/ ./frontend/
COPY assets/ ./assets/
COPY services/ ./services/
COPY api-gateway/ ./api-gateway/

COPY docker/apache.conf /etc/apache2/conf-enabled/blood-bank.conf

RUN chown -R www-data:www-data /var/www/html/online_blood_bank

EXPOSE 80
