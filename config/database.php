<?php
/**
 * Database & App Configuration - PostgreSQL
 * Smart Attendance System
 */

// Basic Settings - PostgreSQL
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_USER', 'postgres');
define('DB_PASS', 'jay');
define('DB_NAME', 'smart_attendance');

// App Settings
define('SITE_NAME', 'Smart Attendance System');
define('SESSION_TIMEOUT', 1800); // 30 minutes in seconds

// Set Timezone to Asia/Kolkata (Indian Standard Time) or User Local Time
date_default_timezone_set('Asia/Kolkata');

try {
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

/**
 * Secure Session Start
 */
function secure_session_start() {
    if (session_status() === PHP_SESSION_NONE) {
        // Force sessions to only use cookies
        if (ini_set('session.use_only_cookies', 1) === FALSE) {
            header("Location: error.php?err=Could not initiate a safe session (ini_set)");
            exit();
        }
        
        // Get current cookie params
        $cookieParams = session_get_cookie_params();
        
        // Set parameters
        session_set_cookie_params([
            'lifetime' => 0, // Session cookie
            'path' => $cookieParams['path'],
            'domain' => $cookieParams['domain'],
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // True if HTTPS
            'httponly' => true, // Prevents JavaScript access to session cookie
            'samesite' => 'Strict'
        ]);
        
        session_start();
    }
}

/**
 * Check if Admin is logged in
 */
function is_logged_in() {
    secure_session_start();
    
    // Check session existence
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        return false;
    }
    
    // Check session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        // Session expired
        session_unset();
        session_destroy();
        return false;
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
    return true;
}

/**
 * Redirect helper
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * XSS Clean helper for output
 */
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF Token
 */
function get_csrf_token() {
    secure_session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 */
function verify_csrf_token($token) {
    secure_session_start();
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Safe Input Sanitization
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
