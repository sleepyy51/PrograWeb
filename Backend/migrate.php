<?php
require_once __DIR__ . '/conexion_db.php';

function migrar(PDO $conexion): void
{
    $sentencias = Conexion::driver($conexion) === 'pgsql' ? [
        "CREATE TABLE IF NOT EXISTS php_sessions (
            session_id VARCHAR(128) PRIMARY KEY,
            session_data TEXT NOT NULL,
            expires_at BIGINT NOT NULL
        )",
        "CREATE INDEX IF NOT EXISTS ix_php_sessions_expires ON php_sessions (expires_at)",
        "CREATE TABLE IF NOT EXISTS usuarios (
            id BIGSERIAL PRIMARY KEY,
            nombre_completo VARCHAR(160) NOT NULL,
            nombre_usuario VARCHAR(80) NOT NULL UNIQUE,
            correo VARCHAR(190) UNIQUE,
            contrasena_hash VARCHAR(255) NOT NULL,
            activo BOOLEAN NOT NULL DEFAULT TRUE,
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS convocatorias (
            id BIGSERIAL PRIMARY KEY,
            nombre VARCHAR(180) NOT NULL,
            tipo VARCHAR(40) NOT NULL
                CHECK (tipo IN ('Académica', 'Investigación', 'Servicio institucional')),
            fecha_inicio DATE NOT NULL,
            fecha_fin DATE NOT NULL,
            clave_registro VARCHAR(40) NOT NULL,
            responsable_id BIGINT REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE SET NULL,
            creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CHECK (fecha_fin >= fecha_inicio)
        )",
        "CREATE INDEX IF NOT EXISTS ix_convocatorias_fechas ON convocatorias (fecha_inicio, fecha_fin)",
        "CREATE TABLE IF NOT EXISTS proyectos (
            id BIGSERIAL PRIMARY KEY,
            convocatoria_id BIGINT NOT NULL REFERENCES convocatorias(id)
                ON UPDATE CASCADE ON DELETE CASCADE,
            nombre_persona VARCHAR(160) NOT NULL,
            codigo VARCHAR(40) NOT NULL UNIQUE,
            fecha_ingreso DATE NOT NULL,
            nombre_proyecto VARCHAR(220) NOT NULL,
            fecha_terminado DATE,
            pago_estado VARCHAR(20) NOT NULL DEFAULT 'pendiente'
                CHECK (pago_estado IN ('pendiente', 'pagado')),
            paypal_order_id VARCHAR(100) UNIQUE,
            pagado_en TIMESTAMP,
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE INDEX IF NOT EXISTS ix_proyectos_convocatoria ON proyectos (convocatoria_id)",
    ] : [
        "CREATE TABLE IF NOT EXISTS php_sessions (
            session_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            session_data MEDIUMBLOB NOT NULL,
            expires_at BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (session_id),
            KEY ix_php_sessions_expires (expires_at)
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS usuarios (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            nombre_completo VARCHAR(160) NOT NULL,
            nombre_usuario VARCHAR(80) NOT NULL,
            correo VARCHAR(190) NULL,
            contrasena_hash VARCHAR(255) NOT NULL,
            activo BOOLEAN NOT NULL DEFAULT TRUE,
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_usuarios_nombre_usuario (nombre_usuario),
            UNIQUE KEY uq_usuarios_correo (correo)
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS convocatorias (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            nombre VARCHAR(180) NOT NULL,
            tipo ENUM('Académica', 'Investigación', 'Servicio institucional') NOT NULL,
            fecha_inicio DATE NOT NULL,
            fecha_fin DATE NOT NULL,
            clave_registro VARCHAR(40) NOT NULL,
            responsable_id BIGINT UNSIGNED NULL,
            creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY ix_convocatorias_fechas (fecha_inicio, fecha_fin),
            CONSTRAINT fk_convocatorias_responsable
                FOREIGN KEY (responsable_id) REFERENCES usuarios(id)
                ON UPDATE CASCADE ON DELETE SET NULL,
            CONSTRAINT chk_convocatorias_fechas CHECK (fecha_fin >= fecha_inicio)
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS proyectos (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            convocatoria_id BIGINT UNSIGNED NOT NULL,
            nombre_persona VARCHAR(160) NOT NULL,
            codigo VARCHAR(40) NOT NULL,
            fecha_ingreso DATE NOT NULL,
            nombre_proyecto VARCHAR(220) NOT NULL,
            fecha_terminado DATE NULL,
            pago_estado ENUM('pendiente', 'pagado') NOT NULL DEFAULT 'pendiente',
            paypal_order_id VARCHAR(100) NULL,
            pagado_en TIMESTAMP NULL,
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_proyectos_codigo (codigo),
            UNIQUE KEY uq_proyectos_paypal_order (paypal_order_id),
            KEY ix_proyectos_convocatoria (convocatoria_id),
            CONSTRAINT fk_proyectos_convocatoria
                FOREIGN KEY (convocatoria_id) REFERENCES convocatorias(id)
                ON UPDATE CASCADE ON DELETE CASCADE
        ) ENGINE=InnoDB",
    ];

    foreach ($sentencias as $sql) {
        $conexion->exec($sql);
    }
}
