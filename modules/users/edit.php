<?php
/**
 * Users Management - Edit
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    redirect('/sales-system/modules/users/index.php', 'Invalid user ID.', 'error');
}

// Fetch user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    redirect('/sales-system/modules/users/index.php', 'User not found.', 'error');
}

$errors = [];
$formData = [
    'username' => $user['username'],
    'name' => $user['name'],
    'role' => $user['role']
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
        // Check if username exists (excluding current user)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$formData['username'], $id]);
        if ($stmt->fetch()) {
            $errors[] = 'Username already exists.';
        }
    }
    
    if (empty($formData['name'])) {
        $errors[] = 'Name is required.';
    }
    
    // Password validation (only if provided)
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
    }
    
    if (empty($errors)) {
        if (!empty($password)) {
            $hashedPassword = hashPassword($password);
            $stmt = $pdo->prepare("
                UPDATE users SET username = ?, password = ?, name = ?, role = ? 
                WHERE id = ?
            ");
            $stmt->execute([
                $formData['username'],
                $hashedPassword,
                $formData['name'],
                $formData['role'],
                $id
            ]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE users SET username = ?, name = ?, role = ? 
                WHERE id = ?
            ");
            $stmt->execute([
                $formData['username'],
                $formData['name'],
                $formData['role'],
                $id
            ]);
        }
        
        logActivity($pdo, 'UPDATE_USER: ' . $formData['username']);
        redirect('/sales-system/modules/users/index.php', 'User updated successfully!');
    }
}

renderHeader('Edit User', 'admin');
?>

<div class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-bold text-beige mb-6">Edit User</h1>
    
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
                <label for="password" class="block text-beige mb-2">New Password (leave blank to keep current)</label>
                <input type="password" id="password" name="password" 
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
            </div>
            
            <div>
                <label for="confirm_password" class="block text-beige mb-2">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" 
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
            </div>
        </div>
        
        <div class="flex justify-end gap-4 mt-6">
            <a href="index.php" class="px-6 py-2 rounded border border-warmgray text-beige hover:bg-warmgray/20 transition">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 rounded bg-terracotta hover:bg-maroon text-white font-semibold transition">
                Update User
            </button>
        </div>
    </form>
</div>

<?php renderFooter(); ?>
