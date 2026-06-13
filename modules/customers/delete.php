<?php
/**
 * Customers Management - Delete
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

// Check if customer has any sales
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM sales WHERE customer_id = ?");
$stmt->execute([$id]);
$salesCount = $stmt->fetch()['count'];

if ($salesCount > 0) {
    redirect('/sales-system/modules/customers/index.php', 'Cannot delete customer with existing sales records. Consider deactivating instead.', 'error');
}

// Delete customer
$stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
$stmt->execute([$id]);

logActivity($pdo, 'DELETE_CUSTOMER: ' . $customer['name']);
redirect('/sales-system/modules/customers/index.php', 'Customer deleted successfully!');
