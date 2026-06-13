<?php
/**
 * Customer Portal - My Invoices
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/customer_layout.php';

// Require customer authentication - SECURITY: Only logged-in customers
requireCustomer();

// SECURITY: Get customer ID from session, NOT from URL parameter
$customerId = getCurrentCustomerId();

// Fetch all invoices for THIS customer only
$stmt = $pdo->prepare("
    SELECT s.*, 
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance,
           DATEDIFF(CURDATE(), s.due_date) as days_overdue
    FROM sales s
    WHERE s.customer_id = ?
    ORDER BY s.sale_date DESC
");
$stmt->execute([$customerId]);
$invoices = $stmt->fetchAll();

// Calculate summary statistics
$totalInvoices = count($invoices);
$totalOwed = 0;
$overdueCount = 0;
$paidCount = 0;

foreach ($invoices as $invoice) {
    $totalOwed += $invoice['balance'];
    if ($invoice['balance'] == 0) {
        $paidCount++;
    } elseif ($invoice['days_overdue'] > 0) {
        $overdueCount++;
    }
}

renderCustomerHeader('My Invoices', 'invoices');
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-white mb-2">My Invoices</h1>
    <p class="text-white/70">View all your sales invoices and their payment status</p>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-blue-600">
        <p class="text-white/70 text-sm mb-1">Total Invoices</p>
        <p class="text-2xl font-bold text-white"><?= number_format($totalInvoices) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-yellow-600">
        <p class="text-white/70 text-sm mb-1">Total Owed</p>
        <p class="text-2xl font-bold text-white"><?= formatCurrency($totalOwed) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-red-600">
        <p class="text-white/70 text-sm mb-1">Overdue</p>
        <p class="text-2xl font-bold text-white"><?= number_format($overdueCount) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-green-600">
        <p class="text-white/70 text-sm mb-1">Paid</p>
        <p class="text-2xl font-bold text-white"><?= number_format($paidCount) ?></p>
    </div>
</div>

<!-- Invoices Table -->
<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h2 class="text-xl font-bold text-white">Invoice History</h2>
    </div>

    <?php if (empty($invoices)): ?>
        <div class="px-6 py-12 text-center">
            <div class="text-6xl mb-4">📄</div>
            <p class="text-white text-lg mb-2">No Invoices Yet</p>
            <p class="text-white/70">You don't have any invoices at the moment.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-warmgray/30">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Invoice #
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Due Date
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Total
                            Amount</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Balance Due
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-white uppercase tracking-wider">Status
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-white uppercase tracking-wider">Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-warmgray/30">
                    <?php foreach ($invoices as $invoice): ?>
                        <tr class="hover:bg-warmgray/10">
                            <td class="px-6 py-4 text-sm text-white font-semibold">#<?= $invoice['id'] ?></td>
                            <td class="px-6 py-4 text-sm text-white"><?= formatDate($invoice['sale_date']) ?></td>
                            <td class="px-6 py-4 text-sm">
                                <span
                                    class="px-2 py-1 rounded text-xs <?= $invoice['payment_type'] === 'cash' ? 'bg-green-600' : 'bg-blue-600' ?>">
                                    <?= ucfirst($invoice['payment_type']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-white">
                                <?php if ($invoice['due_date']): ?>
                                    <?= formatDate($invoice['due_date']) ?>
                                    <?php if ($invoice['days_overdue'] > 0 && $invoice['balance'] > 0): ?>
                                        <span class="ml-2 text-xs text-red-400">(<?= $invoice['days_overdue'] ?> days overdue)</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-white/50">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-white font-semibold">
                                <?= formatCurrency($invoice['total_amount']) ?>
                            </td>
                            <td
                                class="px-6 py-4 text-sm text-right <?= $invoice['balance'] > 0 ? 'text-yellow-400' : 'text-green-400' ?> font-semibold">
                                <?= formatCurrency($invoice['balance']) ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-center">
                                <?php if ($invoice['balance'] == 0): ?>
                                    <span class="px-3 py-1 rounded text-xs bg-green-600">Paid</span>
                                <?php elseif ($invoice['days_overdue'] > 0): ?>
                                    <span class="px-3 py-1 rounded text-xs bg-red-600">Overdue</span>
                                <?php else: ?>
                                    <span class="px-3 py-1 rounded text-xs bg-yellow-600">Unpaid</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-center">
                                <button onclick="viewInvoiceDetails(<?= $invoice['id'] ?>)"
                                    class="text-terracotta hover:underline font-semibold">
                                    View Details
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Invoice Details Modal -->
<div id="invoiceModal" class="hidden fixed inset-0 z-50 bg-black/70 overflow-y-auto"
    onclick="if(event.target === this) closeInvoiceModal()">
    <div class="min-h-screen flex items-center justify-center p-4"
        onclick="if(event.target === this) closeInvoiceModal()">
        <div class="bg-darkcharcoal rounded-lg w-full max-w-5xl shadow-2xl flex flex-col overflow-hidden my-8">
            <div
                class="px-6 py-4 border-b border-warmgray/30 flex justify-between items-center bg-darkcharcoal sticky top-0 z-10 shrink-0">
                <h2 class="text-xl font-bold text-white">Invoice Details</h2>
                <button onclick="closeInvoiceModal()" class="text-white hover:text-terracotta text-2xl">&times;</button>
            </div>
            <div id="invoiceDetails" class="p-6">Loading...</div>
        </div>
    </div>
</div>

<script>
    function viewInvoiceDetails(invoiceId) {
        document.getElementById('invoiceModal').classList.remove('hidden');

        // SECURITY: Fetch invoice details - server will verify customer ownership
        fetch('/sales-system/modules/customer_portal/invoice_detail.php?id=' + invoiceId)
            .then(response => response.text())
            .then(html => {
                document.getElementById('invoiceDetails').innerHTML = html;
            })
            .catch(error => {
                document.getElementById('invoiceDetails').innerHTML = '<p class="text-red-400">Error loading invoice details.</p>';
            });
    }

    function closeInvoiceModal() {
        document.getElementById('invoiceModal').classList.add('hidden');
    }

    document.getElementById('invoiceModal').addEventListener('click', function (e) {
        if (e.target === this) closeInvoiceModal();
    });
</script>

<?php renderCustomerFooter(); ?>