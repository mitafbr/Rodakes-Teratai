# RODAKES — image web: PHP 8.3 + Apache
# Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
FROM php:8.3-apache

# Ekstensi PHP untuk MySQL/MariaDB
RUN docker-php-ext-install pdo_mysql

# Apache: izinkan .htaccess, aktifkan header keamanan & rewrite
RUN a2enmod rewrite headers \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
 && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername

# Pengaturan PHP (batas unggah, zona waktu, error)
COPY docker/php.ini /usr/local/etc/php/conf.d/rodakes.ini

WORKDIR /var/www/html
COPY . /var/www/html
RUN mkdir -p uploads && chown -R www-data:www-data uploads

EXPOSE 80
