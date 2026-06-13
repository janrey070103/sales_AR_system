<?php
/**
 * Customer Portal Layout - Sidebar Design (Consistent with Admin)
 * Sales Management System
 */

require_once __DIR__ . '/../core/helpers.php';

/**
 * Render customer portal header
 * @param string $title Page title
 * @param string $activePage Active menu item
 */
function renderCustomerHeader($title = 'Customer Portal', $activePage = 'dashboard') {
    $customerName = getCurrentCustomerName();
    $customerEmail = getCurrentCustomerEmail();
    $customerId = getCurrentCustomerId();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title) ?> - Customer Portal</title>
        <link rel="stylesheet" href="/sales-system/assets/css/styles.css">
        <style>
            /* Sidebar transition (consistent with admin) */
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
            <!-- Sidebar (Consistent with Admin Layout) -->
            <aside id="sidebar" class="sidebar w-64 bg-maroon text-white flex-shrink-0 overflow-y-auto">
                <!-- Logo -->
                <div class="p-6 border-b border-warmgray">
                    <h1 class="text-xl font-bold text-beige">🏪 Customer Portal</h1>
                    <p class="text-xs text-white mt-1">Sales AR System</p>
                </div>
                
                <!-- Customer Info -->
                <div class="p-4 border-b border-warmgray bg-darkcharcoal">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-terracotta rounded-full flex items-center justify-center font-bold">
                            <?= strtoupper(substr($customerName, 0, 1)) ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium truncate"><?= htmlspecialchars($customerName) ?></p>
                            <p class="text-xs text-white">ID: <?= str_pad($customerId, 6, '0', STR_PAD_LEFT) ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Navigation Menu -->
                <nav class="p-4 space-y-1">
                    <!-- Dashboard -->
                    <a href="/sales-system/public/customer_portal.php" 
                       class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $activePage === 'dashboard' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                        <span class="text-xl">📊</span>
                        <span class="font-medium">Dashboard</span>
                    </a>
                    
                    <!-- Account -->
                    <a href="/sales-system/modules/customer_portal/account.php" 
                       class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $activePage === 'account' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                        <span class="text-xl">👤</span>
                        <span class="font-medium">My Account</span>
                    </a>
                    
                    <!-- Invoices -->
                    <a href="/sales-system/modules/customer_portal/invoices.php" 
                       class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $activePage === 'invoices' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                        <span class="text-xl">📄</span>
                        <span class="font-medium">Invoices</span>
                    </a>
                    
                    <!-- Purchases -->
                    <a href="/sales-system/modules/customer_portal/purchases.php" 
                       class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $activePage === 'purchases' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                        <span class="text-xl">🛒</span>
                        <span class="font-medium">Purchases</span>
                    </a>
                    
                    <!-- Payments -->
                    <a href="/sales-system/modules/customer_portal/payments.php" 
                       class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $activePage === 'payments' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                        <span class="text-xl">💳</span>
                        <span class="font-medium">Payments</span>
                    </a>
                    
                    <!-- Reports Section -->
                    <div class="pt-4 pb-2">
                        <p class="px-4 text-xs font-semibold text-white uppercase tracking-wider">Reports</p>
                    </div>
                    
                    <a href="/sales-system/modules/customer_portal/aging.php" 
                       class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $activePage === 'aging' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                        <span class="text-xl">⌛</span>
                        <span class="font-medium">Aging Report</span>
                    </a>
                    
                    <a href="/sales-system/modules/customer_portal/statement.php" 
                       class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $activePage === 'statement' ? 'bg-terracotta text-white' : 'text-beige hover:bg-darkcharcoal' ?>">
                        <span class="text-xl">📊</span>
                        <span class="font-medium">Statement</span>
                    </a>
                    
                    <!-- Logout -->
                    <div class="pt-4">
                        <a href="/sales-system/public/logout.php?customer=1" 
                           class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-400 hover:bg-red-900 hover:text-white transition">
                            <span class="text-xl">🚪</span>
                            <span class="font-medium">Logout</span>
                        </a>
                    </div>
                </nav>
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
                            <h2 class="text-xl font-semibold text-beige"><?= htmlspecialchars($title) ?></h2>
                        </div>
                        <div class="flex items-center space-x-4">
                            <div class="text-right hidden sm:block">
                                <p class="text-sm font-medium text-beige"><?= htmlspecialchars($customerName) ?></p>
                                <p class="text-xs text-white"><?= htmlspecialchars($customerEmail) ?></p>
                            </div>
                        </div>
                    </div>
                </header>
                
                <!-- Main Content -->
                <main class="flex-1 overflow-y-auto p-6 bg-charcoal">
    <?php
}

/**
 * Render customer portal footer
 */
function renderCustomerFooter() {
    ?>
                </main>
            </div>
        </div>
        
        <!-- Sidebar Toggle Script (Consistent with Admin) -->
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
?>
