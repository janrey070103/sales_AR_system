<?php
/**
 * My Account - Customer Profile & Account Details
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../core/customer_layout.php';

// Require customer authentication
requireCustomer();

$customerId = getCurrentCustomerId();

// Get complete customer profile with financial data
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        v.total_balance as current_balance,
        v.available_credit,
        v.open_invoices as unpaid_invoices
    FROM customers c
    LEFT JOIN v_customer_balances v ON c.id = v.id
    WHERE c.id = ?
");
$stmt->execute([$customerId]);
$customer = $stmt->fetch();

if (!$customer) {
    die('Customer data not found');
}

// Get customer status
$customerStatus = getCustomerStatus($pdo, $customerId);
$statusLabel = getCustomerStatusLabel($customerStatus);
$statusBadge = getCustomerStatusBadge($customerStatus);
$statusDescription = getCustomerStatusDescription($customerStatus);

// Get account statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT s.id) as total_orders,
        COALESCE(SUM(s.total_amount), 0) as total_purchased,
        COUNT(DISTINCT p.id) as total_payments_made,
        COALESCE(SUM(p.payment_amount), 0) as total_paid,
        MIN(s.sale_date) as first_order_date,
        MAX(s.sale_date) as last_order_date
    FROM customers c
    LEFT JOIN sales s ON c.id = s.customer_id
    LEFT JOIN payments p ON c.id = p.customer_id
    WHERE c.id = ?
    GROUP BY c.id
");
$stmt->execute([$customerId]);
$stats = $stmt->fetch();

// Get overdue information
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as overdue_count,
        COALESCE(SUM(s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0)), 0) as overdue_amount,
        MAX(DATEDIFF(CURDATE(), s.due_date)) as max_days_overdue
    FROM sales s
    WHERE s.customer_id = ? 
    AND s.payment_type = 'credit'
    AND s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) > 0
    AND s.due_date < CURDATE()
");
$stmt->execute([$customerId]);
$overdueInfo = $stmt->fetch();

renderCustomerHeader('My Account', 'account');
?>

<h1 class="text-3xl font-bold text-white mb-6">My Account</h1>

<!-- Account Status Banner -->
<div
    class="bg-darkcharcoal rounded-lg p-6 shadow-lg mb-6 border-l-4 <?= $customerStatus === 'good' ? 'border-green-600' : ($customerStatus === 'delinquent' ? 'border-yellow-600' : 'border-red-600') ?>">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
                <h2 class="text-2xl font-bold text-white">Account Status</h2>
                <span class="px-4 py-2 rounded-full text-sm font-semibold <?= $statusBadge ?>">
                    <?= $customerStatus === 'good' ? '✓ ' : ($customerStatus === 'delinquent' ? '⚠ ' : '✗ ') ?><?= $statusLabel ?>
                </span>
            </div>
            <p class="text-white/70"><?= $statusDescription ?></p>
            <?php if ($overdueInfo['overdue_count'] > 0): ?>
                <div class="mt-3 p-3 bg-yellow-900/30 rounded border border-yellow-600/50">
                    <p class="text-yellow-400 font-semibold">⚠ Attention Required</p>
                    <p class="text-white/80 text-sm mt-1">
                        You have <?= $overdueInfo['overdue_count'] ?> overdue invoice(s) totaling
                        <?= formatCurrency($overdueInfo['overdue_amount']) ?>.
                        The oldest is <?= $overdueInfo['max_days_overdue'] ?> days overdue.
                    </p>
                    <a href="/sales-system/modules/customer_portal/invoices.php"
                        class="text-yellow-300 hover:underline text-sm mt-2 inline-block">
                        View Overdue Invoices →
                    </a>
                </div>
            <?php else: ?>
                <p class="text-green-400 mt-2">✓ All payments are current. Great job!</p>
            <?php endif; ?>
        </div>
        <div class="text-right">
            <p class="text-white/70 text-sm">Account Number</p>
            <p class="text-white font-bold text-2xl">#<?= str_pad($customer['id'], 6, '0', STR_PAD_LEFT) ?></p>
        </div>
    </div>
</div>

<!-- Financial Summary -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
    <div
        class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 <?= $customer['current_balance'] > 0 ? 'border-yellow-600' : 'border-green-600' ?>">
        <p class="text-white/70 text-sm mb-1">Current Balance</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($customer['current_balance']) ?></p>
        <p class="text-xs text-white/50 mt-2">Amount you owe</p>
    </div>

    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-blue-600">
        <p class="text-white/70 text-sm mb-1">Credit Limit</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($customer['credit_limit']) ?></p>
        <p class="text-xs text-white/50 mt-2">Maximum available</p>
    </div>

    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-green-600">
        <p class="text-white/70 text-sm mb-1">Available Credit</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($customer['available_credit']) ?></p>
        <p class="text-xs text-white/50 mt-2">Can still use</p>
    </div>

    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-purple-600">
        <p class="text-white/70 text-sm mb-1">Credit Usage</p>
        <?php
        $usagePercent = $customer['credit_limit'] > 0 ? ($customer['current_balance'] / $customer['credit_limit']) * 100 : 0;
        $usageColor = $usagePercent > 80 ? 'text-red-400' : ($usagePercent > 50 ? 'text-yellow-400' : 'text-green-400');
        ?>
        <p class="text-3xl font-bold <?= $usageColor ?>"><?= number_format($usagePercent, 1) ?>%</p>
        <p class="text-xs text-white/50 mt-2">Of credit limit</p>
    </div>
</div>

<!-- Profile Information -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Personal Information -->
    <div class="bg-darkcharcoal rounded-lg shadow-lg">
        <div class="px-6 py-4 border-b border-warmgray/30">
            <h3 class="text-xl font-bold text-white">Profile Information</h3>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <p class="text-white/70 text-sm mb-1">Customer Name</p>
                <p class="text-white font-semibold text-lg"><?= htmlspecialchars($customer['name']) ?></p>
            </div>
            <div>
                <p class="text-white/70 text-sm mb-1">Contact Number</p>
                <p class="text-white font-semibold">
                    <?= $customer['contact'] ?: '<span class="text-white/50">Not provided</span>' ?></p>
            </div>
            <div>
                <p class="text-white/70 text-sm mb-1">Email Address</p>
                <p class="text-white font-semibold">
                    <?= $customer['email'] ?: '<span class="text-white/50">Not provided</span>' ?></p>
            </div>
            <?php if ($customer['username']): ?>
                <div>
                    <p class="text-white/70 text-sm mb-1">Username</p>
                    <p class="text-white font-semibold"><?= htmlspecialchars($customer['username']) ?></p>
                </div>
            <?php endif; ?>
            <div>
                <p class="text-white/70 text-sm mb-1">Address</p>
                <p class="text-white">
                    <?= $customer['address'] ? htmlspecialchars($customer['address']) : '<span class="text-white/50">Not provided</span>' ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Credit Terms & Account Info -->
    <div class="bg-darkcharcoal rounded-lg shadow-lg">
        <div class="px-6 py-4 border-b border-warmgray/30">
            <h3 class="text-xl font-bold text-white">Credit Terms & Account Info</h3>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <p class="text-white/70 text-sm mb-1">Payment Terms</p>
                <p class="text-white font-semibold text-lg"><?= $customer['credit_term_days'] ?> Days Net</p>
                <p class="text-xs text-white/50 mt-1">All invoices must be paid within
                    <?= $customer['credit_term_days'] ?> days from invoice date</p>
            </div>
            <div>
                <p class="text-white/70 text-sm mb-1">Credit Limit</p>
                <p class="text-white font-semibold"><?= formatCurrency($customer['credit_limit']) ?></p>
            </div>
            <div>
                <p class="text-white/70 text-sm mb-1">Account ID</p>
                <p class="text-white font-semibold">#<?= str_pad($customer['id'], 6, '0', STR_PAD_LEFT) ?></p>
            </div>
            <div>
                <p class="text-white/70 text-sm mb-1">Open Invoices</p>
                <p class="text-white font-semibold"><?= $customer['unpaid_invoices'] ?> invoice(s)</p>
                <?php if ($customer['unpaid_invoices'] > 0): ?>
                    <a href="/sales-system/modules/customer_portal/invoices.php"
                        class="text-terracotta hover:underline text-sm">View Invoices →</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Account Activity Statistics -->
<div class="bg-darkcharcoal rounded-lg shadow-lg mb-6">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h3 class="text-xl font-bold text-white">Account Activity</h3>
    </div>
    <div class="p-6">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <div class="text-center">
                <p class="text-4xl font-bold text-terracotta mb-2"><?= number_format($stats['total_orders']) ?></p>
                <p class="text-white/70 text-sm">Total Orders</p>
            </div>
            <div class="text-center">
                <p class="text-4xl font-bold text-blue-400 mb-2"><?= formatCurrency($stats['total_purchased']) ?></p>
                <p class="text-white/70 text-sm">Total Purchased</p>
            </div>
            <div class="text-center">
                <p class="text-4xl font-bold text-green-400 mb-2"><?= number_format($stats['total_payments_made']) ?>
                </p>
                <p class="text-white/70 text-sm">Payments Made</p>
            </div>
            <div class="text-center">
                <p class="text-4xl font-bold text-purple-400 mb-2"><?= formatCurrency($stats['total_paid']) ?></p>
                <p class="text-white/70 text-sm">Total Paid</p>
            </div>
        </div>
        <?php if ($stats['first_order_date']): ?>
            <div class="mt-6 pt-6 border-t border-warmgray/30 text-center">
                <p class="text-white/70 text-sm">
                    Customer since <?= formatDate($stats['first_order_date']) ?>
                    <?php if ($stats['last_order_date']): ?>
                        • Last order: <?= formatDate($stats['last_order_date']) ?>
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Actions -->
<div class="bg-darkcharcoal rounded-lg shadow-lg">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h3 class="text-xl font-bold text-white">Quick Actions</h3>
    </div>
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="/sales-system/modules/customer_portal/invoices.php"
                class="flex items-center gap-3 p-4 bg-warmgray/20 hover:bg-warmgray/30 rounded-lg transition">
                <span class="text-3xl">📄</span>
                <div>
                    <p class="text-white font-semibold">View Invoices</p>
                    <p class="text-white/70 text-xs">Check your billing history</p>
                </div>
            </a>
            <a href="/sales-system/modules/customer_portal/payments.php"
                class="flex items-center gap-3 p-4 bg-warmgray/20 hover:bg-warmgray/30 rounded-lg transition">
                <span class="text-3xl">💳</span>
                <div>
                    <p class="text-white font-semibold">Payment History</p>
                    <p class="text-white/70 text-xs">View all your payments</p>
                </div>
            </a>
            <a href="/sales-system/public/customer_portal.php"
                class="flex items-center gap-3 p-4 bg-warmgray/20 hover:bg-warmgray/30 rounded-lg transition">
                <span class="text-3xl">📊</span>
                <div>
                    <p class="text-white font-semibold">Dashboard</p>
                    <p class="text-white/70 text-xs">Return to main dashboard</p>
                </div>
            </a>
        </div>
    </div>
</div>

<?php renderCustomerFooter(); ?>