<?php
/**
 * View: Operating Expenses Tracker & True Net Profit
 */
?>
<section id="tab-expenses" class="tab-panel active">
    <div class="orders-page-wrap">

        <!-- Top Page Header -->
        <div class="orders-page-header">
            <div class="orders-header-left">
                <h1 class="orders-main-title">Expenses &amp; True Net Profit</h1>
                <p class="orders-sub-title">Log FB/TikTok ads, packaging, return courier charges &amp; salaries to calculate real bottom-line profit.</p>
            </div>
            <div class="orders-header-right">
                <button type="button" class="btn btn-add-order-hero" id="btnOpenExpenseModal">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Record Expense</span>
                </button>
            </div>
        </div>

        <!-- 4 Executive True Profit KPI Cards -->
        <div class="kpi-grid-4">
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">Total Operating Expenses</span>
                    <span class="px-kpi-icon" style="background:#fef2f2; color:#dc2626;">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/><polyline points="17 18 23 18 23 12"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#dc2626;" id="expKpiTotal">Rs. 0.00</div>
                <div class="kpi-clean-sub" id="expKpiCount">0 records in period</div>
            </div>
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">Marketing &amp; Ads Spend</span>
                    <span class="px-kpi-icon px-ic-orange">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#ff5a00;" id="expKpiAds">Rs. 0.00</div>
                <div class="kpi-clean-sub">FB / TikTok / Boost campaigns</div>
            </div>
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">Gross Order Profit</span>
                    <span class="px-kpi-icon px-ic-slate">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#111317;" id="expKpiGross">Rs. 0.00</div>
                <div class="kpi-clean-sub">Selling price &minus; product COGS</div>
            </div>
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">True Net Profit</span>
                    <span class="px-kpi-icon px-ic-green">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#15803d;" id="expKpiTrueNet">Rs. 0.00</div>
                <div class="kpi-clean-sub">Gross profit &minus; operating expenses</div>
            </div>
        </div>

        <!-- Category Breakdown Strip -->
        <div class="card px-surface-card" id="expBreakdownCard">
            <div class="px-card-head">
                <div>
                    <h3>Expense Breakdown by Category</h3>
                    <span class="px-card-sub">Distribution across selected date range</span>
                </div>
            </div>
            <div class="px-card-body">
                <div id="expCategoryChips" class="px-perm-chips-grid">
                    <span class="muted" style="font-size:12.5px;">Loading breakdown...</span>
                </div>
            </div>
        </div>

        <!-- Expenses Table & Filters -->
        <div class="card orders-main-card">
            <div class="orders-filter-bar">
                <div class="filter-group filter-group-search">
                    <label class="filter-mini-label">SEARCH EXPENSES</label>
                    <div class="search-combo-box">
                        <span class="search-input-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
                        <input type="text" id="expSearchInput" placeholder="Search title, reference #, note..." style="padding-left:34px;">
                    </div>
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">CATEGORY</label>
                    <select id="expCategoryFilter" class="filter-clean-select">
                        <option value="">All Categories</option>
                        <option value="marketing_ads">FB / TikTok Ads</option>
                        <option value="packaging">Packaging Material</option>
                        <option value="return_courier">Return Courier Charges</option>
                        <option value="salaries">Staff Salaries</option>
                        <option value="rent_utilities">Rent &amp; Utilities</option>
                        <option value="software_tools">Software &amp; Hosting</option>
                        <option value="other">Other Expenses</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">FROM DATE</label>
                    <input type="date" id="expFromDate" class="filter-clean-select">
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">TO DATE</label>
                    <input type="date" id="expToDate" class="filter-clean-select">
                </div>
                <div class="filter-group" style="margin-left:auto;">
                    <label class="filter-mini-label">&nbsp;</label>
                    <button type="button" class="btn btn-reset-filters" id="btnResetExpFilters">&#8635; Reset</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table orders-modern-table">
                    <thead>
                        <tr>
                            <th style="width:120px;">DATE</th>
                            <th>EXPENSE TITLE &amp; NOTE</th>
                            <th style="width:175px;">CATEGORY</th>
                            <th style="width:130px;">PAYMENT</th>
                            <th style="width:140px; text-align:right;">AMOUNT (LKR)</th>
                            <th style="width:110px; text-align:center;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="expensesTableBody">
                        <tr><td colspan="6" class="empty-cell">Loading expenses...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

<!-- Record / Edit Expense Modal -->
<div id="expenseFormModal" class="modal hidden">
    <div class="modal-backdrop" id="expenseModalBackdrop"></div>
    <div class="modal-content" style="max-width:500px;">
        <div class="modal-header" style="padding:18px 22px; border-bottom:1px solid #f1f3f6; display:flex; align-items:center; justify-content:space-between;">
            <h3 id="expenseModalTitle" style="margin:0; font-size:17px; font-weight:800;">Record Operating Expense</h3>
            <button type="button" class="icon-btn" id="btnCloseExpenseModal" style="font-size:20px;">&times;</button>
        </div>
        <form id="expenseForm" style="padding:20px 22px;">
            <input type="hidden" id="expId" value="0">

            <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div class="form-group">
                    <label for="expDate" class="px-field-label">Expense Date *</label>
                    <input type="date" id="expDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label for="expCategory" class="px-field-label">Category *</label>
                    <select id="expCategory" class="form-control" required>
                        <option value="marketing_ads">FB / TikTok Ads</option>
                        <option value="packaging">Packaging Material</option>
                        <option value="return_courier">Return Courier Charges</option>
                        <option value="salaries">Staff Salaries</option>
                        <option value="rent_utilities">Rent &amp; Utilities</option>
                        <option value="software_tools">Software &amp; Hosting</option>
                        <option value="other">Other Expenses</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:14px;">
                <label for="expTitle" class="px-field-label">Description / Title *</label>
                <input type="text" id="expTitle" class="form-control" placeholder="e.g. Facebook Ads Weekly Billing" required>
            </div>

            <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div class="form-group">
                    <label for="expAmount" class="px-field-label">Amount (LKR) *</label>
                    <input type="number" step="0.01" min="1" id="expAmount" class="form-control" placeholder="e.g. 15000.00" required>
                </div>
                <div class="form-group">
                    <label for="expPayMethod" class="px-field-label">Payment Method</label>
                    <select id="expPayMethod" class="form-control">
                        <option value="card">Card / Online Billing</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cash">Petty Cash</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:14px;">
                <label for="expRef" class="px-field-label">Invoice / Receipt Ref # (Optional)</label>
                <input type="text" id="expRef" class="form-control" placeholder="e.g. META-INV-2026-09">
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label for="expNotes" class="px-field-label">Notes</label>
                <input type="text" id="expNotes" class="form-control" placeholder="Optional campaign or supplier note">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:12px; border-top:1px solid #f1f3f6;">
                <button type="button" class="btn btn-clean-ghost" id="btnCancelExpenseModal">Cancel</button>
                <button type="submit" class="btn btn-add-order-hero" id="btnSaveExpense">Save Expense</button>
            </div>
        </form>
    </div>
</div>
