<?php
/**
 * Dashboard
 * Sales Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/layout.php';

requireLogin();

// Get dashboard statistics
$stats = [];

// Total Sales Today
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(sale_date) = CURDATE()");
$stats['sales_today'] = $stmt->fetch()['total'];

// Total Sales This Month
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())");
$stats['sales_month'] = $stmt->fetch()['total'];

// Total Outstanding Receivables
$stmt = $pdo->query("
    SELECT COALESCE(SUM(s.total_amount), 0) - COALESCE((SELECT SUM(p.principal_amount) FROM payments p JOIN sales s2 ON p.sale_id = s2.id WHERE s2.payment_type = 'credit'), 0) as total 
    FROM sales s 
    WHERE s.payment_type = 'credit'
");
$stats['receivables'] = max(0, $stmt->fetch()['total']);

// Total Customers
$stmt = $pdo->query("SELECT COUNT(*) as total FROM customers");
$stats['customers'] = $stmt->fetch()['total'];

// Total Products
$stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
$stats['products'] = $stmt->fetch()['total'];

// Low Stock Products (below reorder level)
$stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock_qty <= reorder_level");
$stats['low_stock'] = $stmt->fetch()['total'];

// Overdue Invoices Count
$stmt = $pdo->query("
    SELECT COUNT(*) as total
    FROM sales s
    WHERE s.payment_type = 'credit'
    AND s.due_date < CURDATE()
    AND s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) > 0
");
$stats['overdue_count'] = $stmt->fetch()['total'];

// Recent Sales (last 5)
$stmt = $pdo->query("
    SELECT s.*, c.name as customer_name,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
    FROM sales s 
    LEFT JOIN customers c ON s.customer_id = c.id 
    ORDER BY s.sale_date DESC 
    LIMIT 5
");
$recentSales = $stmt->fetchAll();

// Overdue Invoices
$stmt = $pdo->query("
    SELECT s.*, c.name as customer_name, DATEDIFF(CURDATE(), s.due_date) as days_overdue,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
    FROM sales s 
    LEFT JOIN customers c ON s.customer_id = c.id 
    WHERE s.payment_type = 'credit' 
    AND s.due_date < CURDATE()
    HAVING balance > 0
    ORDER BY s.due_date ASC 
    LIMIT 5
");
$overdueInvoices = $stmt->fetchAll();

renderHeader('Dashboard', 'dashboard');
?>

<h1 class="text-3xl font-bold text-white mb-6">Dashboard</h1>

<!-- Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Sales Today -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-terracotta">
        <div class="flex justify-between items-center">
            <div>
                <p class="text-white text-sm font-semibold mb-1">Sales Today</p>
                <p class="text-3xl font-bold text-white"><?= formatCurrency($stats['sales_today']) ?></p>
            </div>
            <div class="text-4xl text-terracotta">₱</div>
        </div>
    </div>
    
    <!-- Outstanding Receivables -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-yellow-600">
        <div class="flex justify-between items-center">
            <div>
                <p class="text-white text-sm font-semibold mb-1">Total Receivables</p>
                <p class="text-3xl font-bold text-white"><?= formatCurrency($stats['receivables']) ?></p>
            </div>
            <div class="text-4xl text-yellow-600">💳</div>
        </div>
    </div>
    
    <!-- Overdue Invoices Count -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-red-600">
        <div class="flex justify-between items-center">
            <div>
                <p class="text-white text-sm font-semibold mb-1">Overdue Invoices</p>
                <p class="text-3xl font-bold text-white"><?= number_format($stats['overdue_count']) ?></p>
            </div>
            <div class="text-4xl text-red-600">⏰</div>
        </div>
    </div>
    
    <!-- Sales This Month -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-green-600">
        <div class="flex justify-between items-center">
            <div>
                <p class="text-white text-sm font-semibold mb-1">Sales This Month</p>
                <p class="text-3xl font-bold text-white"><?= formatCurrency($stats['sales_month']) ?></p>
            </div>
            <div class="text-4xl text-green-600">📈</div>
        </div>
    </div>
</div>

<!-- Secondary Stats -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <!-- Total Customers -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-blue-600">
        <div class="flex justify-between items-center">
            <div>
                <p class="text-white text-sm font-semibold mb-1">Active Customers</p>
                <p class="text-3xl font-bold text-white"><?= number_format($stats['customers']) ?></p>
            </div>
            <div class="text-4xl text-blue-600">👥</div>
        </div>
    </div>
    
    <!-- Total Products -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-purple-600">
        <div class="flex justify-between items-center">
            <div>
                <p class="text-white text-sm font-semibold mb-1">Active Products</p>
                <p class="text-3xl font-bold text-white"><?= number_format($stats['products']) ?></p>
            </div>
            <div class="text-4xl text-purple-600">📦</div>
        </div>
    </div>
    
    <!-- Low Stock Alert -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-red-600">
        <div class="flex justify-between items-center">
            <div>
                <p class="text-white text-sm font-semibold mb-1">Low Stock Items</p>
                <p class="text-3xl font-bold text-white"><?= number_format($stats['low_stock']) ?></p>
            </div>
            <div class="text-4xl text-red-600">⚠️</div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Recent Sales -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg">
        <h2 class="text-xl font-bold text-white mb-4">Recent Sales</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-white border-b border-warmgray">
                        <th class="py-2 text-left">Invoice</th>
                        <th class="py-2 text-left">Customer</th>
                        <th class="py-2 text-right">Amount</th>
                        <th class="py-2 text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentSales)): ?>
                    <tr>
                        <td colspan="4" class="py-4 text-center text-white">No sales recorded yet.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($recentSales as $sale): ?>
                    <tr class="border-b border-warmgray/30">
                        <td class="py-2 text-white">#<?= $sale['id'] ?></td>
                        <td class="py-2 text-white font-semibold"><?= formatName($sale['customer_name'] ?? 'Walk-in') ?></td>
                        <td class="py-2 text-right text-white"><?= formatCurrency($sale['total_amount']) ?></td>
                        <td class="py-2 text-center">
                            <span class="px-2 py-1 rounded text-xs <?= $sale['balance'] > 0 ? 'bg-yellow-600' : 'bg-green-600' ?>">
                                <?= $sale['balance'] > 0 ? 'Unpaid' : 'Paid' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="/sales-system/modules/sales/index.php" class="block mt-4 text-terracotta hover:underline">View All Sales →</a>
    </div>
    
    <!-- Overdue Invoices -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg">
        <h2 class="text-xl font-bold text-white mb-4">Overdue Invoices</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-white border-b border-warmgray">
                        <th class="py-2 text-left">Invoice</th>
                        <th class="py-2 text-left">Customer</th>
                        <th class="py-2 text-right">Balance</th>
                        <th class="py-2 text-center">Days</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($overdueInvoices)): ?>
                    <tr>
                        <td colspan="4" class="py-4 text-center text-white">No overdue invoices.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($overdueInvoices as $invoice): ?>
                    <tr class="border-b border-warmgray/30">
                        <td class="py-2 text-white">#<?= $invoice['id'] ?></td>
                        <td class="py-2 text-white font-semibold"><?= formatName($invoice['customer_name']) ?></td>
                        <td class="py-2 text-right text-red-400"><?= formatCurrency($invoice['balance']) ?></td>
                        <td class="py-2 text-center">
                            <span class="px-2 py-1 rounded text-xs bg-red-800">
                                <?= $invoice['days_overdue'] ?> days
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="/sales-system/reports/aging.php" class="block mt-4 text-terracotta hover:underline">View Aging Report →</a>
    </div>
</div>

<!-- Quick Actions -->
<div class="mt-8">
    <h2 class="text-xl font-bold text-white mb-4">Quick Actions</h2>
    <div class="flex flex-wrap gap-4">
        <a href="/sales-system/modules/sales/create.php" 
           class="bg-terracotta hover:bg-maroon text-white px-6 py-3 rounded-lg font-semibold transition">
            + New Sale
        </a>
        <a href="/sales-system/modules/customers/add.php" 
           class="bg-darkcharcoal hover:bg-warmgray text-white px-6 py-3 rounded-lg font-semibold transition border border-warmgray">
            + Add Customer
        </a>
        <a href="/sales-system/modules/products/add.php" 
           class="bg-darkcharcoal hover:bg-warmgray text-white px-6 py-3 rounded-lg font-semibold transition border border-warmgray">
            + Add Product
        </a>
        <a href="/sales-system/modules/payments/index.php" 
           class="bg-darkcharcoal hover:bg-warmgray text-white px-6 py-3 rounded-lg font-semibold transition border border-warmgray">
            Record Payment
        </a>
    </div>
</div>

<?php renderFooter(); ?>
