<?php
/**
 * Login Page
 * Sales Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: /sales-system/public/dashboard.php');
    exit;
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            // DUAL-ROLE LOGIN: Check users table first (staff)
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && verifyPassword($password, $user['password'])) {
                // Staff login successful
                loginUser($user);
                logActivity($pdo, 'User logged in successfully');
                header('Location: /sales-system/public/dashboard.php');
                exit;
            }
            
            // Check customers table (customer login)
            // Support both username and email login
            $stmt = $pdo->prepare("
                SELECT * FROM customers 
                WHERE (username = ? OR email = ?) 
                AND password IS NOT NULL 
                LIMIT 1
            ");
            $stmt->execute([$username, $username]);
            $customer = $stmt->fetch();
            
            if ($customer && verifyPassword($password, $customer['password'])) {
                // Customer login successful
                loginCustomer($customer);
                header('Location: /sales-system/public/customer_portal.php');
                exit;
            }
            
            // No match in either table
            $error = 'Invalid username or password.';
            
        } catch (PDOException $e) {
            $error = 'An error occurred. Please try again later.';
            error_log('Login error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sales AR System</title>
    <!-- Tailwind CSS v4 (Compiled) -->
    <link rel="stylesheet" href="/sales-system/assets/css/styles.css">
</head>
<body class="bg-charcoal min-h-screen flex items-center justify-center">
    <div class="bg-darkcharcoal p-8 rounded-lg shadow-xl w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-beige">Sales AR System</h1>
            <p class="text-white mt-2">Sign in to your account</p>
        </div>
        
        <?php if ($error): ?>
        <div class="bg-red-600 text-white px-4 py-3 rounded mb-4">
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['logout'])): ?>
        <div class="bg-green-600 text-white px-4 py-3 rounded mb-4">
            <?php if (isset($_GET['customer'])): ?>
                ✓ You have been logged out successfully. Welcome back!
            <?php else: ?>
                You have been logged out successfully.
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error']) && $_GET['error'] === 'session_invalid'): ?>
        <div class="bg-yellow-600 text-white px-4 py-3 rounded mb-4">
            Your session has expired or is invalid. Please login again.
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-4">
                <label for="username" class="block text-beige mb-2">Username</label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                       placeholder="Enter your username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required>
            </div>
            
            <div class="mb-6">
                <label for="password" class="block text-beige mb-2">Password</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                       placeholder="Enter your password"
                       required>
            </div>
            
            <button type="submit" 
                    class="w-full bg-terracotta hover:bg-maroon text-white font-bold py-3 px-4 rounded transition duration-200">
                Sign In
            </button>
        </form>
        
        <div class="mt-6 text-center text-white text-sm">
            <p>Default Staff: admin / admin123</p>
            <p class="mt-1">Default Customer: testcustomer / test123</p>
        </div>
    </div>
</body>
</html>
