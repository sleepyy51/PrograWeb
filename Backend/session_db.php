<?php
require_once __DIR__ . '/conexion_db.php';

final class DbSessionHandler implements SessionHandlerInterface
{
    private ?PDO $conexion = null;
    private string $driver = 'mysql';
    private ?string $bloqueo = null;

    public function open(string $path, string $name): bool
    {
        $this->conexion = Conexion::conectar();
        $this->driver = Conexion::driver($this->conexion);
        return true;
    }

    public function close(): bool
    {
        $this->liberarBloqueo();
        $this->conexion = null;
        return true;
    }

    public function read(string $id): string|false
    {
        $this->adquirirBloqueo($id);
        $stmt = $this->conexion->prepare(
            'SELECT session_data FROM php_sessions WHERE session_id = ? AND expires_at > ?'
        );
        $stmt->execute([$id, time()]);
        $datos = $stmt->fetchColumn();
        return $datos === false ? '' : (string) $datos;
    }

    public function write(string $id, string $data): bool
    {
        $expira = time() + (int) ini_get('session.gc_maxlifetime');
        $sql = $this->driver === 'pgsql'
            ? 'INSERT INTO php_sessions (session_id, session_data, expires_at)
               VALUES (?, ?, ?)
               ON CONFLICT (session_id) DO UPDATE
               SET session_data = EXCLUDED.session_data, expires_at = EXCLUDED.expires_at'
            : 'INSERT INTO php_sessions (session_id, session_data, expires_at)
               VALUES (?, ?, ?)
               ON DUPLICATE KEY UPDATE session_data = VALUES(session_data), expires_at = VALUES(expires_at)';
        $stmt = $this->conexion->prepare($sql);
        return $stmt->execute([$id, $data, $expira]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->conexion->prepare('DELETE FROM php_sessions WHERE session_id = ?');
        return $stmt->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->conexion->prepare('DELETE FROM php_sessions WHERE expires_at <= ?');
        $stmt->execute([time()]);
        return $stmt->rowCount();
    }

    private function adquirirBloqueo(string $id): void
    {
        $this->bloqueo = $id;
        $sql = $this->driver === 'pgsql'
            ? 'SELECT pg_advisory_lock(hashtext(?))'
            : 'SELECT GET_LOCK(?, 10)';
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([$id]);
        $stmt->fetchColumn();
    }

    private function liberarBloqueo(): void
    {
        if ($this->bloqueo === null || $this->conexion === null) {
            return;
        }
        $sql = $this->driver === 'pgsql'
            ? 'SELECT pg_advisory_unlock(hashtext(?))'
            : 'SELECT RELEASE_LOCK(?)';
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$this->bloqueo]);
            $stmt->fetchColumn();
        } catch (Throwable $e) {
            // Si la conexión ya cerró, el bloqueo se libera con ella.
        }
        $this->bloqueo = null;
    }
}
