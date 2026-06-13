<?php
/**
 * Helper Functions
 * Sales Management System
 */

/**
 * Format currency value
 * @param float $amount
 * @return string
 */
function formatCurrency($amount)
{
    return '₱ ' . number_format($amount, 2);
}

/**
 * Format date for display
 * @param string $date
 * @return string
 */
function formatDate($date)
{
    return date('M d, Y', strtotime($date));
}

/**
 * Format datetime for display
 * @param string $datetime
 * @return string
 */
function formatDateTime($datetime)
{
    return date('M d, Y h:i A', strtotime($datetime));
}

/**
 * Format customer name for display
 * Ensures consistent formatting and handles empty names
 * @param string $name Customer name
 * @return string Formatted name or default text
 */
function formatName($name)
{
    if (empty(trim($name))) {
        return '<span class="text-white/50 italic">No Name</span>';
    }
    return htmlspecialchars(trim($name), ENT_QUOTES, 'UTF-8');
}

/**
 * Calculate days between two dates
 * @param string $startDate
 * @param string $endDate
 * @return int
 */
function daysBetween($startDate, $endDate = null)
{
    $start = new DateTime($startDate);
    $end = $endDate ? new DateTime($endDate) : new DateTime();
    $diff = $start->diff($end);
    return $diff->invert ? -$diff->days : $diff->days;
}

/**
 * Get aging bucket for invoice based on days overdue
 * @param int $daysOverdue
 * @return string
 */
function getAgingBucket($daysOverdue)
{
    if ($daysOverdue <= 30) {
        return 'current';
    } elseif ($daysOverdue <= 60) {
        return '31-60';
    } elseif ($daysOverdue <= 90) {
        return '61-90';
    } elseif ($daysOverdue <= 120) {
        return '91-120';
    } else {
        return '121+';
    }
}

/**
 * Get interest rate based on aging bucket
 * @param string $bucket Aging bucket
 * @return float Interest rate as decimal
 */
function getInterestRate($bucket)
{
    $rates = [
        'current' => 0.00,    // 0%
        '31-60' => 0.015,   // 1.5%
        '61-90' => 0.03,    // 3%
        '91-120' => 0.05,    // 5%
        '121+' => 0.08,    // 8%
    ];
    return $rates[$bucket] ?? 0.00;
}

/**
 * Calculate interest amount based on principal and days overdue
 * @param float $principal
 * @param int $daysOverdue
 * @return float
 */
function calculateInterest($principal, $daysOverdue)
{
    $bucket = getAgingBucket($daysOverdue);
    $rate = getInterestRate($bucket);
    return $principal * $rate;
}

/**
 * Alias for calculateInterest - backward compatibility
 * @param int $daysOverdue
 * @param float $balance
 * @return float
 */
function computeInterest($daysOverdue, $balance)
{
    return calculateInterest($balance, $daysOverdue);
}

/**
 * Calculate total amount with interest
 * @param float $principal
 * @param int $daysOverdue
 * @return array [interest, total]
 */
function calculateTotalWithInterest($principal, $daysOverdue)
{
    $interest = calculateInterest($principal, $daysOverdue);
    return [
        'interest' => $interest,
        'total' => $principal + $interest
    ];
}

/**
 * Sanitize input string
 * @param string $input
 * @return string
 */
function sanitize($input)
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to URL with optional message
 * @param string $url
 * @param string $message
 * @param string $type success|error
 */
