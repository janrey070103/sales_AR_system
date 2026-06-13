<?php
/**
 * Layout Wrapper - Sidebar Design with Original Colors
 * Sales Management System
 * 
 * Color Palette:
 * #1F1D20 – charcoal (main background)
 * #543232 – maroon (sidebar, accents)
 * #803E2F – terracotta (active states, buttons)
 * #A79986 – beige (text highlights)
 * #4D4545 – warmgray (secondary text)
 * #3E3D38 – darkcharcoal (panels)
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

/**
 * Render page header with sidebar navigation
 * @param string $pageTitle
 * @param string $currentPage
 */
function renderHeader($pageTitle = 'Sales System', $currentPage = '') {
    $username = getCurrentUsername() ?? 'Guest';
    $role = getCurrentUserRole() ?? '';
    $fullName = $_SESSION['full_name'] ?? $_SESSION['name'] ?? $username;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | Sales AR System</title>
    <!-- Tailwind CSS v4 (Compiled) -->
    <link rel="stylesheet" href="/sales-system/assets/css/styles.css">
    <style>
        /* Sidebar transition */
        .sidebar {
            transition: transform 0.3s ease-in-out;
        }
        @media (max-width: 768px) {
            .sidebar.closed {
                transform: translateX(-100%);
            }
        }
    </style>
</head>
<body class="bg-charcoal text-white">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside id="sidebar" class="sidebar w-64 bg-maroon text-white flex-shrink-0 overflow-y-auto">
            <!-- Logo -->
            <div class="p-6 border-b border-warmgray">
                <h1 class="text-xl font-bold text-beige">📊 Sales AR System</h1>
                <p class="text-xs text-white mt-1">Accounts Receivable</p>
            </div>
            
            <?php if (isLoggedIn()): ?>
            <!-- User Info -->
            <div class="p-4 border-b border-warmgray bg-darkcharcoal">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-terracotta rounded-full flex items-center justify-center font-bold">
                        <?= strtoupper(substr($fullName, 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium truncate"><?= htmlspecialchars($fullName) ?></p>
                        <p class="text-xs text-white capitalize"><?= htmlspecialchars(str_replace('_', ' ', $role)) ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation Menu -->
            <nav class="p-4 space-y-1">
                <!-- Dashboard -->
                <a href="/sales-system/public/dashboard.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'dashboard' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">📈</span>
                    <span class="font-medium">Dashboard</span>
                </a>
                
                <!-- Sales -->
                <a href="/sales-system/modules/sales/index.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'sales' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">💰</span>
                    <span class="font-medium">Sales</span>
                </a>
                
                <!-- Customers -->
                <a href="/sales-system/modules/customers/index.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'customers' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">👥</span>
                    <span class="font-medium">Customers</span>
                </a>
                
                <!-- Products -->
                <a href="/sales-system/modules/products/index.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'products' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">📦</span>
                    <span class="font-medium">Products</span>
                </a>
                
                <!-- Payments -->
                <a href="/sales-system/modules/payments/index.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'payments' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">💳</span>
                    <span class="font-medium">Payments</span>
                </a>
                
                <!-- Reports Section -->
                <div class="pt-4 pb-2">
                    <p class="px-4 text-xs font-semibold text-white uppercase tracking-wider">Reports</p>
                </div>
                
                <a href="/sales-system/reports/sales.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'reports' && strpos($_SERVER['PHP_SELF'], 'sales.php') ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">📊</span>
                    <span class="font-medium">Sales Report</span>
                </a>
                
                <a href="/sales-system/reports/receivables.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'reports' && strpos($_SERVER['PHP_SELF'], 'receivables.php') ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">💵</span>
                    <span class="font-medium">Receivables</span>
                </a>
                
                <a href="/sales-system/reports/aging.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'reports' && strpos($_SERVER['PHP_SELF'], 'aging.php') ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">⏰</span>
                    <span class="font-medium">Aging Report</span>
                </a>
                
                <a href="/sales-system/reports/financial_health.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'reports' && strpos($_SERVER['PHP_SELF'], 'financial_health.php') ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">📊</span>
                    <span class="font-medium">Financial Health</span>
                </a>
                
                <?php if ($role === 'admin'): ?>
                <!-- Admin Section -->
                <div class="pt-4 pb-2">
                    <p class="px-4 text-xs font-semibold text-white uppercase tracking-wider">Administration</p>
                </div>
                
                <a href="/sales-system/modules/users/index.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'admin' && strpos($_SERVER['PHP_SELF'], 'users') ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">👤</span>
                    <span class="font-medium">Users</span>
                </a>
                
                <a href="/sales-system/modules/logs/index.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $currentPage === 'admin' && strpos($_SERVER['PHP_SELF'], 'logs') ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                    <span class="text-xl">📋</span>
                    <span class="font-medium">Audit Logs</span>
                </a>
                <?php endif; ?>
                
                <!-- Logout -->
                <div class="pt-4">
                    <a href="/sales-system/public/logout.php" 
                       class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-400 hover:bg-red-900 hover:text-white transition">
                        <span class="text-xl">🚪</span>
                        <span class="font-medium">Logout</span>
                    </a>
                </div>
            </nav>
            <?php endif; ?>
        </aside>
        
        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Top Bar -->
            <header class="bg-darkcharcoal shadow-sm border-b border-warmgray z-10">
                <div class="flex items-center justify-between px-6 py-4">
                    <div class="flex items-center space-x-4">
                        <button id="sidebarToggle" class="md:hidden text-beige hover:text-white">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                        <h2 class="text-xl font-semibold text-beige"><?= htmlspecialchars($pageTitle) ?></h2>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="text-right hidden sm:block">
                            <p class="text-sm font-medium text-beige"><?= htmlspecialchars($fullName) ?></p>
                            <p class="text-xs text-white capitalize"><?= htmlspecialchars(str_replace('_', ' ', $role)) ?></p>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Flash Messages -->
            <?php $flash = getFlashMessage(); if ($flash): ?>
            <div class="px-6 pt-4">
                <div class="<?= $flash['type'] === 'success' ? 'bg-green-600 text-white' : 'bg-red-600 text-white' ?> px-4 py-3 rounded" role="alert">
                    <div class="flex items-center justify-between">
                        <span class="font-medium"><?= htmlspecialchars($flash['message']) ?></span>
                        <button onclick="this.parentElement.parentElement.remove()" class="text-xl font-bold opacity-75 hover:opacity-100">
                            &times;
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Main Content -->
            <main class="flex-1 overflow-y-auto p-6 bg-charcoal">
<?php
}

/**
 * Render page footer
 */
function renderFooter() {
?>
            </main>
        </div>
    </div>
    
    <!-- Sidebar Toggle Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebarToggle');
            
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('closed');
                });
            }
        });
    </script>
    
    <script src="/sales-system/assets/js/main.js"></script>
</body>
</html>
<?php
}

/**
 * Render a card container
 * @param string $title
 * @param string $content
 */
function renderCard($title, $content) {
?>
    <div class="bg-darkcharcoal rounded-lg shadow-md p-6 mb-6 border border-warmgray">
        <h2 class="text-xl font-semibold text-beige mb-4"><?= htmlspecialchars($title) ?></h2>
        <div class="text-white"><?= $content ?></div>
    </div>
<?php
}
