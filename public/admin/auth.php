<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Admin Authentication & Session Management
 * Location: public/admin/auth.php
 * ==============================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    // Configure secure session cookie
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? 80) == 443;
    session_set_cookie_params([
        'lifetime' => 86400 * 7, // 7 days
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once __DIR__ . '/../api/db.php';

/**
 * Generate or get CSRF token
 */
function get_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf_token(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if current user is logged in
 */
function is_logged_in(): bool {
    return !empty($_SESSION['admin_user_id']) && !empty($_SESSION['admin_username']);
}

/**
 * Require authentication; redirect to login if not authenticated
 */
function require_login(): void {
    if (!is_logged_in()) {
        $currentUri = $_SERVER['REQUEST_URI'] ?? '/admin/';
        header('Location: /admin/login.php?redirect=' . urlencode($currentUri));
        exit;
    }
}

/**
 * Attempt login with username/email and password
 */
function attempt_login(string $identity, string $password): array {
    $identity = trim($identity);
    $password = trim($password);

    if (empty($identity) || empty($password)) {
        return ['success' => false, 'message' => 'Please enter both username and password.'];
    }

    try {
        $pdo = get_db();
        $stmt = $pdo->prepare("
            SELECT id, username, email, password_hash, full_name, role, status 
            FROM admin_users 
            WHERE (username = ? OR email = ?) AND status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$identity, $identity]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            // Optional: simulate brief sleep to mitigate timing attacks
            usleep(200000);
            return ['success' => false, 'message' => 'Invalid credentials. Please try again.'];
        }

        // Session fixation protection
        session_regenerate_id(true);

        $_SESSION['admin_user_id']  = (int)$user['id'];
        $_SESSION['admin_username'] = $user['username'];
        $_SESSION['admin_email']    = $user['email'];
        $_SESSION['admin_fullname'] = $user['full_name'];
        $_SESSION['admin_role']     = $user['role'];
        $_SESSION['admin_logged_at'] = time();

        // Update last login timestamp
        $update = $pdo->prepare("UPDATE admin_users SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
        $update->execute([$user['id']]);

        return ['success' => true, 'user' => $user];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error occurred during login.'];
    }
}

/**
 * Log out user and destroy session
 */
function logout(): void {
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
 * Flash message helpers
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