function redirect($url, $message = '', $type = 'success')
{
    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header("Location: $url");
    exit;
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlashMessage()
{
    if (isset($_SESSION['flash_message'])) {
        $message = [
            'message' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'success'
        ];
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        return $message;
    }
    return null;
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken()
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate invoice number
 * @param PDO $pdo
 * @return string
 */
function generateInvoiceNumber($pdo)
{
    $year = date('Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) + 1 as next_num FROM sales WHERE YEAR(sale_date) = ?");
    $stmt->execute([$year]);
    $result = $stmt->fetch();
    return $result['next_num'];
}

/**
 * Get sale balance (total - payments)
 * @param PDO $pdo
 * @param int $saleId
 * @return float
 */
function getSaleBalance($pdo, $saleId)
{
    $stmt = $pdo->prepare("
        SELECT s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) as balance
        FROM sales s WHERE s.id = ?
    ");
    $stmt->execute([$saleId]);
    $result = $stmt->fetch();
    return $result ? (float) $result['balance'] : 0;
}

/**
 * Get payment status based on balance
 * @param float $totalAmount
 * @param float $balance
 * @return string
 */
function getPaymentStatus($totalAmount, $balance)
{
    if ($balance <= 0)
        return 'paid';
    if ($balance < $totalAmount)
        return 'partial';
    return 'unpaid';
}

/**
 * Generate payment reference number
 * @param PDO $pdo
 * @return string
 */
function generatePaymentReference($pdo)
{
    $year = date('Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) + 1 as next_num FROM payments WHERE YEAR(payment_date) = ?");
    $stmt->execute([$year]);
    $result = $stmt->fetch();
    return $result['next_num'];
}

/**
 * Check if string is valid date
 * @param string $date
 * @param string $format
 * @return bool
 */
function isValidDate($date, $format = 'Y-m-d')
{
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Get status badge class based on status
 * @param string $status
 * @return string
 */
function getStatusBadgeClass($status)
{
    $classes = [
        'paid' => 'bg-green-600',
        'partial' => 'bg-yellow-600',
        'unpaid' => 'bg-red-600',
        'overdue' => 'bg-red-800',
        'active' => 'bg-green-600',
        'inactive' => 'bg-gray-600',
    ];
    return $classes[strtolower($status)] ?? 'bg-gray-600';
}

/**
 * Log user action to audit log
 * Alias for logActivity() for backward compatibility
 * @param PDO $pdo Database connection
 * @param int $userId User ID performing the action
 * @param string $action Action description
 */
function logAction($pdo, $userId, $action)
{
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action) VALUES (?, ?)");
    $stmt->execute([$userId, $action]);
}

/**
 * Get action badge class based on action type
 * @param string $action Action string
 * @return string Tailwind CSS class
 */
function getActionBadgeClass($action)
{
    $action = strtoupper($action);

    // Login/Logout actions
    if (strpos($action, 'LOGIN') !== false)
        return 'bg-blue-600';
    if (strpos($action, 'LOGOUT') !== false)
        return 'bg-gray-600';

    // Create actions
    if (strpos($action, 'CREATE') !== false || strpos($action, 'ADD') !== false) {
        return 'bg-green-600';
    }

    // Update actions
    if (strpos($action, 'UPDATE') !== false || strpos($action, 'EDIT') !== false) {
        return 'bg-yellow-600';
    }

    // Delete actions
    if (strpos($action, 'DELETE') !== false)
        return 'bg-red-600';

    // Payment/Financial actions
    if (strpos($action, 'PAYMENT') !== false || strpos($action, 'RECORD') !== false) {
        return 'bg-purple-600';
    }

    // Sales actions
    if (strpos($action, 'SALE') !== false)
        return 'bg-terracotta';

    // Default
    return 'bg-warmgray';
}

/**
 * Get customer payment status based on overdue invoices
 * Categorizes customers as Good Payee, Delinquent, or Bad
 * @param PDO $pdo Database connection
 * @param int $customerId Customer ID
 * @return string Status: 'good', 'delinquent', or 'bad'
 */
function getCustomerStatus($pdo, $customerId)
{
    // Check for invoices in 121+ day bucket (Bad)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM sales s
        WHERE s.customer_id = ? 
        AND s.payment_type = 'credit'
        AND s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) > 0
        AND DATEDIFF(CURDATE(), s.due_date) > 120
    ");
    $stmt->execute([$customerId]);
    if ($stmt->fetch()['count'] > 0) {
        return 'bad';
    }

    // Check for invoices in 31-90 day buckets (Delinquent)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM sales s
        WHERE s.customer_id = ? 
        AND s.payment_type = 'credit'
        AND s.total_amount - COALESCE((SELECT SUM(p.principal_amount) FROM payments p WHERE p.sale_id = s.id), 0) > 0
        AND DATEDIFF(CURDATE(), s.due_date) BETWEEN 31 AND 120
    ");
    $stmt->execute([$customerId]);
    if ($stmt->fetch()['count'] > 0) {
        return 'delinquent';
    }

    // No overdue invoices (Good Payee)
    return 'good';
}

/**
 * Get customer status label with proper formatting
 * @param string $status Status code: 'good', 'delinquent', 'bad'
 * @return string Formatted label
 */
function getCustomerStatusLabel($status)
{
    $labels = [
        'good' => 'Good Payee',
        'delinquent' => 'Delinquent',
        'bad' => 'Bad Payee'
    ];
    return $labels[$status] ?? 'Unknown';
}

/**
 * Get customer status badge class for UI display
 * @param string $status Status code: 'good', 'delinquent', 'bad'
 * @return string Tailwind CSS classes
 */
function getCustomerStatusBadge($status)
{
    $badges = [
        'good' => 'bg-green-600 text-white',
        'delinquent' => 'bg-yellow-600 text-white',
        'bad' => 'bg-red-600 text-white'
    ];
    return $badges[$status] ?? 'bg-gray-600 text-white';
}

/**
 * Get customer status description
 * @param string $status Status code: 'good', 'delinquent', 'bad'
 * @return string Description
 */
function getCustomerStatusDescription($status)
{
    $descriptions = [
        'good' => 'No overdue invoices',
        'delinquent' => 'Has overdue invoices (31-120 days)',
        'bad' => 'Has severely overdue invoices (121+ days)'
    ];
    return $descriptions[$status] ?? 'Unknown status';
}

/**
 * Get all customers with their payment status
 * @param PDO $pdo Database connection
 * @return array Array of customers with status information
 */
function getCustomersWithStatus($pdo)
{
    $stmt = $pdo->query("
        SELECT 
            c.id,
            c.name,
            c.email,
            c.credit_limit,
            COALESCE(SUM(s.total_amount), 0) - 
            COALESCE((SELECT SUM(p.principal_amount) FROM payments p JOIN sales s3 ON p.sale_id = s3.id WHERE p.customer_id = c.id AND s3.payment_type = 'credit'), 0) as current_balance,
            COUNT(DISTINCT CASE 
                WHEN s.payment_type = 'credit' 
                AND s.total_amount - COALESCE((SELECT SUM(p2.principal_amount) FROM payments p2 WHERE p2.sale_id = s.id), 0) > 0 
                THEN s.id 
            END) as unpaid_invoices
        FROM customers c
        LEFT JOIN sales s ON c.id = s.customer_id AND s.payment_type = 'credit'
        GROUP BY c.id
        ORDER BY c.name
    ");

    $customers = $stmt->fetchAll();

    // Add status to each customer
    foreach ($customers as &$customer) {
        $customer['status'] = getCustomerStatus($pdo, $customer['id']);
        $customer['status_label'] = getCustomerStatusLabel($customer['status']);
        $customer['status_badge'] = getCustomerStatusBadge($customer['status']);
    }

    return $customers;
}

/**
 * Get financial health statistics
 * Returns counts of good, delinquent, and bad payees
 * @param PDO $pdo Database connection
 * @return array Statistics array
 */
function getFinancialHealthStats($pdo)
{
    $customers = getCustomersWithStatus($pdo);

    $stats = [
        'total_customers' => count($customers),
        'good_count' => 0,
        'delinquent_count' => 0,
        'bad_count' => 0,
        'good_percentage' => 0,
        'delinquent_percentage' => 0,
        'bad_percentage' => 0,
        'total_ar' => 0,
        'good_ar' => 0,
        'delinquent_ar' => 0,
        'bad_ar' => 0
    ];

    foreach ($customers as $customer) {
        $balance = $customer['current_balance'];
        $stats['total_ar'] += $balance;

        switch ($customer['status']) {
            case 'good':
                $stats['good_count']++;
                $stats['good_ar'] += $balance;
                break;
            case 'delinquent':
                $stats['delinquent_count']++;
                $stats['delinquent_ar'] += $balance;
                break;
            case 'bad':
                $stats['bad_count']++;
                $stats['bad_ar'] += $balance;
                break;
        }
    }

    // Calculate percentages
    if ($stats['total_customers'] > 0) {
        $stats['good_percentage'] = ($stats['good_count'] / $stats['total_customers']) * 100;
        $stats['delinquent_percentage'] = ($stats['delinquent_count'] / $stats['total_customers']) * 100;
        $stats['bad_percentage'] = ($stats['bad_count'] / $stats['total_customers']) * 100;
    }

    return $stats;
}
