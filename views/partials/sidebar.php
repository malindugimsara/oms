        <?php
        $pk = $pageKey ?? 'dashboard';
        $activeGroup = 'overview';
        if (in_array($pk, ['create-order', 'orders', 'returns', 'cod-reconciliation', 'expenses'], true)) {
            $activeGroup = 'orders';
        } elseif (in_array($pk, ['products', 'inventory', 'customers'], true)) {
            $activeGroup = 'catalog';
        } elseif (in_array($pk, ['dispatch', 'scan-pack', 'rate-calc'], true)) {
            $activeGroup = 'logistics';
        } elseif ($pk === 'reports') {
            $activeGroup = 'reports';
        } elseif (in_array($pk, ['users', 'audit-log', 'courier-rates', 'settings'], true)) {
            $activeGroup = 'admin';
        }
        $storeNameClean = trim((string) ($companySettings['name'] ?? 'Hetxa'));
        ?>
        <!-- Dual-Column Modern SaaS Sidebar (Icon Rail + Expandable Tree Panel) -->
        <aside class="sidebar px-sidebar" id="pxSidebar" data-active-group="<?= htmlspecialchars($activeGroup) ?>">

            <!-- LEFT NARROW ICON RAIL -->
            <div class="px-rail">
                <button type="button" class="px-rail-brand" id="btnSidebarCollapse" title="Toggle Navigation Panel">
                    <img src="assets/img/fav.png" alt="<?= htmlspecialchars($storeNameClean) ?>" class="px-rail-logo-img">
                </button>

                <div class="px-rail-nav">
                    <?php if (hasPermission('view_dashboard')): ?>
                    <a href="index.php" class="px-rail-btn <?= $activeGroup === 'overview' ? 'active' : '' ?>" data-rail-group="overview" title="Overview / Dashboard">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    </a>
                    <?php endif; ?>

                    <button type="button" class="px-rail-btn <?= $activeGroup === 'orders' ? 'active' : '' ?>" data-rail-group="orders" title="Order Management">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    </button>

                    <?php if (hasPermission('view_products') || hasPermission('view_customers') || hasPermission('manage_inventory')): ?>
                    <button type="button" class="px-rail-btn <?= $activeGroup === 'catalog' ? 'active' : '' ?>" data-rail-group="catalog" title="Catalog & Contacts">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </button>
                    <?php endif; ?>

                    <button type="button" class="px-rail-btn <?= $activeGroup === 'logistics' ? 'active' : '' ?>" data-rail-group="logistics" title="Logistics & Couriers">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    </button>

                    <?php if (hasPermission('view_reports')): ?>
                    <button type="button" class="px-rail-btn <?= $activeGroup === 'reports' ? 'active' : '' ?>" data-rail-group="reports" title="Reports & Export">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                    </button>
                    <?php endif; ?>

                    <?php if (hasPermission('manage_users') || hasPermission('manage_settings')): ?>
                    <button type="button" class="px-rail-btn <?= $activeGroup === 'admin' ? 'active' : '' ?>" data-rail-group="admin" title="Settings & Administration">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    </button>
                    <?php endif; ?>
                </div>

                <!-- Bottom Utility Shortcuts + Profile Avatar -->
                <div class="px-rail-bottom">
                    <button type="button" class="px-rail-dot-btn px-dot-blue" id="btnRailQuickSearch" title="Quick Search (Ctrl+K)">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </button>
                    <?php if (hasPermission('create_order')): ?>
                    <a href="add-order.php" class="px-rail-dot-btn px-dot-orange" title="Add New Order">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    </a>
                    <?php endif; ?>
                    <button type="button" class="px-rail-avatar" id="btnRailProfile" title="<?= htmlspecialchars($currentUser['name'] ?? 'Profile') ?>">
                        <?= htmlspecialchars(getUserInitials($currentUser['name'] ?? 'U')) ?>
                    </button>
                </div>
            </div>

            <!-- RIGHT WHITE EXPANDABLE MENU PANEL -->
            <div class="px-panel">
                <div class="px-panel-head">
                    <a href="<?= htmlspecialchars(getDefaultLandingPage($currentUser['role'] ?? 'admin')) ?>" class="px-brand-title" title="<?= htmlspecialchars($storeNameClean) ?>">
                        <?= htmlspecialchars($storeNameClean) ?><span class="px-brand-dot">.</span>
                    </a>
                    <button type="button" class="px-panel-close-btn" id="btnPanelCollapse" title="Collapse to Icon Rail">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                </div>

                <div class="px-panel-subhead">
                    <span class="px-subhead-lbl">Menu</span>
                    <?php if (hasPermission('create_order')): ?>
                        <a href="add-order.php" class="px-subhead-action">+ New Order</a>
                    <?php endif; ?>
                </div>

                <nav class="px-menu" id="sidebarNavMenu">
                    <?php if (hasPermission('view_dashboard')): ?>
                    <a href="index.php" class="px-overview-link <?= $pk === 'dashboard' ? 'active' : '' ?>">
                        <span>Overview</span>
                    </a>
                    <?php endif; ?>

                    <!-- 1. Orders -->
                    <div class="px-acc-group <?= $activeGroup === 'orders' ? 'is-open' : '' ?>" data-group="orders">
                        <button type="button" class="px-acc-header" aria-expanded="<?= $activeGroup === 'orders' ? 'true' : 'false' ?>">
                            <span class="px-acc-left">
                                <svg class="px-acc-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                                <span>Orders</span>
                            </span>
                            <span class="px-acc-sign" aria-hidden="true"></span>
                        </button>
                        <div class="px-acc-body">
                            <?php if (hasPermission('create_order')): ?>
                            <a href="add-order.php" class="px-sub-item <?= $pk === 'create-order' ? 'active' : '' ?>">Add New Order</a>
                            <?php endif; ?>
                            <?php if (hasPermission('view_orders')): ?>
                            <a href="orders.php" class="px-sub-item <?= $pk === 'orders' ? 'active' : '' ?>">Order List</a>
                            <?php endif; ?>
                            <?php if (hasPermission('manage_returns')): ?>
                            <a href="returns.php" class="px-sub-item <?= $pk === 'returns' ? 'active' : '' ?>">Returns &amp; RTO</a>
                            <?php endif; ?>
                            <?php if (hasPermission('manage_payments')): ?>
                            <a href="cod-reconciliation.php" class="px-sub-item <?= $pk === 'cod-reconciliation' ? 'active' : '' ?>">Payments &amp; COD</a>
                            <a href="expenses.php" class="px-sub-item <?= $pk === 'expenses' ? 'active' : '' ?>">Expenses &amp; Profit</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 2. Catalog & Contacts -->
                    <?php if (hasPermission('view_products') || hasPermission('view_customers') || hasPermission('manage_inventory')): ?>
                    <div class="px-acc-group <?= $activeGroup === 'catalog' ? 'is-open' : '' ?>" data-group="catalog">
                        <button type="button" class="px-acc-header" aria-expanded="<?= $activeGroup === 'catalog' ? 'true' : 'false' ?>">
                            <span class="px-acc-left">
                                <svg class="px-acc-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                                <span>Catalog</span>
                            </span>
                            <span class="px-acc-sign" aria-hidden="true"></span>
                        </button>
                        <div class="px-acc-body">
                            <?php if (hasPermission('view_products')): ?>
                            <a href="products.php" class="px-sub-item <?= $pk === 'products' ? 'active' : '' ?>">Products</a>
                            <?php endif; ?>
                            <?php if (hasPermission('manage_inventory')): ?>
                            <a href="inventory.php" class="px-sub-item <?= $pk === 'inventory' ? 'active' : '' ?>">Inventory &amp; Stock</a>
                            <?php endif; ?>
                            <?php if (hasPermission('view_customers')): ?>
                            <a href="customers.php" class="px-sub-item <?= $pk === 'customers' ? 'active' : '' ?>">Customers</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- 3. Logistics -->
                    <div class="px-acc-group <?= $activeGroup === 'logistics' ? 'is-open' : '' ?>" data-group="logistics">
                        <button type="button" class="px-acc-header" aria-expanded="<?= $activeGroup === 'logistics' ? 'true' : 'false' ?>">
                            <span class="px-acc-left">
                                <svg class="px-acc-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                <span>Logistics</span>
                            </span>
                            <span class="px-acc-sign" aria-hidden="true"></span>
                        </button>
                        <div class="px-acc-body">
                            <?php if (hasPermission('dispatch_orders')): ?>
                            <a href="dispatch.php" class="px-sub-item <?= $pk === 'dispatch' ? 'active' : '' ?>">Dispatch &amp; Manifest</a>
                            <?php endif; ?>
                            <?php if (hasPermission('update_order_status')): ?>
                            <a href="scan-pack.php" class="px-sub-item <?= $pk === 'scan-pack' ? 'active' : '' ?>">Scan &amp; Pack</a>
                            <?php endif; ?>
                            <a href="rate-calculator.php" class="px-sub-item <?= $pk === 'rate-calc' ? 'active' : '' ?>">Rate Calculator</a>
                        </div>
                    </div>

                    <!-- 4. Reports & Export -->
                    <?php if (hasPermission('view_reports')): ?>
                    <div class="px-acc-group <?= $activeGroup === 'reports' ? 'is-open' : '' ?>" data-group="reports">
                        <button type="button" class="px-acc-header" aria-expanded="<?= $activeGroup === 'reports' ? 'true' : 'false' ?>">
                            <span class="px-acc-left">
                                <svg class="px-acc-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                <span>Reports</span>
                            </span>
                            <span class="px-acc-sign" aria-hidden="true"></span>
                        </button>
                        <div class="px-acc-body">
                            <a href="reports.php" class="px-sub-item <?= $pk === 'reports' ? 'active' : '' ?>">Reports &amp; Export</a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- 5. Settings & Administration -->
                    <?php if (hasPermission('manage_users') || hasPermission('manage_settings')): ?>
                    <div class="px-acc-group <?= $activeGroup === 'admin' ? 'is-open' : '' ?>" data-group="admin">
                        <button type="button" class="px-acc-header" aria-expanded="<?= $activeGroup === 'admin' ? 'true' : 'false' ?>">
                            <span class="px-acc-left">
                                <svg class="px-acc-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                                <span>Setting</span>
                            </span>
                            <span class="px-acc-sign" aria-hidden="true"></span>
                        </button>
                        <div class="px-acc-body">
                            <?php if (hasPermission('manage_users')): ?>
                            <a href="users.php" class="px-sub-item <?= $pk === 'users' ? 'active' : '' ?>">Users &amp; Roles</a>
                            <a href="audit-log.php" class="px-sub-item <?= $pk === 'audit-log' ? 'active' : '' ?>">Activity &amp; Audit Log</a>
                            <?php endif; ?>
                            <?php if (hasPermission('manage_settings')): ?>
                            <a href="courier-rates.php" class="px-sub-item <?= $pk === 'courier-rates' ? 'active' : '' ?>">Courier Rate Slabs</a>
                            <a href="settings.php" class="px-sub-item <?= $pk === 'settings' ? 'active' : '' ?>">Company Settings</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </nav>
            </div>

            <!-- FLOATING PROFILE POPOVER CARD (Pexovia-style) -->
            <div class="px-profile-popover hidden" id="railProfilePopover">
                <div class="px-pop-head">
                    <div class="px-pop-avatar"><?= htmlspecialchars(getUserInitials($currentUser['name'] ?? 'U')) ?></div>
                    <div class="px-pop-info">
                        <strong><?= htmlspecialchars($currentUser['name'] ?? 'User') ?></strong>
                        <span><?= htmlspecialchars($currentUser['email'] ?? '') ?></span>
                    </div>
                </div>
                <div class="px-pop-list">
                    <a href="profile.php" class="px-pop-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>My Profile &amp; Password</span>
                    </a>
                    <?php if (hasPermission('manage_settings')): ?>
                    <a href="settings.php" class="px-pop-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        <span>Company Settings</span>
                    </a>
                    <?php endif; ?>
                    <?php if (hasPermission('manage_users')): ?>
                    <a href="users.php" class="px-pop-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <span>Users &amp; Roles</span>
                    </a>
                    <?php endif; ?>
                    <button type="button" class="px-pop-item" id="btnPopShortcut">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 8h.01M10 8h.01M14 8h.01M18 8h.01M8 12h.01M12 12h.01M16 12h.01M7 16h10"/></svg>
                        <span>Keyboard Shortcut (Ctrl+K)</span>
                    </button>
                    <?php if (hasPermission('view_reports')): ?>
                    <a href="reports.php" class="px-pop-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        <span>Quick Reports</span>
                    </a>
                    <?php endif; ?>
                </div>
                <div class="px-pop-foot">
                    <div class="px-pop-role">Role: <strong><?= htmlspecialchars($currentUser['role_label'] ?? 'User') ?></strong></div>
                    <a href="logout.php" class="px-pop-item px-pop-logout">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Log out</span>
                    </a>
                </div>
            </div>
        </aside>
        <script>
            (function () {
                var nav = document.getElementById('sidebarNavMenu');
                if (!nav) return;
                try {
                    var openList = JSON.parse(localStorage.getItem('oms_px_open_groups') || 'null');
                    if (Array.isArray(openList)) {
                        nav.querySelectorAll('.px-acc-group[data-group]').forEach(function (grp) {
                            var key = grp.getAttribute('data-group');
                            var hasActive = !!grp.querySelector('.px-sub-item.active');
                            var shouldOpen = hasActive || openList.indexOf(key) !== -1;
                            grp.classList.toggle('is-open', shouldOpen);
                            var btn = grp.querySelector('.px-acc-header');
                            if (btn) btn.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
                        });
                    }
                } catch (e) {}
            })();
        </script>
