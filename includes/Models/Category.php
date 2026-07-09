<?php
/**
 * Category Model
 */

class Category {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Create new category
     */
    public function create($name, $description = '', $image = null) {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO categories (name, description, image, created_at) VALUES (?, ?, ?, NOW())'
            );
            return $stmt->execute([$name, $description, $image]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Get category by ID
     */
    public function getById($id) {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    /**
     * Get all categories
     */
    public function getAll($limit = null, $offset = 0, $search = '') {
        try {
            $query = 'SELECT * FROM categories';
            if (!empty($search)) {
                $query .= ' WHERE name LIKE ?';
            }
            $query .= ' ORDER BY created_at DESC';
            
            if ($limit) {
                $query .= ' LIMIT ? OFFSET ?';
            }

            $stmt = $this->pdo->prepare($query);
            $params = [];
            
            if (!empty($search)) {
                $params[] = '%' . $search . '%';
            }
            
            if ($limit) {
                $params[] = $limit;
                $params[] = $offset;
            }
            
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /**
     * Update category
     */
    public function update($id, $name, $description = '', $image = null) {
        try {
            if ($image) {
                $stmt = $this->pdo->prepare(
                    'UPDATE categories SET name = ?, description = ?, image = ? WHERE id = ?'
                );
                return $stmt->execute([$name, $description, $image, $id]);
            } else {
                $stmt = $this->pdo->prepare(
                    'UPDATE categories SET name = ?, description = ? WHERE id = ?'
                );
                return $stmt->execute([$name, $description, $id]);
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Delete category
     */
    public function delete($id) {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id = ?');
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Count total categories
     */
    public function countAll() {
        try {
            $stmt = $this->pdo->query('SELECT COUNT(*) as count FROM categories');
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }
}
?>