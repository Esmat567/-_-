<?php
/**
 * Helper Functions
 */

class Helper {
    /**
     * Sanitize input data
     */
    public static function sanitize($data) {
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    /**
     * Hash password
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_HASH_ALGO, PASSWORD_HASH_OPTIONS);
    }

    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Format price
     */
    public static function formatPrice($price) {
        return CURRENCY . number_format($price, 2);
    }

    /**
     * Format date
     */
    public static function formatDate($date, $format = 'M d, Y') {
        return date($format, strtotime($date));
    }

    /**
     * Generate unique SKU
     */
    public static function generateSKU() {
        return 'SKU' . time() . rand(1000, 9999);
    }

    /**
     * Generate unique Barcode
     */
    public static function generateBarcode() {
        return 'BC' . str_pad(rand(0, 9999999), 8, '0', STR_PAD_LEFT);
    }

    /**
     * Upload file
     */
    public static function uploadFile($file, $uploadDir) {
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        // Check file size
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            return false;
        }

        // Check file type
        if (!in_array($file['type'], ALLOWED_IMAGE_TYPES)) {
            return false;
        }

        // Create directory if not exists
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Generate unique filename
        $filename = uniqid() . '_' . basename($file['name']);
        $filepath = $uploadDir . $filename;

        // Move file
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return $filename;
        }

        return false;
    }

    /**
     * Delete file
     */
    public static function deleteFile($filepath) {
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        return false;
    }

    /**
     * Redirect
     */
    public static function redirect($url) {
        header('Location: ' . $url);
        exit();
    }

    /**
     * JSON response
     */
    public static function jsonResponse($success, $message, $data = null) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data
        ]);
        exit();
    }
}
?>