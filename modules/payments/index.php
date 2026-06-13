<?php
/**
 * Payments Management - List & Record Payment
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireLogin();

// Fetch customers with outstanding balances
$stmt = $pdo->query("
    SELECT c.id, c.name,
           COUNT(s.id) as unpaid_invoices,
           SUM(s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0)) as total_balance
    FROM customers c
    INNER JOIN sales s ON c.id = s.customer_id
    WHERE s.payment_type = 'credit'
    GROUP BY c.id, c.name
    HAVING total_balance > 0
    ORDER BY c.name ASC
");
$customersWithBalance = $stmt->fetchAll();

// Selected customer filter
$selectedCustomerId = (int) ($_GET['customer_id'] ?? 0);

// Check if recording payment for specific sale
$saleId = (int) ($_GET['sale_id'] ?? 0);
$selectedSale = null;

if ($saleId) {
    $stmt = $pdo->prepare("
        SELECT s.*, c.name as customer_name,
               s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.id = ?
    ");
    $stmt->execute([$saleId]);
    $selectedSale = $stmt->fetch();
}

// Fetch unpaid sales for dropdown (with customer filter)
$customerFilter = '';
$params = [];

if ($selectedCustomerId) {
    $customerFilter = " AND s.customer_id = ?";
    $params[] = $selectedCustomerId;
}

$stmt = $pdo->prepare("
    SELECT * FROM (
        SELECT s.id, s.customer_id, c.name as customer_name,
               s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance,
               s.due_date, DATEDIFF(CURDATE(), s.due_date) as days_overdue
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.payment_type = 'credit'
        $customerFilter
    ) AS unpaid
    WHERE balance > 0
    ORDER BY due_date ASC
");
$stmt->execute($params);
$unpaidSales = $stmt->fetchAll();

// Fetch recent payments
$stmt = $pdo->query("
    SELECT p.*, s.id as sale_id, c.name as customer_name
    FROM payments p
    LEFT JOIN sales s ON p.sale_id = s.id
    LEFT JOIN customers c ON p.customer_id = c.id
    ORDER BY p.payment_date DESC
    LIMIT 50
");
$payments = $stmt->fetchAll();

renderHeader('Payments', 'payments');
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-white mb-4">Payment Management</h1>

    <!-- Customer Filter -->
    <div class="bg-darkcharcoal rounded-lg p-4">
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[250px]">
                <label class="block text-white text-sm font-semibold mb-1">Filter by Customer</label>
                <select name="customer_id"
                    class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                    onchange="this.form.submit()">
                    <option value="">All Customers with Balance</option>
                    <?php foreach ($customersWithBalance as $cust): ?>
                        <option value="<?= $cust['id'] ?>" <?= $selectedCustomerId === $cust['id'] ? 'selected' : '' ?>>
                            <?= formatName($cust['name']) ?>
                            (<?= $cust['unpaid_invoices'] ?> invoices, <?= formatCurrency($cust['total_balance']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($selectedCustomerId): ?>
                <a href="index.php" class="px-4 py-2 bg-warmgray hover:bg-gray-600 text-white rounded">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Record Payment Form -->
    <div class="lg:col-span-1">
        <div class="bg-darkcharcoal rounded-lg p-6 shadow-lg">
            <h2 class="text-xl font-bold text-white mb-4">Record Payment</h2>

            <form method="POST" action="store.php" id="paymentForm">
                <div class="space-y-4">
                    <div>
                        <label for="sale_id" class="block text-white font-semibold mb-2">Invoice *</label>
                        <select id="sale_id" name="sale_id" required
                            class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                            onchange="updateSaleInfo()">
                            <option value="">Select invoice...</option>
                            <?php foreach ($unpaidSales as $sale):
                                $interest = 0;
                                if ($sale['days_overdue'] > 0) {
                                    $interestData = calculateTotalWithInterest($sale['balance'], $sale['days_overdue']);
                                    $interest = $interestData['interest'];
                                }
                                $totalDue = $sale['balance'] + $interest;
                                ?>
                                <option value="<?= $sale['id'] ?>" data-balance="<?= $sale['balance'] ?>"
                                    data-interest="<?= $interest ?>" data-total="<?= $totalDue ?>"
                                    data-customer="<?= htmlspecialchars($sale['customer_name']) ?>"
                                    data-customer-id="<?= $sale['customer_id'] ?>"
                                    data-overdue="<?= $sale['days_overdue'] ?>" <?= $saleId === $sale['id'] ? 'selected' : '' ?>>
                                    Sale #<?= $sale['id'] ?> - <?= formatName($sale['customer_name']) ?>
                                    (<?= formatCurrency($sale['balance']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Sale Info Display -->
                    <div id="saleInfo" class="bg-charcoal rounded p-3 text-sm hidden">
                        <div class="flex justify-between mb-1">
                            <span class="text-white">Customer:</span>
                            <span class="text-white" id="infoCustomer">-</span>
                        </div>
                        <div class="flex justify-between mb-1">
                            <span class="text-white">Principal Balance:</span>
                            <span class="text-white" id="infoBalance">-</span>
                        </div>
                        <div class="flex justify-between mb-1" id="interestRow">
                            <span class="text-white">Interest:</span>
                            <span class="text-yellow-400" id="infoInterest">-</span>
                        </div>
                        <div class="flex justify-between border-t border-warmgray pt-1">
                            <span class="text-white font-bold">Total Due:</span>
                            <span class="text-terracotta font-bold" id="infoTotal">-</span>
                        </div>
                    </div>

                    <div>
                        <label for="amount" class="block text-white font-semibold mb-2">Amount *</label>
                        <input type="number" id="amount" name="amount" step="0.01" min="0.01" required
                            class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
                        <button type="button" onclick="payFullAmount()"
                            class="text-xs text-terracotta hover:underline mt-1">
                            Pay Full Amount
                        </button>
                    </div>

                    <input type="hidden" id="customer_id" name="customer_id" value="">

                    <button type="submit"
                        class="w-full bg-terracotta hover:bg-maroon text-white font-semibold py-2 rounded transition">
                        Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Payment History -->
    <div class="lg:col-span-2">
        <div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-warmgray/30">
                <h2 class="text-xl font-bold text-white">Payment History</h2>
            </div>
            <table class="w-full">
                <thead class="bg-warmgray/30">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase">Sale</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase">Customer</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-white uppercase">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-warmgray/30">
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-white">No payments recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                            <tr class="hover:bg-warmgray/10">
                                <td class="px-4 py-3 text-sm text-white">#<?= $payment['id'] ?></td>
                                <td class="px-4 py-3 text-sm text-white"><?= formatDateTime($payment['payment_date']) ?></td>
                                <td class="px-4 py-3 text-sm text-white">#<?= $payment['sale_id'] ?></td>
                                <td class="px-4 py-3 text-sm text-white font-semibold">
                                    <?= formatName($payment['customer_name'] ?? '-') ?></td>
                                <td class="px-4 py-3 text-sm text-right">
                                    <div class="text-green-400 font-semibold"><?= formatCurrency($payment['payment_amount']) ?></div>
                                    <?php if ($payment['interest_amount'] > 0): ?>
                                        <div class="text-xs text-yellow-500 font-normal mt-1">
                                            Prin: <?= formatCurrency($payment['principal_amount']) ?><br>
                                            Int: <?= formatCurrency($payment['interest_amount']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    let currentTotal = 0;

    function updateSaleInfo() {
        const select = document.getElementById('sale_id');
        const option = select.options[select.selectedIndex];
        const infoDiv = document.getElementById('saleInfo');

        if (!option.value) {
            infoDiv.classList.add('hidden');
            return;
        }

        infoDiv.classList.remove('hidden');

        const balance = parseFloat(option.dataset.balance);
        const interest = parseFloat(option.dataset.interest);
        const total = parseFloat(option.dataset.total);
        const customer = option.dataset.customer;
        const customerId = option.dataset.customerId;
        const overdue = parseInt(option.dataset.overdue);

        currentTotal = total;

        document.getElementById('infoCustomer').textContent = customer;
        document.getElementById('infoBalance').textContent = '₱ ' + balance.toFixed(2);
        document.getElementById('infoInterest').textContent = '₱ ' + interest.toFixed(2) + (overdue > 0 ? ' (' + overdue + ' days overdue)' : '');
        document.getElementById('infoTotal').textContent = '₱ ' + total.toFixed(2);
        document.getElementById('customer_id').value = customerId;

        // Show/hide interest row
        document.getElementById('interestRow').style.display = interest > 0 ? '' : 'none';

        // Set max amount
        document.getElementById('amount').max = total;
    }

    function payFullAmount() {
        if (currentTotal > 0) {
            document.getElementById('amount').value = currentTotal.toFixed(2);
        }
    }

    // Initialize on page load if sale is pre-selected
    document.addEventListener('DOMContentLoaded', function () {
        updateSaleInfo();
    });
</script>

<?php renderFooter(); ?>