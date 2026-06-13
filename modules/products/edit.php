<?php
/**
 * Products Management - Edit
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

$errors = [];
$formData = [
    'product_code' => $product['product_code'],
    'name' => $product['name'],
    'price' => $product['price'],
    'stock_qty' => $product['stock_qty'],
    'reorder_level' => $product['reorder_level']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'product_code' => sanitize($_POST['product_code'] ?? ''),
        'name' => sanitize($_POST['name'] ?? ''),
        'price' => floatval($_POST['price'] ?? 0),
        'stock_qty' => intval($_POST['stock_qty'] ?? 0),
        'reorder_level' => intval($_POST['reorder_level'] ?? 5)
    ];
    
    // Validation
    if (empty($formData['name'])) {
        $errors[] = 'Product name is required.';
    }
    
    if (empty($formData['product_code'])) {
        $errors[] = 'Product code is required.';
    } else {
        // Check if product_code exists (excluding current product)
        $stmt = $pdo->prepare("SELECT id FROM products WHERE product_code = ? AND id != ?");
        $stmt->execute([$formData['product_code'], $id]);
        if ($stmt->fetch()) {
            $errors[] = 'Product code already exists.';
        }
    }
    
    if ($formData['price'] < 0) {
        $errors[] = 'Price cannot be negative.';
    }
    
    if ($formData['stock_qty'] < 0) {
        $errors[] = 'Stock quantity cannot be negative.';
    }
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE products SET product_code = ?, name = ?, price = ?, stock_qty = ?, reorder_level = ? 
            WHERE id = ?
        ");
        $stmt->execute([
            $formData['product_code'],
            $formData['name'],
            $formData['price'],
            $formData['stock_qty'],
            $formData['reorder_level'],
            $id
        ]);
        
        logActivity($pdo, 'UPDATE_PRODUCT: ' . $formData['name']);
        redirect('/sales-system/modules/products/index.php', 'Product updated successfully!');
    }
}

renderHeader('Edit Product', 'products');
?>

<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold text-white mb-6">Edit Product</h1>
    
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
                <label for="product_code" class="block text-white font-semibold mb-2">Product Code *</label>
                <input type="text" id="product_code" name="product_code" 
                       value="<?= htmlspecialchars($formData['product_code']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                       required>
            </div>
            
            <div>
                <label for="name" class="block text-white font-semibold mb-2">Product Name *</label>
                <input type="text" id="name" name="name" 
                       value="<?= htmlspecialchars($formData['name']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                       required>
            </div>
            
            <div>
                <label for="price" class="block text-white font-semibold mb-2">Price *</label>
                <input type="number" id="price" name="price" step="0.01" min="0"
                       value="<?= htmlspecialchars($formData['price']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                       required>
            </div>
            
            <div>
                <label for="stock_qty" class="block text-white font-semibold mb-2">Stock Quantity</label>
                <input type="number" id="stock_qty" name="stock_qty" min="0"
                       value="<?= htmlspecialchars($formData['stock_qty']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
            </div>
            
            <div>
                <label for="reorder_level" class="block text-white font-semibold mb-2">Reorder Level</label>
                <input type="number" id="reorder_level" name="reorder_level" min="0"
                       value="<?= htmlspecialchars($formData['reorder_level']) ?>"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
            </div>
        </div>
        
        <div class="flex justify-end gap-4 mt-6">
            <a href="index.php" class="px-6 py-2 rounded border border-warmgray text-white hover:bg-warmgray/20 transition">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 rounded bg-terracotta hover:bg-maroon text-white font-semibold transition">
                Update Product
            </button>
        </div>
    </form>
</div>

<?php renderFooter(); ?>
