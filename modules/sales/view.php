<?php
/**
 * Sales Management - View Sale Details (AJAX)
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';

requireLogin();

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    echo '<p class="text-red-400">Invalid sale ID.</p>';
    exit;
}

// Fetch sale with calculated balance
$stmt = $pdo->prepare("
    SELECT s.*, c.name as customer_name, c.contact as customer_contact,
           u.name as user_name,
           COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as amount_paid,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN users u ON s.sales_agent_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$id]);
$sale = $stmt->fetch();

if (!$sale) {
    echo '<p class="text-red-400">Sale not found.</p>';
    exit;
}

// Fetch sale items
$stmt = $pdo->prepare("
    SELECT si.*, p.name as product_name, p.product_code, p.price
    FROM sales_items si
    JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = ?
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
    <!-- Sale Header -->
    <div class="grid grid-cols-2 gap-4 text-sm">
        <div>
            <span class="text-white">Sale ID:</span>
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
        <div>
            <span class="text-white">Status:</span>
            <span class="px-2 py-1 rounded text-xs <?= getStatusBadgeClass($paymentStatus) ?>">
                <?= ucfirst($paymentStatus) ?>
            </span>
        </div>
        <div>
            <span class="text-white">Customer:</span>
            <span class="text-beige font-semibold"><?= formatName($sale['customer_name'] ?? 'Walk-in') ?></span>
        </div>
        <div>
            <span class="text-white">Sales Agent:</span>
            <span class="text-beige"><?= htmlspecialchars($sale['user_name'] ?? '-') ?></span>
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
                    <th class="px-3 py-2 text-right">Price</th>
                    <th class="px-3 py-2 text-center">Qty</th>
                    <th class="px-3 py-2 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr class="border-b border-warmgray/30">
                        <td class="px-3 py-2">
                            <?= htmlspecialchars($item['product_name']) ?>
                            <span class="text-white text-xs">(<?= $item['product_code'] ?>)</span>
                        </td>
                        <td class="px-3 py-2 text-right"><?= formatCurrency($item['price']) ?></td>
                        <td class="px-3 py-2 text-center"><?= $item['quantity'] ?></td>
                        <td class="px-3 py-2 text-right"><?= formatCurrency($item['line_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="bg-warmgray/20">
                <tr>
                    <td colspan="3" class="px-3 py-2 text-right font-bold">Total:</td>
                    <td class="px-3 py-2 text-right font-bold"><?= formatCurrency($sale['total_amount']) ?></td>
                </tr>
                <?php if ($sale['amount_paid'] > 0): ?>
                    <tr>
                        <td colspan="3" class="px-3 py-2 text-right text-green-400">Paid:</td>
                        <td class="px-3 py-2 text-right text-green-400"><?= formatCurrency($sale['amount_paid']) ?></td>
                    </tr>
                <?php endif; ?>
                <?php if ($interest > 0): ?>
                    <tr>
                        <td colspan="3" class="px-3 py-2 text-right text-yellow-400">Interest
                            (<?= getAgingBucket($daysOverdue) ?> days):</td>
                        <td class="px-3 py-2 text-right text-yellow-400"><?= formatCurrency($interest) ?></td>
                    </tr>
                <?php endif; ?>
                <?php if ($sale['balance'] > 0): ?>
                    <tr>
                        <td colspan="3" class="px-3 py-2 text-right text-red-400 font-bold">Balance Due:</td>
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
                        <th class="px-3 py-2 text-left">ID</th>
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