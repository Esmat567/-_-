<?php
/**
 * Application Constants
 */

// Base URL
define('BASE_URL', 'http://localhost/supermarket-website/');
define('ADMIN_URL', BASE_URL . 'admin/');
define('PUBLIC_URL', BASE_URL);

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads/');
define('UPLOADS_URL', BASE_URL . 'uploads/');

// Images
define('PRODUCT_IMAGE_PATH', UPLOAD_PATH . 'products/');
define('PRODUCT_IMAGE_URL', UPLOADS_URL . 'products/');

// Pagination
define('ITEMS_PER_PAGE', 10);

// Session timeout (in seconds)
define('SESSION_TIMEOUT', 3600);

// Currency
define('CURRENCY', '$');
define('CURRENCY_CODE', 'USD');

// Email Configuration
define('ADMIN_EMAIL', 'admin@supermarket.com');
define('SUPPORT_EMAIL', 'support@supermarket.com');

// Security
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_HASH_OPTIONS', ['cost' => 12]);

// File Upload Limits
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// Error Handling
define('SHOW_ERRORS', true);
if (SHOW_ERRORS) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
}
?>