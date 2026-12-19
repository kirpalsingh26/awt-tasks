<?php
/**
 * Application Configuration
 * QR Code-Based Student Attendance Verification System
 */

// Error reporting for development (set to 0 in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Application Constants
define('APP_NAME', 'SmartQR Attendance System');
define('APP_VERSION', '1.0.0');
define('APP_INSTITUTION', 'Department of Computer Science & Engineering');

// Database Configuration (Default XAMPP / phpMyAdmin credentials)
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'qr_attendance');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Auto-detect Base URL dynamically so it works in any directory or virtual host
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Determine the script directory relative to document root
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    // Strip trailing slash if present
    $scriptDir = rtrim($scriptDir, '/');
    
    define('BASE_URL', $protocol . $host . $scriptDir);
}

// Session Lifetime (2 hours)
define('SESSION_LIFETIME', 7200);

// QR Code Verification Defaults
define('QR_TOKEN_PREFIX', 'QRTK');
define('QR_TOKEN_EXPIRY_DAYS', 30);
