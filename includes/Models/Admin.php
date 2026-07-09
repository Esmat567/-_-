<?php
/**
 * Admin Model
 */

class Admin {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Create new admin
     */
    public function create($name, $email, $password, $role = 'admin') {
        try {
            $hashedPassword = Helper::hashPassword($password);
            $stmt = $this->pdo->prepare(
                'INSERT INTO admins (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())'
            );
            return $stmt->execute([$name, $email, $hashedPassword, $role]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Get admin by ID
     */
    public function getById($id) {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    /**
     * Get all admins
     */
    public function getAll($limit = null, $offset = 0) {
        try {
            $query = 'SELECT id, name, email, role, last_login, created_at FROM admins ORDER BY created_at DESC';
            if ($limit) {
                $query .= ' LIMIT ? OFFSET ?';
                $stmt = $this->pdo->prepare($query);
                $stmt->execute([$limit, $offset]);
            } else {
                $stmt = $this->pdo->prepare($query);
                $stmt->execute();
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /**
     * Update admin
     */
    public function update($id, $name, $email, $role) {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE admins SET name = ?, email = ?, role = ? WHERE id = ?'
            );
            return $stmt->execute([$name, $email, $role, $id]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Delete admin
     */
    public function delete($id) {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM admins WHERE id = ?');
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Count total admins
     */
    public function countAll() {
        try {
            $stmt = $this->pdo->query('SELECT COUNT(*) as count FROM admins');
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }
}
?>