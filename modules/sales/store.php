<?php
/**
 * Sales Management - Store Sale
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/sales-system/modules/sales/index.php', 'Invalid request.', 'error');
}

$paymentType = sanitize($_POST['payment_type'] ?? 'cash');
$customerId = !empty($_POST['customer_id']) ? (int) $_POST['customer_id'] : null;
$dueDate = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
$totalAmount = floatval($_POST['total_amount'] ?? 0);
$items = $_POST['items'] ?? [];

// Validation
$errors = [];

if (empty($items)) {
    $errors[] = 'No items in the sale.';
}

if ($paymentType === 'credit') {
    if (!$customerId) {
        $errors[] = 'Customer is required for credit sales.';
    }

    // Get customer credit terms and calculate due date
    if ($customerId) {
        $stmt = $pdo->prepare("SELECT credit_limit, credit_term_days,
                   COALESCE((SELECT SUM(s.total_amount) FROM sales s WHERE s.customer_id = customers.id AND s.payment_type = 'credit'), 0) 
                   - COALESCE((SELECT SUM(p.principal_amount) FROM payments p JOIN sales s2 ON p.sale_id = s2.id WHERE p.customer_id = customers.id AND s2.payment_type = 'credit'), 0) as current_balance
            FROM customers WHERE id = ?");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();

        if ($customer) {
            // Auto-calculate due date from customer credit terms
            if ($customer['credit_term_days'] > 0) {
                $dueDate = date('Y-m-d H:i:s', strtotime("+{$customer['credit_term_days']} days"));
            } else {
                // Manual due date - validate and normalize to DATETIME
                if (!$dueDate) {
                    $errors[] = 'Due date is required for credit sales.';
                } else {
                    // Convert DATE string to full DATETIME
                    $dueDateTimestamp = strtotime($dueDate);

                    // Validate: must be a valid date
                    if ($dueDateTimestamp === false) {
                        $errors[] = 'Invalid due date format.';
                    }
                    // Validate: must be today or future (not in the past)
                    elseif ($dueDateTimestamp < strtotime('today')) {
                        $errors[] = 'Due date cannot be in the past.';
                    } else {
                        // Normalize to DATETIME format with noon time (12:00:00)
                        $dueDate = date('Y-m-d 12:00:00', $dueDateTimestamp);
                    }
                }
            }

            // Check customer credit limit
            $availableCredit = $customer['credit_limit'] - $customer['current_balance'];
            if ($totalAmount > $availableCredit) {
                $errors[] = 'Sale amount exceeds customer credit limit. Available: ' . formatCurrency($availableCredit);
            }
        } else {
            $errors[] = 'Invalid customer selected.';
        }
    }
}

// Validate stock
foreach ($items as $item) {
    $stmt = $pdo->prepare("SELECT name, stock_qty FROM products WHERE id = ?");
    $stmt->execute([$item['product_id']]);
    $product = $stmt->fetch();

    if (!$product) {
        $errors[] = 'Invalid product selected.';
    } elseif ($product['stock_qty'] < $item['quantity']) {
        $errors[] = "Insufficient stock for {$product['name']}. Available: {$product['stock_qty']}";
    }
}

if (!empty($errors)) {
    $_SESSION['flash_message'] = implode('<br>', $errors);
    $_SESSION['flash_type'] = 'error';
    header('Location: /sales-system/modules/sales/create.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Insert sale
    $stmt = $pdo->prepare("
        INSERT INTO sales (customer_id, sales_agent_id, total_amount, payment_type, due_date) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $customerId,
        getCurrentUserId(),
        $totalAmount,
        $paymentType,
        $dueDate
    ]);

    $saleId = $pdo->lastInsertId();

    // Insert sale items and update inventory
    $stmtItem = $pdo->prepare("
        INSERT INTO sales_items (sale_id, product_id, quantity, line_total) 
        VALUES (?, ?, ?, ?)
    ");
    $stmtStock = $pdo->prepare("UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?");

    foreach ($items as $item) {
        $lineTotal = $item['price'] * $item['quantity'];
        $stmtItem->execute([
            $saleId,
            $item['product_id'],
            $item['quantity'],
            $lineTotal
        ]);

        // Update stock
        $stmtStock->execute([$item['quantity'], $item['product_id']]);
    }

    // If cash sale, record payment
    if ($paymentType === 'cash') {
        $stmt = $pdo->prepare("
            INSERT INTO payments (customer_id, sale_id, payment_amount, principal_amount, interest_amount, days_overdue_snapshot)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$customerId ?? 0, $saleId, $totalAmount, $totalAmount, 0, 0]);
    }

    $pdo->commit();

    logActivity($pdo, 'CREATE_SALE: #' . $saleId . ' - ' . formatCurrency($totalAmount));
    redirect('/sales-system/modules/sales/index.php', "Sale #$saleId created successfully!");

} catch (Exception $e) {
    $pdo->rollBack();
    redirect('/sales-system/modules/sales/create.php', 'Error creating sale: ' . $e->getMessage(), 'error');
}
