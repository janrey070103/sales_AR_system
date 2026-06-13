<?php
/**
 * Customer Portal - Invoice Details (AJAX)
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';

// SECURITY: Require customer authentication
requireCustomer();

// SECURITY: Get customer ID from session
$customerId = getCurrentCustomerId();

$invoiceId = (int) ($_GET['id'] ?? 0);

if (!$invoiceId) {
    echo '<p class="text-red-400">Invalid invoice ID.</p>';
    exit;
}

// SECURITY: Fetch invoice ONLY if it belongs to the logged-in customer
$stmt = $pdo->prepare("
    SELECT s.*, 
           COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as amount_paid,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
    FROM sales s
    WHERE s.id = ? AND s.customer_id = ?
");
$stmt->execute([$invoiceId, $customerId]);
$sale = $stmt->fetch();

if (!$sale) {
    echo '<p class="text-red-400">Invoice not found or access denied.</p>';
    exit;
}

// Fetch invoice items
$stmt = $pdo->prepare("
    SELECT si.*, p.name as product_name, p.product_code
    FROM sales_items si
    JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = ?
");
$stmt->execute([$invoiceId]);
$items = $stmt->fetchAll();

// Fetch payments
$stmt = $pdo->prepare("
    SELECT * FROM payments WHERE sale_id = ? ORDER BY payment_date DESC
");
$stmt->execute([$invoiceId]);
$payments = $stmt->fetchAll();

// Calculate interest if overdue
$interest = 0;
$daysOverdue = 0;
if ($sale['payment_type'] === 'credit' && $sale['due_date'] && $sale['balance'] > 0) {
    $daysOverdue = daysBetween($sale['due_date']);
    if ($daysOverdue > 0) {
        $interestData = calculateTotalWithInterest($sale['balance'], $daysOverdue);
        $interest = $interestData['interest'];
    }
}
?>

<div class="space-y-4">
    <!-- Invoice Header -->
    <div class="grid grid-cols-2 gap-4 text-sm">
        <div>
            <span class="text-white">Invoice #:</span>
            <span class="text-beige font-bold">#<?= $sale['id'] ?></span>
        </div>
        <div>
            <span class="text-white">Date:</span>
            <span class="text-beige"><?= formatDateTime($sale['sale_date']) ?></span>
        </div>
        <div>
            <span class="text-white">Type:</span>
            <span
                class="px-2 py-1 rounded text-xs <?= $sale['payment_type'] === 'cash' ? 'bg-green-600' : 'bg-blue-600' ?>">
                <?= ucfirst($sale['payment_type']) ?>
            </span>
        </div>
        <?php if ($sale['due_date']): ?>
            <div>
                <span class="text-white">Due Date:</span>
                <span
                    class="<?= $daysOverdue > 0 ? 'text-red-400' : 'text-beige' ?>"><?= formatDate($sale['due_date']) ?></span>
                <?php if ($daysOverdue > 0): ?>
                    <span class="text-red-400 text-xs">(<?= $daysOverdue ?> days overdue)</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Items -->
    <div>
        <h3 class="text-beige font-bold mb-2">Items</h3>
        <table class="w-full text-sm">
            <thead class="bg-warmgray/30">
                <tr>
                    <th class="px-3 py-2 text-left">Product</th>
                    <th class="px-3 py-2 text-center">Qty</th>
                    <th class="px-3 py-2 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr class="border-b border-warmgray/30">
                        <td class="px-3 py-2">
                            <?= htmlspecialchars($item['product_name']) ?>
                            <span class="text-white/70 text-xs">(<?= $item['product_code'] ?>)</span>
                        </td>
                        <td class="px-3 py-2 text-center"><?= $item['quantity'] ?></td>
                        <td class="px-3 py-2 text-right"><?= formatCurrency($item['line_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="bg-warmgray/20">
                <tr>
                    <td colspan="2" class="px-3 py-2 text-right font-bold">Total:</td>
                    <td class="px-3 py-2 text-right font-bold"><?= formatCurrency($sale['total_amount']) ?></td>
                </tr>
                <?php if ($sale['amount_paid'] > 0): ?>
                    <tr>
                        <td colspan="2" class="px-3 py-2 text-right text-green-400">Paid:</td>
                        <td class="px-3 py-2 text-right text-green-400"><?= formatCurrency($sale['amount_paid']) ?></td>
                    </tr>
                <?php endif; ?>
                <?php if ($interest > 0): ?>
                    <tr>
                        <td colspan="2" class="px-3 py-2 text-right text-yellow-400">Interest
                            (<?= getAgingBucket($daysOverdue) ?>):</td>
                        <td class="px-3 py-2 text-right text-yellow-400"><?= formatCurrency($interest) ?></td>
                    </tr>
                <?php endif; ?>
                <?php if ($sale['balance'] > 0): ?>
                    <tr>
                        <td colspan="2" class="px-3 py-2 text-right text-red-400 font-bold">Balance Due:</td>
                        <td class="px-3 py-2 text-right text-red-400 font-bold">
                            <?= formatCurrency($sale['balance'] + $interest) ?></td>
                    </tr>
                <?php endif; ?>
            </tfoot>
        </table>
    </div>

    <!-- Payment History -->
    <?php if (!empty($payments)): ?>
        <div>
            <h3 class="text-beige font-bold mb-2">Payment History</h3>
            <table class="w-full text-sm">
                <thead class="bg-warmgray/30">
                    <tr>
                        <th class="px-3 py-2 text-left">Payment ID</th>
                        <th class="px-3 py-2 text-left">Date</th>
                        <th class="px-3 py-2 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $payment): ?>
                        <tr class="border-b border-warmgray/30">
                            <td class="px-3 py-2">#<?= $payment['id'] ?></td>
                            <td class="px-3 py-2"><?= formatDateTime($payment['payment_date']) ?></td>
                            <td class="px-3 py-2 text-right">
                                <div class="text-green-400"><?= formatCurrency($payment['payment_amount']) ?></div>
                                <?php if ($payment['interest_amount'] > 0): ?>
                                    <div class="text-xs text-yellow-500 mt-1">
                                        Prin: <?= formatCurrency($payment['principal_amount']) ?><br>
                                        Int: <?= formatCurrency($payment['interest_amount']) ?>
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