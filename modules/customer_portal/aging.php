<?php
/**
 * Customer Portal - My Aging Report
 * Personal debt aging schedule with interest transparency
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../core/customer_layout.php';

// SECURITY: Require customer authentication
requireCustomer();

// SECURITY: Get customer ID from session ONLY
$customerId = getCurrentCustomerId();

// Get customer information
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customerId]);
$customer = $stmt->fetch();

// Fetch all unpaid credit sales for THIS customer with aging - SECURITY CONSTRAINT
$stmt = $pdo->prepare("
    SELECT s.*, 
           DATEDIFF(CURDATE(), s.due_date) as days_overdue,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
    FROM sales s
    WHERE s.customer_id = ? 
    AND s.payment_type = 'credit'
    HAVING balance > 0
    ORDER BY s.due_date ASC, days_overdue DESC
");
$stmt->execute([$customerId]);
$invoices = $stmt->fetchAll();

// Group by aging bucket and calculate totals
$buckets = [
    'current' => ['label' => 'Current (≤30 days)', 'invoices' => [], 'total' => 0, 'interest' => 0, 'rate' => '0%'],
    '31-60' => ['label' => '31-60 Days', 'invoices' => [], 'total' => 0, 'interest' => 0, 'rate' => '1.5%'],
    '61-90' => ['label' => '61-90 Days', 'invoices' => [], 'total' => 0, 'interest' => 0, 'rate' => '3%'],
    '91-120' => ['label' => '91-120 Days', 'invoices' => [], 'total' => 0, 'interest' => 0, 'rate' => '5%'],
    '121+' => ['label' => '121+ Days', 'invoices' => [], 'total' => 0, 'interest' => 0, 'rate' => '8%'],
];

$grandTotal = 0;
$grandInterest = 0;
$totalInvoicesOverdue = 0;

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

    if ($daysOverdue > 0) {
        $totalInvoicesOverdue++;
    }
}

renderCustomerHeader('My Aging Report', 'aging');
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-white mb-2">My Aging Report</h1>
    <p class="text-white/70">Your personal debt aging schedule showing which invoices are accruing interest</p>
</div>

<?php if (empty($invoices)): ?>
    <!-- No Outstanding Invoices -->
    <div class="bg-darkcharcoal rounded-lg p-12 text-center">
        <div class="text-6xl mb-4">✓</div>
        <h2 class="text-2xl font-bold text-green-400 mb-2">All Clear!</h2>
        <p class="text-white/70 text-lg">You have no outstanding credit invoices.</p>
        <p class="text-white/50 mt-2">Keep up the excellent payment record!</p>
    </div>

<?php else: ?>

    <!-- Alert Banner for Overdue Invoices -->
    <?php if ($totalInvoicesOverdue > 0): ?>
        <div class="bg-red-900/30 border-l-4 border-red-600 rounded-lg p-6 mb-6">
            <div class="flex items-start gap-4">
                <span class="text-4xl">⚠</span>
                <div class="flex-1">
                    <h3 class="text-red-400 font-bold text-lg mb-2">Overdue Invoices Detected</h3>
                    <p class="text-white/80 mb-2">
                        You have <strong class="text-red-400"><?= $totalInvoicesOverdue ?> overdue invoice(s)</strong>
                        totaling <strong
                            class="text-yellow-400"><?= formatCurrency($grandTotal - $buckets['current']['total']) ?></strong>
                        in principal
                        <?php if ($grandInterest > 0): ?>
                            plus <strong class="text-yellow-400"><?= formatCurrency($grandInterest) ?></strong> in accrued interest.
                        <?php endif; ?>
                    </p>
                    <p class="text-white/70 text-sm">
                        Interest is calculated daily based on your aging bucket. Please review the schedule below and arrange
                        payment to avoid additional charges.
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Interest Rate Information -->
    <div class="bg-darkcharcoal rounded-lg p-6 mb-6">
        <h3 class="text-white font-bold text-lg mb-3">📊 Interest Rate Schedule</h3>
        <p class="text-white/70 text-sm mb-4">Interest is calculated on outstanding balances based on how many days past the
            due date:</p>
        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <div class="bg-green-900/30 rounded p-3 text-center border border-green-600/50">
                <p class="text-green-400 font-bold text-lg">0%</p>
                <p class="text-white/70 text-xs">Current<br>(≤30 days)</p>
            </div>
            <div class="bg-yellow-900/30 rounded p-3 text-center border border-yellow-600/50">
                <p class="text-yellow-400 font-bold text-lg">1.5%</p>
                <p class="text-white/70 text-xs">31-60 Days</p>
            </div>
            <div class="bg-orange-900/30 rounded p-3 text-center border border-orange-600/50">
                <p class="text-orange-400 font-bold text-lg">3%</p>
                <p class="text-white/70 text-xs">61-90 Days</p>
            </div>
            <div class="bg-red-900/30 rounded p-3 text-center border border-red-600/50">
                <p class="text-red-400 font-bold text-lg">5%</p>
                <p class="text-white/70 text-xs">91-120 Days</p>
            </div>
            <div class="bg-red-950/50 rounded p-3 text-center border border-red-800/50">
                <p class="text-red-600 font-bold text-lg">8%</p>
                <p class="text-white/70 text-xs">121+ Days</p>
            </div>
        </div>
    </div>

    <!-- Aging Bucket Summary -->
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
                <p class="text-white/70 text-xs font-semibold mb-1"><?= $bucket['label'] ?></p>
                <p class="text-2xl font-bold text-white mb-1"><?= formatCurrency($bucket['total']) ?></p>
                <?php if ($bucket['interest'] > 0): ?>
                    <p class="text-xs text-yellow-400 mb-1">+<?= formatCurrency($bucket['interest']) ?> interest</p>
                <?php endif; ?>
                <p class="text-xs text-white/50"><?= count($bucket['invoices']) ?> invoice(s)</p>
                <p class="text-xs text-white/50 mt-1">Rate: <?= $bucket['rate'] ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Grand Total Summary -->
    <div class="bg-gradient-to-r from-maroon to-red-900 rounded-lg p-6 mb-6">
        <div class="flex justify-between items-center flex-wrap gap-4">
            <div>
                <p class="text-white/70 text-sm mb-1">Total Amount Due</p>
                <p class="text-4xl font-bold text-white"><?= formatCurrency($grandTotal + $grandInterest) ?></p>
            </div>
            <div class="text-right">
                <p class="text-white text-sm">Principal: <span class="font-bold"><?= formatCurrency($grandTotal) ?></span>
                </p>
                <p class="text-yellow-400 text-sm">Interest: <span
                        class="font-bold"><?= formatCurrency($grandInterest) ?></span></p>
                <p class="text-white/70 text-xs mt-2"><?= count($invoices) ?> unpaid invoice(s)</p>
            </div>
        </div>
    </div>

    <!-- Detailed Aging Schedule by Bucket -->
    <?php foreach ($buckets as $bucketKey => $bucket): ?>
        <?php if (!empty($bucket['invoices'])): ?>
            <div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden mb-6">
                <div class="px-6 py-4 border-b border-warmgray/30 flex justify-between items-center
                    <?php
                    switch ($bucketKey) {
                        case 'current':
                            echo 'bg-green-900/20 border-l-4 border-green-600';
                            break;
                        case '31-60':
                            echo 'bg-yellow-900/20 border-l-4 border-yellow-600';
                            break;
                        case '61-90':
                            echo 'bg-orange-900/20 border-l-4 border-orange-600';
                            break;
                        case '91-120':
                            echo 'bg-red-900/20 border-l-4 border-red-600';
                            break;
                        case '121+':
                            echo 'bg-red-950/30 border-l-4 border-red-800';
                            break;
                    }
                    ?>">
                    <div>
                        <h3 class="text-xl font-bold text-white"><?= $bucket['label'] ?></h3>
                        <p class="text-white/70 text-sm">Interest Rate: <?= $bucket['rate'] ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-white font-bold text-lg"><?= formatCurrency($bucket['total'] + $bucket['interest']) ?></p>
                        <p class="text-white/70 text-xs"><?= count($bucket['invoices']) ?> invoice(s)</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-warmgray/30">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs text-white uppercase">Invoice</th>
                                <th class="px-4 py-3 text-left text-xs text-white uppercase">Date</th>
                                <th class="px-4 py-3 text-left text-xs text-white uppercase">Due Date</th>
                                <th class="px-4 py-3 text-center text-xs text-white uppercase">Days Overdue</th>
                                <th class="px-4 py-3 text-right text-xs text-white uppercase">Principal</th>
                                <th class="px-4 py-3 text-right text-xs text-white uppercase">Interest</th>
                                <th class="px-4 py-3 text-right text-xs text-white uppercase">Total Due</th>
                                <th class="px-4 py-3 text-center text-xs text-white uppercase">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-warmgray/30">
                            <?php foreach ($bucket['invoices'] as $inv): ?>
                                <tr class="hover:bg-warmgray/10">
                                    <td class="px-4 py-3 text-sm">
                                        <a href="#" onclick="viewInvoiceDetail(<?= $inv['id'] ?>); return false;"
                                            class="text-terracotta hover:underline font-semibold">
                                            #<?= $inv['id'] ?>
                                        </a>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-white"><?= formatDate($inv['sale_date']) ?></td>
                                    <td class="px-4 py-3 text-sm <?= $inv['days_overdue'] > 0 ? 'text-red-400' : 'text-white' ?>">
                                        <?= formatDate($inv['due_date']) ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-center">
                                        <?php if ($inv['days_overdue'] > 0): ?>
                                            <span class="px-2 py-1 rounded bg-red-900/50 text-red-400 font-semibold">
                                                <?= $inv['days_overdue'] ?> days
                                            </span>
                                        <?php else: ?>
                                            <span class="text-green-400">Current</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right text-white font-semibold">
                                        <?= formatCurrency($inv['balance']) ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right">
                                        <?php if ($inv['interest'] > 0): ?>
                                            <span class="text-yellow-400 font-semibold">+<?= formatCurrency($inv['interest']) ?></span>
                                        <?php else: ?>
                                            <span class="text-white/50">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-bold text-lg
                            <?= $inv['days_overdue'] > 0 ? 'text-red-400' : 'text-white' ?>">
                                        <?= formatCurrency($inv['total_due']) ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-center">
                                        <button onclick="viewInvoiceDetail(<?= $inv['id'] ?>)"
                                            class="text-terracotta hover:underline font-semibold">
                                            View Details
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-warmgray/20">
                            <tr>
                                <td colspan="4" class="px-4 py-3 text-right text-white font-bold">Bucket Subtotal:</td>
                                <td class="px-4 py-3 text-right text-white font-bold"><?= formatCurrency($bucket['total']) ?></td>
                                <td class="px-4 py-3 text-right text-yellow-400 font-bold">
                                    <?= formatCurrency($bucket['interest']) ?>
                                </td>
                                <td class="px-4 py-3 text-right text-white font-bold text-lg">
                                    <?= formatCurrency($bucket['total'] + $bucket['interest']) ?>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <!-- Invoice Detail Modal -->
    <div id="invoiceModal" class="hidden fixed inset-0 z-50 bg-black/70 overflow-y-auto"
        onclick="if(event.target === this) closeInvoiceModal()">
        <div class="min-h-screen flex items-center justify-center p-4"
            onclick="if(event.target === this) closeInvoiceModal()">
            <div class="bg-darkcharcoal rounded-lg w-full max-w-5xl shadow-2xl flex flex-col overflow-hidden my-8">
                <div
                    class="px-6 py-4 border-b border-warmgray/30 flex justify-between items-center bg-darkcharcoal sticky top-0 z-10 shrink-0">
                    <h3 class="text-xl font-bold text-white">Invoice Details</h3>
                    <button onclick="closeInvoiceModal()" class="text-white/70 hover:text-white text-2xl">&times;</button>
                </div>
                <div id="invoiceModalContent" class="p-6">
                    <div class="text-center text-white/70 py-8">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function viewInvoiceDetail(invoiceId) {
            const modal = document.getElementById('invoiceModal');
            const content = document.getElementById('invoiceModalContent');

            modal.classList.remove('hidden');
            content.innerHTML = '<div class="text-center text-white/70 py-8">Loading invoice details...</div>';

            fetch(`/sales-system/modules/customer_portal/invoice_detail.php?id=${invoiceId}`)
                .then(response => response.text())
                .then(html => {
                    content.innerHTML = html;
                })
                .catch(error => {
                    content.innerHTML = '<div class="text-center text-red-400 py-8">Error loading invoice details.</div>';
                    console.error('Error:', error);
                });
        }

        function closeInvoiceModal() {
            document.getElementById('invoiceModal').classList.add('hidden');
        }

        // Close modal on Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeInvoiceModal();
            }
        });
    </script>

<?php endif; ?>

<?php renderCustomerFooter(); ?>