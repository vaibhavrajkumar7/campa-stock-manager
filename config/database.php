<?php
// config/database.php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'campa_stock');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Campa Stock Manager');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/campa/');

class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        // Connect without DB name first (so setup.php can create the DB)
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        if ($this->conn->connect_error) {
            die('<h2>MySQL Connection Failed</h2><p>' . $this->conn->connect_error . '</p><p>Make sure MySQL is running in XAMPP Control Panel.</p>');
        }
        $this->conn->set_charset(DB_CHARSET);
        // Create DB if not exists, then select it
        $this->conn->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->conn->select_db(DB_NAME);
        $this->conn->query("SET time_zone = '+05:30'");
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConn(): mysqli {
        return $this->conn;
    }

    public function prepare(string $sql): mysqli_stmt|false {
        return $this->conn->prepare($sql);
    }

    public function query(string $sql): mysqli_result|bool {
        return $this->conn->query($sql);
    }

    public function escape(string $value): string {
        return $this->conn->real_escape_string($value);
    }

    public function lastInsertId(): int {
        return $this->conn->insert_id;
    }

    public function affectedRows(): int {
        return $this->conn->affected_rows;
    }

    public function beginTransaction(): void {
        $this->conn->begin_transaction();
    }

    public function commit(): void {
        $this->conn->commit();
    }

    public function rollback(): void {
        $this->conn->rollback();
    }

    public function fetchAll(string $sql, string $types = '', array $params = []): array {
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        if ($types && $params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    public function fetchOne(string $sql, string $types = '', array $params = []): ?array {
        $rows = $this->fetchAll($sql, $types, $params);
        return $rows[0] ?? null;
    }

    public function execute(string $sql, string $types = '', array $params = []): bool {
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        if ($types && $params) {
            $stmt->bind_param($types, ...$params);
        }
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
}
