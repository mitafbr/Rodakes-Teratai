# RODAKES — image web untuk pengembangan lokal: PHP 8.4 + PostgreSQL
# Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
FROM php:8.4-cli
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY . /app
EXPOSE 80
CMD ["php", "-c", "api/php.ini", "-S", "0.0.0.0:80", "-t", "public", "api/index.php"]
