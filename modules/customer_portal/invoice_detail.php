<?php
/**
 * Customer Portal - Invoice Detail View (AJAX)
 * Sales Management System
 * 
 * SECURITY: Adapted from modules/sales/view.php for customer portal
 * Shows invoice details ONLY for invoices belonging to authenticated customer
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';

// SECURITY: Require customer authentication
requireCustomer();

// SECURITY: Get customer ID from session
$customerId = getCurrentCustomerId();

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    echo '<p class="text-red-400">Invalid invoice ID.</p>';
    exit;
}

// SECURITY CONSTRAINT: Query MUST verify customer_id matches session
// Fetch sale with calculated balance - ONLY if it belongs to this customer
$stmt = $pdo->prepare("
    SELECT s.*, c.name as customer_name, c.contact as customer_contact,
           u.name as user_name,
           COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as amount_paid,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN users u ON s.sales_agent_id = u.id
    WHERE s.id = ? AND s.customer_id = ?
");
$stmt->execute([$id, $customerId]);
$sale = $stmt->fetch();

if (!$sale) {
    echo '<div class="text-center text-red-400 py-8">';
    echo '<p class="text-xl mb-2">⚠ Access Denied</p>';
    echo '<p>Invoice not found or does not belong to your account.</p>';
    echo '</div>';
    exit;
}

// Fetch sale items
$stmt = $pdo->prepare("
    SELECT si.*, p.name as product_name, p.product_code, p.price
    FROM sales_items si
    JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = ?
    ORDER BY si.id
");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

// Fetch payments
$stmt = $pdo->prepare("
    SELECT p.*
    FROM payments p
    WHERE p.sale_id = ?
    ORDER BY p.payment_date DESC
");
$stmt->execute([$id]);
$payments = $stmt->fetchAll();

// Calculate interest for overdue
$daysOverdue = 0;
$interest = 0;
if ($sale['payment_type'] === 'credit' && $sale['due_date'] && $sale['balance'] > 0) {
    $daysOverdue = daysBetween($sale['due_date']);
    if ($daysOverdue > 0) {
        $interestData = calculateTotalWithInterest($sale['balance'], $daysOverdue);
        $interest = $interestData['interest'];
    }
}

// Determine payment status
$paymentStatus = getPaymentStatus($sale['total_amount'], $sale['balance']);
?>

<div class="space-y-4">
    <!-- Invoice Header -->
    <div class="bg-warmgray/20 rounded-lg p-4">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <span class="text-white/70">Invoice ID:</span>
                <span class="text-white font-bold text-lg ml-2">#<?= $sale['id'] ?></span>
            </div>
            <div>
                <span class="text-white/70">Date:</span>
                <span class="text-white ml-2"><?= formatDateTime($sale['sale_date']) ?></span>
            </div>
            <div>
                <span class="text-white/70">Payment Type:</span>
                <span
                    class="px-2 py-1 rounded text-xs ml-2 <?= $sale['payment_type'] === 'cash' ? 'bg-green-600' : 'bg-blue-600' ?>">
                    <?= ucfirst($sale['payment_type']) ?>
                </span>
            </div>
            <div>
                <span class="text-white/70">Status:</span>
                <span class="px-2 py-1 rounded text-xs ml-2 <?= getStatusBadgeClass($paymentStatus) ?>">
                    <?= ucfirst($paymentStatus) ?>
                </span>
            </div>
            <?php if ($sale['due_date']): ?>
                <div class="col-span-2">
                    <span class="text-white/70">Due Date:</span>
                    <span class="<?= $daysOverdue > 0 ? 'text-red-400 font-semibold' : 'text-white' ?> ml-2">
                        <?= formatDate($sale['due_date']) ?>
                    </span>
                    <?php if ($daysOverdue > 0): ?>
                        <span class="text-red-400 text-xs ml-2">(<?= $daysOverdue ?> days overdue)</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="col-span-2">
                <span class="text-white/70">Sales Agent:</span>
                <span class="text-white ml-2"><?= htmlspecialchars($sale['user_name'] ?? 'N/A') ?></span>
            </div>
        </div>
    </div>

    <!-- Items Section -->
    <div>
        <h3 class="text-white font-bold text-lg mb-3 flex items-center gap-2">
            <span>📦</span>
            <span>Items Purchased</span>
        </h3>
        <div class="bg-warmgray/10 rounded-lg overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-warmgray/30">
                    <tr>
                        <th class="px-4 py-3 text-left text-white">Product</th>
                        <th class="px-4 py-3 text-right text-white">Price</th>
                        <th class="px-4 py-3 text-center text-white">Qty</th>
                        <th class="px-4 py-3 text-right text-white">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr class="border-b border-warmgray/30">
                            <td class="px-4 py-3">
                                <div class="text-white font-semibold"><?= htmlspecialchars($item['product_name']) ?></div>
                                <div class="text-white/50 text-xs">
                                    Code: <?= htmlspecialchars($item['product_code']) ?>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right text-white"><?= formatCurrency($item['price']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="px-2 py-1 bg-warmgray/50 rounded text-white"><?= number_format($item['quantity']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right text-white font-semibold">
                                <?= formatCurrency($item['line_total']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-warmgray/20">
                    <tr>
                        <td colspan="3" class="px-4 py-3 text-right font-bold text-white text-base">Invoice Total:</td>
                        <td class="px-4 py-3 text-right font-bold text-white text-lg">
                            <?= formatCurrency($sale['total_amount']) ?>
                        </td>
                    </tr>
                    <?php if ($sale['amount_paid'] > 0): ?>
                        <tr class="border-t border-warmgray/30">
                            <td colspan="3" class="px-4 py-2 text-right text-green-400">Amount Paid:</td>
                            <td class="px-4 py-2 text-right text-green-400 font-semibold">
                                <?= formatCurrency($sale['amount_paid']) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($interest > 0): ?>
                        <tr>
                            <td colspan="3" class="px-4 py-2 text-right text-yellow-400">
                                Late Interest (<?= $daysOverdue ?> days):
                            </td>
                            <td class="px-4 py-2 text-right text-yellow-400 font-semibold"><?= formatCurrency($interest) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($sale['balance'] > 0): ?>
                        <tr class="border-t-2 border-red-400/50">
                            <td colspan="3" class="px-4 py-3 text-right text-red-400 font-bold text-base">Balance Due:</td>
                            <td class="px-4 py-3 text-right text-red-400 font-bold text-xl">
                                <?= formatCurrency($sale['balance'] + $interest) ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr class="border-t-2 border-green-400/50">
                            <td colspan="4" class="px-4 py-3 text-center text-green-400 font-bold">
                                ✓ This invoice has been fully paid
                            </td>
                        </tr>
                    <?php endif; ?>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Payment History -->
    <?php if (!empty($payments)): ?>
        <div>
            <h3 class="text-white font-bold text-lg mb-3 flex items-center gap-2">
                <span>💳</span>
                <span>Payment History for This Invoice</span>
            </h3>
            <div class="bg-warmgray/10 rounded-lg overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-warmgray/30">
                        <tr>
                            <th class="px-4 py-3 text-left text-white">Payment ID</th>
                            <th class="px-4 py-3 text-left text-white">Date</th>
                            <th class="px-4 py-3 text-right text-white">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr class="border-b border-warmgray/30">
                                <td class="px-4 py-3 text-white">#<?= $payment['id'] ?></td>
                                <td class="px-4 py-3 text-white"><?= formatDateTime($payment['payment_date']) ?></td>
                                <td class="px-4 py-3 text-right text-green-400 font-semibold">
                                    <?= formatCurrency($payment['payment_amount']) ?>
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
                    <tfoot class="bg-warmgray/20">
                        <tr>
                            <td colspan="2" class="px-4 py-3 text-right text-white font-bold">Total Paid on This Invoice:
                            </td>
                            <td class="px-4 py-3 text-right text-green-400 font-bold text-lg">
                                <?= formatCurrency($sale['amount_paid']) ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($sale['balance'] > 0): ?>
        <!-- Action Notice -->
        <div class="bg-yellow-900/30 border border-yellow-600/50 rounded-lg p-4">
            <p class="text-yellow-400 font-semibold mb-2">⚠ Payment Required</p>
            <p class="text-white/80 text-sm">
                This invoice has an outstanding balance of <strong
                    class="text-yellow-400"><?= formatCurrency($sale['balance'] + $interest) ?></strong>.
                <?php if ($daysOverdue > 0): ?>
                    It is currently <strong class="text-red-400"><?= $daysOverdue ?> days overdue</strong>.
                <?php endif; ?>
                Please contact us to arrange payment.
            </p>
        </div>
    <?php endif; ?>
</div>