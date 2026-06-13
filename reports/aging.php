<?php
/**
 * Aging Report with Interest Calculation
 * Sales Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/layout.php';

requireLogin();

// Get sort parameter
$sortBy = $_GET['sort'] ?? 'bucket'; // 'bucket' or 'age'
$validSorts = ['bucket', 'age'];
if (!in_array($sortBy, $validSorts)) {
    $sortBy = 'bucket';
}

// Fetch all unpaid credit sales with aging - calculate balance dynamically
$orderClause = $sortBy === 'age' ? 'days_overdue DESC, s.due_date ASC' : 's.customer_id ASC';

$stmt = $pdo->query("
    SELECT s.*, c.name as customer_name,
           DATEDIFF(CURDATE(), s.due_date) as days_overdue,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
    FROM sales s
    JOIN customers c ON s.customer_id = c.id
    WHERE s.payment_type = 'credit'
    HAVING balance > 0
    ORDER BY {$orderClause}
");
$invoices = $stmt->fetchAll();

// Group by aging bucket and calculate totals
$buckets = [
    'current' => ['label' => 'Current (≤30 days)', 'invoices' => [], 'total' => 0, 'interest' => 0],
    '31-60' => ['label' => '31-60 Days', 'invoices' => [], 'total' => 0, 'interest' => 0],
    '61-90' => ['label' => '61-90 Days', 'invoices' => [], 'total' => 0, 'interest' => 0],
    '91-120' => ['label' => '91-120 Days', 'invoices' => [], 'total' => 0, 'interest' => 0],
    '121+' => ['label' => '121+ Days', 'invoices' => [], 'total' => 0, 'interest' => 0],
];

$grandTotal = 0;
$grandInterest = 0;

foreach ($invoices as &$invoice) {
    $daysOverdue = max(0, $invoice['days_overdue']);
    $bucket = getAgingBucket($daysOverdue);
    $interestData = calculateTotalWithInterest($invoice['balance'], $daysOverdue);

    $invoice['interest'] = $interestData['interest'];
    $invoice['total_due'] = $interestData['total'];
    $invoice['bucket'] = $bucket;

    $buckets[$bucket]['invoices'][] = $invoice;
    $buckets[$bucket]['total'] += $invoice['balance'];
    $buckets[$bucket]['interest'] += $invoice['interest'];

    $grandTotal += $invoice['balance'];
    $grandInterest += $invoice['interest'];
}

renderHeader('Aging Report', 'reports');
?>

<h1 class="text-3xl font-bold text-white mb-6">Accounts Receivable Aging Report</h1>

<!-- Sort Options -->
<div class="bg-darkcharcoal rounded-lg p-4 mb-6 flex justify-between items-center">
    <div>
        <h3 class="text-white font-bold mb-2">Sort By:</h3>
        <div class="flex gap-4">
            <a href="?sort=bucket"
                class="px-4 py-2 rounded <?= $sortBy === 'bucket' ? 'bg-terracotta text-white' : 'bg-warmgray text-white hover:bg-warmgray/70' ?>">
                📊 By Customer
            </a>
            <a href="?sort=age"
                class="px-4 py-2 rounded <?= $sortBy === 'age' ? 'bg-terracotta text-white' : 'bg-warmgray text-white hover:bg-warmgray/70' ?>">
                ⏰ By Days Overdue
            </a>
        </div>
    </div>
    <div class="text-right">
        <p class="text-white/70 text-sm">Current View:</p>
        <p class="text-white font-bold"><?= $sortBy === 'age' ? 'Sorted by Age (Oldest First)' : 'Sorted by Customer' ?>
        </p>
    </div>
</div>

<!-- Interest Rate Legend -->
<div class="bg-darkcharcoal rounded-lg p-4 mb-6">
    <h3 class="text-white font-bold mb-2">Interest Rates by Aging Bucket</h3>
    <div class="flex flex-wrap gap-4 text-sm">
        <span class="text-white">Current (≤30 days): <strong class="text-green-400">0%</strong></span>
        <span class="text-white">31-60 Days: <strong class="text-yellow-400">1.5%</strong></span>
        <span class="text-white">61-90 Days: <strong class="text-orange-400">3%</strong></span>
        <span class="text-white">91-120 Days: <strong class="text-red-400">5%</strong></span>
        <span class="text-white">121+ Days: <strong class="text-red-600">8%</strong></span>
    </div>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
    <?php foreach ($buckets as $key => $bucket): ?>
        <div class="bg-darkcharcoal rounded-lg p-4 text-center border-l-4 
                <?php
                switch ($key) {
                    case 'current':
                        echo 'border-green-600';
                        break;
                    case '31-60':
                        echo 'border-yellow-600';
                        break;
                    case '61-90':
                        echo 'border-orange-600';
                        break;
                    case '91-120':
                        echo 'border-red-600';
                        break;
                    case '121+':
                        echo 'border-red-800';
                        break;
                }
                ?>">
            <p class="text-white text-sm font-semibold mb-1"><?= $bucket['label'] ?></p>
            <p class="text-3xl font-bold text-white"><?= formatCurrency($bucket['total']) ?></p>
            <?php if ($bucket['interest'] > 0): ?>
                <p class="text-xs text-yellow-400">+<?= formatCurrency($bucket['interest']) ?> interest</p>
            <?php endif; ?>
            <p class="text-xs text-white"><?= count($bucket['invoices']) ?> invoices</p>
        </div>
    <?php endforeach; ?>
</div>

<!-- Grand Total -->
<div class="bg-maroon rounded-lg p-4 mb-6 flex justify-between items-center">
    <div>
        <span class="text-white font-bold text-xl">Grand Total:</span>
        <span class="text-3xl font-bold text-white ml-4"><?= formatCurrency($grandTotal + $grandInterest) ?></span>
    </div>
    <div class="text-right text-sm">
        <p class="text-white">Principal: <?= formatCurrency($grandTotal) ?></p>
        <p class="text-yellow-400">Interest: <?= formatCurrency($grandInterest) ?></p>
    </div>
</div>

<!-- Detailed Table -->
<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h2 class="text-xl font-bold text-white">Detailed Aging Schedule</h2>
    </div>
    <table class="w-full">
        <thead class="bg-warmgray/30">
            <tr>
                <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Invoice</th>
                <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Customer</th>
                <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Due Date</th>
                <th class="px-4 py-3 text-center text-xs text-white uppercase font-bold">Days Overdue</th>
                <th class="px-4 py-3 text-center text-xs text-white uppercase font-bold">Bucket</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Principal</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Interest</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Total Due</th>
                <th class="px-4 py-3 text-center text-xs text-white uppercase font-bold">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-warmgray/30">
            <?php if (empty($invoices)): ?>
                <tr>
                    <td colspan="9" class="px-4 py-8 text-center text-white">No outstanding receivables.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($invoices as $inv): ?>
                    <tr class="hover:bg-warmgray/10">
                        <td class="px-4 py-3 text-sm text-white">#<?= $inv['id'] ?></td>
                        <td class="px-4 py-3 text-sm text-white"><?= htmlspecialchars($inv['customer_name']) ?></td>
                        <td class="px-4 py-3 text-sm text-white"><?= formatDate($inv['due_date']) ?></td>
                        <td
                            class="px-4 py-3 text-sm text-center <?= $inv['days_overdue'] > 0 ? 'text-red-400' : 'text-green-400' ?>">
                            <?= max(0, $inv['days_overdue']) ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-center">
                            <span class="px-2 py-1 rounded text-xs 
                        <?php
                        switch ($inv['bucket']) {
                            case 'current':
                                echo 'bg-green-600';
                                break;
                            case '31-60':
                                echo 'bg-yellow-600';
                                break;
                            case '61-90':
                                echo 'bg-orange-600';
                                break;
                            case '91-120':
                                echo 'bg-red-600';
                                break;
                            case '121+':
                                echo 'bg-red-800';
                                break;
                        }
                        ?>">
                                <?= $buckets[$inv['bucket']]['label'] ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-right text-white"><?= formatCurrency($inv['balance']) ?></td>
                        <td class="px-4 py-3 text-sm text-right text-yellow-400">
                            <?= $inv['interest'] > 0 ? formatCurrency($inv['interest']) : '-' ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-right font-bold text-white"><?= formatCurrency($inv['total_due']) ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-center">
                            <a href="/sales-system/modules/payments/index.php?sale_id=<?= $inv['id'] ?>"
                                class="text-terracotta hover:underline">Pay</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php renderFooter(); ?>