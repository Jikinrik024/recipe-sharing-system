<?php
final class DatabaseSessionHandler implements SessionHandlerInterface {
    private PDO $pdo;
    private string $driver;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        $statement = $this->pdo->prepare('SELECT session_data, expires FROM app_sessions WHERE id = ?');
        $statement->execute([$id]);
        $session = $statement->fetch();
        if (!$session) return '';
        if ((int) $session['expires'] <= time()) {
            $this->destroy($id);
            return '';
        }

        $data = base64_decode($session['session_data'], true);
        if ($data === false) throw new RuntimeException('Stored session data is invalid');
        return $data;
    }

    public function write(string $id, string $data): bool {
        $sql = $this->driver === 'pgsql'
            ? 'INSERT INTO app_sessions (id, session_data, expires) VALUES (?, ?, ?) ON CONFLICT (id) DO UPDATE SET session_data = EXCLUDED.session_data, expires = EXCLUDED.expires'
            : 'INSERT INTO app_sessions (id, session_data, expires) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE session_data = VALUES(session_data), expires = VALUES(expires)';
        $statement = $this->pdo->prepare($sql);
        return $statement->execute([
            $id,
            base64_encode($data),
            time() + max(1, (int) ini_get('session.gc_maxlifetime')),
        ]);
    }

    public function destroy(string $id): bool {
        $statement = $this->pdo->prepare('DELETE FROM app_sessions WHERE id = ?');
        return $statement->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false {
        $statement = $this->pdo->prepare('DELETE FROM app_sessions WHERE expires <= ?');
        $statement->execute([time()]);
        return $statement->rowCount();
    }
}
