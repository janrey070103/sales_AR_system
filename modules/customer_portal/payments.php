<?php
/**
 * Customer Portal - My Payment History
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/customer_layout.php';

// SECURITY: Require customer authentication
requireCustomer();

// SECURITY: Get customer ID from session, NOT from URL
$customerId = getCurrentCustomerId();

// Fetch payment history for THIS customer only
$stmt = $pdo->prepare("
    SELECT p.*, s.id as sale_id, s.total_amount as sale_total, s.payment_type,
           s.total_amount - COALESCE((SELECT SUM(p2.principal_amount) FROM payments p2 WHERE p2.sale_id = s.id AND p2.id <= p.id), 0) as remaining_balance
    FROM payments p
    LEFT JOIN sales s ON p.sale_id = s.id
    WHERE p.customer_id = ?
    ORDER BY p.payment_date DESC
");
$stmt->execute([$customerId]);
$payments = $stmt->fetchAll();

// Calculate total payments
$totalPaid = 0;
foreach ($payments as $payment) {
    $totalPaid += $payment['payment_amount'];
}

renderCustomerHeader('Payment History', 'payments');
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-white mb-2">Payment History</h1>
    <p class="text-white/70">View all your payment transactions</p>
</div>

<!-- Summary Card -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-darkcharcoal rounded-lg p-6 border-l-4 border-green-600">
        <p class="text-white/70 text-sm mb-1">Total Payments Made</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($totalPaid) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-6 border-l-4 border-blue-600">
        <p class="text-white/70 text-sm mb-1">Number of Transactions</p>
        <p class="text-3xl font-bold text-white"><?= count($payments) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-6 border-l-4 border-purple-600">
        <p class="text-white/70 text-sm mb-1">Average Payment</p>
        <p class="text-3xl font-bold text-white">
            <?= count($payments) > 0 ? formatCurrency($totalPaid / count($payments)) : formatCurrency(0) ?>
        </p>
    </div>
</div>

<!-- Payment History Table -->
<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h2 class="text-xl font-bold text-white">Payment Transaction History</h2>
    </div>

    <?php if (empty($payments)): ?>
        <div class="px-6 py-12 text-center">
            <div class="text-6xl mb-4">💳</div>
            <p class="text-white text-lg mb-2">No Payment History</p>
            <p class="text-white/70">You haven't made any payments yet.</p>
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
                            <td class="px-6 py-4 text-sm text-white font-semibold">#<?= $payment['id'] ?></td>
                            <td class="px-6 py-4 text-sm text-white"><?= formatDateTime($payment['payment_date']) ?></td>
                            <td class="px-6 py-4 text-sm">
                                <?php if ($payment['sale_id']): ?>
                                    <span class="text-terracotta font-semibold">#<?= $payment['sale_id'] ?></span>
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
                            <td class="px-6 py-4 text-sm text-right text-green-400 font-bold text-lg">
                                <?= formatCurrency($payment['payment_amount']) ?>
                                <?php if ($payment['interest_amount'] > 0): ?>
                                    <div class="text-xs text-yellow-500 font-normal mt-1 flex flex-col items-end">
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
                        <td colspan="5" class="px-6 py-4 text-right text-white font-bold text-lg">Total Payments:</td>
                        <td class="px-6 py-4 text-right text-green-400 font-bold text-xl"><?= formatCurrency($totalPaid) ?>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php renderCustomerFooter(); ?>