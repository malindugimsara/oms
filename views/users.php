<?php
/**
 * View: User Management & Role-Based Permissions (Admin Only)
 */
?>
<section id="tab-users" class="tab-panel active">
    <div class="orders-page-wrap">

        <!-- Top Page Header -->
        <div class="orders-page-header">
            <div class="orders-header-left">
                <h1 class="orders-main-title">Users &amp; Roles</h1>
                <p class="orders-sub-title">Manage staff accounts, assign roles, and control module permissions.</p>
            </div>
            <div class="orders-header-right">
                <div class="orders-stat-inline">
                    <div class="stat-pill-box">
                        <span class="stat-pill-label">TOTAL USERS</span>
                        <strong class="stat-pill-val" id="userStatTotal">0</strong>
                    </div>
                    <div class="stat-pill-box">
                        <span class="stat-pill-label">ACTIVE</span>
                        <strong class="stat-pill-val" style="color:var(--success);" id="userStatActive">0</strong>
                    </div>
                    <button type="button" class="btn btn-add-order-hero" id="btnOpenAddUser">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Add New User</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Unified Users Card -->
        <div class="card orders-main-card">
            <div class="orders-filter-bar">
                <div class="filter-group filter-group-search">
                    <label class="filter-mini-label">SEARCH USERS</label>
                    <div class="search-combo-box">
                        <span class="search-input-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
                        <input type="text" id="userSearchInput" placeholder="Search by name or email..." style="padding-left:34px;">
                    </div>
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">ROLE</label>
                    <select id="userRoleFilter" class="filter-clean-select">
                        <option value="">All Roles</option>
                        <option value="admin">Admin</option>
                        <option value="operator">Order Operator</option>
                        <option value="packing">Packing Staff</option>
                        <option value="accounts">Accounts</option>
                    </select>
                </div>
                <div class="filter-group" style="margin-left:auto;">
                    <label class="filter-mini-label">&nbsp;</label>
                    <button type="button" class="btn btn-reset-filters" id="btnResetUserFilters">&#8635; Reset</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table orders-modern-table">
                    <thead>
                        <tr>
                            <th>STAFF MEMBER</th>
                            <th>EMAIL</th>
                            <th style="width:160px;">ROLE</th>
                            <th style="width:120px; text-align:center;">STATUS</th>
                            <th style="width:170px;">LAST LOGIN</th>
                            <th style="width:120px; text-align:center;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <tr><td colspan="6" class="empty-cell">Loading users...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Role Permissions Matrix Reference Card -->
        <div class="card orders-main-card">
            <div class="px-card-head">
                <div>
                    <h3>Role Permissions Matrix</h3>
                    <span class="px-card-sub">Overview of what each role can view, edit, or delete in Hetxa OMS</span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="data-table role-matrix-table">
                    <thead>
                        <tr>
                            <th>CAPABILITY / MODULE</th>
                            <th style="text-align:center;">ADMIN</th>
                            <th style="text-align:center;">ORDER OPERATOR</th>
                            <th style="text-align:center;">PACKING STAFF</th>
                            <th style="text-align:center;">ACCOUNTS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Dashboard &amp; Sales Reports</strong></td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-no">&mdash;</td>
                            <td class="mx-yes">&#10003;</td>
                        </tr>
                        <tr>
                            <td><strong>View Orders &amp; Print Labels / Invoices</strong></td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                        </tr>
                        <tr>
                            <td><strong>Create &amp; Edit Orders</strong></td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-no">&mdash;</td>
                            <td class="mx-no">&mdash;</td>
                        </tr>
                        <tr>
                            <td><strong>Update Order Status &amp; Dispatch / Waybills</strong></td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-no">&mdash;</td>
                        </tr>
                        <tr>
                            <td><strong>Returns (RTO) &amp; Stock Restock</strong></td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                        </tr>
                        <tr>
                            <td><strong>Add / Edit Products &amp; Customers</strong></td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-no">&mdash;</td>
                            <td class="mx-no">&mdash;</td>
                        </tr>
                        <tr>
                            <td><strong>Delete Products &amp; Customers</strong></td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-no">&mdash;</td>
                            <td class="mx-no">&mdash;</td>
                            <td class="mx-no">&mdash;</td>
                        </tr>
                        <tr>
                            <td><strong>Courier API Keys &amp; User Management</strong></td>
                            <td class="mx-yes">&#10003;</td>
                            <td class="mx-no">&mdash;</td>
                            <td class="mx-no">&mdash;</td>
                            <td class="mx-no">&mdash;</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

<!-- User Create / Edit Modal -->
<div id="userFormModal" class="modal hidden">
    <div class="modal-backdrop" id="userModalBackdrop"></div>
    <div class="modal-content" style="max-width:480px;">
        <div class="modal-header" style="padding:18px 22px; border-bottom:1px solid #eef0f4; display:flex; align-items:center; justify-content:space-between;">
            <h3 id="userModalTitle" style="margin:0; font-size:17px; font-weight:700;">Add New User</h3>
            <button type="button" class="icon-btn" id="btnCloseUserModal" style="font-size:20px;">&times;</button>
        </div>
        <form id="userForm" style="padding:20px 22px;">
            <input type="hidden" id="usrId" value="0">

            <div class="form-group" style="margin-bottom:14px;">
                <label for="usrName" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Full Name *</label>
                <input type="text" id="usrName" class="form-control" placeholder="e.g. Nimal Perera" required>
            </div>

            <div class="form-group" style="margin-bottom:14px;">
                <label for="usrEmail" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Email Address *</label>
                <input type="email" id="usrEmail" class="form-control" placeholder="nimal@hetxa.lk" required>
            </div>

            <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div class="form-group">
                    <label for="usrRole" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Role *</label>
                    <select id="usrRole" class="form-control" required>
                        <option value="admin">Admin</option>
                        <option value="operator" selected>Order Operator</option>
                        <option value="packing">Packing Staff</option>
                        <option value="accounts">Accounts</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="usrActive" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Account Status</label>
                    <select id="usrActive" class="form-control">
                        <option value="1">Active</option>
                        <option value="0">Disabled</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label for="usrPassword" id="usrPasswordLabel" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Password *</label>
                <input type="password" id="usrPassword" class="form-control" placeholder="Minimum 6 characters">
                <small id="usrPasswordHint" style="display:block; margin-top:4px; font-size:11.5px; color:#64748b;">Required for new users.</small>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:12px; border-top:1px solid #eef0f4;">
                <button type="button" class="btn btn-secondary" id="btnCancelUserModal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btnSaveUser">Save User</button>
            </div>
        </form>
    </div>
</div>
