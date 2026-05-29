<?php
// includes/config.php - Global site configuration
require_once __DIR__ . '/env_loader.php';

date_default_timezone_set('Asia/Kolkata');

// Environment Detection
$host = $_SERVER['HTTP_HOST'] ?? '';
$is_local = (
    php_sapi_name() === 'cli' || 
    stripos($host, 'localhost') !== false || 
    $_SERVER['REMOTE_ADDR'] === '127.0.0.1' ||
    $_SERVER['REMOTE_ADDR'] === '::1'
);

// If the domain is manvaasam.com, it is definitely NOT local
if (stripos($host, 'manvaasam.com') !== false) {
    $is_local = false;
}

if ($is_local) {
    define('BASE_URL', '/Final_Hrm_portal');
    define('DB_HOST', env('DB_HOST', 'localhost'));
    define('DB_PORT', env('DB_PORT', '3308'));
    define('DB_NAME', env('DB_NAME', 'thala'));
    define('DB_USER', env('DB_USER', 'root'));
    define('DB_PASS', env('DB_PASS', ''));
} else {
    // FORCE PRODUCTION ROOT
    define('BASE_URL', ''); 
    
    // Handle cases where DB_HOST might have the port included
    $raw_host = env('DB_HOST_PROD', env('DB_HOST', '127.0.0.1'));
    $host_parts = explode(':', $raw_host);
    
    define('DB_HOST', $host_parts[0]);
    define('DB_PORT', $host_parts[1] ?? env('DB_PORT_PROD', env('DB_PORT', '3306')));
    define('DB_NAME', env('DB_NAME_PROD', env('DB_NAME', '')));
    define('DB_USER', env('DB_USER_PROD', env('DB_USER', '')));
    define('DB_PASS', env('DB_PASS_PROD', env('DB_PASS', '')));
}

// Helper: build full URL
function url($path = '') {
    $path = preg_replace('/\.php$/', '', $path);
    return BASE_URL . '/' . ltrim($path, '/');
}

// Helper: redirect with BASE_URL prefix
function redirect($path) {
    $path = preg_replace('/\.php$/', '', $path);
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit();
}

// SMTP CONFIGURATION
define('MAIL_HOST', env('MAIL_HOST', 'smtp.gmail.com'));
define('MAIL_USER', env('MAIL_USER', ''));
define('MAIL_PASS', env('MAIL_PASS', ''));
define('MAIL_PORT', env('MAIL_PORT', 587)); 
define('MAIL_FROM_NAME', env('MAIL_FROM_NAME', 'Manvaasam HRM'));

// Asset Versioning
define('ASSET_VERSION', env('ASSET_VERSION', '1.0.0'));
?>
