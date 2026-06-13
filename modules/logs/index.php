<?php
/**
 * Audit Logs Viewer
 * Sales Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/layout.php';

requireAdmin();

// Filters
$filterUser = $_GET['user_id'] ?? '';
$filterAction = trim($_GET['action'] ?? '');  // Trim whitespace
$filterDateFrom = $_GET['date_from'] ?? '';
$filterDateTo = $_GET['date_to'] ?? '';

// Cast user_id to integer if provided
if ($filterUser) {
    $filterUser = (int)$filterUser;
}

// Validate and swap dates if from > to
if ($filterDateFrom && $filterDateTo && $filterDateFrom > $filterDateTo) {
    $temp = $filterDateFrom;
    $filterDateFrom = $filterDateTo;
    $filterDateTo = $temp;
}

// Build query
$where = [];
$params = [];

if ($filterUser) {
    $where[] = "l.user_id = ?";
    $params[] = $filterUser;  // Already cast to int
}
if ($filterAction !== '') {
    $where[] = "UPPER(l.action) LIKE UPPER(?)";
    $params[] = "%$filterAction%";
}
if ($filterDateFrom) {
    $where[] = "DATE(l.log_date) >= ?";
    $params[] = $filterDateFrom;
}
if ($filterDateTo) {
    $where[] = "DATE(l.log_date) <= ?";
    $params[] = $filterDateTo;
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get statistics (overall - unfiltered)
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_logs,
        COUNT(DISTINCT user_id) as unique_users,
        COUNT(CASE WHEN DATE(log_date) = CURDATE() THEN 1 END) as today_logs
    FROM audit_logs
");
$stats = $statsStmt->fetch();

// Get filtered statistics if filters are applied
$filteredStats = null;
if ($whereClause) {
    $filteredStatsStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as filtered_logs,
            COUNT(DISTINCT l.user_id) as filtered_users
        FROM audit_logs l
        $whereClause
    ");
    $filteredStatsStmt->execute($params);
    $filteredStats = $filteredStatsStmt->fetch();
}

// Fetch logs
$stmt = $pdo->prepare("
    SELECT l.*, u.username, u.name
    FROM audit_logs l
    LEFT JOIN users u ON l.user_id = u.id
    $whereClause
    ORDER BY l.log_date DESC
    LIMIT 500
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// DEBUG: Remove after testing
if (isset($_GET['debug'])) {
    echo "<pre style='background: white; color: black; padding: 20px; margin: 20px;'>";
    echo "Filter User: " . var_export($filterUser, true) . "\n";
    echo "Filter Action: " . var_export($filterAction, true) . "\n";
    echo "Filter Date From: " . var_export($filterDateFrom, true) . "\n";
    echo "Filter Date To: " . var_export($filterDateTo, true) . "\n";
    echo "\nWHERE Clause: " . $whereClause . "\n";
    echo "\nParams: ";
    var_dump($params);
    echo "\nQuery: SELECT l.*, u.username, u.name FROM audit_logs l LEFT JOIN users u ON l.user_id = u.id " . $whereClause . " ORDER BY l.log_date DESC LIMIT 500\n";
    echo "\nLogs count: " . count($logs) . "\n";
    if (count($logs) > 0) {
        echo "\nFirst log action: " . var_export($logs[0]['action'], true);
    }
    echo "</pre>";
}

// Fetch users for filter
$users = $pdo->query("SELECT id, username, name FROM users ORDER BY name")->fetchAll();

renderHeader('Audit Logs', 'admin');
?>

<h1 class="text-3xl font-bold text-white mb-6">Audit Logs</h1>

<?php if ($filteredStats): ?>
<!-- Filtered Results Notice -->
<div class="bg-blue-900/30 border border-blue-600 rounded-lg p-4 mb-6">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-white font-semibold">📊 Filtered Results</p>
            <p class="text-white text-sm mt-1">
                Showing <strong><?= number_format($filteredStats['filtered_logs']) ?></strong> of <?= number_format($stats['total_logs']) ?> total logs
                (<?= $filteredStats['filtered_users'] ?> users)
            </p>
        </div>
        <a href="index.php" class="bg-terracotta hover:bg-maroon text-white px-4 py-2 rounded font-semibold transition">
            Clear Filters
        </a>
    </div>
</div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-blue-600">
        <p class="text-white text-sm font-semibold mb-1">Total Logs</p>
        <p class="text-2xl font-bold text-white"><?= number_format($stats['total_logs']) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-green-600">
        <p class="text-white text-sm font-semibold mb-1">Unique Users</p>
        <p class="text-2xl font-bold text-white"><?= number_format($stats['unique_users']) ?></p>
    </div>
    <div class="bg-darkcharcoal rounded-lg p-4 border-l-4 border-terracotta">
        <p class="text-white text-sm font-semibold mb-1">Today's Activity</p>
        <p class="text-2xl font-bold text-white"><?= number_format($stats['today_logs']) ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-darkcharcoal rounded-lg p-4 mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div>
            <label class="block text-white text-sm font-semibold mb-1">User</label>
            <select name="user_id" class="w-full px-3 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
                <option value="">All Users</option>
                <?php foreach ($users as $user): ?>
                <option value="<?= $user['id'] ?>" <?= $filterUser === (int)$user['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($user['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-white text-sm font-semibold mb-1">Action</label>
            <input type="text" name="action" value="<?= htmlspecialchars($filterAction) ?>" 
                   placeholder="e.g. LOGIN, CREATE"
                   class="w-full px-3 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
        </div>
        <div>
            <label class="block text-white text-sm font-semibold mb-1">Date From</label>
            <input type="date" name="date_from" value="<?= htmlspecialchars($filterDateFrom) ?>" 
                   class="w-full px-3 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
        </div>
        <div>
            <label class="block text-white text-sm font-semibold mb-1">Date To</label>
            <input type="date" name="date_to" value="<?= htmlspecialchars($filterDateTo) ?>" 
                   class="w-full px-3 py-2 rounded bg-charcoal text-white border border-warmgray focus:border-terracotta focus:outline-none">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="bg-terracotta hover:bg-maroon text-white px-4 py-2 rounded font-semibold">Filter</button>
            <a href="index.php" class="bg-warmgray hover:bg-gray-600 text-white px-4 py-2 rounded font-semibold">Reset</a>
        </div>
    </form>
</div>

<div class="bg-darkcharcoal rounded-lg shadow-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-warmgray/30">
        <h2 class="text-xl font-bold text-white">
            Activity Log 
            <?php if ($filteredStats): ?>
                <span class="text-sm font-normal text-white">(Filtered: <?= number_format($filteredStats['filtered_logs']) ?> entries)</span>
            <?php else: ?>
                <span class="text-sm font-normal text-white">(Last 500 entries)</span>
            <?php endif; ?>
        </h2>
    </div>
    <table class="w-full">
        <thead class="bg-warmgray/30">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-bold text-white uppercase tracking-wider">ID</th>
                <th class="px-6 py-3 text-left text-xs font-bold text-white uppercase tracking-wider">Date/Time</th>
                <th class="px-6 py-3 text-left text-xs font-bold text-white uppercase tracking-wider">User</th>
                <th class="px-6 py-3 text-left text-xs font-bold text-white uppercase tracking-wider">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-warmgray/30">
            <?php if (empty($logs)): ?>
            <tr>
                <td colspan="4" class="px-6 py-8 text-center text-white">No logs found.</td>
            </tr>
            <?php else: ?>
            <?php foreach ($logs as $log): ?>
            <tr class="hover:bg-warmgray/10">
                <td class="px-6 py-4 text-sm text-white"><?= $log['id'] ?></td>
                <td class="px-6 py-4 text-sm text-white"><?= formatDateTime($log['log_date']) ?></td>
                <td class="px-6 py-4 text-sm text-white font-semibold"><?= htmlspecialchars($log['name'] ?? 'System') ?></td>
                <td class="px-6 py-4 text-sm">
                    <span class="px-2 py-1 rounded text-xs font-semibold text-white <?= getActionBadgeClass($log['action']) ?>">
                        <?= htmlspecialchars($log['action']) ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php renderFooter(); ?>
