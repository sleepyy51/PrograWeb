FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install mysqli curl \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY index.php /var/www/html/index.php
COPY Backend/api.php Backend/conexion_db.php /var/www/html/Backend/
COPY Frontend/ /var/www/html/Frontend/
COPY Backend/docker-bootstrap.php /usr/local/bin/docker-bootstrap.php

CMD ["sh", "-c", "php /usr/local/bin/docker-bootstrap.php && exec apache2-foreground"]
