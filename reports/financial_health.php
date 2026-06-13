<?php
/**
 * Financial Health Report
 * Executive summary of customer payment behavior and business risk
 * Sales Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/layout.php';

requireLogin();

// Get financial health statistics
$stats = getFinancialHealthStats($pdo);

// Get customers with status for detailed view
$customers = getCustomersWithStatus($pdo);

// Filter by status if requested
$filterStatus = $_GET['filter'] ?? 'all';
if ($filterStatus !== 'all') {
    $customers = array_filter($customers, function($c) use ($filterStatus) {
        return $c['status'] === $filterStatus;
    });
}

renderHeader('Financial Health Report', 'reports');
?>

<h1 class="text-3xl font-bold text-white mb-6">📊 Financial Health Report</h1>

<p class="text-white/70 mb-6">Executive summary of customer payment behavior and overall business risk assessment based on accounts receivable aging.</p>

<!-- Key Metrics Dashboard -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Customers -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-blue-600">
        <p class="text-white/70 text-sm mb-1">Total Customers</p>
        <p class="text-4xl font-bold text-white"><?= number_format($stats['total_customers']) ?></p>
        <p class="text-xs text-white/50 mt-2">Active customer base</p>
    </div>
    
    <!-- Total AR -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-purple-600">
        <p class="text-white/70 text-sm mb-1">Total Receivables</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($stats['total_ar']) ?></p>
        <p class="text-xs text-white/50 mt-2">Outstanding balance</p>
    </div>
    
    <!-- Good Payees -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-green-600">
        <p class="text-white/70 text-sm mb-1">Good Payees</p>
        <p class="text-4xl font-bold text-green-400"><?= number_format($stats['good_count']) ?></p>
        <p class="text-xs text-white/50 mt-2"><?= number_format($stats['good_percentage'], 1) ?>% of customers</p>
    </div>
    
    <!-- At-Risk Customers -->
    <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg border-l-4 border-red-600">
        <p class="text-white/70 text-sm mb-1">At-Risk Customers</p>
        <p class="text-4xl font-bold text-red-400"><?= number_format($stats['delinquent_count'] + $stats['bad_count']) ?></p>
        <p class="text-xs text-white/50 mt-2"><?= number_format($stats['delinquent_percentage'] + $stats['bad_percentage'], 1) ?>% of customers</p>
    </div>
</div>

<!-- Customer Status Breakdown -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Good Payees Detail -->
    <div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
        <div class="px-6 py-4 bg-green-600">
            <h3 class="text-xl font-bold text-white">✓ Good Payees</h3>
        </div>
        <div class="p-6">
            <div class="text-center mb-4">
                <p class="text-5xl font-bold text-green-400"><?= number_format($stats['good_count']) ?></p>
                <p class="text-white/70 text-sm">customers</p>
            </div>
            <div class="border-t border-warmgray/30 pt-4">
                <p class="text-white font-semibold mb-1">Total AR Balance</p>
                <p class="text-2xl font-bold text-white"><?= formatCurrency($stats['good_ar']) ?></p>
                <p class="text-sm text-white/70 mt-2">No overdue invoices</p>
                <p class="text-sm text-green-400 mt-1">✓ Low risk profile</p>
            </div>
            <a href="?filter=good#customer-list" 
               class="mt-4 block text-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded transition">
                Show in List Below ↓
            </a>
        </div>
    </div>
    
    <!-- Delinquent Detail -->
    <div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
        <div class="px-6 py-4 bg-yellow-600">
            <h3 class="text-xl font-bold text-white">⚠ Delinquent</h3>
        </div>
        <div class="p-6">
            <div class="text-center mb-4">
                <p class="text-5xl font-bold text-yellow-400"><?= number_format($stats['delinquent_count']) ?></p>
                <p class="text-white/70 text-sm">customers</p>
            </div>
            <div class="border-t border-warmgray/30 pt-4">
                <p class="text-white font-semibold mb-1">Total AR Balance</p>
                <p class="text-2xl font-bold text-white"><?= formatCurrency($stats['delinquent_ar']) ?></p>
                <p class="text-sm text-white/70 mt-2">31-120 days overdue</p>
                <p class="text-sm text-yellow-400 mt-1">⚠ Medium risk - requires attention</p>
            </div>
            <a href="?filter=delinquent#customer-list" 
               class="mt-4 block text-center px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded transition">
                Show in List Below ↓
            </a>
        </div>
    </div>
    
    <!-- Bad Payees Detail -->
    <div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
        <div class="px-6 py-4 bg-red-600">
            <h3 class="text-xl font-bold text-white">✗ Bad Payees</h3>
        </div>
        <div class="p-6">
            <div class="text-center mb-4">
                <p class="text-5xl font-bold text-red-400"><?= number_format($stats['bad_count']) ?></p>
                <p class="text-white/70 text-sm">customers</p>
            </div>
            <div class="border-t border-warmgray/30 pt-4">
                <p class="text-white font-semibold mb-1">Total AR Balance</p>
                <p class="text-2xl font-bold text-white"><?= formatCurrency($stats['bad_ar']) ?></p>
                <p class="text-sm text-white/70 mt-2">121+ days overdue</p>
                <p class="text-sm text-red-400 mt-1">✗ High risk - immediate action required</p>
            </div>
            <a href="?filter=bad#customer-list" 
               class="mt-4 block text-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded transition">
                Show in List Below ↓
            </a>
        </div>
    </div>
</div>

<!-- Risk Assessment -->
<div class="bg-maroon rounded-lg p-6 mb-8">
    <h3 class="text-xl font-bold text-white mb-4">🎯 Business Risk Assessment</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
            <p class="text-white/70 text-sm mb-2">Overall Health Score</p>
            <?php 
                $healthScore = $stats['good_percentage'];
                $scoreColor = $healthScore >= 80 ? 'text-green-400' : ($healthScore >= 60 ? 'text-yellow-400' : 'text-red-400');
            ?>
            <p class="text-4xl font-bold <?= $scoreColor ?>"><?= number_format($healthScore, 1) ?>%</p>
            <p class="text-xs text-white/70 mt-1">Good payee ratio</p>
        </div>
        <div>
            <p class="text-white/70 text-sm mb-2">Risk Exposure</p>
            <p class="text-3xl font-bold text-white"><?= formatCurrency($stats['delinquent_ar'] + $stats['bad_ar']) ?></p>
            <p class="text-xs text-white/70 mt-1">
                <?php 
                    $riskPercentage = $stats['total_ar'] > 0 ? (($stats['delinquent_ar'] + $stats['bad_ar']) / $stats['total_ar']) * 100 : 0;
                    echo number_format($riskPercentage, 1) . '% of total AR';
                ?>
            </p>
        </div>
        <div>
            <p class="text-white/70 text-sm mb-2">Recommended Action</p>
            <?php if ($healthScore >= 80): ?>
                <p class="text-green-400 font-bold">✓ Excellent</p>
                <p class="text-xs text-white/70 mt-1">Maintain current credit policies</p>
            <?php elseif ($healthScore >= 60): ?>
                <p class="text-yellow-400 font-bold">⚠ Monitor</p>
                <p class="text-xs text-white/70 mt-1">Review delinquent accounts</p>
            <?php else: ?>
                <p class="text-red-400 font-bold">✗ Alert</p>
                <p class="text-xs text-white/70 mt-1">Immediate collection efforts needed</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Customer List with Status -->
<div id="customer-list" class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-warmgray/30 flex justify-between items-center">
        <h2 class="text-xl font-bold text-white">Customer Status Details</h2>
        <div class="flex gap-2 items-center">
            <?php if ($filterStatus !== 'all'): ?>
                <span class="text-white/70 text-sm mr-2">Filter active:</span>
            <?php endif; ?>
            <a href="?#customer-list" class="px-3 py-1 rounded text-sm <?= $filterStatus === 'all' ? 'bg-terracotta text-white' : 'bg-warmgray text-white hover:bg-warmgray/70' ?>">
                All
            </a>
            <a href="?filter=good#customer-list" class="px-3 py-1 rounded text-sm <?= $filterStatus === 'good' ? 'bg-green-600 text-white' : 'bg-warmgray text-white hover:bg-warmgray/70' ?>">
                Good
            </a>
            <a href="?filter=delinquent#customer-list" class="px-3 py-1 rounded text-sm <?= $filterStatus === 'delinquent' ? 'bg-yellow-600 text-white' : 'bg-warmgray text-white hover:bg-warmgray/70' ?>">
                Delinquent
            </a>
            <a href="?filter=bad#customer-list" class="px-3 py-1 rounded text-sm <?= $filterStatus === 'bad' ? 'bg-red-600 text-white' : 'bg-warmgray text-white hover:bg-warmgray/70' ?>">
                Bad
            </a>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-warmgray/30">
                <tr>
                    <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Customer</th>
                    <th class="px-4 py-3 text-center text-xs text-white uppercase font-bold">Status</th>
                    <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Current Balance</th>
                    <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Credit Limit</th>
                    <th class="px-4 py-3 text-center text-xs text-white uppercase font-bold">Unpaid Invoices</th>
                    <th class="px-4 py-3 text-center text-xs text-white uppercase font-bold">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmgray/30">
                <?php if (empty($customers)): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-white">
                        <?= $filterStatus === 'all' ? 'No customers found.' : 'No ' . getCustomerStatusLabel($filterStatus) . ' customers found.' ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($customers as $customer): ?>
                <tr class="hover:bg-warmgray/10">
                    <td class="px-4 py-3 text-sm">
                        <a href="/sales-system/modules/customers/purchases.php?customer_id=<?= $customer['id'] ?>" 
                           class="text-white hover:text-terracotta font-semibold">
                            <?= formatName($customer['name']) ?>
                        </a>
                        <?php if ($customer['email']): ?>
                        <br><span class="text-xs text-white/50"><?= htmlspecialchars($customer['email']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="px-3 py-1 rounded text-xs font-semibold <?= $customer['status_badge'] ?>">
                            <?= $customer['status_label'] ?>
                        </span>
                        <br><span class="text-xs text-white/50 mt-1"><?= getCustomerStatusDescription($customer['status']) ?></span>
                    </td>
                    <td class="px-4 py-3 text-sm text-right">
                        <span class="font-semibold <?= $customer['current_balance'] > 0 ? 'text-yellow-400' : 'text-green-400' ?>">
                            <?= formatCurrency($customer['current_balance']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm text-right text-white">
                        <?= formatCurrency($customer['credit_limit']) ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <?php if ($customer['unpaid_invoices'] > 0): ?>
                        <span class="px-2 py-1 rounded text-xs bg-red-800 text-white">
                            <?= $customer['unpaid_invoices'] ?>
                        </span>
                        <?php else: ?>
                        <span class="text-white/50">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <a href="/sales-system/modules/customers/payments.php?customer_id=<?= $customer['id'] ?>" 
                           class="text-terracotta hover:underline text-sm">View Details</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Export & Actions -->
<div class="mt-6 flex justify-between items-center">
    <div class="text-white/70 text-sm">
        <p>Showing <?= count($customers) ?> of <?= $stats['total_customers'] ?> customers</p>
    </div>
    <div class="flex gap-4">
        <a href="/sales-system/reports/aging.php" 
           class="px-4 py-2 bg-warmgray hover:bg-warmgray/70 text-white rounded transition">
            View Aging Report
        </a>
        <a href="/sales-system/reports/receivables.php" 
           class="px-4 py-2 bg-warmgray hover:bg-warmgray/70 text-white rounded transition">
            View Receivables
        </a>
    </div>
</div>

<script>
// Add visual highlight effect when filter is active
window.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('filter') || window.location.hash === '#customer-list') {
        const element = document.getElementById('customer-list');
        if (element) {
            // Add a subtle highlight effect
            element.style.boxShadow = '0 0 20px rgba(139, 79, 71, 0.6)';
            setTimeout(() => {
                element.style.transition = 'box-shadow 0.5s ease-out';
                element.style.boxShadow = '';
            }, 2000);
        }
    }
});
</script>

<?php renderFooter(); ?>
