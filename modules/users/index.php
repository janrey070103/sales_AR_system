<?php
/**
 * Users Management - List
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireAdmin();

// Fetch all users
$stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
$users = $stmt->fetchAll();

renderHeader('Users', 'admin');
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-beige">User Management</h1>
    <a href="add.php" class="bg-terracotta hover:bg-maroon text-white px-4 py-2 rounded font-semibold transition">
        + Add User
    </a>
</div>

<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <table class="w-full">
        <thead class="bg-warmgray/30">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-beige uppercase tracking-wider">ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-beige uppercase tracking-wider">Username</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-beige uppercase tracking-wider">Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-beige uppercase tracking-wider">Role</th>
                <th class="px-6 py-3 text-center text-xs font-medium text-beige uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-warmgray/30">
            <?php if (empty($users)): ?>
            <tr>
                <td colspan="5" class="px-6 py-4 text-center text-white">No users found.</td>
            </tr>
            <?php else: ?>
            <?php foreach ($users as $user): ?>
            <tr class="hover:bg-warmgray/10">
                <td class="px-6 py-4 text-sm"><?= $user['id'] ?></td>
                <td class="px-6 py-4 text-sm text-beige"><?= htmlspecialchars($user['username']) ?></td>
                <td class="px-6 py-4 text-sm"><?= htmlspecialchars($user['name']) ?></td>
                <td class="px-6 py-4 text-sm">
                    <span class="px-2 py-1 rounded text-xs <?= $user['role'] === 'admin' ? 'bg-terracotta' : 'bg-warmgray' ?>">
                        <?= ucfirst(str_replace('_', ' ', $user['role'])) ?>
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-center">
                    <a href="edit.php?id=<?= $user['id'] ?>" class="text-beige hover:text-terracotta mr-3">Edit</a>
                    <?php if ($user['id'] !== getCurrentUserId()): ?>
                    <a href="delete.php?id=<?= $user['id'] ?>" 
                       class="text-red-400 hover:text-red-600"
                       onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php renderFooter(); ?>
