            <!-- Top Header -->
            <header class="topbar">
                <div class="topbar-left">
                    <h1 id="pageTitle"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
                </div>
                <div class="topbar-actions">
                    <?php if (($pageKey ?? '') !== 'create-order' && hasPermission('create_order')): ?>
                    <a href="add-order.php" class="btn btn-primary btn-pill" id="btnNewOrder">
                        <span>+</span> Add New Order
                    </a>
                    <?php endif; ?>
                    <?php if (hasPermission('view_orders')): ?>
                    <a href="orders.php?status=pending" class="topbar-icon-btn" id="btnTopbarPending" title="Pending Orders">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span class="topbar-badge hidden" id="topbarPendingBadge">0</span>
                    </a>
                    <?php endif; ?>
                    <div class="topbar-user">
                        <div class="user-avatar"><?= htmlspecialchars(getUserInitials($currentUser['name'] ?? 'U')) ?></div>
                        <div class="user-meta">
                            <div class="user-store"><?= htmlspecialchars($currentUser['name'] ?? 'User') ?></div>
                            <div class="user-role"><?= htmlspecialchars($currentUser['role_label'] ?? '') ?></div>
                        </div>
                        <a href="logout.php" class="btn btn-logout-pill" title="Sign out">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </header>
