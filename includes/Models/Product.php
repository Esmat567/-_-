<?php
/**
 * Product Model
 */

class Product {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Create new product
     */
    public function create($data) {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO products (name, description, category_id, price, cost, discount, quantity, sku, barcode, image, status, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            return $stmt->execute([
                $data['name'],
                $data['description'],
                $data['category_id'],
                $data['price'],
                $data['cost'],
                $data['discount'] ?? 0,
                $data['quantity'],
                $data['sku'],
                $data['barcode'],
                $data['image'] ?? null,
                $data['status'] ?? 'available'
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Get product by ID
     */
    public function getById($id) {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT p.*, c.name as category_name FROM products p 
                 LEFT JOIN categories c ON p.category_id = c.id 
                 WHERE p.id = ? LIMIT 1'
            );
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    /**
     * Get all products
     */
    public function getAll($limit = null, $offset = 0, $filters = []) {
        try {
            $query = 'SELECT p.*, c.name as category_name FROM products p 
                      LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1';
            $params = [];

            // Search
            if (!empty($filters['search'])) {
                $query .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)';
                $search = '%' . $filters['search'] . '%';
                $params = array_merge($params, [$search, $search, $search]);
            }

            // Category filter
            if (!empty($filters['category_id'])) {
                $query .= ' AND p.category_id = ?';
                $params[] = $filters['category_id'];
            }

            // Status filter
            if (!empty($filters['status'])) {
                $query .= ' AND p.status = ?';
                $params[] = $filters['status'];
            }

            $query .= ' ORDER BY p.created_at DESC';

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
     * Update product
     */
    public function update($id, $data) {
        try {
            $fields = [];
            $params = [];

            foreach ($data as $key => $value) {
                if ($key !== 'id' && $key !== 'image') {
                    $fields[] = $key . ' = ?';
                    $params[] = $value;
                }
            }

            if (!empty($data['image'])) {
                $fields[] = 'image = ?';
                $params[] = $data['image'];
            }

            $params[] = $id;

            $stmt = $this->pdo->prepare('UPDATE products SET ' . implode(', ', $fields) . ' WHERE id = ?');
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Delete product
     */
    public function delete($id) {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = ?');
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Get low stock products
     */
    public function getLowStock($threshold = 10) {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT * FROM products WHERE quantity <= ? AND status = "available" ORDER BY quantity ASC LIMIT 20'
            );
            $stmt->execute([$threshold]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /**
     * Count total products
     */
    public function countAll($filters = []) {
        try {
            $query = 'SELECT COUNT(*) as count FROM products WHERE 1=1';
            $params = [];

            if (!empty($filters['search'])) {
                $query .= ' AND (name LIKE ? OR sku LIKE ? OR barcode LIKE ?)';
                $search = '%' . $filters['search'] . '%';
                $params = array_merge($params, [$search, $search, $search]);
            }

            if (!empty($filters['category_id'])) {
                $query .= ' AND category_id = ?';
                $params[] = $filters['category_id'];
            }

            if (!empty($filters['status'])) {
                $query .= ' AND status = ?';
                $params[] = $filters['status'];
            }

            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    /**
     * Update quantity
     */
    public function updateQuantity($id, $quantity) {
        try {
            $stmt = $this->pdo->prepare('UPDATE products SET quantity = quantity + ? WHERE id = ?');
            return $stmt->execute([$quantity, $id]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }
}
?>