<?php
/**
 * Sales Management - List
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireLogin();

// Filters
$filterType = $_GET['type'] ?? '';
$filterDateFrom = $_GET['date_from'] ?? '';
$filterDateTo = $_GET['date_to'] ?? '';

// Validate and swap dates if from > to
if ($filterDateFrom && $filterDateTo && $filterDateFrom > $filterDateTo) {
    $temp = $filterDateFrom;
    $filterDateFrom = $filterDateTo;
    $filterDateTo = $temp;
}

// Build query
$where = [];
$params = [];

if ($filterType) {
    $where[] = "s.payment_type = ?";
    $params[] = $filterType;
}
if ($filterDateFrom) {
    $where[] = "DATE(s.sale_date) >= ?";
    $params[] = $filterDateFrom;
}
if ($filterDateTo) {
    $where[] = "DATE(s.sale_date) <= ?";
    $params[] = $filterDateTo;
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT s.*, c.name as customer_name, u.name as user_name,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN users u ON s.sales_agent_id = u.id
    $whereClause
    ORDER BY s.sale_date DESC
");
$stmt->execute($params);
$sales = $stmt->fetchAll();

renderHeader('Sales', 'sales');
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold text-white mb-6">Sales Management</h1>
    <a href="create.php" class="bg-terracotta hover:bg-maroon text-white px-4 py-2 rounded font-semibold transition">
        + New Sale
    </a>
</div>

<!-- Filters -->
<div class="bg-darkcharcoal rounded-lg p-4 mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
            <label class="block text-white text-sm font-semibold mb-1">Payment Type</label>
            <select name="type" class="w-full px-3 py-2 rounded bg-charcoal text-white border border-warmgray">
                <option value="">All Types</option>
                <option value="cash" <?= $filterType === 'cash' ? 'selected' : '' ?>>Cash</option>
                <option value="credit" <?= $filterType === 'credit' ? 'selected' : '' ?>>Credit</option>
            </select>
        </div>
        <div>
            <label class="block text-white text-sm font-semibold mb-1">Date From</label>
            <input type="date" name="date_from" value="<?= htmlspecialchars($filterDateFrom) ?>"
                class="w-full px-3 py-2 rounded bg-charcoal text-white border border-warmgray">
        </div>
        <div>
            <label class="block text-white text-sm font-semibold mb-1">Date To</label>
            <input type="date" name="date_to" value="<?= htmlspecialchars($filterDateTo) ?>"
                class="w-full px-3 py-2 rounded bg-charcoal text-white border border-warmgray">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="bg-terracotta hover:bg-maroon text-white px-4 py-2 rounded">Filter</button>
            <a href="index.php" class="bg-warmgray hover:bg-gray-600 text-white px-4 py-2 rounded">Reset</a>
        </div>
    </form>
</div>

<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <table class="w-full">
        <thead class="bg-warmgray/30">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Customer</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Type</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Total</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Balance</th>
                <th class="px-6 py-3 text-center text-xs font-medium text-white uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-warmgray/30">
            <?php if (empty($sales)): ?>
                <tr>
                    <td colspan="7" class="px-6 py-4 text-center text-white">No sales found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($sales as $sale): ?>
                    <tr class="hover:bg-warmgray/10">
                        <td class="px-6 py-4 text-sm text-white">#<?= $sale['id'] ?></td>
                        <td class="px-6 py-4 text-sm text-white"><?= formatDate($sale['sale_date']) ?></td>
                        <td class="px-6 py-4 text-sm text-white font-semibold">
                            <?= formatName($sale['customer_name'] ?? 'Walk-in') ?>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <span
                                class="px-2 py-1 rounded text-xs <?= $sale['payment_type'] === 'cash' ? 'bg-green-600' : 'bg-blue-600' ?>">
                                <?= ucfirst($sale['payment_type']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-white"><?= formatCurrency($sale['total_amount']) ?></td>
                        <td class="px-6 py-4 text-sm text-right <?= $sale['balance'] > 0 ? 'text-yellow-400' : '' ?>">
                            <?= formatCurrency($sale['balance']) ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-center">
                            <?php if ($sale['payment_type'] === 'credit' && $sale['balance'] > 0): ?>
                                <a href="/sales-system/modules/payments/index.php?sale_id=<?= $sale['id'] ?>"
                                    class="text-green-400 hover:text-green-600 mr-2">Pay</a>
                            <?php endif; ?>
                            <a href="#" onclick="viewSale(<?= $sale['id'] ?>)" class="text-white hover:text-terracotta">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Sale Details Modal -->
<div id="saleModal" class="hidden fixed inset-0 z-50 bg-black bg-opacity-50 overflow-y-auto"
    onclick="if(event.target === this) closeModal()">
    <div class="min-h-screen flex items-center justify-center p-4" onclick="if(event.target === this) closeModal()">
        <div class="bg-darkcharcoal rounded-lg w-full max-w-5xl shadow-2xl flex flex-col overflow-hidden my-8">
            <div
                class="px-6 py-4 border-b border-warmgray/30 flex justify-between items-center bg-darkcharcoal sticky top-0 z-10 shrink-0">
                <h2 class="text-xl font-bold text-white">Sale Details</h2>
                <button onclick="closeModal()" class="text-white hover:text-terracotta text-2xl">&times;</button>
            </div>
            <div id="saleDetails" class="p-6">Loading...</div>
        </div>
    </div>
</div>

<script>
    function viewSale(saleId) {
        document.getElementById('saleModal').classList.remove('hidden');

        fetch('/sales-system/modules/sales/view.php?id=' + saleId)
            .then(response => response.text())
            .then(html => {
                document.getElementById('saleDetails').innerHTML = html;
            });
    }

    function closeModal() {
        document.getElementById('saleModal').classList.add('hidden');
    }

    document.getElementById('saleModal').addEventListener('click', function (e) {
        if (e.target === this) closeModal();
    });
</script>

<?php renderFooter(); ?>