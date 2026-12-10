<?php
/**
 * View: Inventory Stock Movement Log & Low Stock Alerts
 */
?>
<section id="tab-inventory" class="tab-panel active">
    <div class="orders-page-wrap">

        <!-- Top Page Header -->
        <div class="orders-page-header">
            <div class="orders-header-left">
                <h1 class="orders-main-title">Inventory &amp; Stock Movements</h1>
                <p class="orders-sub-title">Monitor low-stock alerts, record stock purchases/adjustments, and audit full stock movement history.</p>
            </div>
            <div class="orders-header-right">
                <button type="button" class="btn btn-add-order-hero" id="btnOpenStockModal">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Stock Purchase / Adjust</span>
                </button>
            </div>
        </div>

        <!-- 4 Inventory KPI Cards -->
        <div class="kpi-grid-4">
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">Low Stock Alerts</span>
                    <span class="px-kpi-icon px-ic-amber">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#d97706;" id="invKpiLowStock">0</div>
                <div class="kpi-clean-sub">At or below threshold</div>
            </div>
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">Out of Stock</span>
                    <span class="px-kpi-icon" style="background:#fef2f2; color:#dc2626;">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#dc2626;" id="invKpiOutStock">0</div>
                <div class="kpi-clean-sub">Needs immediate restock</div>
            </div>
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">Inventory Cost Value</span>
                    <span class="px-kpi-icon px-ic-slate">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#111317;" id="invKpiCostVal">Rs. 0.00</div>
                <div class="kpi-clean-sub">Total stock &times; cost price</div>
            </div>
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">Potential Retail Value</span>
                    <span class="px-kpi-icon px-ic-green">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#15803d;" id="invKpiRetailVal">Rs. 0.00</div>
                <div class="kpi-clean-sub">Total stock &times; selling price</div>
            </div>
        </div>

        <!-- Low Stock Alerts Panel -->
        <div class="card orders-main-card" id="lowStockCard">
            <div class="px-card-head">
                <div class="px-card-alert-head">
                    <span class="px-card-badge-ic px-ic-amber">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </span>
                    <div>
                        <h3 style="margin:0; font-size:14.5px; font-weight:800; color:#111317;">Low Stock &amp; Out-of-Stock Alerts</h3>
                        <span class="px-card-sub" id="lowStockAlertSubtitle">Checking stock thresholds...</span>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="data-table orders-modern-table">
                    <thead>
                        <tr>
                            <th>PRODUCT</th>
                            <th>SKU</th>
                            <th style="text-align:center;">AVAILABLE</th>
                            <th style="text-align:center;">ALERT LEVEL</th>
                            <th style="text-align:right;">COST / SELLING</th>
                            <th style="text-align:center; width:130px;">QUICK ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="lowStockTableBody">
                        <tr><td colspan="6" class="empty-cell">Loading alerts...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Stock Movement History Card -->
        <div class="card orders-main-card">
            <div class="orders-filter-bar">
                <div class="filter-group filter-group-search">
                    <label class="filter-mini-label">SEARCH MOVEMENTS</label>
                    <div class="search-combo-box">
                        <span class="search-input-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
                        <input type="text" id="invSearchInput" placeholder="Search product, SKU, or note..." style="padding-left:34px;">
                    </div>
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">MOVEMENT TYPE</label>
                    <select id="invTypeFilter" class="filter-clean-select">
                        <option value="">All Movements</option>
                        <option value="purchase">Purchase (Stock In)</option>
                        <option value="sale">Order Sale / Reserve</option>
                        <option value="return_restock">Return Restock</option>
                        <option value="adjustment">Manual Adjustment</option>
                        <option value="damaged_return">Damaged Write-Off</option>
                        <option value="initial">Opening Stock</option>
                    </select>
                </div>
                <div class="filter-group" style="margin-left:auto;">
                    <label class="filter-mini-label">&nbsp;</label>
                    <button type="button" class="btn btn-reset-filters" id="btnResetInvFilters">&#8635; Reset</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table orders-modern-table">
                    <thead>
                        <tr>
                            <th style="width:155px;">DATE &amp; TIME</th>
                            <th>PRODUCT / VARIANT</th>
                            <th style="width:140px;">TYPE</th>
                            <th style="text-align:center; width:100px;">QTY CHANGE</th>
                            <th style="text-align:center; width:110px;">BALANCE</th>
                            <th>NOTE / STAFF</th>
                        </tr>
                    </thead>
                    <tbody id="invMovementsBody">
                        <tr><td colspan="6" class="empty-cell">Loading stock movements...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

<!-- Stock Purchase / Adjustment Modal -->
<div id="stockMoveModal" class="modal hidden">
    <div class="modal-backdrop" id="stockMoveBackdrop"></div>
    <div class="modal-content" style="max-width:480px;">
        <div class="modal-header" style="padding:18px 22px; border-bottom:1px solid #eef0f4; display:flex; align-items:center; justify-content:space-between;">
            <h3 style="margin:0; font-size:17px; font-weight:700;">Record Stock Purchase / Adjustment</h3>
            <button type="button" class="icon-btn" id="btnCloseStockModal" style="font-size:20px;">&times;</button>
        </div>
        <form id="stockMoveForm" style="padding:20px 22px;">
            <div class="form-group" style="margin-bottom:14px;">
                <label for="smProductId" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Product *</label>
                <select id="smProductId" class="form-control" required>
                    <option value="">-- Select Product --</option>
                </select>
            </div>

            <div class="form-group hidden" id="smVariantGroup" style="margin-bottom:14px;">
                <label for="smVariantId" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Variant (Size / Color)</label>
                <select id="smVariantId" class="form-control">
                    <option value="">-- Main Product Stock --</option>
                </select>
            </div>

            <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div class="form-group">
                    <label for="smType" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Movement Type *</label>
                    <select id="smType" class="form-control" required>
                        <option value="purchase">Purchase (Stock In +)</option>
                        <option value="adjustment">Manual Adjustment (+/-)</option>
                        <option value="return_restock">Return Restock (+)</option>
                        <option value="damaged_return">Damaged Write-Off (-)</option>
                    </select>
                </div>
                <div class="form-group" id="smDirGroup" style="display:none;">
                    <label for="smDirection" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Direction</label>
                    <select id="smDirection" class="form-control">
                        <option value="in">Add Stock (+)</option>
                        <option value="out">Deduct Stock (-)</option>
                    </select>
                </div>
            </div>

            <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div class="form-group">
                    <label for="smQty" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Quantity *</label>
                    <input type="number" id="smQty" class="form-control" min="1" value="10" required>
                </div>
                <div class="form-group">
                    <label for="smUnitCost" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Unit Cost (Rs.)</label>
                    <input type="number" step="0.01" min="0" id="smUnitCost" class="form-control" placeholder="Optional">
                </div>
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label for="smNote" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Note / Supplier Reference</label>
                <input type="text" id="smNote" class="form-control" placeholder="e.g. Supplier Invoice #INV-409">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:12px; border-top:1px solid #eef0f4;">
                <button type="button" class="btn btn-secondary" id="btnCancelStockModal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btnSaveStockMove">Save Movement</button>
            </div>
        </form>
    </div>
</div>
