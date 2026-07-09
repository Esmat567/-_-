<?php
/**
 * Customer Model
 */

class Customer {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Create new customer
     */
    public function create($data) {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO customers (name, email, phone, address, city, postal_code, status, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            return $stmt->execute([
                $data['name'],
                $data['email'],
                $data['phone'],
                $data['address'] ?? '',
                $data['city'] ?? '',
                $data['postal_code'] ?? '',
                $data['status'] ?? 'active'
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Get customer by ID
     */
    public function getById($id) {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM customers WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    /**
     * Get all customers
     */
    public function getAll($limit = null, $offset = 0, $search = '') {
        try {
            $query = 'SELECT * FROM customers';
            $params = [];

            if (!empty($search)) {
                $query .= ' WHERE name LIKE ? OR email LIKE ? OR phone LIKE ?';
                $searchTerm = '%' . $search . '%';
                $params = [$searchTerm, $searchTerm, $searchTerm];
            }

            $query .= ' ORDER BY created_at DESC';

            if ($limit) {
                $query .= ' LIMIT ? OFFSET ?';
                $params[] = $limit;
                $params[] = $offset;
            }

            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /**
     * Update customer
     */
    public function update($id, $data) {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE customers SET name = ?, email = ?, phone = ?, address = ?, city = ?, postal_code = ?, status = ? WHERE id = ?'
            );
            return $stmt->execute([
                $data['name'],
                $data['email'],
                $data['phone'],
                $data['address'],
                $data['city'],
                $data['postal_code'],
                $data['status'],
                $id
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Delete customer
     */
    public function delete($id) {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM customers WHERE id = ?');
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Count total customers
     */
    public function countAll() {
        try {
            $stmt = $this->pdo->query('SELECT COUNT(*) as count FROM customers');
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    /**
     * Get customer orders
     */
    public function getOrders($customerId) {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC'
            );
            $stmt->execute([$customerId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
?>