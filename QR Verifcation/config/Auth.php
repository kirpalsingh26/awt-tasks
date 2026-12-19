<?php
/**
 * Authentication and Access Control Manager
 */

require_once __DIR__ . '/config.php';

class Auth {
    /**
     * Start secure session
     */
    public static function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            $cookieParams = [
                'lifetime' => SESSION_LIFETIME,
                'path'     => '/',
                'domain'   => '',
                'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax'
            ];
            session_set_cookie_params($cookieParams);
            session_start();
        }

        // Initialize CSRF token if absent
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    /**
     * Log in a user
     */
    public static function login(array $user, array $profile = []): void {
        self::startSession();
        // Prevent session fixation
        session_regenerate_id(true);

        $_SESSION['user_id']  = (int)$user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email']    = $user['email'];
        $_SESSION['role']     = $user['role'];
        $_SESSION['profile']  = $profile;
        $_SESSION['logged_in_at'] = time();
    }

    /**
     * Log out current user
     */
    public static function logout(): void {
        self::startSession();
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();
    }

    /**
     * Check if user is authenticated
     */
    public static function check(): bool {
        self::startSession();
        return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
    }

    /**
     * Get current user ID
     */
    public static function id(): ?int {
        self::startSession();
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Get current user array
     */
    public static function user(): ?array {
        self::startSession();
        if (!self::check()) {
            return null;
        }
        return [
            'id'       => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? null,
            'email'    => $_SESSION['email'] ?? null,
            'role'     => $_SESSION['role'] ?? null,
            'profile'  => $_SESSION['profile'] ?? []
        ];
    }

    /**
     * Get current user role
     */
    public static function role(): ?string {
        self::startSession();
        return $_SESSION['role'] ?? null;
    }

    /**
     * Get current user username
     */
    public static function username(): ?string {
        self::startSession();
        return $_SESSION['username'] ?? null;
    }

    /**
     * Get current user profile details
     */
    public static function profile(): array {
        self::startSession();
        return $_SESSION['profile'] ?? [];
    }

    /**
     * Ensure user is logged in
     */
    public static function requireLogin(): void {
        if (!self::check()) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
            header('Location: ' . BASE_URL . '/index.php?page=login');
            exit;
        }
    }

    /**
     * Require specific role(s)
     *
     * @param string|array $roles Single role string or array of allowed roles
     */
    public static function requireRole($roles): void {
        self::requireLogin();
        
        $roles = (array)$roles;
        $currentRole = self::role();

        if (!in_array($currentRole, $roles, true)) {
            http_response_code(403);
            require_once __DIR__ . '/../views/layouts/403.php';
            exit;
        }
    }

    /**
     * Get current CSRF token
     */
    public static function csrfToken(): string {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate submitted CSRF token
     */
    public static function validateCsrf(?string $token): bool {
        self::startSession();
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Verify password hash (supports bcrypt and fallback)
     */
    public static function verifyPassword(string $password, string $hash): bool {
        if (password_verify($password, $hash)) {
            return true;
        }
        // Fallback for raw SHA-256
        if (hash_equals(hash('sha256', $password), $hash)) {
            return true;
        }
        return false;
    }

    /**
     * Hash password securely
     */
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
