<?php
/**
 * Customers Management - Edit
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    redirect('/sales-system/modules/customers/index.php', 'Invalid customer ID.', 'error');
}

// Fetch customer
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();

if (!$customer) {
    redirect('/sales-system/modules/customers/index.php', 'Customer not found.', 'error');
}

$errors = [];
$formData = [
    'name' => $customer['name'],
    'contact' => $customer['contact'],
    'address' => $customer['address'],
    'credit_limit' => $customer['credit_limit'],
    'credit_term_days' => $customer['credit_term_days'],
    'enable_web_account' => !empty($customer['email']),
    'email' => $customer['email'] ?? '',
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
            // Check for duplicate email (excluding current customer)
            $stmt = $pdo->prepare("SELECT id FROM customers WHERE email = ? AND id != ?");
            $stmt->execute([$formData['email'], $id]);
            if ($stmt->fetch()) {
                $errors[] = 'This email address is already registered to another customer.';
            }
        }
        
        // Password validation (only if provided)
        if (!empty($formData['password'])) {
            if (strlen($formData['password']) < 6) {
                $errors[] = 'Password must be at least 6 characters long.';
            } elseif ($formData['password'] !== $formData['confirm_password']) {
                $errors[] = 'Password and confirm password do not match.';
            }
        }
    }
    
    if (empty($errors)) {
        // Prepare data for update
        $email = $formData['enable_web_account'] ? $formData['email'] : null;
        
        // Only update password if a new one was provided
        if ($formData['enable_web_account'] && !empty($formData['password'])) {
            $password = hashPassword($formData['password']);
            $stmt = $pdo->prepare("
                UPDATE customers SET name = ?, contact = ?, address = ?, credit_limit = ?, credit_term_days = ?, email = ?, password = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $formData['name'],
                $formData['contact'],
                $formData['address'],
                $formData['credit_limit'],
                $formData['credit_term_days'],
                $email,
                $password,
                $id
            ]);
        } else {
            // Keep existing password or set to null if disabling account
            if (!$formData['enable_web_account']) {
                $password = null;
                $stmt = $pdo->prepare("
                    UPDATE customers SET name = ?, contact = ?, address = ?, credit_limit = ?, credit_term_days = ?, email = ?, password = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $formData['name'],
                    $formData['contact'],
                    $formData['address'],
                    $formData['credit_limit'],
                    $formData['credit_term_days'],
                    $email,
                    $password,
                    $id
                ]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE customers SET name = ?, contact = ?, address = ?, credit_limit = ?, credit_term_days = ?, email = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $formData['name'],
                    $formData['contact'],
                    $formData['address'],
                    $formData['credit_limit'],
                    $formData['credit_term_days'],
                    $email,
                    $id
                ]);
            }
        }
        
        $accountStatus = $formData['enable_web_account'] ? ' (web account enabled)' : '';
        logActivity($pdo, 'UPDATE_CUSTOMER: ' . $formData['name'] . $accountStatus);
        redirect('/sales-system/modules/customers/index.php', 'Customer updated successfully!' . $accountStatus);
    }
}

renderHeader('Edit Customer', 'customers');
?>

<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold text-white mb-6">Edit Customer</h1>
    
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
                    <label for="password" class="block text-white font-semibold mb-2">New Password</label>
                    <input type="password" id="password" name="password" 
                           class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                           placeholder="Leave blank to keep current password">
                </div>
                
                <div>
                    <label for="confirm_password" class="block text-white font-semibold mb-2">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                           placeholder="Re-enter new password">
                </div>
                
                <?php if ($formData['enable_web_account']): ?>
                <div class="md:col-span-2">
                    <p class="text-sm text-white/70">
                        <strong>Note:</strong> Leave password fields blank to keep the current password.
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="flex justify-end gap-4 mt-6">
            <a href="index.php" class="px-6 py-2 rounded border border-warmgray text-white hover:bg-warmgray/20 transition">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 rounded bg-terracotta hover:bg-maroon text-white font-semibold transition">
                Update Customer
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
    } else {
        fields.classList.add('hidden');
        emailInput.required = false;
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
