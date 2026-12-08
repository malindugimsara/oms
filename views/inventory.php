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
                    <span>+</span> Stock Purchase / Adjust
                </button>
            </div>
        </div>

        <!-- 4 Inventory KPI Cards -->
        <div class="kpi-grid-4" style="margin-bottom:18px;">
            <div class="kpi-card-clean">
                <div class="kpi-clean-label">LOW STOCK ALERTS</div>
                <div class="kpi-clean-val" style="color:#d97706;" id="invKpiLowStock">0</div>
                <div class="kpi-clean-sub">At or below threshold</div>
            </div>
            <div class="kpi-card-clean">
                <div class="kpi-clean-label">OUT OF STOCK</div>
                <div class="kpi-clean-val" style="color:#dc2626;" id="invKpiOutStock">0</div>
                <div class="kpi-clean-sub">Needs immediate restock</div>
            </div>
            <div class="kpi-card-clean">
                <div class="kpi-clean-label">INVENTORY COST VALUE</div>
                <div class="kpi-clean-val" style="color:#111317;" id="invKpiCostVal">Rs. 0.00</div>
                <div class="kpi-clean-sub">Total stock &times; cost price</div>
            </div>
            <div class="kpi-card-clean">
                <div class="kpi-clean-label">POTENTIAL RETAIL VALUE</div>
                <div class="kpi-clean-val" style="color:#16a34a;" id="invKpiRetailVal">Rs. 0.00</div>
                <div class="kpi-clean-sub">Total stock &times; selling price</div>
            </div>
        </div>

        <!-- Low Stock Alerts Panel -->
        <div class="card orders-main-card" id="lowStockCard" style="margin-bottom:18px;">
            <div class="card-header" style="padding:14px 20px; border-bottom:1px solid #eef0f4; display:flex; align-items:center; justify-content:space-between;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:16px;">&#9888;</span>
                    <h2 style="margin:0; font-size:15px; font-weight:700; color:#b45309;">Low Stock &amp; Out-of-Stock Alerts</h2>
                </div>
                <span class="muted" style="font-size:12px;" id="lowStockAlertSubtitle">Checking stock thresholds...</span>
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
                        <span class="search-input-icon">&#128269;</span>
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
