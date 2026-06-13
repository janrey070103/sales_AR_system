<?php
/**
 * Customer Portal Dashboard
 * Sales Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/customer_layout.php';

// Require customer authentication
requireCustomer();

$customerId = getCurrentCustomerId();

// Get customer details with financial summary from v_customer_balances view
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
$customerData = $stmt->fetch();

if (!$customerData) {
    die('Customer data not found');
}

// Get customer status (Good Standing, Delinquent, Bad)
$customerStatus = getCustomerStatus($pdo, $customerId);
$statusLabel = getCustomerStatusLabel($customerStatus);
$statusBadge = getCustomerStatusBadge($customerStatus);
$statusDescription = getCustomerStatusDescription($customerStatus);

// Check if customer has any overdue invoices and get worst aging
$stmt = $pdo->prepare("
    SELECT MAX(DATEDIFF(CURDATE(), s.due_date)) as max_days_overdue
    FROM sales s
    WHERE s.customer_id = ? 
    AND s.payment_type = 'credit'
    AND s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) > 0
    AND s.due_date < CURDATE()
");
$stmt->execute([$customerId]);
$overdueData = $stmt->fetch();
$maxDaysOverdue = $overdueData['max_days_overdue'] ?? 0;

// Financial data
$financials = [
    'current_balance' => $customerData['current_balance'] ?? 0,
    'credit_limit' => $customerData['credit_limit'] ?? 0,
    'available_credit' => $customerData['available_credit'] ?? 0,
    'unpaid_invoices' => $customerData['unpaid_invoices'] ?? 0
];

// Get total purchases
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE customer_id = ?");
$stmt->execute([$customerId]);
$totalPurchases = $stmt->fetch()['total'];

// Get total payments (use payment_amount = principal + interest, i.e. actual cash received)
$stmt = $pdo->prepare("SELECT COALESCE(SUM(payment_amount), 0) as total FROM payments WHERE customer_id = ?");
$stmt->execute([$customerId]);
$totalPayments = $stmt->fetch()['total'];

// Get recent invoices (last 5)
$stmt = $pdo->prepare("
    SELECT s.*, 
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance,
           DATEDIFF(CURDATE(), s.due_date) as days_overdue
    FROM sales s
    WHERE s.customer_id = ?
    ORDER BY s.sale_date DESC
    LIMIT 5
");
$stmt->execute([$customerId]);
$recentInvoices = $stmt->fetchAll();

// Get recent payments (last 5)
$stmt = $pdo->prepare("
    SELECT p.*, s.id as sale_id
    FROM payments p
    LEFT JOIN sales s ON p.sale_id = s.id
    WHERE p.customer_id = ?
    ORDER BY p.payment_date DESC
    LIMIT 5
");
$stmt->execute([$customerId]);
$recentPayments = $stmt->fetchAll();

renderCustomerHeader('Dashboard', 'dashboard');
?>

<h1 class="text-3xl font-bold text-white mb-6">My Account Dashboard</h1>

<!-- Account Status Banner -->
<div
    class="bg-darkcharcoal rounded-lg p-6 shadow-lg mb-6 border-l-4 <?= $customerStatus === 'good' ? 'border-green-600' : ($customerStatus === 'delinquent' ? 'border-yellow-600' : 'border-red-600') ?>">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
                <h2 class="text-2xl font-bold text-white">Welcome, <?= htmlspecialchars($customerData['name']) ?>!</h2>
                <span class="px-4 py-1 rounded-full text-sm font-semibold <?= $statusBadge ?>">
                    <?= $customerStatus === 'good' ? '✓ ' : ($customerStatus === 'delinquent' ? '⚠ ' : '✗ ') ?><?= $statusLabel ?>
                </span>
            </div>
            <p class="text-white/70 text-sm"><?= $statusDescription ?></p>
            <?php if ($maxDaysOverdue > 0): ?>
                <p class="text-yellow-400 text-sm mt-1">
                    ⚠ You have invoices overdue by <?= $maxDaysOverdue ?> days. Please review your unpaid invoices.
                </p>
            <?php endif; ?>
        </div>
        <div class="text-right">
            <p class="text-white/70 text-sm">Account Number</p>
            <p class="text-white font-bold text-lg">#<?= str_pad($customerData['id'], 6, '0', STR_PAD_LEFT) ?></p>
        </div>
    </div>
</div>

<!-- Account Profile Section -->
<div class="bg-darkcharcoal rounded-lg p-6 shadow-lg mb-8">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-xl font-bold text-white">Account Profile</h3>
        <a href="/sales-system/modules/customer_portal/account.php" class="text-terracotta hover:underline text-sm">View
            Full Profile →</a>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
            <p class="text-white/70 text-sm mb-1">Customer Name</p>
            <p class="text-white font-semibold"><?= htmlspecialchars($customerData['name']) ?></p>
        </div>
        <div>
            <p class="text-white/70 text-sm mb-1">Contact Number</p>
            <p class="text-white font-semibold">
                <?= $customerData['contact'] ? htmlspecialchars($customerData['contact']) : '<span class="text-white/50">Not provided</span>' ?>
            </p>
        </div>
        <div>
            <p class="text-white/70 text-sm mb-1">Email Address</p>
            <p class="text-white font-semibold">
                <?= $customerData['email'] ? htmlspecialchars($customerData['email']) : '<span class="text-white/50">Not provided</span>' ?>
            </p>
        </div>
        <div>
            <p class="text-white/70 text-sm mb-1">Credit Terms</p>
            <p class="text-white font-semibold"><?= $customerData['credit_term_days'] ?> Days Net</p>
            <p class="text-xs text-white/50 mt-1">Payment due within <?= $customerData['credit_term_days'] ?> days</p>
        </div>
        <div>
            <p class="text-white/70 text-sm mb-1">Address</p>
            <p class="text-white font-semibold">
                <?= $customerData['address'] ? htmlspecialchars($customerData['address']) : '<span class="text-white/50">Not provided</span>' ?>
            </p>
        </div>
        <div>
            <p class="text-white/70 text-sm mb-1">Member Since</p>
            <p class="text-white font-semibold">Customer ID: <?= $customerData['id'] ?></p>
        </div>
    </div>
</div>

<!-- Financial Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
    <!-- Current Balance -->
    <div
        class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-<?= $financials['current_balance'] > 0 ? 'yellow-600' : 'green-600' ?>">
        <p class="text-white/70 text-sm mb-1">Current Balance</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($financials['current_balance']) ?></p>
        <p class="text-xs text-white/50 mt-2">Amount Owed</p>
    </div>

    <!-- Credit Limit -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-blue-600">
        <p class="text-white/70 text-sm mb-1">Credit Limit</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($financials['credit_limit']) ?></p>
        <p class="text-xs text-white/50 mt-2">Maximum Available</p>
    </div>

    <!-- Available Credit -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-green-600">
        <p class="text-white/70 text-sm mb-1">Available Credit</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($financials['available_credit']) ?></p>
        <p class="text-xs text-white/50 mt-2">Can Still Use</p>
    </div>

    <!-- Unpaid Invoices -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-red-600">
        <p class="text-white/70 text-sm mb-1">Unpaid Invoices</p>
        <p class="text-3xl font-bold text-white"><?= number_format($financials['unpaid_invoices']) ?></p>
        <p class="text-xs text-white/50 mt-2">Outstanding Bills</p>
    </div>
</div>

<!-- Activity Summary -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
    <!-- Total Purchases -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg">
        <p class="text-white/70 text-sm mb-1">Total Purchases</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($totalPurchases) ?></p>
    </div>

    <!-- Total Payments -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg">
        <p class="text-white/70 text-sm mb-1">Total Payments Made</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($totalPayments) ?></p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Recent Invoices -->
    <div class="bg-darkcharcoal rounded-lg shadow-lg">
        <div class="px-6 py-4 border-b border-warmgray/30 flex justify-between items-center">
            <h2 class="text-xl font-bold text-white">Recent Invoices</h2>
            <a href="/sales-system/modules/customer_portal/invoices.php"
                class="text-terracotta hover:underline text-sm">View All →</a>
        </div>

        <?php if (empty($recentInvoices)): ?>
            <div class="px-6 py-8 text-center">
                <p class="text-white/70">No invoices yet.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-warmgray/30">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase">Invoice</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase">Date</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-white uppercase">Amount</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-white uppercase">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-warmgray/30">
                        <?php foreach ($recentInvoices as $invoice): ?>
                            <tr class="hover:bg-warmgray/10">
                                <td class="px-4 py-3 text-sm">
                                    <span class="text-white font-semibold">#<?= $invoice['id'] ?></span>
                                    <?php if ($invoice['days_overdue'] > 0 && $invoice['balance'] > 0): ?>
                                        <span class="ml-2 px-2 py-1 rounded text-xs bg-red-800">Overdue</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-white"><?= formatDate($invoice['sale_date']) ?></td>
                                <td class="px-4 py-3 text-sm text-right text-white">
                                    <?= formatCurrency($invoice['total_amount']) ?>
                                </td>
                                <td
                                    class="px-4 py-3 text-sm text-right <?= $invoice['balance'] > 0 ? 'text-yellow-400' : 'text-green-400' ?>">
                                    <?= formatCurrency($invoice['balance']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Recent Payments -->
    <div class="bg-darkcharcoal rounded-lg shadow-lg">
        <div class="px-6 py-4 border-b border-warmgray/30 flex justify-between items-center">
            <h2 class="text-xl font-bold text-white">Recent Payments</h2>
            <a href="/sales-system/modules/customer_portal/payments.php"
                class="text-terracotta hover:underline text-sm">View All →</a>
        </div>

        <?php if (empty($recentPayments)): ?>
            <div class="px-6 py-8 text-center">
                <p class="text-white/70">No payments yet.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-warmgray/30">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase">Payment ID</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase">Invoice</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-white uppercase">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-warmgray/30">
                        <?php foreach ($recentPayments as $payment): ?>
                            <tr class="hover:bg-warmgray/10">
                                <td class="px-4 py-3 text-sm text-white">#<?= $payment['id'] ?></td>
                                <td class="px-4 py-3 text-sm text-white"><?= formatDate($payment['payment_date']) ?></td>
                                <td class="px-4 py-3 text-sm text-white">
                                    <?= $payment['sale_id'] ? '#' . $payment['sale_id'] : '-' ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-right">
                                    <div class="text-green-400 font-semibold"><?= formatCurrency($payment['payment_amount']) ?></div>
                                    <?php if ($payment['interest_amount'] > 0): ?>
                                        <div class="text-xs text-yellow-500 font-normal mt-1 flex flex-col items-end">
                                            <span>Prin: <?= formatCurrency($payment['principal_amount']) ?></span>
                                            <span>Int: <?= formatCurrency($payment['interest_amount']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php renderCustomerFooter(); ?>