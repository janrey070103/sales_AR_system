<?php
/**
 * Customer Login Page
 * Sales Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

// Redirect if already logged in
if (isCustomerLoggedIn()) {
    header('Location: customer_portal.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailOrUsername = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // DEBUG: Log login attempt
    error_log("Customer login attempt - Email/Username: {$emailOrUsername}");
    
    if (empty($emailOrUsername) || empty($password)) {
        $error = 'Please enter both email/username and password.';
        error_log("Login failed - Empty credentials");
    } else {
        // Fetch customer by email OR username
        $stmt = $pdo->prepare("
            SELECT * FROM customers 
            WHERE (email = ? OR username = ?) 
            AND password IS NOT NULL
        ");
        $stmt->execute([$emailOrUsername, $emailOrUsername]);
        $customer = $stmt->fetch();
        
        // DEBUG: Log customer lookup
        error_log("Customer lookup - Found: " . ($customer ? 'YES' : 'NO'));
        if ($customer) {
            error_log("Customer ID: {$customer['id']}, Has password: " . (!empty($customer['password']) ? 'YES' : 'NO'));
        }
        
        if ($customer && !empty($customer['password']) && verifyPassword($password, $customer['password'])) {
            // DEBUG: Login successful
            error_log("Login successful - Customer ID: {$customer['id']}");
            
            // Login successful
            loginCustomer($customer);
            
            // DEBUG: Session set
            error_log("Session customer_id: " . ($_SESSION['customer_id'] ?? 'NOT SET'));
            
            header('Location: customer_portal.php');
            exit;
        } else {
            // DEBUG: Login failed
            if (!$customer) {
                error_log("Login failed - Customer not found");
            } elseif (empty($customer['password'])) {
                error_log("Login failed - No password set for customer");
            } else {
                error_log("Login failed - Password verification failed");
            }
            $error = 'Invalid email/username or password.';
        }
    }
}

// Get error from URL if session invalid
if (isset($_GET['error']) && $_GET['error'] === 'session_invalid') {
    $error = 'Your session has expired. Please login again.';
}

// Get logout success message
if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $success = 'You have been successfully logged out.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - Sales AR System</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body class="bg-charcoal min-h-screen flex items-center justify-center">
    <div class="w-full max-w-md mx-4">
        <!-- Logo/Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-white mb-2">Customer Portal</h1>
            <p class="text-white/70">Sales AR System</p>
        </div>
        
        <!-- Login Card -->
        <div class="bg-darkcharcoal rounded-lg shadow-2xl p-8">
            <h2 class="text-2xl font-bold text-white mb-6 text-center">Welcome Back</h2>
            
            <?php if ($success): ?>
            <div class="bg-green-600 text-white px-4 py-3 rounded mb-6">
                <?= htmlspecialchars($success) ?>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="bg-red-600 text-white px-4 py-3 rounded mb-6">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label for="email" class="block text-white font-semibold mb-2">Email or Username</label>
                    <input type="text" id="email" name="email" 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           class="w-full px-4 py-3 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                           placeholder="email@example.com or username"
                           required autofocus>
                </div>
                
                <div class="mb-6">
                    <label for="password" class="block text-white font-semibold mb-2">Password</label>
                    <input type="password" id="password" name="password" 
                           class="w-full px-4 py-3 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                           placeholder="Enter your password"
                           required>
                </div>
                
                <button type="submit" 
                        class="w-full bg-terracotta hover:bg-maroon text-white font-bold py-3 rounded transition duration-200">
                    Login to Portal
                </button>
            </form>
            
            <div class="mt-6 text-center">
                <p class="text-white/70 text-sm">
                    Don't have an account? Contact your sales representative.
                </p>
            </div>
        </div>
        
        <!-- Staff Login Link -->
        <div class="mt-6 text-center">
            <a href="login.php" class="text-terracotta hover:text-maroon text-sm">
                Staff Login →
            </a>
        </div>
    </div>
</body>
</html>
