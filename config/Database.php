<?php
/**
 * Database Configuration and Connection
 * Uses PDO with prepared statements for security
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'supermarket_db';
    private $username = 'root';
    private $password = '';
    private $pdo;

    /**
     * Connect to database using PDO
     */
    public function connect() {
        try {
            $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->db_name . ';charset=utf8mb4';
            $this->pdo = new PDO($dsn, $this->username, $this->password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $this->pdo;
        } catch (PDOException $e) {
            die('Database Connection Error: ' . $e->getMessage());
        }
    }

    /**
     * Get PDO connection
     */
    public function getPDO() {
        if ($this->pdo === null) {
            $this->connect();
        }
        return $this->pdo;
    }
}

// Create global database instance
$db = new Database();
$pdo = $db->connect();
?>