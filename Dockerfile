FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
    && sed -i 's|/var/www/html|/var/www/public|g' /etc/apache2/sites-available/000-default.conf
WORKDIR /var/www
COPY public/ public/
COPY src/ src/
COPY config/ config/
COPY tests/ tests/
COPY database/ database/
COPY bin/ bin/
