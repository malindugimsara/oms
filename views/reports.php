<?php
/**
 * View: Reports & CSV / Excel / PDF Export Center
 */
?>
<section id="tab-reports" class="tab-panel active">
    <div class="orders-page-wrap">

        <!-- Top Page Header -->
        <div class="orders-page-header">
            <div class="orders-header-left">
                <h1 class="orders-main-title">Reports &amp; Export Center</h1>
                <p class="orders-sub-title">Filter Sales, Profit &amp; Loss, Courier COD Settlements, and Product Velocity — download CSV/Excel or Print PDF.</p>
            </div>
            <div class="orders-header-right">
                <button type="button" class="btn btn-outline-primary" id="btnPrintReportPdf">&#128424; Print / Save PDF</button>
                <button type="button" class="btn btn-add-order-hero" id="btnExportReportCsv">&#128229; Export Excel / CSV</button>
            </div>
        </div>

        <!-- Report Type Sub-Tabs -->
        <div class="subtab-bar" style="margin-bottom:4px; flex-wrap:wrap;">
            <button type="button" class="subtab-btn active" data-reptype="sales">Sales Report</button>
            <button type="button" class="subtab-btn" data-reptype="profit_loss">Profit &amp; Loss Report</button>
            <button type="button" class="subtab-btn" data-reptype="cod_settlement">Courier COD Settlement</button>
            <button type="button" class="subtab-btn" data-reptype="product_velocity">Top &amp; Slow Products</button>
        </div>

        <!-- Report Filters Card -->
        <div class="card orders-main-card">
            <div class="orders-filter-bar">
                <div class="filter-group">
                    <label class="filter-mini-label">QUICK RANGE</label>
                    <select id="repQuickRange" class="filter-clean-select">
                        <option value="all" selected>All Time</option>
                        <option value="today">Today</option>
                        <option value="7days">Last 7 Days</option>
                        <option value="month">This Month</option>
                        <option value="30days">Last 30 Days</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">FROM DATE</label>
                    <input type="date" id="repFromDate" class="filter-clean-select">
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">TO DATE</label>
                    <input type="date" id="repToDate" class="filter-clean-select">
                </div>
                <div class="filter-group" id="repCourierGroup">
                    <label class="filter-mini-label">COURIER</label>
                    <select id="repCourierFilter" class="filter-clean-select">
                        <option value="">All Couriers</option>
                    </select>
                </div>
                <div class="filter-group" id="repStatusGroup">
                    <label class="filter-mini-label">STATUS</label>
                    <select id="repStatusFilter" class="filter-clean-select">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="packing">Packing</option>
                        <option value="ready_to_dispatch">Ready Dispatch</option>
                        <option value="dispatched">Dispatched</option>
                        <option value="delivered">Delivered</option>
                        <option value="returned">Returned</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="filter-group" style="margin-left:auto; min-width:auto;">
                    <label class="filter-mini-label">&nbsp;</label>
                    <button type="button" class="btn btn-primary" id="btnRunReport" style="height:38px;">Generate Report</button>
                </div>
            </div>

            <!-- Print-Only Branded Report Header -->
            <div class="print-only-report-head">
                <strong><?= htmlspecialchars($companySettings['name'] ?? 'Hetxa OMS') ?> — <span id="printReportTitle">Sales Report</span></strong>
                <span id="printReportRange">Generated on <?= date('Y-m-d H:i') ?></span>
            </div>

            <!-- 4 Dynamic Report KPI Cards -->
            <div class="kpi-grid-4" id="reportKpiGrid" style="padding:16px 18px; border-bottom:1px solid var(--border); background:#faf9f6;"></div>

            <!-- Dynamic Report Data Table -->
            <div class="table-responsive">
                <table class="data-table orders-modern-table" id="reportTable">
                    <thead id="reportTableHead"></thead>
                    <tbody id="reportTableBody">
                        <tr><td colspan="8" class="empty-cell">Loading report...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>
