<?php
final class Conexion
{
    public static function conectar(): PDO
    {
        [$dsn, $usuario, $contrasena] = self::configuracion();

        return new PDO($dsn, $usuario, $contrasena, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    public static function driver(PDO $pdo): string
    {
        return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    private static function configuracion(): array
    {
        $url = getenv('DATABASE_URL') ?: getenv('POSTGRES_URL') ?: '';
        if ($url !== '') {
            $partes = parse_url($url);
            if ($partes === false || empty($partes['host'])) {
                throw new RuntimeException('DATABASE_URL no es válida.');
            }
            $driver = str_starts_with($partes['scheme'] ?? '', 'postgres') ? 'pgsql' : 'mysql';
            $dsn = $driver
                . ':host=' . $partes['host']
                . ';port=' . ($partes['port'] ?? ($driver === 'pgsql' ? 5432 : 3306))
                . ';dbname=' . ltrim($partes['path'] ?? '', '/');
            $opciones = [];
            parse_str($partes['query'] ?? '', $opciones);
            if ($driver === 'pgsql' && isset($opciones['sslmode'])) {
                $dsn .= ';sslmode=' . $opciones['sslmode'];
            }
            if ($driver === 'mysql') {
                $dsn .= ';charset=utf8mb4';
            }
            return [$dsn, urldecode($partes['user'] ?? ''), urldecode($partes['pass'] ?? '')];
        }

        if (getenv('RENDER') && !getenv('DB_HOST')) {
            throw new RuntimeException(
                'Falta DATABASE_URL. En Render, vincula la base PostgreSQL al servicio ' .
                '(Environment → Add Environment Variable → From database) o define DB_HOST, ' .
                'DB_NAME, DB_USER y DB_PASS.'
            );
        }

        $driver = strtolower(getenv('DB_DRIVER') ?: 'mysql');
        if (!in_array($driver, ['mysql', 'pgsql'], true)) {
            throw new RuntimeException('DB_DRIVER debe ser "mysql" o "pgsql".');
        }
        $dsn = $driver
            . ':host=' . (getenv('DB_HOST') ?: '127.0.0.1')
            . ';port=' . (getenv('DB_PORT') ?: ($driver === 'pgsql' ? 5432 : 3306))
            . ';dbname=' . (getenv('DB_NAME') ?: 'comision_discriminadora');
        if ($driver === 'pgsql' && getenv('DB_SSLMODE')) {
            $dsn .= ';sslmode=' . getenv('DB_SSLMODE');
        }
        if ($driver === 'mysql') {
            $dsn .= ';charset=utf8mb4';
        }
        return [$dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: ''];
    }
}
