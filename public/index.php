<?php
/**
 * Main Entry Point
 * Redirects to appropriate dashboard based on user role
 * - Staff (admin/sales_agent) → dashboard.php
 * - Customer → customer_portal.php
 */

require_once __DIR__ . '/../core/auth.php';

// Check if user is logged in (staff)
if (isLoggedIn()) {
    header('Location: /sales-system/public/dashboard.php');
    exit;
}

// Check if customer is logged in
if (isCustomerLoggedIn()) {
    header('Location: /sales-system/public/customer_portal.php');
    exit;
}

// Not logged in - redirect to unified login
header('Location: /sales-system/public/login.php');
exit;
