<?php
/**
 * Sales Management - Create New Sale
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireLogin();

// Fetch customers with credit terms
$stmt = $pdo->query("SELECT id, name, credit_limit, credit_term_days FROM customers ORDER BY name");
$customers = $stmt->fetchAll();

// Fetch products
$stmt = $pdo->query("SELECT id, product_code, name, price, stock_qty FROM products WHERE stock_qty > 0 ORDER BY name");
$products = $stmt->fetchAll();

renderHeader('New Sale', 'sales');
?>

<div class="max-w-4xl mx-auto">
    <h1 class="text-3xl font-bold text-white mb-6">Create New Sale</h1>
    
    <form id="saleForm" method="POST" action="store.php" class="bg-darkcharcoal rounded-lg p-6 shadow-lg">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <!-- Sale Type -->
            <div>
                <label for="payment_type" class="block text-white font-semibold mb-2">Payment Type *</label>
                <select id="payment_type" name="payment_type" required
                        class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none"
                        onchange="toggleCreditFields()">
                    <option value="cash">Cash Sale</option>
                    <option value="credit">Credit Sale</option>
                </select>
            </div>
            
            <!-- Customer -->
            <div>
                <label for="customer_id" class="block text-white font-semibold mb-2">Customer</label>
                <select id="customer_id" name="customer_id" onchange="updateCustomerInfo()"
                        class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
                    <option value="">Walk-in Customer</option>
                    <?php foreach ($customers as $customer): ?>
                    <option value="<?= $customer['id'] ?>" 
                            data-credit-limit="<?= $customer['credit_limit'] ?>"
                            data-credit-days="<?= $customer['credit_term_days'] ?>">
                        <?= htmlspecialchars($customer['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div id="customerInfo" class="text-sm text-green-400 mt-1 hidden"></div>
            </div>
            
            <!-- Due Date (for credit sales) -->
            <div id="dueDateField" class="hidden">
                <label for="due_date" class="block text-white font-semibold mb-2">Due Date *</label>
                <input type="date" id="due_date" name="due_date"
                       class="w-full px-4 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
            </div>
        </div>
        
        <!-- Product Selection -->
        <div class="mb-6">
            <label class="block text-white font-semibold mb-2">Add Products</label>
            <div class="flex gap-2">
                <select id="productSelect" class="flex-1 px-4 py-2 rounded bg-charcoal text-white border border-warmgray">
                    <option value="">Select a product...</option>
                    <?php foreach ($products as $product): ?>
                    <option value="<?= $product['id'] ?>" 
                            data-name="<?= htmlspecialchars($product['name']) ?>"
                            data-code="<?= htmlspecialchars($product['product_code']) ?>"
                            data-price="<?= $product['price'] ?>"
                            data-stock="<?= $product['stock_qty'] ?>">
                        <?= htmlspecialchars($product['name']) ?> (<?= $product['product_code'] ?>) - <?= formatCurrency($product['price']) ?> | Stock: <?= $product['stock_qty'] ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" onclick="addProduct()" class="bg-terracotta hover:bg-maroon text-white px-4 py-2 rounded">
                    Add
                </button>
            </div>
        </div>
        
        <!-- Items Table -->
        <div class="overflow-x-auto mb-6">
            <table class="w-full" id="itemsTable">
                <thead class="bg-warmgray/30">
                    <tr>
                        <th class="px-4 py-2 text-left text-white">Product</th>
                        <th class="px-4 py-2 text-right text-white w-24">Price</th>
                        <th class="px-4 py-2 text-center text-white w-24">Qty</th>
                        <th class="px-4 py-2 text-right text-white w-32">Subtotal</th>
                        <th class="px-4 py-2 text-center text-white w-16">Action</th>
                    </tr>
                </thead>
                <tbody id="itemsBody">
                    <tr id="noItemsRow">
                        <td colspan="5" class="px-4 py-8 text-center text-white">No items added yet.</td>
                    </tr>
                </tbody>
                <tfoot class="bg-warmgray/20">
                    <tr>
                        <td colspan="3" class="px-4 py-2 text-right text-white font-bold">Total:</td>
                        <td class="px-4 py-2 text-right text-white font-bold" id="grandTotal">₱ 0.00</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <!-- Hidden inputs for items -->
        <div id="hiddenItems"></div>
        <input type="hidden" name="total_amount" id="totalAmountInput" value="0">
        
        <div class="flex justify-end gap-4">
            <a href="index.php" class="px-6 py-2 rounded border border-warmgray text-white hover:bg-warmgray/20 transition">
                Cancel
            </a>
            <button type="submit" id="submitBtn" class="px-6 py-2 rounded bg-terracotta hover:bg-maroon text-white font-semibold transition" disabled>
                Complete Sale
            </button>
        </div>
    </form>
</div>

<script>
let items = [];
let itemIndex = 0;

function toggleCreditFields() {
    const paymentType = document.getElementById('payment_type').value;
    const dueDateField = document.getElementById('dueDateField');
    const customerSelect = document.getElementById('customer_id');
    
    if (paymentType === 'credit') {
        dueDateField.classList.remove('hidden');
        document.getElementById('due_date').required = true;
        customerSelect.required = true;
        
        // Auto-calculate due date if customer selected
        updateCustomerInfo();
    } else {
        dueDateField.classList.add('hidden');
        document.getElementById('due_date').required = false;
        customerSelect.required = false;
        document.getElementById('customerInfo').classList.add('hidden');
    }
}

function updateCustomerInfo() {
    const customerSelect = document.getElementById('customer_id');
    const paymentType = document.getElementById('payment_type').value;
    const customerInfo = document.getElementById('customerInfo');
    const dueDateInput = document.getElementById('due_date');
    
    if (!customerSelect.value) {
        customerInfo.classList.add('hidden');
        return;
    }
    
    const option = customerSelect.options[customerSelect.selectedIndex];
    const creditLimit = parseFloat(option.dataset.creditLimit || 0);
    const creditDays = parseInt(option.dataset.creditDays || 0);
    
    // Show customer credit info
    customerInfo.innerHTML = `Credit Limit: ₱${creditLimit.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',')} | Terms: ${creditDays} days`;
    customerInfo.classList.remove('hidden');
    
    // Auto-calculate due date for credit sales
    if (paymentType === 'credit' && creditDays > 0) {
        const today = new Date();
        const dueDate = new Date(today.getTime() + (creditDays * 24 * 60 * 60 * 1000));
        const formattedDate = dueDate.toISOString().split('T')[0];
        dueDateInput.value = formattedDate;
    }
}

function addProduct() {
    const select = document.getElementById('productSelect');
    const option = select.options[select.selectedIndex];
    
    if (!option.value) return;
    
    // Check if product already added
    if (items.find(item => item.productId == option.value)) {
        alert('Product already added. Adjust the quantity instead.');
        return;
    }
    
    const product = {
        index: itemIndex++,
        productId: option.value,
        name: option.dataset.name,
        code: option.dataset.code,
        price: parseFloat(option.dataset.price),
        stock: parseInt(option.dataset.stock),
        quantity: 1
    };
    
    items.push(product);
    renderItems();
    select.value = '';
}

function removeItem(index) {
    items = items.filter(item => item.index !== index);
    renderItems();
}

function updateQuantity(index, qty) {
    const item = items.find(i => i.index === index);
    if (item) {
        qty = parseInt(qty) || 1;
        if (qty < 1) qty = 1;
        if (qty > item.stock) {
            alert('Not enough stock! Available: ' + item.stock);
            qty = item.stock;
        }
        item.quantity = qty;
        renderItems();
    }
}

function renderItems() {
    const tbody = document.getElementById('itemsBody');
    const noItemsRow = document.getElementById('noItemsRow');
    const hiddenItems = document.getElementById('hiddenItems');
    
    if (items.length === 0) {
        noItemsRow.style.display = '';
        document.getElementById('submitBtn').disabled = true;
    } else {
        noItemsRow.style.display = 'none';
        document.getElementById('submitBtn').disabled = false;
    }
    
    // Clear existing rows (except noItemsRow)
    Array.from(tbody.querySelectorAll('tr:not(#noItemsRow)')).forEach(row => row.remove());
    hiddenItems.innerHTML = '';
    
    let total = 0;
    
    items.forEach(item => {
        const subtotal = item.price * item.quantity;
        total += subtotal;
        
        const row = document.createElement('tr');
        row.className = 'border-b border-warmgray/30';
        row.innerHTML = `
            <td class="px-4 py-2">
                <div class="text-white">${item.name}</div>
                <div class="text-white text-sm">${item.code}</div>
            </td>
            <td class="px-4 py-2 text-right text-white">₱ ${item.price.toFixed(2)}</td>
            <td class="px-4 py-2 text-center">
                <input type="number" value="${item.quantity}" min="1" max="${item.stock}"
                       onchange="updateQuantity(${item.index}, this.value)"
                       class="w-16 px-2 py-1 rounded bg-charcoal text-white border border-warmgray text-center">
            </td>
            <td class="px-4 py-2 text-right text-white">₱ ${subtotal.toFixed(2)}</td>
            <td class="px-4 py-2 text-center">
                <button type="button" onclick="removeItem(${item.index})" class="text-red-400 hover:text-red-600">✕</button>
            </td>
        `;
        tbody.appendChild(row);
        
        // Add hidden inputs
        hiddenItems.innerHTML += `
            <input type="hidden" name="items[${item.index}][product_id]" value="${item.productId}">
            <input type="hidden" name="items[${item.index}][quantity]" value="${item.quantity}">
            <input type="hidden" name="items[${item.index}][price]" value="${item.price}">
        `;
    });
    
    document.getElementById('grandTotal').textContent = '₱ ' + total.toFixed(2);
    document.getElementById('totalAmountInput').value = total;
}

// Form validation
document.getElementById('saleForm').addEventListener('submit', function(e) {
    if (items.length === 0) {
        e.preventDefault();
        alert('Please add at least one product.');
        return;
    }
    
    const paymentType = document.getElementById('payment_type').value;
    if (paymentType === 'credit') {
        const customerId = document.getElementById('customer_id').value;
        const dueDate = document.getElementById('due_date').value;
        
        if (!customerId) {
            e.preventDefault();
            alert('Please select a customer for credit sales.');
            return;
        }
        if (!dueDate) {
            e.preventDefault();
            alert('Please set a due date for credit sales.');
            return;
        }
        
        // Validate due date is not in the past
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const selectedDate = new Date(dueDate);
        
        if (selectedDate < today) {
            e.preventDefault();
            alert('Due date cannot be in the past. Please select today or a future date.');
            return;
        }
    }
});
</script>

<?php renderFooter(); ?>
