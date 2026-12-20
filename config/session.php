<?php
require_once __DIR__ . '/db.php';

class DbSessionHandler implements SessionHandlerInterface {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function open($path, $name): bool { return true; }
    public function close(): bool { return true; }

    public function read($id): string|false {
        $stmt = $this->conn->prepare("SELECT data FROM user_sessions WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetchColumn();
        return $row !== false ? $row : '';
    }

    public function write($id, $data): bool {
        $time = time();
        $stmt = $this->conn->prepare("
            INSERT INTO user_sessions (id, data, last_access)
            VALUES (?, ?, ?)
            ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, last_access = EXCLUDED.last_access
        ");
        return $stmt->execute([$id, $data, $time]);
    }

    public function destroy($id): bool {
        $stmt = $this->conn->prepare("DELETE FROM user_sessions WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function gc($max_lifetime): int|false {
        $old = time() - $max_lifetime;
        $stmt = $this->conn->prepare("DELETE FROM user_sessions WHERE last_access < ?");
        $stmt->execute([$old]);
        return $stmt->rowCount();
    }
}

if (session_status() === PHP_SESSION_NONE) {
    $handler = new DbSessionHandler($conn);
    session_set_save_handler($handler, true);
    
    // Session cookie ko 7 din ke liye valid rakhein
    session_set_cookie_params([
        'lifetime' => 604800,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    session_start();
}