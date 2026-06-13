<?php
/**
 * Logout Handler
 * Sales Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/auth.php';

// Check if this is a customer logout
$isCustomer = isset($_GET['customer']) && $_GET['customer'] == '1';

if ($isCustomer) {
    // Customer logout
    if (isCustomerLoggedIn()) {
        // No activity logging for customers (optional feature for future)
        logoutCustomer();
    }
    header('Location: /sales-system/public/login.php?logout=1&customer=1');
    exit;
} else {
    // Staff/user logout
    // Log the logout action before destroying session
    if (isLoggedIn()) {
        logActivity($pdo, 'LOGOUT');
    }
    
    logoutUser();
    
    header('Location: /sales-system/public/login.php?logout=1');
    exit;
}
