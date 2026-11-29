<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$hostname = getenv('DB_HOST') ?: 'db';
$dbName = getenv('DB_NAME') ?: 'comision_discriminadora';
$dbUser = getenv('DB_USER') ?: 'app';
$dbPass = getenv('DB_PASS') ?: '';
$port = (int) (getenv('DB_PORT') ?: 3306);
$adminUser = getenv('APP_ADMIN_USER') ?: 'jcherrera';
$adminPassword = getenv('APP_ADMIN_PASSWORD') ?: '';

if ($dbPass === '' || $adminPassword === '') {
    throw new RuntimeException('Set DB_PASS and APP_ADMIN_PASSWORD before starting the app.');
}

$conexion = new mysqli($hostname, $dbUser, $dbPass, $dbName, $port);
$conexion->set_charset('utf8mb4');
$conexion->query(
    'CREATE TABLE IF NOT EXISTS php_sessions (
        session_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        session_data MEDIUMBLOB NOT NULL,
        expires_at BIGINT UNSIGNED NOT NULL,
        PRIMARY KEY (session_id),
        KEY ix_php_sessions_expires (expires_at)
    ) ENGINE=InnoDB'
);
$hash = password_hash($adminPassword, PASSWORD_DEFAULT);
$stmt = $conexion->prepare(
    'INSERT INTO usuarios (nombre_completo, nombre_usuario, contrasena_hash, activo)
     VALUES ("Administrador local", ?, ?, TRUE)
     ON DUPLICATE KEY UPDATE contrasena_hash = ?, activo = TRUE'
);
$stmt->bind_param('sss', $adminUser, $hash, $hash);
$stmt->execute();
$stmt->close();
$conexion->close();
