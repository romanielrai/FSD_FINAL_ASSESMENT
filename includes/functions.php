<?php
/**
 * Helper Functions
 * Contains security, validation, and utility functions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize output to prevent XSS attacks
 */
function sanitize($data): string {
    return htmlspecialchars(string: $data, flags: ENT_QUOTES, encoding: 'UTF-8');
}

/**
 * Validate and sanitize input
 */
function cleanInput($data): string {
    $data = trim(string: $data);
    $data = stripslashes(string: $data);
    return $data;
}

/**
 * Generate CSRF token
 */
function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(string: random_bytes(length: 32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token): bool {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Require login
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header(header: 'Location: login.php');
        exit();
    }
}

/**
 * Require admin access
 */
function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        $_SESSION['error'] = "Access denied. Admin privileges required.";
        header(header: 'Location: index.php');
        exit();
    }
}

/**
 * Set flash message
 */
function setMessage($message, $type = 'info'): void {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

/**
 * Get and clear flash message
 */
function getMessage(): array|null {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

/**
 * Validate email
 */
function validateEmail($email): mixed {
    return filter_var(value: $email, filter: FILTER_VALIDATE_EMAIL);
}

/**
 * Validate phone number (basic validation)
 */
function validatePhone($phone): bool|int {
    return preg_match(pattern: '/^[0-9\+\-\(\)\s]{10,20}$/', subject: $phone);
}

/**
 * Format price
 */
function formatPrice($price): string {
    return '$' . number_format(num: $price, decimals: 2);
}

/**
 * Generate unique order number
 */
function generateOrderNumber(): string {
    return 'ORD-' . date(format: 'Y') . '-' . str_pad(string: rand(min: 1, max: 9999), length: 4, pad_string: '0', pad_type: STR_PAD_LEFT);
}

/**
 * Calculate order total from cart
 */
function calculateCartTotal($cart): float|int {
    $total = 0;
    foreach ($cart as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}

/**
 * Redirect with message
 */
function redirect($url, $message = null, $type = 'info') {
    if ($message) {
        setMessage(message: $message, type: $type);
    }
    header(header: "Location: $url");
    exit();
}

/**
 * Get current page name
 */
function getCurrentPage(): string {
    return basename(path: $_SERVER['PHP_SELF']);
}

/**
 * Debug function (disable in production)
 */
function debug($data, $die = false): void {
    echo '<pre>';
    print_r(value: $data);
    echo '</pre>';
    if ($die) die();
}
?>