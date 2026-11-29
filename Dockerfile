FROM dunglas/frankenphp:1-php8.4-alpine

# Render drops all capabilities; the file cap makes execve fail with EPERM.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions pdo_mysql pdo_pgsql curl \
    && setcap -r /usr/local/bin/frankenphp

WORKDIR /app
COPY index.php ./
COPY Caddyfile /etc/caddy/Caddyfile
COPY Backend/ ./Backend/
COPY Frontend/ ./Frontend/

ENV PORT=80

CMD ["sh", "-c", "php Backend/docker-bootstrap.php && exec frankenphp run --config /etc/caddy/Caddyfile"]
