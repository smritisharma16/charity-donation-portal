<?php
// Session management and authentication helpers

// Start session safely
function session_start_secure(): void {
    if (session_status() === PHP_SESSION_NONE) {
        // Secure session cookie settings
        $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', $secure ? '1' : '0');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.use_strict_mode', '1');
        session_start();
    }
}

// Generate and store CSRF token
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validate CSRF token
function validate_csrf_token(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Check if user is logged in
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_name']);
}

// Get current user ID
function current_user_id(): ?int {
    return $_SESSION['user_id'] ?? null;
}

// Get current user name
function current_user_name(): ?string {
    return $_SESSION['user_name'] ?? null;
}

// Get current user role
function current_user_role(): ?string {
    return $_SESSION['user_role'] ?? null;
}

// Check if current user is admin
function is_admin(): bool {
    return current_user_role() === 'admin';
}

// Require admin access (redirect if not admin)
function require_admin(): void {
    if (!is_admin()) {
        header('Location: /charity_portal/index.php');
        exit;
    }
}

// Login user (regenerate session ID and store user data)
function login_user(int $user_id, string $user_name, string $role = 'user'): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_name'] = $user_name;
    $_SESSION['user_role'] = $role;
}

// Logout user (clear and destroy session)
function logout_user(): void {
    $_SESSION = [];

    // Expire session cookie
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

// Require authentication (redirect to login if not logged in)
function require_auth(): void {
    if (!is_logged_in()) {
        header('Location: /charity_portal/login.php');
        exit;
    }
}

// Redirect if already logged in
function redirect_if_logged_in(): void {
    if (is_logged_in()) {
        header('Location: /charity_portal/index.php');
        exit;
    }
}

// Sanitize output
function esc(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}