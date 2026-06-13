<?php
/**
 * Users Management - Add
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireAdmin();

$errors = [];
$formData = [
    'username' => '',
    'name' => '',
    'role' => 'sales_agent'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'username' => sanitize($_POST['username'] ?? ''),
        'name' => sanitize($_POST['name'] ?? ''),
        'role' => sanitize($_POST['role'] ?? 'sales_agent')
    ];
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($formData['username'])) {
        $errors[] = 'Username is required.';
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$formData['username']]);
        if ($stmt->fetch()) {
            $errors[] = 'Username already exists.';
        }
    }
    
    if (empty($formData['name'])) {
        $errors[] = 'Name is required.';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }
    
    if (empty($errors)) {
        $hashedPassword = hashPassword($password);
        
        $stmt = $pdo->prepare("
            INSERT INTO users (username, password, name, role) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $formData['username'],
            $hashedPassword,
            $formData['name'],
            $formData['role']
        ]);
        
        logActivity($pdo, 'CREATE_USER: ' . $formData['username']);
        redirect('/sales-system/modules/users/index.php', 'User created successfully!');
    }
}

renderHeader('Add User', 'admin');
?>

<div class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-bold text-beige mb-6">Add New User</h1>
    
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
            <div>
                <label for="username" class="block text-beige mb-2">Username *</label>
                <input type="text" id="username" name="username" 
                       value="<?= htmlspecialchars($formData['username']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                       required>
            </div>
            
            <div>
                <label for="name" class="block text-beige mb-2">Name *</label>
                <input type="text" id="name" name="name" 
                       value="<?= htmlspecialchars($formData['name']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                       required>
            </div>
            
            <div>
                <label for="role" class="block text-beige mb-2">Role *</label>
                <select id="role" name="role" 
                        class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
                    <option value="sales_agent" <?= $formData['role'] === 'sales_agent' ? 'selected' : '' ?>>Sales Agent</option>
                    <option value="admin" <?= $formData['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            
            <div>
                <label for="password" class="block text-beige mb-2">Password *</label>
                <input type="password" id="password" name="password" 
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                       required>
            </div>
            
            <div>
                <label for="confirm_password" class="block text-beige mb-2">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" 
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                       required>
            </div>
        </div>
        
        <div class="flex justify-end gap-4 mt-6">
            <a href="index.php" class="px-6 py-2 rounded border border-warmgray text-beige hover:bg-warmgray/20 transition">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 rounded bg-terracotta hover:bg-maroon text-white font-semibold transition">
                Create User
            </button>
        </div>
    </form>
</div>

<?php renderFooter(); ?>
