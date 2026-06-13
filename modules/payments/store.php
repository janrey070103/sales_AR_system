<?php
/**
 * Payments Management - Store Payment
 * Sales Management System
 * FIXED: Now properly tracks interest and principal allocation
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/sales-system/modules/payments/index.php', 'Invalid request.', 'error');
}

$saleId = (int)($_POST['sale_id'] ?? 0);
$customerId = (int)($_POST['customer_id'] ?? 0);
$amount = floatval($_POST['amount'] ?? 0);

// Validation
if (!$saleId) {
    redirect('/sales-system/modules/payments/index.php', 'Please select an invoice.', 'error');
}

if ($amount <= 0) {
    redirect('/sales-system/modules/payments/index.php', 'Payment amount must be greater than zero.', 'error');
}

// Fetch sale and calculate balance
$stmt = $pdo->prepare("
    SELECT s.*, c.name as customer_name,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    WHERE s.id = ?
");
$stmt->execute([$saleId]);
$sale = $stmt->fetch();

if (!$sale) {
    redirect('/sales-system/modules/payments/index.php', 'Sale not found.', 'error');
}

if ($sale['balance'] <= 0) {
    redirect('/sales-system/modules/payments/index.php', 'This invoice is already fully paid.', 'error');
}

// Calculate interest if overdue
$interest = 0;
$daysOverdue = 0;
if ($sale['due_date']) {
    $daysOverdue = daysBetween($sale['due_date']);
    if ($daysOverdue > 0) {
        $interestData = calculateTotalWithInterest($sale['balance'], $daysOverdue);
        $interest = $interestData['interest'];
    }
}

$totalDue = $sale['balance'] + $interest;

if ($amount > $totalDue) {
    redirect('/sales-system/modules/payments/index.php', 'Payment amount exceeds balance due (including interest).', 'error');
}

// Calculate payment allocation
// Priority: Interest first, then principal
$interestPayment = min($amount, $interest);
$principalPayment = $amount - $interestPayment;

try {
    // Insert payment with proper allocation
    $stmt = $pdo->prepare("
        INSERT INTO payments (customer_id, sale_id, payment_amount, principal_amount, interest_amount, days_overdue_snapshot)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $sale['customer_id'],  // Always use customer_id from database sale record
        $saleId,
        $amount,
        $principalPayment,
        $interestPayment,
        $daysOverdue
    ]);
    
    $logMessage = 'RECORD_PAYMENT: Sale #' . $saleId . ' - Total: ' . formatCurrency($amount);
    if ($interestPayment > 0) {
        $logMessage .= ' (Principal: ' . formatCurrency($principalPayment) . ', Interest: ' . formatCurrency($interestPayment) . ', ' . $daysOverdue . ' days overdue)';
    }
    logActivity($pdo, $logMessage);
    
    $successMessage = "Payment of " . formatCurrency($amount) . " recorded successfully!";
    if ($interestPayment > 0) {
        $successMessage .= " (Principal: " . formatCurrency($principalPayment) . ", Interest: " . formatCurrency($interestPayment) . ")";
    }
    redirect('/sales-system/modules/payments/index.php', $successMessage);
    
} catch (Exception $e) {
    redirect('/sales-system/modules/payments/index.php', 'Error recording payment: ' . $e->getMessage(), 'error');
}
