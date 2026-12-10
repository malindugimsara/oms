            <?php
            $topSectionMap = [
                'dashboard'          => 'Overview',
                'create-order'       => 'Orders',
                'orders'             => 'Orders',
                'returns'            => 'Orders',
                'cod-reconciliation' => 'Orders',
                'expenses'           => 'Orders',
                'products'           => 'Catalog',
                'inventory'          => 'Catalog',
                'customers'          => 'Catalog',
                'dispatch'           => 'Logistics',
                'scan-pack'          => 'Logistics',
                'rate-calc'          => 'Logistics',
                'reports'            => 'Reports',
                'users'              => 'Setting',
                'audit-log'          => 'Setting',
                'courier-rates'      => 'Setting',
                'settings'           => 'Setting',
                'profile'            => 'Account',
            ];
            $topSectionLabel = $topSectionMap[$pageKey ?? 'dashboard'] ?? 'Workspace';
            ?>
            <!-- Pexovia-Matched Floating Topbar -->
            <header class="topbar px-topbar">
                <div class="topbar-left px-top-left">
                    <button type="button" class="mobile-nav-btn" id="btnMobileNav" title="Open Menu">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <div class="px-top-crumb">
                        <span class="px-crumb-sec"><?= htmlspecialchars($topSectionLabel) ?></span>
                        <span class="px-crumb-sep">/</span>
                        <h1 id="pageTitle"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
                    </div>
                </div>

                <div class="topbar-actions px-top-right">
                    <button type="button" class="cmd-trigger-btn px-top-search" id="btnOpenCmdPalette" title="Quick Search & Jump (Ctrl+K)">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <span class="cmd-trigger-text">Search orders, phones, pages...</span>
                        <kbd class="cmd-kbd">Ctrl+K</kbd>
                    </button>

                    <?php if (($pageKey ?? '') !== 'create-order' && hasPermission('create_order')): ?>
                    <a href="add-order.php" class="btn px-top-cta" id="btnNewOrder">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>New Order</span>
                    </a>
                    <?php endif; ?>

                    <?php if (hasPermission('view_orders')): ?>
                    <a href="orders.php?status=pending" class="topbar-icon-btn px-top-icon" id="btnTopbarPending" title="Pending Orders">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span class="topbar-badge hidden" id="topbarPendingBadge">0</span>
                    </a>
                    <?php endif; ?>

                    <div class="px-top-user-wrap">
                        <button type="button" class="px-top-user-pill" id="btnTopbarProfile" title="Account Menu">
                            <span class="px-top-avatar"><?= htmlspecialchars(getUserInitials($currentUser['name'] ?? 'U')) ?></span>
                            <span class="user-meta">
                                <span class="user-store"><?= htmlspecialchars($currentUser['name'] ?? 'User') ?></span>
                                <span class="user-role"><?= htmlspecialchars($currentUser['role_label'] ?? '') ?></span>
                            </span>
                            <svg class="px-top-chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>

                        <div class="px-top-dropdown hidden" id="topbarProfileMenu">
                            <div class="px-pop-head">
                                <div class="px-pop-avatar"><?= htmlspecialchars(getUserInitials($currentUser['name'] ?? 'U')) ?></div>
                                <div class="px-pop-info">
                                    <strong><?= htmlspecialchars($currentUser['name'] ?? 'User') ?></strong>
                                    <span><?= htmlspecialchars($currentUser['email'] ?? '') ?></span>
                                </div>
                            </div>
                            <div class="px-pop-list">
                                <a href="profile.php" class="px-pop-item">My Profile &amp; Password</a>
                                <?php if (hasPermission('manage_settings')): ?>
                                <a href="settings.php" class="px-pop-item">Company Settings</a>
                                <?php endif; ?>
                                <?php if (hasPermission('manage_users')): ?>
                                <a href="users.php" class="px-pop-item">Users &amp; Roles</a>
                                <?php endif; ?>
                                <?php if (hasPermission('view_reports')): ?>
                                <a href="reports.php" class="px-pop-item">Reports &amp; Export</a>
                                <?php endif; ?>
                            </div>
                            <div class="px-pop-foot">
                                <a href="logout.php" class="px-pop-item px-pop-logout">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                    <span>Log out</span>
                                </a>
                            </div>
                        </div>

                        <a href="logout.php" class="px-top-logout-icon" title="Sign out">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        </a>
                    </div>
                </div>
            </header>
