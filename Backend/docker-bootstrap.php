<?php
require_once __DIR__ . '/conexion_db.php';
require_once __DIR__ . '/migrate.php';

$adminUser = getenv('APP_ADMIN_USER') ?: 'jcherrera';
$adminPassword = getenv('APP_ADMIN_PASSWORD') ?: '';

if ($adminPassword === '') {
    throw new RuntimeException('Set APP_ADMIN_PASSWORD before starting the app.');
}

$conexion = Conexion::conectar();
migrar($conexion);

$hash = password_hash($adminPassword, PASSWORD_DEFAULT);
$sql = Conexion::driver($conexion) === 'pgsql'
    ? "INSERT INTO usuarios (nombre_completo, nombre_usuario, contrasena_hash, activo)
       VALUES ('Administrador local', ?, ?, TRUE)
       ON CONFLICT (nombre_usuario) DO UPDATE
       SET contrasena_hash = EXCLUDED.contrasena_hash, activo = TRUE"
    : "INSERT INTO usuarios (nombre_completo, nombre_usuario, contrasena_hash, activo)
       VALUES ('Administrador local', ?, ?, TRUE)
       ON DUPLICATE KEY UPDATE contrasena_hash = VALUES(contrasena_hash), activo = TRUE";

$stmt = $conexion->prepare($sql);
$stmt->execute([$adminUser, $hash]);
