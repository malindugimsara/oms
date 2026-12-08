        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="brand">
                <a href="<?= htmlspecialchars(getDefaultLandingPage($currentUser['role'] ?? 'admin')) ?>" class="brand-logo-wrap">
                    <img src="assets/img/hetxa-logo.png" alt="Hetxa" class="brand-img">
                </a>
            </div>

            <nav class="nav-menu">
                <?php if (hasPermission('view_dashboard')): ?>
                <div class="nav-section-label">Overview</div>
                <a href="index.php" class="nav-item <?= ($pageKey ?? '') === 'dashboard' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                    <span>Dashboard</span>
                </a>
                <?php endif; ?>

                <div class="nav-section-label">Order Management</div>
                <?php if (hasPermission('create_order')): ?>
                <a href="add-order.php" class="nav-item <?= ($pageKey ?? '') === 'create-order' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8"/><path d="M8 12h8"/></svg>
                    <span>Add New Order</span>
                </a>
                <?php endif; ?>
                <?php if (hasPermission('view_orders')): ?>
                <a href="orders.php" class="nav-item <?= ($pageKey ?? '') === 'orders' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6"/><path d="M9 16h4"/></svg>
                    <span>Order List</span>
                </a>
                <?php endif; ?>
                <?php if (hasPermission('manage_returns')): ?>
                <a href="returns.php" class="nav-item <?= ($pageKey ?? '') === 'returns' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>
                    <span>Returns &amp; RTO</span>
                </a>
                <?php endif; ?>
                <?php if (hasPermission('manage_payments')): ?>
                <a href="cod-reconciliation.php" class="nav-item <?= ($pageKey ?? '') === 'cod-reconciliation' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    <span>Payments &amp; COD</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('view_products') || hasPermission('view_customers')): ?>
                <div class="nav-section-label">Catalog &amp; Contacts</div>
                <?php if (hasPermission('view_products')): ?>
                <a href="products.php" class="nav-item <?= ($pageKey ?? '') === 'products' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                    <span>Products</span>
                </a>
                <?php endif; ?>
                <?php if (hasPermission('manage_inventory')): ?>
                <a href="inventory.php" class="nav-item <?= ($pageKey ?? '') === 'inventory' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    <span>Inventory &amp; Stock</span>
                </a>
                <?php endif; ?>
                <?php if (hasPermission('view_customers')): ?>
                <a href="customers.php" class="nav-item <?= ($pageKey ?? '') === 'customers' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Customers</span>
                </a>
                <?php endif; ?>
                <?php endif; ?>

                <div class="nav-section-label">Logistics</div>
                <?php if (hasPermission('dispatch_orders')): ?>
                <a href="dispatch.php" class="nav-item <?= ($pageKey ?? '') === 'dispatch' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Dispatch &amp; Manifest</span>
                </a>
                <?php endif; ?>
                <a href="rate-calculator.php" class="nav-item <?= ($pageKey ?? '') === 'rate-calc' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <span>Rate Calculator</span>
                </a>

                <?php if (hasPermission('manage_users')): ?>
                <div class="nav-section-label">Administration</div>
                <a href="users.php" class="nav-item <?= ($pageKey ?? '') === 'users' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>Users &amp; Roles</span>
                </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <div class="company-badge">Hetxa Demo Store</div>
                <div class="db-badge">Role: <strong><?= htmlspecialchars($currentUser['role_label'] ?? 'User') ?></strong></div>
            </div>
        </aside>
