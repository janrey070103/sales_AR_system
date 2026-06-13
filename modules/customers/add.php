<?php
/**
 * Customers Management - Add
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireLogin();

$errors = [];
$formData = [
    'name' => '',
    'contact' => '',
    'address' => '',
    'credit_limit' => '0.00',
    'credit_term_days' => '0',
    'enable_web_account' => false,
    'email' => '',
    'password' => '',
    'confirm_password' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => sanitize($_POST['name'] ?? ''),
        'contact' => sanitize($_POST['contact'] ?? ''),
        'address' => sanitize($_POST['address'] ?? ''),
        'credit_limit' => floatval($_POST['credit_limit'] ?? 0),
        'credit_term_days' => intval($_POST['credit_term_days'] ?? 0),
        'enable_web_account' => isset($_POST['enable_web_account']),
        'email' => sanitize($_POST['email'] ?? ''),
        'username' => sanitize($_POST['username'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? ''
    ];
    
    // Validation
    if (empty($formData['name'])) {
        $errors[] = 'Customer name is required.';
    }
    
    if ($formData['credit_limit'] < 0) {
        $errors[] = 'Credit limit cannot be negative.';
    }
    
    // Web account validation
    if ($formData['enable_web_account']) {
        if (empty($formData['email'])) {
            $errors[] = 'Email is required when enabling web account.';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } else {
            // Check for duplicate email
            $stmt = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
            $stmt->execute([$formData['email']]);
            if ($stmt->fetch()) {
                $errors[] = 'This email address is already registered to another customer.';
            }
        }
        
        if (empty($formData['password'])) {
            $errors[] = 'Password is required when enabling web account.';
        } elseif (strlen($formData['password']) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        } elseif ($formData['password'] !== $formData['confirm_password']) {
            $errors[] = 'Password and confirm password do not match.';
        }
    }
    
    if (empty($errors)) {
        // Prepare data for insertion
        $email = $formData['enable_web_account'] ? $formData['email'] : null;
        $password = $formData['enable_web_account'] ? hashPassword($formData['password']) : null;
        
        $stmt = $pdo->prepare("
            INSERT INTO customers (name, contact, address, credit_limit, credit_term_days, email, password) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $formData['name'],
            $formData['contact'],
            $formData['address'],
            $formData['credit_limit'],
            $formData['credit_term_days'],
            $email,
            $password
        ]);
        
        $accountStatus = $formData['enable_web_account'] ? ' (with web account)' : '';
        logActivity($pdo, 'CREATE_CUSTOMER: ' . $formData['name'] . $accountStatus);
        redirect('/sales-system/modules/customers/index.php', 'Customer created successfully!' . $accountStatus);
    }
}

renderHeader('Add Customer', 'customers');
?>

<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold text-white mb-6">Add New Customer</h1>
    
    <?php if (!empty($errors)): ?>
    <div class="bg-red-600 text-white px-4 py-3 rounded mb-4">
        <ul class="list-disc list-inside">
            <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
    
    <form method="POST" class="bg-darkcharcoal rounded-lg p-6 shadow-lg">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label for="name" class="block text-white font-semibold mb-2">Customer Name *</label>
                <input type="text" id="name" name="name" 
                       value="<?= htmlspecialchars($formData['name']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                       required>
            </div>
            
            <div>
                <label for="contact" class="block text-white font-semibold mb-2">Contact Number</label>
                <input type="text" id="contact" name="contact" 
                       value="<?= htmlspecialchars($formData['contact']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
            </div>
            
            <div>
                <label for="credit_limit" class="block text-white font-semibold mb-2">Credit Limit</label>
                <input type="number" id="credit_limit" name="credit_limit" step="0.01" min="0"
                       value="<?= htmlspecialchars($formData['credit_limit']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
            </div>
            
            <div class="md:col-span-2">
                <label for="address" class="block text-white font-semibold mb-2">Address</label>
                <textarea id="address" name="address" rows="2"
                          class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"><?= htmlspecialchars($formData['address']) ?></textarea>
            </div>
            
            <div>
                <label for="credit_term_days" class="block text-white font-semibold mb-2">Credit Term (Days)</label>
                <input type="number" id="credit_term_days" name="credit_term_days" min="0"
                       value="<?= htmlspecialchars($formData['credit_term_days']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
            </div>
        </div>
        
        <!-- Web Account Section -->
        <div class="mt-6 pt-6 border-t border-warmgray">
            <div class="mb-4">
                <label class="flex items-center cursor-pointer">
                    <input type="checkbox" id="enable_web_account" name="enable_web_account" 
                           <?= $formData['enable_web_account'] ? 'checked' : '' ?>
                           onchange="toggleWebAccountFields()"
                           class="w-5 h-5 rounded bg-charcoal border-warmgray text-terracotta focus:ring-terracotta focus:ring-offset-0">
                    <span class="ml-3 text-white font-semibold">Enable Web Account</span>
                    <span class="ml-2 text-white/70 text-sm">(Allow customer to login online)</span>
                </label>
            </div>
            
            <div id="webAccountFields" class="<?= $formData['enable_web_account'] ? '' : 'hidden' ?> grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                <div class="md:col-span-2">
                    <label for="email" class="block text-white font-semibold mb-2">Email *</label>
                    <input type="email" id="email" name="email" 
                           value="<?= htmlspecialchars($formData['email']) ?>"
                           class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                           placeholder="customer@example.com">
                </div>
                
                <div>
                    <label for="password" class="block text-white font-semibold mb-2">Password *</label>
                    <input type="password" id="password" name="password" 
                           class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                           placeholder="Minimum 6 characters">
                </div>
                
                <div>
                    <label for="confirm_password" class="block text-white font-semibold mb-2">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                           placeholder="Re-enter password">
                </div>
            </div>
        </div>
        
        <div class="flex justify-end gap-4 mt-6">
            <a href="index.php" class="px-6 py-2 rounded border border-warmgray text-white hover:bg-warmgray/20 transition">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 rounded bg-terracotta hover:bg-maroon text-white font-semibold transition">
                Create Customer
            </button>
        </div>
    </form>
</div>

<script>
function toggleWebAccountFields() {
    const checkbox = document.getElementById('enable_web_account');
    const fields = document.getElementById('webAccountFields');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    if (checkbox.checked) {
        fields.classList.remove('hidden');
        emailInput.required = true;
        passwordInput.required = true;
        confirmPasswordInput.required = true;
    } else {
        fields.classList.add('hidden');
        emailInput.required = false;
        passwordInput.required = false;
        confirmPasswordInput.required = false;
        // Clear values when disabling
        emailInput.value = '';
        passwordInput.value = '';
        confirmPasswordInput.value = '';
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleWebAccountFields();
});
</script>

<?php renderFooter(); ?>
