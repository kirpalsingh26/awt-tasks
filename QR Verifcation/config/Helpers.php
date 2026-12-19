<?php
/**
 * Global Helper Functions
 */

require_once __DIR__ . '/config.php';

/**
 * Escape string for safe HTML output (XSS protection)
 */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generate application URL
 */
function url(string $path = '', array $params = []): string {
    $path = ltrim($path, '/');
    $url = BASE_URL . ($path ? '/' . $path : '');
    if (!empty($params)) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
    }
    return $url;
}

/**
 * Redirect to specified path
 */
function redirect(string $path, array $params = []): void {
    header('Location: ' . url($path, $params));
    exit;
}

/**
 * Return JSON response and terminate script
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Set flash message in session
 */
function setFlash(string $type, string $message): void {
    Auth::startSession();
    $_SESSION['flash_messages'][] = [
        'type'    => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Retrieve and clear flash messages
 */
function getFlashes(): array {
    Auth::startSession();
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $flashes;
}

/**
 * Format datetime string into human readable format
 */
function formatDateTime(?string $datetime, string $format = 'd M Y, h:i A'): string {
    if (!$datetime) return 'N/A';
    try {
        $dt = new DateTime($datetime);
        return $dt->format($format);
    } catch (Exception $e) {
        return $datetime;
    }
}

/**
 * Format time only
 */
function formatTime(?string $time, string $format = 'h:i A'): string {
    if (!$time) return 'N/A';
    try {
        $dt = new DateTime($time);
        return $dt->format($format);
    } catch (Exception $e) {
        return $time;
    }
}

/**
 * Format date only
 */
function formatDate(?string $date, string $format = 'd M Y'): string {
    if (!$date) return 'N/A';
    try {
        $dt = new DateTime($date);
        return $dt->format($format);
    } catch (Exception $e) {
        return $date;
    }
}

/**
 * Generate cryptographically secure random token
 */
function generateSecureToken(int $bytes = 24): string {
    return bin2hex(random_bytes($bytes));
}

/**
 * Check if request is AJAX
 */
function isAjax(): bool {
    return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
           (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) ||
           (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
}
