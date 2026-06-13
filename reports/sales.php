<?php
/**
 * Sales Report
 * Sales Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/layout.php';

requireLogin();

// Error container
$errors = [];

// Handle export requests
if (isset($_GET['export'])) {
    $exportType = $_GET['export'];
    $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
    $dateTo = $_GET['date_to'] ?? date('Y-m-d');
    $saleType = $_GET['sale_type'] ?? '';
    
    // Validate and swap dates if from > to
    if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
        $temp = $dateFrom;
        $dateFrom = $dateTo;
        $dateTo = $temp;
    }
    
    // Build query
    $where = ["DATE(s.sale_date) BETWEEN ? AND ?"];
    $params = [$dateFrom, $dateTo];
    
    if ($saleType) {
        $where[] = "s.payment_type = ?";
        $params[] = $saleType;
    }
    
    $whereClause = implode(' AND ', $where);
    
    try {
        // Fetch summary data
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_transactions,
                COALESCE(SUM(total_amount), 0) as total_sales,
                COALESCE(SUM(CASE WHEN payment_type = 'cash' THEN total_amount ELSE 0 END), 0) as cash_sales,
                COALESCE(SUM(CASE WHEN payment_type = 'credit' THEN total_amount ELSE 0 END), 0) as credit_sales
            FROM sales s
            WHERE $whereClause
        ");
        $stmt->execute($params);
        $summary = $stmt->fetch();
        
        // Fetch detailed sales
        $stmt = $pdo->prepare("
            SELECT 
                s.id,
                DATE(s.sale_date) as sale_date,
                c.name as customer_name,
                s.payment_type,
                s.total_amount,
                u.name as sales_agent
            FROM sales s
            LEFT JOIN customers c ON s.customer_id = c.id
            LEFT JOIN users u ON s.sales_agent_id = u.id
            WHERE $whereClause
            ORDER BY s.sale_date DESC
        ");
        $stmt->execute($params);
        $detailedSales = $stmt->fetchAll();
        
        if ($exportType === 'csv') {
            // CSV Export
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="sales_report_' . $dateFrom . '_to_' . $dateTo . '.csv"');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            $output = fopen('php://output', 'w');
            
            // Add UTF-8 BOM for Excel compatibility
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Summary Section
            fputcsv($output, ['SALES REPORT SUMMARY']);
            fputcsv($output, ['Period', $dateFrom . ' to ' . $dateTo]);
            if ($saleType) {
                fputcsv($output, ['Type Filter', ucfirst($saleType)]);
            }
            fputcsv($output, ['Generated', date('Y-m-d H:i:s')]);
            fputcsv($output, []);
            
            fputcsv($output, ['SUMMARY STATISTICS']);
            fputcsv($output, ['Total Transactions', number_format($summary['total_transactions'])]);
            fputcsv($output, ['Total Sales', '₱ ' . number_format($summary['total_sales'], 2)]);
            fputcsv($output, ['Cash Sales', '₱ ' . number_format($summary['cash_sales'], 2)]);
            fputcsv($output, ['Credit Sales', '₱ ' . number_format($summary['credit_sales'], 2)]);
            fputcsv($output, []);
            
            // Detailed Sales
            fputcsv($output, ['DETAILED SALES TRANSACTIONS']);
            fputcsv($output, ['Invoice #', 'Date', 'Customer', 'Payment Type', 'Amount', 'Sales Agent']);
            
            foreach ($detailedSales as $sale) {
                fputcsv($output, [
                    '#' . $sale['id'],
                    $sale['sale_date'],
                    $sale['customer_name'] ?? 'Walk-in',
                    ucfirst($sale['payment_type']),
                    '₱ ' . number_format($sale['total_amount'], 2),
                    $sale['sales_agent'] ?? 'N/A'
                ]);
            }
            
            fclose($output);
            exit;
            
        } elseif ($exportType === 'pdf') {
            // PDF Export using HTML to PDF conversion
            require_once __DIR__ . '/../core/helpers.php';
            
            // Start output buffering
            ob_start();
            ?>
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Sales Report - <?= htmlspecialchars($dateFrom) ?> to <?= htmlspecialchars($dateTo) ?></title>
                <style>
                    @media print {
                        @page { margin: 0.5in; }
                        body { margin: 0; }
                        .no-print { display: none !important; }
                    }
                    body { 
                        font-family: Arial, sans-serif; 
                        margin: 20px;
                        max-width: 210mm;
                        background: white;
                        color: #000;
                    }
                    h1 { 
                        color: #543232; 
                        border-bottom: 3px solid #803E2F; 
                        padding-bottom: 10px;
                        margin-bottom: 20px;
                    }
                    h2 { 
                        color: #803E2F; 
                        margin-top: 25px; 
                        border-bottom: 2px solid #A79986; 
                        padding-bottom: 5px; 
                    }
                    .header-info { 
                        background: #f5f5f5; 
                        padding: 15px; 
                        margin: 15px 0; 
                        border-left: 4px solid #543232;
                        page-break-inside: avoid;
                    }
                    .header-info p { margin: 5px 0; }
                    .summary-grid { 
                        display: grid; 
                        grid-template-columns: 1fr 1fr; 
                        gap: 15px; 
                        margin: 20px 0;
                        page-break-inside: avoid;
                    }
                    .summary-card { 
                        background: #f9f9f9; 
                        border: 1px solid #ddd; 
                        padding: 15px; 
                        border-radius: 5px;
                        text-align: center;
                    }
                    .summary-card h3 { 
                        margin: 0 0 10px 0; 
                        color: #543232; 
                        font-size: 14px; 
                        font-weight: normal;
                    }
                    .summary-card p { 
                        margin: 0; 
                        font-size: 24px; 
                        font-weight: bold; 
                        color: #333; 
                    }
                    table { 
                        width: 100%; 
                        border-collapse: collapse; 
                        margin: 20px 0;
                        page-break-inside: auto;
                    }
                    thead { 
                        display: table-header-group;
                    }
                    tbody { 
                        display: table-row-group;
                    }
                    tr { 
                        page-break-inside: avoid;
                        page-break-after: auto;
                    }
                    th { 
                        background: #543232; 
                        color: white; 
                        padding: 12px 8px; 
                        text-align: left; 
                        font-size: 11px;
                        border: 1px solid #543232;
                    }
                    td { 
                        padding: 8px; 
                        border: 1px solid #ddd; 
                        font-size: 10px;
                        background: white;
                    }
                    tr:nth-child(even) td { background: #f9f9f9; }
                    .text-right { text-align: right; }
                    .text-center { text-align: center; }
                    .footer { 
                        margin-top: 30px; 
                        padding-top: 15px; 
                        border-top: 2px solid #ddd; 
                        font-size: 10px; 
                        color: #666;
                        page-break-inside: avoid;
                    }
                    .print-buttons {
                        margin: 20px 0;
                        padding: 15px;
                        background: #fff3cd;
                        border: 2px solid #ffc107;
                        border-radius: 5px;
                        text-align: center;
                    }
                    .btn {
                        display: inline-block;
                        padding: 10px 20px;
                        margin: 0 5px;
                        background: #543232;
                        color: white;
                        text-decoration: none;
                        border-radius: 4px;
                        font-weight: bold;
                        cursor: pointer;
                        border: none;
                        font-size: 14px;
                    }
                    .btn:hover {
                        background: #803E2F;
                    }
                    .btn-download {
                        background: #28a745;
                    }
                    .btn-download:hover {
                        background: #218838;
                    }
                </style>
            </head>
            <body>
                <div class="print-buttons no-print">
                    <p style="margin: 0 0 10px 0; font-weight: bold; color: #856404;">
                        📝 This is your Sales Report - Use the buttons below:
                    </p>
                    <button onclick="window.print()" class="btn">🖨️ Print Report</button>
                    <button onclick="savePDF()" class="btn btn-download">💾 Save as PDF</button>
                    <a href="/sales-system/reports/sales.php" class="btn" style="background: #6c757d;">← Back to Report</a>
                </div>
                
                <h1>Sales Report Summary</h1>
                
                <div class="header-info">
                    <p><strong>Report Period:</strong> <?= htmlspecialchars($dateFrom) ?> to <?= htmlspecialchars($dateTo) ?></p>
                    <?php if ($saleType): ?>
                    <p><strong>Type Filter:</strong> <?= htmlspecialchars(ucfirst($saleType)) ?> Sales Only</p>
                    <?php endif; ?>
                    <p><strong>Generated:</strong> <?= date('F d, Y h:i A') ?></p>
                    <p><strong>Generated By:</strong> <?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['name'] ?? 'System') ?></p>
                </div>
                
                <h2>Summary Statistics</h2>
                <div class="summary-grid">
                    <div class="summary-card">
                        <h3>Total Transactions</h3>
                        <p><?= number_format($summary['total_transactions']) ?></p>
                    </div>
                    <div class="summary-card">
                        <h3>Total Sales</h3>
                        <p>₱ <?= number_format($summary['total_sales'], 2) ?></p>
                    </div>
                    <div class="summary-card">
                        <h3>Cash Sales</h3>
                        <p style="color: #28a745;">₱ <?= number_format($summary['cash_sales'], 2) ?></p>
                    </div>
                    <div class="summary-card">
                        <h3>Credit Sales</h3>
                        <p style="color: #007bff;">₱ <?= number_format($summary['credit_sales'], 2) ?></p>
                    </div>
                </div>
                
                <h2>Detailed Sales Transactions</h2>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 10%;">Invoice #</th>
                            <th style="width: 15%;">Date</th>
                            <th style="width: 25%;">Customer</th>
                            <th style="width: 12%;">Type</th>
                            <th class="text-right" style="width: 18%;">Amount</th>
                            <th style="width: 20%;">Sales Agent</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($detailedSales)): ?>
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 30px; color: #999;">
                                No sales transactions found for the selected period.
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($detailedSales as $sale): ?>
                        <tr>
                            <td>#<?= $sale['id'] ?></td>
                            <td><?= date('M d, Y', strtotime($sale['sale_date'])) ?></td>
                            <td><?= htmlspecialchars($sale['customer_name'] ?? 'Walk-in') ?></td>
                            <td><?= ucfirst($sale['payment_type']) ?></td>
                            <td class="text-right">₱ <?= number_format($sale['total_amount'], 2) ?></td>
                            <td><?= htmlspecialchars($sale['sales_agent'] ?? 'N/A') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <div class="footer">
                    <strong>Sales AR Management System</strong> | Generated on <?= date('F d, Y \\a\\t h:i A') ?><br>
                    This is a system-generated report. For questions, contact your system administrator.
                </div>
                
                <script>
                function savePDF() {
                    // Hide print buttons before printing
                    document.querySelectorAll('.no-print').forEach(el => el.style.display = 'none');
                    
                    // Trigger print dialog (user can save as PDF)
                    window.print();
                    
                    // Show buttons again after print dialog
                    setTimeout(() => {
                        document.querySelectorAll('.no-print').forEach(el => el.style.display = 'block');
                    }, 100);
                }
                
                // Auto-hide buttons when printing
                window.addEventListener('beforeprint', () => {
                    document.querySelectorAll('.no-print').forEach(el => el.style.display = 'none');
                });
                
                window.addEventListener('afterprint', () => {
                    document.querySelectorAll('.no-print').forEach(el => el.style.display = 'block');
                });
                </script>
            </body>
            </html>
            <?php
            $html = ob_get_clean();
            
            // Output as HTML with proper headers for browser viewing and printing
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: no-cache');
            
            echo $html;
            exit;
        }
    } catch (PDOException $e) {
        die('Export Error: ' . htmlspecialchars($e->getMessage()));
    }
}

// Date filters
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$saleType = $_GET['sale_type'] ?? '';

// Validate and swap dates if from > to
if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
    $temp = $dateFrom;
    $dateFrom = $dateTo;
    $dateTo = $temp;
}

// Build query
$where = ["DATE(s.sale_date) BETWEEN ? AND ?"];
$params = [$dateFrom, $dateTo];

if ($saleType) {
    $where[] = "s.payment_type = ?";
    $params[] = $saleType;
}

$whereClause = implode(' AND ', $where);

// Summary stats
try {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            COALESCE(SUM(total_amount), 0) as total_sales,
            COALESCE(SUM(CASE WHEN payment_type = 'cash' THEN total_amount ELSE 0 END), 0) as cash_sales,
            COALESCE(SUM(CASE WHEN payment_type = 'credit' THEN total_amount ELSE 0 END), 0) as credit_sales
        FROM sales s
        WHERE $whereClause
    ");
    $stmt->execute($params);
    $summary = $stmt->fetch();
} catch (PDOException $e) {
    $errors[] = "Error fetching summary: " . $e->getMessage();
    $summary = ['total_transactions' => 0, 'total_sales' => 0, 'cash_sales' => 0, 'credit_sales' => 0];
}

// Daily breakdown
try {
    $stmt = $pdo->prepare("
        SELECT 
            DATE(sale_date) as sale_date,
            COUNT(*) as num_transactions,
            SUM(total_amount) as daily_total,
            SUM(CASE WHEN payment_type = 'cash' THEN total_amount ELSE 0 END) as cash_total,
            SUM(CASE WHEN payment_type = 'credit' THEN total_amount ELSE 0 END) as credit_total
        FROM sales s
        WHERE $whereClause
        GROUP BY DATE(sale_date)
        ORDER BY sale_date DESC
    ");
    $stmt->execute($params);
    $dailyBreakdown = $stmt->fetchAll();
} catch (PDOException $e) {
    $errors[] = "Error fetching daily breakdown: " . $e->getMessage();
    $dailyBreakdown = [];
}

// Top selling products
try {
    $stmt = $pdo->prepare("
        SELECT 
            p.name as product_name,
            p.product_code,
            SUM(si.quantity) as total_qty,
            SUM(si.line_total) as total_amount
        FROM sales_items si
        JOIN products p ON si.product_id = p.id
        JOIN sales s ON si.sale_id = s.id
        WHERE $whereClause
        GROUP BY p.id
        ORDER BY total_qty DESC
        LIMIT 10
    ");
    $stmt->execute($params);
    $topProducts = $stmt->fetchAll();
} catch (PDOException $e) {
    $errors[] = "Error fetching top products: " . $e->getMessage();
    $topProducts = [];
}

renderHeader('Sales Report', 'reports');
?>

<h1 class="text-3xl font-bold text-white mb-6">Sales Report</h1>

<!-- Error Messages -->
<?php if (!empty($errors)): ?>
<div class="bg-red-900/30 border border-red-600 rounded-lg p-4 mb-6">
    <p class="text-white font-semibold mb-2">⚠️ Errors Occurred:</p>
    <ul class="text-white text-sm list-disc list-inside">
        <?php foreach ($errors as $error): ?>
        <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<!-- Report Generated Indicator -->
<?php if ($_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['date_from']) || isset($_GET['date_to']) || isset($_GET['sale_type']))): ?>
<div class="bg-blue-900/30 border border-blue-600 rounded-lg p-3 mb-6">
    <p class="text-white text-sm">
        📊 Report generated for: 
        <strong><?= htmlspecialchars($dateFrom) ?></strong> to 
        <strong><?= htmlspecialchars($dateTo) ?></strong>
        <?php if ($saleType): ?>
            (<?= htmlspecialchars(ucfirst($saleType)) ?> sales only)
        <?php endif; ?>
        | Found <strong><?= number_format($summary['total_transactions']) ?></strong> transactions
    </p>
</div>
<?php endif; ?>

<!-- Date Filter -->
<div class="bg-darkcharcoal rounded-lg p-4 mb-6">
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-white text-sm font-semibold mb-1">From</label>
            <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>" 
                   class="px-3 py-2 rounded bg-charcoal text-white border border-warmgray">
        </div>
        <div>
            <label class="block text-white text-sm font-semibold mb-1">To</label>
            <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>" 
                   class="px-3 py-2 rounded bg-charcoal text-white border border-warmgray">
        </div>
        <div>
            <label class="block text-white text-sm font-semibold mb-1">Type</label>
            <select name="sale_type" class="px-3 py-2 rounded bg-charcoal text-white border border-warmgray">
                <option value="">All</option>
                <option value="cash" <?= $saleType === 'cash' ? 'selected' : '' ?>>Cash</option>
                <option value="credit" <?= $saleType === 'credit' ? 'selected' : '' ?>>Credit</option>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="bg-terracotta hover:bg-maroon text-white px-6 py-3 rounded-lg font-semibold">
                📊 Generate Report
            </button>
            <button type="button" onclick="exportReport('csv')" class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-semibold">
                📄 Export CSV
            </button>
            <button type="button" onclick="exportReport('pdf')" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold">
                📝 Export PDF
            </button>
        </div>
    </form>
</div>

<script>
function exportReport(type) {
    const form = document.querySelector('form');
    const formData = new FormData(form);
    const params = new URLSearchParams();
    
    // Get current filter values
    params.append('export', type);
    params.append('date_from', formData.get('date_from') || '<?= htmlspecialchars($dateFrom) ?>');
    params.append('date_to', formData.get('date_to') || '<?= htmlspecialchars($dateTo) ?>');
    
    const saleType = formData.get('sale_type');
    if (saleType) {
        params.append('sale_type', saleType);
    }
    
    // Open export in new window/download
    window.location.href = 'sales.php?' + params.toString();
}
</script>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-darkcharcoal rounded-lg p-4 text-center">
        <p class="text-white text-sm font-semibold mb-1">Transactions</p>
        <p class="text-3xl font-bold text-white"><?= number_format($summary['total_transactions']) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 text-center">
        <p class="text-white text-sm font-semibold mb-1">Total Sales</p>
        <p class="text-3xl font-bold text-white"><?= formatCurrency($summary['total_sales']) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 text-center">
        <p class="text-white text-sm font-semibold mb-1">Cash Sales</p>
        <p class="text-3xl font-bold text-green-400"><?= formatCurrency($summary['cash_sales']) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 text-center">
        <p class="text-white text-sm font-semibold mb-1">Credit Sales</p>
        <p class="text-3xl font-bold text-blue-400"><?= formatCurrency($summary['credit_sales']) ?></p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Daily Breakdown -->
    <div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-warmgray/30">
            <h2 class="text-xl font-bold text-white">Daily Breakdown</h2>
        </div>
        <table class="w-full">
            <thead class="bg-warmgray/30">
                <tr>
                    <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Date</th>
                    <th class="px-4 py-3 text-center text-xs text-white uppercase font-bold">Trans</th>
                    <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Cash</th>
                    <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Credit</th>
                    <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmgray/30">
                <?php if (empty($dailyBreakdown)): ?>
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-white">
                        No sales found for the selected date range and type.
                        <br><small class="text-xs">Try adjusting your filters or 
                        <a href="?date_from=2020-01-01&date_to=2030-12-31" class="text-terracotta hover:underline">view all time</a>
                        </small>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($dailyBreakdown as $day): ?>
                <tr class="hover:bg-warmgray/10">
                    <td class="px-4 py-3 text-sm text-white"><?= formatDate($day['sale_date']) ?></td>
                    <td class="px-4 py-3 text-sm text-center text-white"><?= $day['num_transactions'] ?></td>
                    <td class="px-4 py-3 text-sm text-right text-green-400"><?= formatCurrency($day['cash_total']) ?></td>
                    <td class="px-4 py-3 text-sm text-right text-blue-400"><?= formatCurrency($day['credit_total']) ?></td>
                    <td class="px-4 py-3 text-sm text-right font-bold text-white"><?= formatCurrency($day['daily_total']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Top Products -->
    <div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-warmgray/30">
            <h2 class="text-xl font-bold text-white">Top Selling Products</h2>
        </div>
        <table class="w-full">
            <thead class="bg-warmgray/30">
                <tr>
                    <th class="px-4 py-3 text-left text-xs text-white uppercase font-bold">Product</th>
                    <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Qty Sold</th>
                    <th class="px-4 py-3 text-right text-xs text-white uppercase font-bold">Revenue</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmgray/30">
                <?php if (empty($topProducts)): ?>
                <tr>
                    <td colspan="3" class="px-4 py-8 text-center text-white">
                        No products sold in the selected date range.
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($topProducts as $product): ?>
                <tr class="hover:bg-warmgray/10">
                    <td class="px-4 py-3 text-sm text-white">
                        <?= htmlspecialchars($product['product_name']) ?>
                        <span class="text-white text-xs">(<?= $product['product_code'] ?>)</span>
                    </td>
                    <td class="px-4 py-3 text-sm text-right text-white"><?= number_format($product['total_qty']) ?></td>
                    <td class="px-4 py-3 text-sm text-right text-white font-semibold"><?= formatCurrency($product['total_amount']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php renderFooter(); ?>
