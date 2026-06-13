<?php
/**
 * Customers Management - List
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireLogin();

// Fetch all customers with their credit balance
$stmt = $pdo->query("
    SELECT c.*, 
           GREATEST(
               COALESCE(SUM(s.total_amount), 0)
               - COALESCE((SELECT SUM(p.principal_amount) FROM payments p JOIN sales s2 ON p.sale_id = s2.id WHERE p.customer_id = c.id AND s2.payment_type = 'credit'), 0),
               0
           ) as credit_balance,
           c.credit_limit - GREATEST(
               COALESCE(SUM(s.total_amount), 0)
               - COALESCE((SELECT SUM(p.principal_amount) FROM payments p JOIN sales s2 ON p.sale_id = s2.id WHERE p.customer_id = c.id AND s2.payment_type = 'credit'), 0),
               0
           ) as available_credit
    FROM customers c
    LEFT JOIN sales s ON c.id = s.customer_id AND s.payment_type = 'credit'
    GROUP BY c.id, c.name, c.credit_limit, c.contact, c.address, c.email, c.username, c.password
    ORDER BY c.name ASC
");
$customers = $stmt->fetchAll();

renderHeader('Customers', 'customers');
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold text-white">Customer Management</h1>
    <a href="add.php" class="bg-terracotta hover:bg-maroon text-white px-6 py-3 rounded-lg font-semibold transition">
        + Add Customer
    </a>
</div>

<!-- Search -->
<div class="mb-6">
    <input type="text" id="searchCustomer" placeholder="Search customers..."
        class="w-full md:w-1/3 px-4 py-3 rounded-lg bg-darkcharcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
</div>

<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <table class="w-full" id="customersTable">
        <thead class="bg-warmgray/30">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Contact</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Address</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Credit Limit
                </th>
                <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Balance</th>
                <th class="px-6 py-3 text-center text-xs font-medium text-white uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-warmgray/30">
            <?php if (empty($customers)): ?>
                <tr>
                    <td colspan="7" class="px-6 py-4 text-center text-white">No customers found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($customers as $customer): ?>
                    <tr class="hover:bg-warmgray/10">
                        <td class="px-6 py-4 text-sm text-white"><?= $customer['id'] ?></td>
                        <td class="px-6 py-4 text-sm text-white font-semibold"><?= htmlspecialchars($customer['name']) ?></td>
                        <td class="px-6 py-4 text-sm text-white">
                            <?= htmlspecialchars($customer['contact'] ?? '') ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-white"><?= htmlspecialchars($customer['address'] ?? '') ?></td>
                        <td class="px-6 py-4 text-sm text-right text-white"><?= formatCurrency($customer['credit_limit']) ?>
                        </td>
                        <td
                            class="px-6 py-4 text-sm text-right <?= $customer['credit_balance'] > 0 ? 'text-yellow-400' : 'text-green-400' ?>">
                            <?= formatCurrency($customer['credit_balance']) ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-center">
                            <div class="flex items-center justify-center gap-2">
                                <a href="purchases.php?customer_id=<?= $customer['id'] ?>"
                                    class="text-blue-400 hover:text-blue-600 font-semibold"
                                    title="View Purchase History">Purchases</a>
                                <span class="text-warmgray">|</span>
                                <a href="payments.php?customer_id=<?= $customer['id'] ?>"
                                    class="text-green-400 hover:text-green-600 font-semibold"
                                    title="View Payment History">Payments</a>
                                <span class="text-warmgray">|</span>
                                <a href="edit.php?id=<?= $customer['id'] ?>"
                                    class="text-white hover:text-terracotta font-semibold">Edit</a>
                                <span class="text-warmgray">|</span>
                                <a href="delete.php?id=<?= $customer['id'] ?>"
                                    class="text-red-400 hover:text-red-600 font-semibold"
                                    onclick="return confirm('Are you sure you want to delete this customer?')">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    document.getElementById('searchCustomer').addEventListener('input', function () {
        const filter = this.value.toLowerCase();
        const rows = document.querySelectorAll('#customersTable tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
</script>

<?php renderFooter(); ?>