<?php
/**
 * Products Management - Delete
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    redirect('/sales-system/modules/products/index.php', 'Invalid product ID.', 'error');
}

// Fetch product
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('/sales-system/modules/products/index.php', 'Product not found.', 'error');
}

// Check if product has any sales
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM sales_items WHERE product_id = ?");
$stmt->execute([$id]);
$salesCount = $stmt->fetch()['count'];

if ($salesCount > 0) {
    redirect('/sales-system/modules/products/index.php', 'Cannot delete product with existing sales records. Consider deactivating instead.', 'error');
}

// Delete product
$stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
$stmt->execute([$id]);

logActivity($pdo, 'DELETE_PRODUCT: ' . $product['name']);
redirect('/sales-system/modules/products/index.php', 'Product deleted successfully!');
