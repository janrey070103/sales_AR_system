<?php
/**
 * Users Management - Delete
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    redirect('/sales-system/modules/users/index.php', 'Invalid user ID.', 'error');
}

// Prevent self-deletion
if ($id === getCurrentUserId()) {
    redirect('/sales-system/modules/users/index.php', 'You cannot delete your own account.', 'error');
}

// Fetch user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    redirect('/sales-system/modules/users/index.php', 'User not found.', 'error');
}

// Delete user
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$id]);

logActivity($pdo, 'DELETE_USER: ' . $user['username']);
redirect('/sales-system/modules/users/index.php', 'User deleted successfully!');
