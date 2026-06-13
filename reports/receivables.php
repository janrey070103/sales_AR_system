<?php
/**
 * Receivables Report
 * Sales Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/layout.php';

requireLogin();

// Filters
$filterCustomer = $_GET['customer_id'] ?? '';

// Build WHERE clause for filters
$filterWhere = ["s.payment_type = 'credit'"];
$filterParams = [];

if ($filterCustomer) {
    $filterWhere[] = "s.customer_id = ?";
    $filterParams[] = $filterCustomer;
}

$filterWhereClause = implode(' AND ', $filterWhere);

// Summary - calculate balance dynamically WITH FILTER
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_invoices,
        COALESCE(SUM(s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0)), 0) as total_receivables
    FROM sales s
    WHERE $filterWhereClause
    AND s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) > 0
");
$stmt->execute($filterParams);
$summary = $stmt->fetch();

// Receivables by customer
$stmt = $pdo->prepare("
    SELECT 
        c.id, c.name, c.credit_limit,
        COUNT(s.id) as num_invoices,
        SUM(s.total_amount) as total_credit,
        COALESCE((SELECT SUM(p.principal_amount) FROM payments p JOIN sales s2 ON p.sale_id = s2.id WHERE p.customer_id = c.id AND s2.payment_type = 'credit'), 0) as total_paid,
        SUM(s.total_amount) - COALESCE((SELECT SUM(p.principal_amount) FROM payments p JOIN sales s2 ON p.sale_id = s2.id WHERE p.customer_id = c.id AND s2.payment_type = 'credit'), 0) as total_balance,
        MIN(s.due_date) as earliest_due
    FROM customers c
    JOIN sales s ON c.id = s.customer_id
    WHERE $filterWhereClause
    GROUP BY c.id
    HAVING total_balance > 0
    ORDER BY total_balance DESC
");
$stmt->execute($filterParams);
$customerReceivables = $stmt->fetchAll();

// Detailed invoices
$stmt = $pdo->prepare("
    SELECT s.*, c.name as customer_name,
           DATEDIFF(CURDATE(), s.due_date) as days_overdue,
           COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as amount_paid,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
    FROM sales s
    JOIN customers c ON s.customer_id = c.id
    WHERE $filterWhereClause
    HAVING balance > 0
    ORDER BY s.due_date ASC
");
$stmt->execute($filterParams);
$invoices = $stmt->fetchAll();

// Calculate interest and final payable for each invoice
$totalInterest = 0;
$totalFinalPayable = 0;
foreach ($invoices as &$invoice) {
    $daysOverdue = max(0, $invoice['days_overdue']);
    $interestData = calculateTotalWithInterest($invoice['balance'], $daysOverdue);
    $invoice['interest'] = $interestData['interest'];
    $invoice['final_payable'] = $interestData['total'];
    $totalInterest += $invoice['interest'];
    $totalFinalPayable += $invoice['final_payable'];
}

// Customers for filter
$customers = $pdo->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();

renderHeader('Receivables Report', 'reports');
?>

<h1 class="text-3xl font-bold text-white mb-6">Accounts Receivable Report</h1>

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

<!-- Filter -->
<div class="bg-darkcharcoal rounded-lg p-4 mb-6">
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-white text-sm font-semibold mb-1">Customer</label>
            <select name="customer_id" class="px-3 py-2 rounded bg-charcoal text-white border border-warmgray">
                <option value="">All Customers</option>
                <?php foreach ($customers as $customer): ?>
                    <option value="<?= $customer['id'] ?>" <?= $filterCustomer == $customer['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($customer['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-terracotta hover:bg-maroon text-white px-4 py-2 rounded">Filter</button>
        <a href="receivables.php" class="bg-warmgray hover:bg-gray-600 text-white px-4 py-2 rounded">Reset</a>
    </form>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-darkcharcoal rounded-lg p-4 text-center border-l-4 border-terracotta">
        <p class="text-white text-sm font-semibold mb-1">Total Principal</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($summary['total_receivables']) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 text-center border-l-4 border-yellow-600">
        <p class="text-white text-sm font-semibold mb-1">Total Interest</p>
        <p class="text-3xl font-bold text-yellow-400"><?= formatCurrency($totalInterest) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 text-center border-l-4 border-green-600">
        <p class="text-white text-sm font-semibold mb-1">Total Receivable</p>
        <p class="text-3xl font-bold text-green-400"><?= formatCurrency($totalFinalPayable) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 text-center border-l-4 border-blue-600">
        <p class="text-white text-sm font-semibold mb-1">Outstanding Invoices</p>
        <p class="text-3xl font-bold text-white"><?= number_format($summary['total_invoices']) ?></p>
    </div>
</div>

<!-- Customer Summary -->
<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden mb-6">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h2 class="text-xl font-bold text-white">Receivables by Customer</h2>
    </div>
    <table class="w-full">
        <thead class="bg-warmgray/30">
            <tr>
                <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Customer</th>
                <th class="px-4 py-3 text-center text-xs text-white uppercase font-bold">Invoices</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Credit Limit</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Total Credit</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Paid</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Balance</th>
                <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Earliest Due</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-warmgray/30">
            <?php foreach ($customerReceivables as $cr): ?>
                <tr class="hover:bg-warmgray/10">
                    <td class="px-4 py-3 text-sm text-white"><?= htmlspecialchars($cr['name']) ?></td>
                    <td class="px-4 py-3 text-sm text-center text-white"><?= $cr['num_invoices'] ?></td>
                    <td class="px-4 py-3 text-sm text-right text-white"><?= formatCurrency($cr['credit_limit']) ?></td>
                    <td class="px-4 py-3 text-sm text-right text-white"><?= formatCurrency($cr['total_credit']) ?></td>
                    <td class="px-4 py-3 text-sm text-right text-green-400"><?= formatCurrency($cr['total_paid']) ?></td>
                    <td class="px-4 py-3 text-sm text-right text-yellow-400 font-bold">
                        <?= formatCurrency($cr['total_balance']) ?></td>
                    <td class="px-4 py-3 text-sm text-white"><?= formatDate($cr['earliest_due']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Detailed Invoices -->
<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h2 class="text-xl font-bold text-white">Outstanding Invoices</h2>
    </div>
    <table class="w-full">
        <thead class="bg-warmgray/30">
            <tr>
                <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Invoice</th>
                <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Customer</th>
                <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Date</th>
                <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Due Date</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Total</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Paid</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Balance</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Interest</th>
                <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Final Payable</th>
                <th class="px-4 py-3 text-center text-xs text-white uppercase font-bold">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-warmgray/30">
            <?php foreach ($invoices as $inv):
                $invPaymentStatus = getPaymentStatus($inv['total_amount'], $inv['balance']);
                ?>
                <tr class="hover:bg-warmgray/10">
                    <td class="px-4 py-3 text-sm text-white">#<?= $inv['id'] ?></td>
                    <td class="px-4 py-3 text-sm text-white"><?= htmlspecialchars($inv['customer_name']) ?></td>
                    <td class="px-4 py-3 text-sm text-white"><?= formatDate($inv['sale_date']) ?></td>
                    <td class="px-4 py-3 text-sm <?= $inv['days_overdue'] > 0 ? 'text-red-400' : 'text-white' ?>">
                        <?= formatDate($inv['due_date']) ?>
                        <?php if ($inv['days_overdue'] > 0): ?>
                            <span class="text-xs">(<?= $inv['days_overdue'] ?>d overdue)</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-right text-white"><?= formatCurrency($inv['total_amount']) ?></td>
                    <td class="px-4 py-3 text-sm text-right text-green-400"><?= formatCurrency($inv['amount_paid']) ?></td>
                    <td class="px-4 py-3 text-sm text-right text-white"><?= formatCurrency($inv['balance']) ?></td>
                    <td class="px-4 py-3 text-sm text-right text-yellow-400">
                        <?= $inv['interest'] > 0 ? formatCurrency($inv['interest']) : '-' ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-right text-white font-bold">
                        <?= formatCurrency($inv['final_payable']) ?></td>
                    <td class="px-4 py-3 text-sm text-center">
                        <span
                            class="px-2 py-1 rounded text-xs <?= $inv['days_overdue'] > 0 ? 'bg-red-800' : getStatusBadgeClass($invPaymentStatus) ?>">
                            <?= $inv['days_overdue'] > 0 ? 'Overdue' : ucfirst($invPaymentStatus) ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php renderFooter(); ?>