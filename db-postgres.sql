-- Esquema PostgreSQL de referencia para Render.
-- La aplicación crea estas tablas al arrancar (Backend/migrate.php); este
-- archivo sirve para importarlas manualmente con:
--   psql "$DATABASE_URL" -f db-postgres.sql

CREATE TABLE IF NOT EXISTS php_sessions (
  session_id VARCHAR(128) PRIMARY KEY,
  session_data TEXT NOT NULL,
  expires_at BIGINT NOT NULL
);
CREATE INDEX IF NOT EXISTS ix_php_sessions_expires ON php_sessions (expires_at);

CREATE TABLE IF NOT EXISTS usuarios (
  id BIGSERIAL PRIMARY KEY,
  nombre_completo VARCHAR(160) NOT NULL,
  nombre_usuario VARCHAR(80) NOT NULL UNIQUE,
  correo VARCHAR(190) UNIQUE,
  contrasena_hash VARCHAR(255) NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS convocatorias (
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
);
CREATE INDEX IF NOT EXISTS ix_convocatorias_fechas ON convocatorias (fecha_inicio, fecha_fin);

CREATE TABLE IF NOT EXISTS proyectos (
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
);
CREATE INDEX IF NOT EXISTS ix_proyectos_convocatoria ON proyectos (convocatoria_id);
