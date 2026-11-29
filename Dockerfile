FROM dunglas/frankenphp:1-php8.4-alpine

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions mysqli curl

WORKDIR /app
COPY index.php ./
COPY Caddyfile /etc/caddy/Caddyfile
COPY Backend/api.php Backend/conexion_db.php Backend/session_mysql.php ./Backend/
COPY Frontend/ ./Frontend/
COPY Backend/docker-bootstrap.php /usr/local/bin/docker-bootstrap.php

ENV PORT=80

CMD ["sh", "-c", "php /usr/local/bin/docker-bootstrap.php && exec frankenphp run --config /etc/caddy/Caddyfile"]
