<!DOCTYPE html>
<html>
<head>
    <title>Customer Login Debug</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1a1a1a; color: #fff; }
        .success { color: #4ade80; }
        .error { color: #f87171; }
        .info { color: #60a5fa; }
        .box { background: #2a2a2a; padding: 15px; margin: 10px 0; border-radius: 5px; }
        button { background: #c2774b; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        button:hover { background: #8b2e0b; }
        input { background: #1a1a1a; color: white; border: 1px solid #4a4a4a; padding: 10px; margin: 5px; border-radius: 5px; width: 300px; }
    </style>
</head>
<body>
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

echo "<h1>🔍 Customer Login Diagnostics</h1>";

// Test 1: Database Connection
echo "<div class='box'>";
echo "<h2>Test 1: Database Connection</h2>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM customers");
    $result = $stmt->fetch();
    echo "<p class='success'>✓ Database connected successfully</p>";
    echo "<p class='info'>Total customers: {$result['cnt']}</p>";
} catch (Exception $e) {
    echo "<p class='error'>✗ Database error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 2: Check customer exists
echo "<div class='box'>";
echo "<h2>Test 2: Check arvin@gmail.com</h2>";
$stmt = $pdo->prepare("SELECT id, name, email, LENGTH(password) as pwd_len FROM customers WHERE email = ?");
$stmt->execute(['arvin@gmail.com']);
$customer = $stmt->fetch();

if ($customer) {
    echo "<p class='success'>✓ Customer found</p>";
    echo "<p class='info'>ID: {$customer['id']}</p>";
    echo "<p class='info'>Name: {$customer['name']}</p>";
    echo "<p class='info'>Email: {$customer['email']}</p>";
    echo "<p class='info'>Password length: {$customer['pwd_len']} chars</p>";
    if ($customer['pwd_len'] == 60) {
        echo "<p class='success'>✓ Password hash looks valid (60 chars)</p>";
    } else {
        echo "<p class='error'>✗ Password hash invalid length</p>";
    }
} else {
    echo "<p class='error'>✗ Customer not found</p>";
}
echo "</div>";

// Test 3: Session test
echo "<div class='box'>";
echo "<h2>Test 3: Session Status</h2>";
echo "<p class='info'>Session ID: " . session_id() . "</p>";
echo "<p class='info'>Customer logged in: " . (isCustomerLoggedIn() ? 'YES' : 'NO') . "</p>";
if (isCustomerLoggedIn()) {
    echo "<p class='info'>Customer ID: " . getCurrentCustomerId() . "</p>";
    echo "<p class='info'>Customer Name: " . getCurrentCustomerName() . "</p>";
}
echo "</div>";

// Test 4: Manual Login Test
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_login'])) {
    echo "<div class='box'>";
    echo "<h2>Test 4: Manual Login Attempt</h2>";
    
    $testEmail = $_POST['email'] ?? '';
    $testPassword = $_POST['password'] ?? '';
    
    echo "<p class='info'>Testing with email: {$testEmail}</p>";
    
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ?");
    $stmt->execute([$testEmail]);
    $testCustomer = $stmt->fetch();
    
    if (!$testCustomer) {
        echo "<p class='error'>✗ Customer not found</p>";
    } elseif (empty($testCustomer['password'])) {
        echo "<p class='error'>✗ Customer has no password set</p>";
    } else {
        $verified = verifyPassword($testPassword, $testCustomer['password']);
        echo "<p class='" . ($verified ? 'success' : 'error') . "'>";
        echo ($verified ? '✓' : '✗') . " Password verification: " . ($verified ? 'SUCCESS' : 'FAILED');
        echo "</p>";
        
        if ($verified) {
            loginCustomer($testCustomer);
            echo "<p class='success'>✓ Session created</p>";
            echo "<p><a href='customer_portal.php' style='color: #4ade80;'>→ Go to Customer Portal</a></p>";
        }
    }
    echo "</div>";
}
?>

<div class='box'>
    <h2>Manual Login Test</h2>
    <form method="POST">
        <div>
            <input type="email" name="email" placeholder="Email" value="arvin@gmail.com" required>
        </div>
        <div>
            <input type="password" name="password" placeholder="Password" value="arvin123" required>
        </div>
        <div>
            <button type="submit" name="test_login">Test Login</button>
        </div>
    </form>
</div>

<div class='box'>
    <h2>Quick Actions</h2>
    <a href="customer_login.php"><button>Go to Customer Login Page</button></a>
    <?php if (isCustomerLoggedIn()): ?>
        <a href="customer_portal.php"><button>Go to Customer Portal</button></a>
        <a href="logout.php?customer=1"><button>Logout</button></a>
    <?php endif; ?>
</div>

</body>
</html>
