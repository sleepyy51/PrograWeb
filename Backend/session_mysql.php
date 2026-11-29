<?php
final class MysqlSessionHandler implements SessionHandlerInterface
{
    private ?mysqli $conexion = null;

    public function open(string $path, string $name): bool
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->conexion = new mysqli(
            getenv('DB_HOST') ?: '127.0.0.1',
            getenv('DB_USER') ?: 'root',
            getenv('DB_PASS') ?: '',
            getenv('DB_NAME') ?: 'comision_discriminadora',
            (int) (getenv('DB_PORT') ?: 3306)
        );
        $this->conexion->set_charset('utf8mb4');
        return true;
    }

    public function close(): bool
    {
        if ($this->conexion) {
            $this->conexion->close();
            $this->conexion = null;
        }
        return true;
    }

    public function read(string $id): string|false
    {
        $lock = $this->conexion->prepare('SELECT GET_LOCK(?, 10)');
        $lock->bind_param('s', $id);
        $lock->execute();
        $lock->bind_result($acquired);
        $lock->fetch();
        $lock->close();
        if ((int) $acquired !== 1) {
            return false;
        }

        $stmt = $this->conexion->prepare(
            'SELECT session_data FROM php_sessions WHERE session_id = ? AND expires_at > ?'
        );
        $now = time();
        $stmt->bind_param('si', $id, $now);
        $stmt->execute();
        $stmt->bind_result($data);
        $found = $stmt->fetch();
        $stmt->close();
        return $found ? $data : '';
    }

    public function write(string $id, string $data): bool
    {
        $expires = time() + (int) ini_get('session.gc_maxlifetime');
        $stmt = $this->conexion->prepare(
            'INSERT INTO php_sessions (session_id, session_data, expires_at)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE session_data = VALUES(session_data), expires_at = VALUES(expires_at)'
        );
        $stmt->bind_param('ssi', $id, $data, $expires);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->conexion->prepare('DELETE FROM php_sessions WHERE session_id = ?');
        $stmt->bind_param('s', $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function gc(int $max_lifetime): int|false
    {
        $now = time();
        $stmt = $this->conexion->prepare('DELETE FROM php_sessions WHERE expires_at <= ?');
        $stmt->bind_param('i', $now);
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();
        return $deleted;
    }
}
