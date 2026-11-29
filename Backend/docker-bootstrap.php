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
