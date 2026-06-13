<?php
/**
 * Customer Portal - My Purchases (Itemized Purchase History)
 * Sales Management System
 * 
 * SECURITY: Shows only purchases for the authenticated customer
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../core/customer_layout.php';

// SECURITY: Require customer authentication
requireCustomer();

// SECURITY: Get customer ID from session, NOT from URL parameters
$customerId = getCurrentCustomerId();

// Get filter parameters
$filterType = $_GET['type'] ?? 'all'; // all, cash, credit
$sortBy = $_GET['sort'] ?? 'date'; // date, amount
$validTypes = ['all', 'cash', 'credit'];
$validSorts = ['date', 'amount'];

if (!in_array($filterType, $validTypes)) {
    $filterType = 'all';
}
if (!in_array($sortBy, $validSorts)) {
    $sortBy = 'date';
}

// Build ORDER BY clause
$orderClause = $sortBy === 'amount' ? 'si.line_total DESC, s.sale_date DESC' : 's.sale_date DESC, si.id DESC';

// SECURITY CONSTRAINT: Query MUST include WHERE customer_id = session value
// Fetch ALL items purchased by this customer with invoice details
$stmt = $pdo->prepare("
    SELECT 
        si.*,
        p.name as product_name,
        p.product_code,
        p.price,
        s.id as invoice_id,
        s.customer_id,
        s.sale_date,
        s.payment_type,
        s.total_amount as invoice_total,
        s.due_date,
        COALESCE((SELECT SUM(pay.principal_amount) FROM payments pay WHERE pay.sale_id = s.id), 0) as amount_paid,
        s.total_amount - COALESCE((SELECT SUM(pay.principal_amount) FROM payments pay WHERE pay.sale_id = s.id), 0) as invoice_balance,
        DATEDIFF(CURDATE(), s.due_date) as days_overdue
    FROM sales_items si
    JOIN sales s ON si.sale_id = s.id
    JOIN products p ON si.product_id = p.id
    WHERE s.customer_id = ?
    " . ($filterType !== 'all' ? " AND s.payment_type = ?" : "") . "
    ORDER BY $orderClause
");

if ($filterType !== 'all') {
    $stmt->execute([$customerId, $filterType]);
} else {
    $stmt->execute([$customerId]);
}
$items = $stmt->fetchAll();

// Calculate statistics
$totalItems = count($items);
$totalSpent = 0;
$totalQuantity = 0;
$cashPurchases = 0;
$creditPurchases = 0;

foreach ($items as $item) {
    $totalSpent += $item['line_total'];
    $totalQuantity += $item['quantity'];
    if ($item['payment_type'] === 'cash') {
        $cashPurchases += $item['line_total'];
    } else {
        $creditPurchases += $item['line_total'];
    }
}

renderCustomerHeader('My Purchases', 'purchases');
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-white mb-2">My Purchases</h1>
    <p class="text-white/70">Complete itemized list of all products you've purchased</p>
</div>

<!-- Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-darkcharcoal rounded-lg p-6 border-l-4 border-blue-600">
        <p class="text-white/70 text-sm mb-1">Total Items</p>
        <p class="text-3xl font-bold text-white"><?= number_format($totalItems) ?></p>
        <p class="text-xs text-white/50 mt-1"><?= number_format($totalQuantity) ?> units</p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-6 border-l-4 border-green-600">
        <p class="text-white/70 text-sm mb-1">Total Spent</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($totalSpent) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-6 border-l-4 border-emerald-600">
        <p class="text-white/70 text-sm mb-1">Cash Purchases</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($cashPurchases) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-6 border-l-4 border-sky-600">
        <p class="text-white/70 text-sm mb-1">Credit Purchases</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($creditPurchases) ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-darkcharcoal rounded-lg p-4 mb-6 flex flex-wrap gap-4 items-center">
    <div class="flex items-center gap-2">
        <label class="text-white text-sm">Filter by Type:</label>
        <select id="filterType" onchange="applyFilters()"
            class="bg-warmgray text-white px-3 py-2 rounded border border-warmgray focus:border-terracotta focus:outline-none">
            <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>All Types</option>
            <option value="cash" <?= $filterType === 'cash' ? 'selected' : '' ?>>Cash Only</option>
            <option value="credit" <?= $filterType === 'credit' ? 'selected' : '' ?>>Credit Only</option>
        </select>
    </div>
    <div class="flex items-center gap-2">
        <label class="text-white text-sm">Sort by:</label>
        <select id="sortBy" onchange="applyFilters()"
            class="bg-warmgray text-white px-3 py-2 rounded border border-warmgray focus:border-terracotta focus:outline-none">
            <option value="date" <?= $sortBy === 'date' ? 'selected' : '' ?>>Date (Newest First)</option>
            <option value="amount" <?= $sortBy === 'amount' ? 'selected' : '' ?>>Amount (Highest First)</option>
        </select>
    </div>
</div>

<!-- Purchase History Table -->
<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h2 class="text-xl font-bold text-white">Itemized Purchase History</h2>
    </div>

    <?php if (empty($items)): ?>
        <div class="px-6 py-12 text-center">
            <div class="text-6xl mb-4">🛒</div>
            <p class="text-white text-lg mb-2">No Purchases Found</p>
            <p class="text-white/70">
                <?php if ($filterType !== 'all'): ?>
                    No <?= $filterType ?> purchases found. <a href="?type=all" class="text-terracotta hover:underline">View all
                        purchases</a>
                <?php else: ?>
                    You haven't made any purchases yet.
                <?php endif; ?>
            </p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-warmgray/30">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Invoice</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Product</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-white uppercase tracking-wider">Qty</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Unit Price
                        </th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Line Total
                        </th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-white uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Invoice
                            Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-warmgray/30">
                    <?php
                    $currentInvoice = null;
                    foreach ($items as $item):
                        $isNewInvoice = ($currentInvoice !== $item['invoice_id']);
                        $currentInvoice = $item['invoice_id'];
                        $invoiceStatus = $item['invoice_balance'] > 0 ? 'unpaid' : 'paid';
                        ?>
                        <tr class="hover:bg-warmgray/10 <?= $isNewInvoice ? 'border-t-2 border-terracotta/30' : '' ?>">
                            <td class="px-4 py-3 text-sm text-white">
                                <?= formatDate($item['sale_date']) ?>
                                <div class="text-xs text-white/50"><?= date('g:i A', strtotime($item['sale_date'])) ?></div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <a href="#" onclick="viewInvoiceDetail(<?= $item['invoice_id'] ?>); return false;"
                                    class="text-terracotta hover:underline font-semibold">
                                    #<?= $item['invoice_id'] ?>
                                </a>
                                <?php if ($isNewInvoice && $item['days_overdue'] > 0 && $item['invoice_balance'] > 0): ?>
                                    <div class="text-xs text-red-400 mt-1">⚠ Overdue</div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <div class="text-white font-semibold"><?= htmlspecialchars($item['product_name']) ?></div>
                                <div class="text-xs text-white/50">
                                    <?= htmlspecialchars($item['product_code']) ?>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-center">
                                <span class="px-2 py-1 bg-warmgray/50 rounded text-white font-semibold">
                                    <?= number_format($item['quantity']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-right text-white">
                                <?= formatCurrency($item['price']) ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-right text-white font-bold text-lg">
                                <?= formatCurrency($item['line_total']) ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-center">
                                <span
                                    class="px-2 py-1 rounded text-xs <?= $item['payment_type'] === 'cash' ? 'bg-green-600' : 'bg-blue-600' ?>">
                                    <?= ucfirst($item['payment_type']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-right">
                                <?php if ($isNewInvoice): ?>
                                    <?php if ($invoiceStatus === 'paid'): ?>
                                        <span class="px-2 py-1 rounded text-xs bg-green-600">Paid</span>
                                    <?php else: ?>
                                        <div class="text-yellow-400 font-semibold"><?= formatCurrency($item['invoice_balance']) ?></div>
                                        <div class="text-xs text-white/50">of <?= formatCurrency($item['invoice_total']) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-warmgray/20">
                    <tr>
                        <td colspan="5" class="px-4 py-4 text-right text-white font-bold text-lg">Total
                            (<?= number_format($totalItems) ?> items):</td>
                        <td class="px-4 py-4 text-right text-green-400 font-bold text-xl"><?= formatCurrency($totalSpent) ?>
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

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
    function applyFilters() {
        const type = document.getElementById('filterType').value;
        const sort = document.getElementById('sortBy').value;
        window.location.href = `?type=${type}&sort=${sort}`;
    }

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

<?php renderCustomerFooter(); ?>