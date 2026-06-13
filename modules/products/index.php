<?php
/**
 * Products Management - List
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireLogin();

// Fetch all products
$stmt = $pdo->query("SELECT * FROM products ORDER BY name ASC");
$products = $stmt->fetchAll();

renderHeader('Products', 'products');
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold text-white">Product Management</h1>
    <a href="add.php" class="bg-terracotta hover:bg-maroon text-white px-6 py-3 rounded-lg font-semibold transition">
        + Add Product
    </a>
</div>

<!-- Search -->
<div class="mb-6">
    <input type="text" id="searchProduct" placeholder="Search products..." 
           class="w-full md:w-1/3 px-4 py-3 rounded-lg bg-darkcharcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
</div>

<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <table class="w-full" id="productsTable">
        <thead class="bg-warmgray/30">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Product Code</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Name</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Price</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Stock</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Reorder Level</th>
                <th class="px-6 py-3 text-center text-xs font-medium text-white uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-warmgray/30">
            <?php if (empty($products)): ?>
            <tr>
                <td colspan="7" class="px-6 py-4 text-center text-white">No products found.</td>
            </tr>
            <?php else: ?>
            <?php foreach ($products as $product): ?>
            <tr class="hover:bg-warmgray/10 <?= $product['stock_qty'] <= $product['reorder_level'] ? 'bg-red-900/20' : '' ?>">
                <td class="px-6 py-4 text-sm text-white"><?= $product['id'] ?></td>
                <td class="px-6 py-4 text-sm text-white font-semibold"><?= htmlspecialchars($product['product_code']) ?></td>
                <td class="px-6 py-4 text-sm text-white font-semibold"><?= htmlspecialchars($product['name']) ?></td>
                <td class="px-6 py-4 text-sm text-right text-white"><?= formatCurrency($product['price']) ?></td>
                <td class="px-6 py-4 text-sm text-right <?= $product['stock_qty'] <= $product['reorder_level'] ? 'text-red-400' : 'text-green-400' ?>">
                    <?= number_format($product['stock_qty']) ?>
                    <?php if ($product['stock_qty'] <= $product['reorder_level']): ?>
                    <span class="text-xs text-red-400">(Low)</span>
                    <?php endif; ?>
                </td>
                <td class="px-6 py-4 text-sm text-right text-white"><?= number_format($product['reorder_level']) ?></td>
                <td class="px-6 py-4 text-sm text-center">
                    <a href="edit.php?id=<?= $product['id'] ?>" class="text-white hover:text-terracotta mr-3 font-semibold">Edit</a>
                    <a href="delete.php?id=<?= $product['id'] ?>" 
                       class="text-red-400 hover:text-red-600 font-semibold"
                       onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
document.getElementById('searchProduct').addEventListener('input', function() {
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll('#productsTable tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});
</script>

<?php renderFooter(); ?>
