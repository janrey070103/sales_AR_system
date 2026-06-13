<?php
/**
 * Customer Payment History
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireLogin();

// Get customer ID from URL
$customerId = (int) ($_GET['customer_id'] ?? 0);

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

// Fetch payment history for this customer (credit payments only — excludes cash auto-payments)
$stmt = $pdo->prepare("
    SELECT p.*, s.id as sale_id, s.total_amount as sale_total,
           s.payment_type,
           s.total_amount - COALESCE((SELECT SUM(p2.principal_amount) FROM payments p2 WHERE p2.sale_id = s.id AND p2.id <= p.id), 0) as remaining_balance
    FROM payments p
    JOIN sales s ON p.sale_id = s.id
    WHERE p.customer_id = ? AND s.payment_type = 'credit'
    ORDER BY p.payment_date DESC
");
$stmt->execute([$customerId]);
$payments = $stmt->fetchAll();

// Calculate total payments (credit payments only)
$totalPaid = 0;
foreach ($payments as $payment) {
    $totalPaid += $payment['payment_amount'];
}

// Get customer's current outstanding balance
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(s.total_amount), 0) - COALESCE((SELECT SUM(p.principal_amount) FROM payments p JOIN sales s2 ON p.sale_id = s2.id WHERE p.customer_id = ? AND s2.payment_type = 'credit'), 0) as balance
    FROM sales s
    WHERE s.customer_id = ? AND s.payment_type = 'credit'
");
$stmt->execute([$customerId, $customerId]);
$currentBalance = max(0, $stmt->fetch()['balance']);

renderHeader('Payment History - ' . $customer['name'], 'customers');
?>

<div class="mb-6">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h1 class="text-3xl font-bold text-white">Payment History</h1>
            <p class="text-white/70 mt-1">Customer: <span
                    class="text-beige font-semibold"><?= formatName($customer['name']) ?></span></p>
        </div>
        <div class="flex gap-2">
            <a href="index.php" class="px-4 py-2 bg-warmgray hover:bg-gray-600 text-white rounded transition">
                ← Back to Customers
            </a>
            <a href="purchases.php?customer_id=<?= $customerId ?>"
                class="px-4 py-2 bg-darkcharcoal hover:bg-warmgray text-white rounded border border-warmgray transition">
                View Purchase History
            </a>
        </div>
    </div>

    <!-- Customer Summary Card -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-green-600">
            <p class="text-white/70 text-sm mb-1">Total Payments Made</p>
            <p class="text-2xl font-bold text-white"><?= formatCurrency($totalPaid) ?></p>
        </div>
        <div
            class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-<?= $currentBalance > 0 ? 'yellow-600' : 'blue-600' ?>">
            <p class="text-white/70 text-sm mb-1">Current Outstanding Balance</p>
            <p class="text-2xl font-bold text-white"><?= formatCurrency($currentBalance) ?></p>
        </div>
        <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-blue-600">
            <p class="text-white/70 text-sm mb-1">Total Transactions</p>
            <p class="text-2xl font-bold text-white"><?= count($payments) ?></p>
        </div>
    </div>
</div>

<!-- Payment History Table -->
<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h2 class="text-xl font-bold text-white">Payment Transaction History</h2>
    </div>

    <?php if (empty($payments)): ?>
        <div class="px-6 py-12 text-center">
            <div class="text-6xl mb-4">📄</div>
            <p class="text-white text-lg mb-2">No Payment History</p>
            <p class="text-white/70">This customer has not made any payments yet.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-warmgray/30">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Payment ID
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Payment Date
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Invoice #
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Invoice
                            Total</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Payment
                            Amount</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Remaining
                            Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-warmgray/30">
                    <?php foreach ($payments as $payment): ?>
                        <tr class="hover:bg-warmgray/10">
                            <td class="px-6 py-4 text-sm text-white">#<?= $payment['id'] ?></td>
                            <td class="px-6 py-4 text-sm text-white"><?= formatDateTime($payment['payment_date']) ?></td>
                            <td class="px-6 py-4 text-sm">
                                <?php if ($payment['sale_id']): ?>
                                    <a href="/sales-system/modules/sales/index.php" class="text-terracotta hover:underline">
                                        #<?= $payment['sale_id'] ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-white/50">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <?php if ($payment['payment_type']): ?>
                                    <span
                                        class="px-2 py-1 rounded text-xs <?= $payment['payment_type'] === 'cash' ? 'bg-green-600' : 'bg-blue-600' ?>">
                                        <?= ucfirst($payment['payment_type']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-white/50">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-white">
                                <?= $payment['sale_total'] ? formatCurrency($payment['sale_total']) : '-' ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-right font-semibold">
                                <div class="text-green-400"><?= formatCurrency($payment['payment_amount']) ?></div>
                                <?php if ($payment['interest_amount'] > 0): ?>
                                    <div class="text-xs text-yellow-500 font-normal mt-1 flex flex-col">
                                        <span>Prin: <?= formatCurrency($payment['principal_amount']) ?></span>
                                        <span>Int: <?= formatCurrency($payment['interest_amount']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td
                                class="px-6 py-4 text-sm text-right <?= $payment['remaining_balance'] > 0 ? 'text-yellow-400' : 'text-green-400' ?>">
                                <?= $payment['sale_id'] ? formatCurrency($payment['remaining_balance']) : '-' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-warmgray/20">
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-right text-white font-bold">Total Payments:</td>
                        <td class="px-6 py-4 text-right text-green-400 font-bold text-lg"><?= formatCurrency($totalPaid) ?>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Quick Actions -->
<div class="mt-6 flex flex-wrap gap-4">
    <a href="/sales-system/modules/payments/index.php?customer_id=<?= $customerId ?>"
        class="bg-terracotta hover:bg-maroon text-white px-6 py-3 rounded-lg font-semibold transition">
        + Record New Payment
    </a>
    <a href="edit.php?id=<?= $customerId ?>"
        class="bg-darkcharcoal hover:bg-warmgray text-white px-6 py-3 rounded-lg font-semibold transition border border-warmgray">
        Edit Customer Info
    </a>
    <a href="purchases.php?customer_id=<?= $customerId ?>"
        class="bg-darkcharcoal hover:bg-warmgray text-white px-6 py-3 rounded-lg font-semibold transition border border-warmgray">
        View Purchase History
    </a>
</div>

<?php renderFooter(); ?>