<?php
/**
 * Customer Portal - Statement of Account
 * Professional account statement for record keeping and PDF export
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

// Get customer information with financial summary
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        v.total_balance,
        v.available_credit,
        v.open_invoices
    FROM customers c
    LEFT JOIN v_customer_balances v ON c.id = v.id
    WHERE c.id = ?
");
$stmt->execute([$customerId]);
$customer = $stmt->fetch();

// Get customer status
$customerStatus = getCustomerStatus($pdo, $customerId);
$statusLabel = getCustomerStatusLabel($customerStatus);

// Get all invoices (both paid and unpaid)
$stmt = $pdo->prepare("
    SELECT s.*, 
           COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as amount_paid,
           s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance,
           DATEDIFF(CURDATE(), s.due_date) as days_overdue
    FROM sales s
    WHERE s.customer_id = ? AND s.payment_type = 'credit'
    ORDER BY s.sale_date DESC
");
$stmt->execute([$customerId]);
$allInvoices = $stmt->fetchAll();

// Calculate aging for unpaid invoices
$agingBuckets = [
    'current' => 0,
    '31-60' => 0,
    '61-90' => 0,
    '91-120' => 0,
    '121+' => 0
];
$totalInterest = 0;

foreach ($allInvoices as &$invoice) {
    if ($invoice['balance'] > 0) {
        $daysOverdue = max(0, $invoice['days_overdue']);
        $bucket = getAgingBucket($daysOverdue);
        $agingBuckets[$bucket] += $invoice['balance'];

        $interestData = calculateTotalWithInterest($invoice['balance'], $daysOverdue);
        $invoice['interest'] = $interestData['interest'];
        $totalInterest += $invoice['interest'];
    } else {
        $invoice['interest'] = 0;
    }
}

// Get payment history
$stmt = $pdo->prepare("
    SELECT p.*, s.id as sale_id
    FROM payments p
    LEFT JOIN sales s ON p.sale_id = s.id
    WHERE p.customer_id = ?
    ORDER BY p.payment_date DESC
    LIMIT 20
");
$stmt->execute([$customerId]);
$recentPayments = $stmt->fetchAll();

// Statement metadata
$statementDate = date('F d, Y');
$statementNumber = 'SOA-' . str_pad($customerId, 6, '0', STR_PAD_LEFT) . '-' . date('Ymd');

// Check if this is a print/PDF request
$isPrint = isset($_GET['print']) && $_GET['print'] == '1';

if ($isPrint) {
    // Print-only version (no navigation)
    ?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Statement of Account - <?= htmlspecialchars($customer['name']) ?></title>
        <link rel="stylesheet" href="/sales-system/assets/css/styles.css">
        <style>
            @media print {
                body {
                    background: white !important;
                }

                .no-print {
                    display: none !important;
                }

                .print-content {
                    margin: 0;
                    padding: 20px;
                }

                @page {
                    margin: 1cm;
                }
            }

            @media screen {
                .print-content {
                    max-width: 210mm;
                    margin: 0 auto;
                    padding: 20px;
                    background: white;
                }
            }
        </style>
    </head>

    <body class="bg-charcoal">

        <?php
} else {
    // Regular version with navigation
    renderCustomerHeader('Statement of Account', 'statement');
    ?>

        <div class="mb-6">
            <h1 class="text-3xl font-bold text-white mb-2">Statement of Account</h1>
            <p class="text-white/70">Professional account statement for your records</p>
        </div>

        <div class="bg-darkcharcoal rounded-lg p-6 mb-6 flex justify-between items-center">
            <div>
                <p class="text-white/70 text-sm">Statement #<?= $statementNumber ?></p>
                <p class="text-white font-semibold">Generated: <?= $statementDate ?></p>
            </div>
            <button onclick="window.print()" class="bg-terracotta hover:bg-maroon text-white px-6 py-2 rounded transition">
                🖨️ Print / Save as PDF
            </button>
        </div>

        <div class="bg-white text-black rounded-lg shadow-lg p-8 max-w-4xl mx-auto" style="background: white; color: #000;">
        <?php } ?>

        <!-- Header -->
        <div style="border-bottom: 3px solid #8B4F47; padding-bottom: 20px; margin-bottom: 30px;">
            <h1 style="font-size: 32px; font-weight: bold; color: #8B4F47; margin: 0 0 10px 0;">STATEMENT OF ACCOUNT
            </h1>
            <div style="display: flex; justify-content: space-between; align-items: start;">
                <div>
                    <p style="margin: 5px 0; font-size: 14px; color: #000;"><strong>Sales Management System</strong></p>
                    <p style="margin: 5px 0; font-size: 12px; color: #666;">Accounts Receivable Department</p>
                </div>
                <div style="text-align: right;">
                    <p style="margin: 5px 0; font-size: 14px; color: #000;"><strong>Statement No:</strong>
                        <?= $statementNumber ?></p>
                    <p style="margin: 5px 0; font-size: 14px; color: #000;"><strong>Statement Date:</strong>
                        <?= $statementDate ?></p>
                </div>
            </div>
        </div>

        <!-- Customer Information -->
        <div style="margin-bottom: 30px; padding: 20px; background: #f5f5f5; border-left: 4px solid #8B4F47;">
            <h2 style="font-size: 18px; font-weight: bold; margin: 0 0 15px 0; color: #333;">Customer Information</h2>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; font-size: 14px;">
                <div>
                    <p style="margin: 5px 0; color: #333;"><strong>Customer Name:</strong></p>
                    <p style="margin: 5px 0; font-size: 16px; color: #000;"><?= htmlspecialchars($customer['name']) ?>
                    </p>
                </div>
                <div>
                    <p style="margin: 5px 0; color: #333;"><strong>Account Number:</strong></p>
                    <p style="margin: 5px 0; font-size: 16px; color: #000;">
                        #<?= str_pad($customer['id'], 6, '0', STR_PAD_LEFT) ?></p>
                </div>
                <div>
                    <p style="margin: 5px 0; color: #333;"><strong>Contact:</strong></p>
                    <p style="margin: 5px 0; color: #000;"><?= htmlspecialchars($customer['contact'] ?? 'N/A') ?></p>
                </div>
                <div>
                    <p style="margin: 5px 0; color: #333;"><strong>Email:</strong></p>
                    <p style="margin: 5px 0; color: #000;"><?= htmlspecialchars($customer['email'] ?? 'N/A') ?></p>
                </div>
                <div style="grid-column: 1 / -1;">
                    <p style="margin: 5px 0; color: #333;"><strong>Address:</strong></p>
                    <p style="margin: 5px 0; color: #000;"><?= htmlspecialchars($customer['address'] ?? 'N/A') ?></p>
                </div>
            </div>
        </div>

        <!-- Account Summary -->
        <div style="margin-bottom: 30px;">
            <h2 style="font-size: 18px; font-weight: bold; margin: 0 0 15px 0; color: #333;">Account Summary</h2>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px;">
                <div style="padding: 15px; background: #e8f5e9; border-left: 4px solid #4caf50;">
                    <p style="margin: 0 0 5px 0; font-size: 12px; color: #666;">Credit Limit</p>
                    <p style="margin: 0; font-size: 20px; font-weight: bold; color: #000;">
                        <?= formatCurrency($customer['credit_limit']) ?></p>
                </div>
                <div
                    style="padding: 15px; background: <?= $customer['total_balance'] > 0 ? '#fff3cd' : '#e8f5e9' ?>; border-left: 4px solid <?= $customer['total_balance'] > 0 ? '#ffc107' : '#4caf50' ?>;">
                    <p style="margin: 0 0 5px 0; font-size: 12px; color: #666;">Current Balance</p>
                    <p style="margin: 0; font-size: 20px; font-weight: bold; color: #000;">
                        <?= formatCurrency($customer['total_balance']) ?></p>
                </div>
                <div style="padding: 15px; background: #e8f5e9; border-left: 4px solid #4caf50;">
                    <p style="margin: 0 0 5px 0; font-size: 12px; color: #666;">Available Credit</p>
                    <p style="margin: 0; font-size: 20px; font-weight: bold; color: #000;">
                        <?= formatCurrency($customer['available_credit']) ?></p>
                </div>
                <div style="padding: 15px; background: #f3e5f5; border-left: 4px solid #9c27b0;">
                    <p style="margin: 0 0 5px 0; font-size: 12px; color: #666;">Payment Terms</p>
                    <p style="margin: 0; font-size: 20px; font-weight: bold; color: #000;">
                        <?= $customer['credit_term_days'] ?> Days</p>
                </div>
            </div>
            <?php if ($totalInterest > 0): ?>
                <div style="margin-top: 15px; padding: 15px; background: #fff3cd; border-left: 4px solid #ff9800;">
                    <p style="margin: 0; font-size: 14px; color: #000;"><strong>⚠ Accrued Interest:</strong>
                        <?= formatCurrency($totalInterest) ?></p>
                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">Total Amount Due (including interest):
                        <strong><?= formatCurrency($customer['total_balance'] + $totalInterest) ?></strong></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Aging Analysis -->
        <?php if ($customer['total_balance'] > 0): ?>
            <div style="margin-bottom: 30px;">
                <h2 style="font-size: 18px; font-weight: bold; margin: 0 0 15px 0; color: #333;">Aging Analysis</h2>
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="background: #333; color: white;">
                            <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Aging Bucket</th>
                            <th style="padding: 10px; text-align: right; border: 1px solid #ddd;">Amount</th>
                            <th style="padding: 10px; text-align: center; border: 1px solid #ddd;">Interest Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $bucketLabels = [
                            'current' => ['label' => 'Current (≤30 days)', 'rate' => '0%'],
                            '31-60' => ['label' => '31-60 Days', 'rate' => '1.5%'],
                            '61-90' => ['label' => '61-90 Days', 'rate' => '3%'],
                            '91-120' => ['label' => '91-120 Days', 'rate' => '5%'],
                            '121+' => ['label' => '121+ Days', 'rate' => '8%']
                        ];
                        foreach ($agingBuckets as $bucket => $amount):
                            if ($amount > 0):
                                ?>
                                <tr>
                                    <td style="padding: 10px; border: 1px solid #ddd;"><?= $bucketLabels[$bucket]['label'] ?></td>
                                    <td style="padding: 10px; text-align: right; border: 1px solid #ddd; font-weight: bold;">
                                        <?= formatCurrency($amount) ?></td>
                                    <td style="padding: 10px; text-align: center; border: 1px solid #ddd;">
                                        <?= $bucketLabels[$bucket]['rate'] ?></td>
                                </tr>
                            <?php
                            endif;
                        endforeach;
                        ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Invoice Details -->
        <div style="margin-bottom: 30px;">
            <h2 style="font-size: 18px; font-weight: bold; margin: 0 0 15px 0; color: #333;">Invoice Details</h2>
            <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                <thead>
                    <tr style="background: #333; color: white;">
                        <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Invoice #</th>
                        <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Date</th>
                        <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Due Date</th>
                        <th style="padding: 8px; text-align: right; border: 1px solid #ddd;">Invoice Amount</th>
                        <th style="padding: 8px; text-align: right; border: 1px solid #ddd;">Payments</th>
                        <th style="padding: 8px; text-align: right; border: 1px solid #ddd;">Interest</th>
                        <th style="padding: 8px; text-align: right; border: 1px solid #ddd;">Balance</th>
                        <th style="padding: 8px; text-align: center; border: 1px solid #ddd;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allInvoices as $inv): ?>
                        <tr style="<?= $inv['balance'] > 0 && $inv['days_overdue'] > 0 ? 'background: #ffebee;' : '' ?>">
                            <td style="padding: 8px; border: 1px solid #ddd;">#<?= $inv['id'] ?></td>
                            <td style="padding: 8px; border: 1px solid #ddd;"><?= formatDate($inv['sale_date']) ?></td>
                            <td
                                style="padding: 8px; border: 1px solid #ddd; <?= $inv['days_overdue'] > 0 && $inv['balance'] > 0 ? 'color: #d32f2f; font-weight: bold;' : '' ?>">
                                <?= formatDate($inv['due_date']) ?></td>
                            <td style="padding: 8px; text-align: right; border: 1px solid #ddd;">
                                <?= formatCurrency($inv['total_amount']) ?></td>
                            <td style="padding: 8px; text-align: right; border: 1px solid #ddd; color: #4caf50;">
                                <?= formatCurrency($inv['amount_paid']) ?></td>
                            <td style="padding: 8px; text-align: right; border: 1px solid #ddd; color: #ff9800;">
                                <?= $inv['interest'] > 0 ? formatCurrency($inv['interest']) : '-' ?></td>
                            <td
                                style="padding: 8px; text-align: right; border: 1px solid #ddd; font-weight: bold; <?= $inv['balance'] > 0 ? 'color: #d32f2f;' : 'color: #4caf50;' ?>">
                                <?= formatCurrency($inv['balance']) ?></td>
                            <td style="padding: 8px; text-align: center; border: 1px solid #ddd;">
                                <?php if ($inv['balance'] == 0): ?>
                                    <span
                                        style="padding: 3px 8px; background: #4caf50; color: white; border-radius: 3px; font-size: 10px;">PAID</span>
                                <?php elseif ($inv['days_overdue'] > 0): ?>
                                    <span
                                        style="padding: 3px 8px; background: #d32f2f; color: white; border-radius: 3px; font-size: 10px;">OVERDUE</span>
                                <?php else: ?>
                                    <span
                                        style="padding: 3px 8px; background: #ff9800; color: white; border-radius: 3px; font-size: 10px;">UNPAID</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #f5f5f5; font-weight: bold;">
                        <td colspan="6" style="padding: 10px; text-align: right; border: 1px solid #ddd;">Total Balance
                            Due:</td>
                        <td
                            style="padding: 10px; text-align: right; border: 1px solid #ddd; color: #d32f2f; font-size: 16px;">
                            <?= formatCurrency($customer['total_balance'] + $totalInterest) ?></td>
                        <td style="border: 1px solid #ddd;"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Recent Payment History -->
        <?php if (!empty($recentPayments)): ?>
            <div style="margin-bottom: 30px;">
                <h2 style="font-size: 18px; font-weight: bold; margin: 0 0 15px 0; color: #333;">Recent Payment History
                    (Last 20 Transactions)</h2>
                <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                    <thead>
                        <tr style="background: #333; color: white;">
                            <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Payment #</th>
                            <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Date</th>
                            <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Invoice #</th>
                            <th style="padding: 8px; text-align: right; border: 1px solid #ddd;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentPayments as $payment): ?>
                            <tr>
                                <td style="padding: 8px; border: 1px solid #ddd;">#<?= $payment['id'] ?></td>
                                <td style="padding: 8px; border: 1px solid #ddd;">
                                    <?= formatDateTime($payment['payment_date']) ?></td>
                                <td style="padding: 8px; border: 1px solid #ddd;">
                                    <?= $payment['sale_id'] ? '#' . $payment['sale_id'] : '-' ?></td>
                                <td
                                    style="padding: 8px; text-align: right; border: 1px solid #ddd; color: #4caf50; font-weight: bold;">
                                    <?= formatCurrency($payment['payment_amount']) ?>
                                    <?php if ($payment['interest_amount'] > 0): ?>
                                        <div style="font-size: 10px; color: #ff9800; font-weight: normal; margin-top: 4px;">
                                            Prin: <?= formatCurrency($payment['principal_amount']) ?><br>
                                            Int: <?= formatCurrency($payment['interest_amount']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Footer Notes -->
        <div style="margin-top: 40px; padding-top: 20px; border-top: 2px solid #ddd; font-size: 11px; color: #666;">
            <p style="margin: 5px 0;"><strong>Account Status:</strong> <?= $statusLabel ?></p>
            <p style="margin: 5px 0;"><strong>Statement Generated:</strong> <?= date('F d, Y g:i A') ?></p>
            <p style="margin: 15px 0 5px 0; font-size: 12px; color: #333;"><strong>Important Notes:</strong></p>
            <ul style="margin: 5px 0; padding-left: 20px;">
                <li>Interest is calculated on balances past their due date based on aging buckets</li>
                <li>Payment terms: Net <?= $customer['credit_term_days'] ?> days from invoice date</li>
                <li>This statement is for your records and should be retained for accounting purposes</li>
                <li>If you have any questions about this statement, please contact us immediately</li>
            </ul>
            <p style="margin: 20px 0 5px 0; text-align: center; font-size: 10px;">
                This is a computer-generated statement and does not require a signature.
            </p>
        </div>

    </div>

    <?php
    if (!$isPrint) {
        renderCustomerFooter();
    } else {
        echo '</body></html>';
    }
    ?>