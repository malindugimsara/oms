<?php
/**
 * View: Activity & Audit Log Viewer (Admin Only)
 */
?>
<section id="tab-audit-log" class="tab-panel active">
    <div class="orders-page-wrap">

        <!-- Top Page Header -->
        <div class="orders-page-header">
            <div class="orders-header-left">
                <h1 class="orders-main-title">Activity &amp; Audit Log</h1>
                <p class="orders-sub-title">Full immutable history of order edits, stock changes, COD settlements, expenses, user logins &amp; backups.</p>
            </div>
            <div class="orders-header-right">
                <div class="header-metrics-pills">
                    <div class="metric-chip">
                        <span class="metric-label">TOTAL EVENTS</span>
                        <strong id="auditStatTotal">0</strong>
                    </div>
                    <div class="metric-chip win">
                        <span class="metric-label">TODAY</span>
                        <strong id="auditStatToday">0</strong>
                    </div>
                </div>
                <button type="button" class="btn btn-outline-primary" id="btnRefreshAuditLog">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    <span>Refresh</span>
                </button>
            </div>
        </div>

        <!-- Filters & Audit Stream Table -->
        <div class="card orders-main-card">
            <div class="orders-filter-bar">
                <div class="filter-group filter-group-search">
                    <label class="filter-mini-label">SEARCH ACTIVITY</label>
                    <div class="search-combo-box">
                        <span class="search-input-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
                        <input type="text" id="auditSearchInput" placeholder="Search order #, staff, action, or details..." style="padding-left:34px;">
                    </div>
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">MODULE</label>
                    <select id="auditModuleFilter" class="filter-clean-select">
                        <option value="">All Modules</option>
                        <option value="orders">Orders &amp; Packing</option>
                        <option value="cod">COD &amp; Payments</option>
                        <option value="inventory">Inventory &amp; Stock</option>
                        <option value="expenses">Expenses</option>
                        <option value="products">Products</option>
                        <option value="customers">Customers</option>
                        <option value="users">Users &amp; Roles</option>
                        <option value="settings">Settings &amp; Backup</option>
                        <option value="auth">Auth &amp; Security</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">STAFF MEMBER</label>
                    <select id="auditUserFilter" class="filter-clean-select">
                        <option value="">All Staff</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">FROM DATE</label>
                    <input type="date" id="auditFromDate" class="filter-clean-select">
                </div>
                <div class="filter-group" style="margin-left:auto;">
                    <label class="filter-mini-label">&nbsp;</label>
                    <button type="button" class="btn btn-reset-filters" id="btnResetAuditFilters">&#8635; Reset</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table orders-modern-table">
                    <thead>
                        <tr>
                            <th style="width:155px;">TIMESTAMP</th>
                            <th style="width:170px;">STAFF &amp; ROLE</th>
                            <th style="width:120px;">MODULE</th>
                            <th style="width:170px;">ACTION / ENTITY</th>
                            <th>DETAILS</th>
                            <th style="width:110px;">IP</th>
                        </tr>
                    </thead>
                    <tbody id="auditLogTableBody">
                        <tr><td colspan="6" class="empty-cell">Loading audit trail...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>
