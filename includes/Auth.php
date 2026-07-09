<?php
/**
 * Authentication Class
 */

class Auth {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Login user
     */
    public function login($email, $password) {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM admins WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && Helper::verifyPassword($password, $admin['password'])) {
                // Update last login
                $updateStmt = $this->pdo->prepare('UPDATE admins SET last_login = NOW() WHERE id = ?');
                $updateStmt->execute([$admin['id']]);

                // Set session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['login_time'] = time();

                return true;
            }
            return false;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Check if admin is logged in
     */
    public static function isLoggedIn() {
        return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
    }

    /**
     * Check session timeout
     */
    public static function checkSessionTimeout() {
        if (isset($_SESSION['login_time'])) {
            $elapsed = time() - $_SESSION['login_time'];
            if ($elapsed > SESSION_TIMEOUT) {
                self::logout();
                return false;
            }
        }
        return true;
    }

    /**
     * Logout
     */
    public static function logout() {
        session_unset();
        session_destroy();
    }

    /**
     * Get current admin
     */
    public static function getCurrentAdmin() {
        return $_SESSION['admin_id'] ?? null;
    }
}
?>