<?php
// Test if customer_portal.php loads without errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing customer portal includes...\n\n";

try {
    echo "1. Loading database...";
    require_once __DIR__ . '/../config/database.php';
    echo " ✓\n";
    
    echo "2. Loading auth...";
    require_once __DIR__ . '/../core/auth.php';
    echo " ✓\n";
    
    echo "3. Loading helpers...";
    require_once __DIR__ . '/../core/helpers.php';
    echo " ✓\n";
    
    echo "4. Loading customer_layout...";
    require_once __DIR__ . '/../core/customer_layout.php';
    echo " ✓\n";
    
    echo "\n5. Testing if customer is logged in: ";
    if (isCustomerLoggedIn()) {
        echo "YES\n";
        echo "   Customer ID: " . getCurrentCustomerId() . "\n";
        echo "   Customer Name: " . getCurrentCustomerName() . "\n";
    } else {
        echo "NO - You need to login first!\n";
        echo "   Visit: http://localhost/sales-system/public/customer_login.php\n";
        echo "   Or: http://localhost/sales-system/public/debug_login.php\n";
    }
    
    echo "\nAll includes loaded successfully!\n";
    echo "If you're logged in, customer_portal.php should work.\n";
    
} catch (Exception $e) {
    echo " ✗\n";
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}
?>
