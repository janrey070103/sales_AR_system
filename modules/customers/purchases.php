<?php
/**
 * Customer Purchase History (Itemized)
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireLogin();

// Get customer ID from URL
$customerId = (int)($_GET['customer_id'] ?? 0);

if (!$customerId) {
    redirect('/sales-system/modules/customers/index.php', 'Invalid customer ID.', 'error');
}

// Fetch customer details
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customerId]);
$customer = $stmt->fetch();

if (!$customer) {
    redirect('/sales-system/modules/customers/index.php', 'Customer not found.', 'error');
}

// Fetch detailed purchase history (all items purchased by this customer)
$stmt = $pdo->prepare("
    SELECT s.id as sale_id, s.sale_date, s.payment_type, s.total_amount as sale_total,
           si.id as item_id, si.quantity, si.line_total,
           p.name as product_name, p.product_code, p.price as unit_price
    FROM sales s
    INNER JOIN sales_items si ON s.id = si.sale_id
    INNER JOIN products p ON si.product_id = p.id
    WHERE s.customer_id = ?
    ORDER BY s.sale_date DESC, s.id DESC, si.id ASC
");
$stmt->execute([$customerId]);
$purchases = $stmt->fetchAll();

// Calculate statistics
$totalSpent = 0;
$totalItems = 0;
$cashSales = 0;
$creditSales = 0;
$uniqueSales = [];

foreach ($purchases as $purchase) {
    $totalItems += $purchase['quantity'];
    if (!isset($uniqueSales[$purchase['sale_id']])) {
        $uniqueSales[$purchase['sale_id']] = true;
        $totalSpent += $purchase['sale_total'];
        if ($purchase['payment_type'] === 'cash') {
            $cashSales++;
        } else {
            $creditSales++;
        }
    }
}

renderHeader('Purchase History - ' . $customer['name'], 'customers');
?>

<div class="mb-6">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h1 class="text-3xl font-bold text-white">Itemized Purchase History</h1>
            <p class="text-white/70 mt-1">Customer: <span class="text-beige font-semibold"><?= formatName($customer['name']) ?></span></p>
        </div>
        <div class="flex gap-2">
            <a href="index.php" class="px-4 py-2 bg-warmgray hover:bg-gray-600 text-white rounded transition">
                ← Back to Customers
            </a>
            <a href="payments.php?customer_id=<?= $customerId ?>" class="px-4 py-2 bg-darkcharcoal hover:bg-warmgray text-white rounded border border-warmgray transition">
                View Payment History
            </a>
        </div>
    </div>
    
    <!-- Customer Summary Card -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-terracotta">
            <p class="text-white/70 text-sm mb-1">Total Spent</p>
            <p class="text-2xl font-bold text-white"><?= formatCurrency($totalSpent) ?></p>
        </div>
        <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-blue-600">
            <p class="text-white/70 text-sm mb-1">Total Transactions</p>
            <p class="text-2xl font-bold text-white"><?= count($uniqueSales) ?></p>
        </div>
        <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-green-600">
            <p class="text-white/70 text-sm mb-1">Items Purchased</p>
            <p class="text-2xl font-bold text-white"><?= number_format($totalItems) ?></p>
        </div>
        <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-purple-600">
            <p class="text-white/70 text-sm mb-1">Cash / Credit Sales</p>
            <p class="text-2xl font-bold text-white"><?= $cashSales ?> / <?= $creditSales ?></p>
        </div>
    </div>
</div>

<!-- Purchase History Table -->
<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h2 class="text-xl font-bold text-white">Detailed Purchase Transaction History</h2>
    </div>
    
    <?php if (empty($purchases)): ?>
    <div class="px-6 py-12 text-center">
        <div class="text-6xl mb-4">🛒</div>
        <p class="text-white text-lg mb-2">No Purchase History</p>
        <p class="text-white/70">This customer has not made any purchases yet.</p>
    </div>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-warmgray/30">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Sale Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Invoice #</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Product</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-white uppercase tracking-wider">Qty</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Unit Price</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Line Total</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Sale Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmgray/30">
                <?php 
                $currentSaleId = null;
                foreach ($purchases as $purchase): 
                    $isFirstItemOfSale = ($currentSaleId !== $purchase['sale_id']);
                    $currentSaleId = $purchase['sale_id'];
                ?>
                <tr class="hover:bg-warmgray/10 <?= $isFirstItemOfSale ? 'border-t-2 border-warmgray' : '' ?>">
                    <!-- Sale Date - only show on first item of each sale -->
                    <td class="px-4 py-3 text-sm text-white <?= !$isFirstItemOfSale ? 'text-white/30' : '' ?>">
                        <?= $isFirstItemOfSale ? formatDate($purchase['sale_date']) : '〃' ?>
                    </td>
                    
                    <!-- Invoice # - only show on first item of each sale -->
                    <td class="px-4 py-3 text-sm <?= !$isFirstItemOfSale ? 'text-white/30' : '' ?>">
                        <?php if ($isFirstItemOfSale): ?>
                        <a href="/sales-system/modules/sales/index.php" class="text-terracotta hover:underline font-semibold">
                            #<?= $purchase['sale_id'] ?>
                        </a>
                        <?php else: ?>
                        〃
                        <?php endif; ?>
                    </td>
                    
                    <!-- Payment Type - only show on first item of each sale -->
                    <td class="px-4 py-3 text-sm">
                        <?php if ($isFirstItemOfSale): ?>
                        <span class="px-2 py-1 rounded text-xs <?= $purchase['payment_type'] === 'cash' ? 'bg-green-600' : 'bg-blue-600' ?>">
                            <?= ucfirst($purchase['payment_type']) ?>
                        </span>
                        <?php else: ?>
                        <span class="text-white/30">〃</span>
                        <?php endif; ?>
                    </td>
                    
                    <!-- Product Details -->
                    <td class="px-4 py-3 text-sm text-white">
                        <div class="font-semibold"><?= htmlspecialchars($purchase['product_name']) ?></div>
                        <div class="text-xs text-white/70"><?= htmlspecialchars($purchase['product_code']) ?></div>
                    </td>
                    
                    <td class="px-4 py-3 text-sm text-center text-white font-semibold">
                        <?= number_format($purchase['quantity']) ?>
                    </td>
                    
                    <td class="px-4 py-3 text-sm text-right text-white">
                        <?= formatCurrency($purchase['unit_price']) ?>
                    </td>
                    
                    <td class="px-4 py-3 text-sm text-right text-white font-semibold">
                        <?= formatCurrency($purchase['line_total']) ?>
                    </td>
                    
                    <!-- Sale Total - only show on first item of each sale -->
                    <td class="px-4 py-3 text-sm text-right <?= $isFirstItemOfSale ? 'text-terracotta font-bold' : 'text-white/30' ?>">
                        <?= $isFirstItemOfSale ? formatCurrency($purchase['sale_total']) : '〃' ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="bg-warmgray/20">
                <tr>
                    <td colspan="4" class="px-4 py-4 text-right text-white font-bold">Total Items Purchased:</td>
                    <td class="px-4 py-4 text-center text-white font-bold text-lg"><?= number_format($totalItems) ?></td>
                    <td colspan="2" class="px-4 py-4 text-right text-white font-bold">Grand Total:</td>
                    <td class="px-4 py-4 text-right text-terracotta font-bold text-lg"><?= formatCurrency($totalSpent) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Quick Actions -->
<div class="mt-6 flex flex-wrap gap-4">
    <a href="/sales-system/modules/sales/create.php" 
       class="bg-terracotta hover:bg-maroon text-white px-6 py-3 rounded-lg font-semibold transition">
        + New Sale
    </a>
    <a href="edit.php?id=<?= $customerId ?>" 
       class="bg-darkcharcoal hover:bg-warmgray text-white px-6 py-3 rounded-lg font-semibold transition border border-warmgray">
        Edit Customer Info
    </a>
    <a href="payments.php?customer_id=<?= $customerId ?>" 
       class="bg-darkcharcoal hover:bg-warmgray text-white px-6 py-3 rounded-lg font-semibold transition border border-warmgray">
        View Payment History
    </a>
</div>

<?php renderFooter(); ?>
