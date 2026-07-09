<?php
/**
 * Order Model
 */

class Order {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Create new order
     */
    public function create($data) {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO orders (customer_id, order_number, subtotal, tax, shipping, total, status, payment_status, notes, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            return $stmt->execute([
                $data['customer_id'],
                $data['order_number'],
                $data['subtotal'],
                $data['tax'] ?? 0,
                $data['shipping'] ?? 0,
                $data['total'],
                $data['status'] ?? 'pending',
                $data['payment_status'] ?? 'unpaid',
                $data['notes'] ?? ''
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Get order by ID
     */
    public function getById($id) {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT o.*, c.name as customer_name, c.email, c.phone, c.address 
                 FROM orders o 
                 LEFT JOIN customers c ON o.customer_id = c.id 
                 WHERE o.id = ? LIMIT 1'
            );
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    /**
     * Get all orders
     */
    public function getAll($limit = null, $offset = 0, $filters = []) {
        try {
            $query = 'SELECT o.*, c.name as customer_name FROM orders o 
                      LEFT JOIN customers c ON o.customer_id = c.id WHERE 1=1';
            $params = [];

            if (!empty($filters['search'])) {
                $query .= ' AND (o.order_number LIKE ? OR c.name LIKE ?)';
                $search = '%' . $filters['search'] . '%';
                $params = [$search, $search];
            }

            if (!empty($filters['status'])) {
                $query .= ' AND o.status = ?';
                $params[] = $filters['status'];
            }

            if (!empty($filters['payment_status'])) {
                $query .= ' AND o.payment_status = ?';
                $params[] = $filters['payment_status'];
            }

            $query .= ' ORDER BY o.created_at DESC';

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
     * Update order
     */
    public function update($id, $data) {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE orders SET status = ?, payment_status = ?, notes = ? WHERE id = ?'
            );
            return $stmt->execute([
                $data['status'],
                $data['payment_status'],
                $data['notes'],
                $id
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Delete order
     */
    public function delete($id) {
        try {
            // Delete order items first
            $stmtItems = $this->pdo->prepare('DELETE FROM order_items WHERE order_id = ?');
            $stmtItems->execute([$id]);

            // Delete order
            $stmt = $this->pdo->prepare('DELETE FROM orders WHERE id = ?');
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Add order item
     */
    public function addItem($orderId, $productId, $quantity, $price) {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) 
                 VALUES (?, ?, ?, ?, ?)'
            );
            $subtotal = $quantity * $price;
            return $stmt->execute([$orderId, $productId, $quantity, $price, $subtotal]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Get order items
     */
    public function getItems($orderId) {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT oi.*, p.name as product_name, p.sku FROM order_items oi 
                 LEFT JOIN products p ON oi.product_id = p.id 
                 WHERE oi.order_id = ?'
            );
            $stmt->execute([$orderId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /**
     * Count total orders
     */
    public function countAll($filters = []) {
        try {
            $query = 'SELECT COUNT(*) as count FROM orders WHERE 1=1';
            $params = [];

            if (!empty($filters['status'])) {
                $query .= ' AND status = ?';
                $params[] = $filters['status'];
            }

            if (!empty($filters['payment_status'])) {
                $query .= ' AND payment_status = ?';
                $params[] = $filters['payment_status'];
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
     * Generate order number
     */
    public function generateOrderNumber() {
        return 'ORD-' . date('YmdHis') . rand(1000, 9999);
    }

    /**
     * Get revenue
     */
    public function getTotalRevenue() {
        try {
            $stmt = $this->pdo->query('SELECT SUM(total) as revenue FROM orders WHERE payment_status = "paid"');
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['revenue'] ?? 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }
}
?>