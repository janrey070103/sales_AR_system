<?php
/**
 * Authentication & Session Management
 * Sales Management System
 */

// Start session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// Regenerate session ID periodically for security
if (!isset($_SESSION['last_regeneration'])) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if customer is logged in
 * @return bool
 */
function isCustomerLoggedIn() {
    return isset($_SESSION['customer_id']) && !empty($_SESSION['customer_id']);
}

/**
 * Require user to be logged in, redirect to login if not
 */
function requireLogin() {
    if (!isLoggedIn() || !validateSession()) {
        logoutUser();
        header('Location: /sales-system/public/login.php?error=session_invalid');
        exit;
    }
}

/**
 * Require customer to be logged in, redirect to customer login if not
 */
function requireCustomer() {
    if (!isCustomerLoggedIn() || !validateCustomerSession()) {
        logoutCustomer();
        header('Location: /sales-system/public/customer_login.php?error=session_invalid');
        exit;
    }
}

/**
 * Require user to have admin role
 */
function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: /sales-system/public/dashboard.php?error=unauthorized');
        exit;
    }
}

/**
 * Get current user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 * @return string|null
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current username
 * @return string|null
 */
function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

/**
 * Get current customer ID
 * @return int|null
 */
function getCurrentCustomerId() {
    return $_SESSION['customer_id'] ?? null;
}

/**
 * Get current customer name
 * @return string|null
 */
function getCurrentCustomerName() {
    return $_SESSION['customer_name'] ?? null;
}

/**
 * Get current customer email
 * @return string|null
 */
function getCurrentCustomerEmail() {
    return $_SESSION['customer_email'] ?? null;
}

/**
 * Login user - set session variables
 * @param array $user User data from database
 */
function loginUser($user) {
    // Regenerate session ID on login to prevent session fixation
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['name'];
    $_SESSION['login_time'] = time();
    $_SESSION['last_regeneration'] = time();
    $_SESSION['user_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
}

/**
 * Login customer - set session variables
 * @param array $customer Customer data from database
 */
function loginCustomer($customer) {
    // Regenerate session ID on login to prevent session fixation
    session_regenerate_id(true);
    
    $_SESSION['customer_id'] = $customer['id'];
    $_SESSION['customer_name'] = $customer['name'];
    $_SESSION['customer_email'] = $customer['email'];
    $_SESSION['customer_role'] = 'customer';
    $_SESSION['login_time'] = time();
    $_SESSION['last_regeneration'] = time();
    $_SESSION['customer_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
    $_SESSION['customer_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
}

/**
 * Logout user - destroy session
 */
function logoutUser() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Logout customer - destroy session
 */
function logoutCustomer() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Verify password against hash
 * @param string $password Plain password
 * @param string $hash Hashed password
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Hash password for storage
 * @param string $password Plain password
 * @return string Hashed password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Log user activity to audit log
 * @param PDO $pdo Database connection
 * @param string $action Action performed
 */
function logActivity($pdo, $action) {
    $userId = getCurrentUserId();
    if ($userId) {
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action) VALUES (?, ?)");
        $stmt->execute([$userId, $action]);
    }
}

/**
 * Validate session security
 * @return bool
 */
function validateSession() {
    // Check if IP address matches
    if (isset($_SESSION['user_ip']) && $_SESSION['user_ip'] !== ($_SERVER['REMOTE_ADDR'] ?? '')) {
        return false;
    }
    
    // Check if user agent matches
    if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
        return false;
    }
    
    return true;
}

/**
 * Validate customer session security
 * @return bool
 */
function validateCustomerSession() {
    // Check if IP address matches
    if (isset($_SESSION['customer_ip']) && $_SESSION['customer_ip'] !== ($_SERVER['REMOTE_ADDR'] ?? '')) {
        return false;
    }
    
    // Check if customer agent matches
    if (isset($_SESSION['customer_agent']) && $_SESSION['customer_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
        return false;
    }
    
    return true;
}
