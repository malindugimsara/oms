<?php
/**
 * View: Payments & COD Reconciliation (COD Settlement Tracking + Payment Ledger & Bank Slips)
 */
?>
<section id="tab-cod-reconciliation" class="tab-panel active">
    <div class="orders-page-wrap">

        <!-- Top Page Header -->
        <div class="orders-page-header">
            <div class="orders-header-left">
                <h1 class="orders-main-title">Payments &amp; COD Reconciliation</h1>
                <p class="orders-sub-title">Track courier COD settlements (Pending &rarr; Received &rarr; Settled) and record advance payments with bank slips.</p>
            </div>
            <div class="orders-header-right">
                <button type="button" class="btn btn-add-order-hero" id="btnOpenRecordPayment">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Record Payment / Slip</span>
                </button>
            </div>
        </div>

        <!-- 4 Executive Finance KPI Cards -->
        <div class="kpi-grid-4">
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">COD Pending (Courier)</span>
                    <span class="px-kpi-icon px-ic-amber">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#d97706;" id="codKpiPendingAmt">Rs. 0.00</div>
                <div class="kpi-clean-sub" id="codKpiPendingCnt">0 orders</div>
            </div>
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">COD Received</span>
                    <span class="px-kpi-icon px-ic-orange">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#ff5a00;" id="codKpiReceivedAmt">Rs. 0.00</div>
                <div class="kpi-clean-sub" id="codKpiReceivedCnt">0 orders</div>
            </div>
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">COD Settled to Bank</span>
                    <span class="px-kpi-icon px-ic-green">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#15803d;" id="codKpiSettledAmt">Rs. 0.00</div>
                <div class="kpi-clean-sub" id="codKpiSettledCnt">0 orders</div>
            </div>
            <div class="kpi-card-clean">
                <div class="px-kpi-top">
                    <span class="kpi-clean-label">Ledger / Advance Collected</span>
                    <span class="px-kpi-icon px-ic-slate">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </span>
                </div>
                <div class="kpi-clean-val" style="color:#111317;" id="codKpiLedgerAmt">Rs. 0.00</div>
                <div class="kpi-clean-sub" id="codKpiLedgerCnt">0 payments</div>
            </div>
        </div>

        <!-- Sub-Tab Switcher -->
        <div class="subtab-bar">
            <button type="button" class="subtab-btn active" data-codtab="settlement">COD Settlement Tracking</button>
            <button type="button" class="subtab-btn" data-codtab="ledger">Payment Ledger &amp; Bank Slips</button>
        </div>

        <!-- PANEL 1: COD Settlement Reconciliation -->
        <div id="codPanelSettlement" class="card orders-main-card">
            <div class="orders-filter-bar">
                <div class="filter-group filter-group-search">
                    <label class="filter-mini-label">SEARCH COD ORDERS</label>
                    <div class="search-combo-box">
                        <span class="search-input-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
                        <input type="text" id="codSearchInput" placeholder="Order #, tracking #, bank ref, customer..." style="padding-left:34px;">
                    </div>
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">COURIER</label>
                    <select id="codCourierFilter" class="filter-clean-select">
                        <option value="">All Couriers</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="filter-mini-label">SETTLEMENT STATUS</label>
                    <select id="codStatusFilter" class="filter-clean-select">
                        <option value="">All COD Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="received">Received</option>
                        <option value="settled">Settled to Bank</option>
                    </select>
                </div>
                <div class="filter-group" style="margin-left:auto;">
                    <label class="filter-mini-label">&nbsp;</label>
                    <button type="button" class="btn btn-reset-filters" id="btnResetCodFilters">&#8635; Reset</button>
                </div>
            </div>

            <!-- Bulk Reconcile Action Strip -->
            <div class="bulk-reconcile-strip">
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <strong style="font-size:12.5px; color:#334155;">Bulk Reconcile Selected:</strong>
                    <input type="text" id="codBulkRef" class="form-control" placeholder="Bank Deposit / Settlement Ref #" style="width:230px; height:34px; font-size:12.5px;">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnBulkCodReceived">Mark Received</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btnBulkCodSettled">Mark Settled to Bank</button>
                </div>
                <span class="muted" style="font-size:12px;" id="codSelectedCount">0 selected</span>
            </div>

            <div class="table-responsive">
                <table class="data-table orders-modern-table">
                    <thead>
                        <tr>
                            <th style="width:36px; text-align:center;"><input type="checkbox" id="codSelectAll"></th>
                            <th>ORDER &amp; TRACKING</th>
                            <th>CUSTOMER</th>
                            <th>COURIER</th>
                            <th style="text-align:right;">COD AMOUNT</th>
                            <th style="text-align:center;">COD STATUS</th>
                            <th>SETTLEMENT REF / DATE</th>
                            <th style="text-align:center; width:165px;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="codTableBody">
                        <tr><td colspan="8" class="empty-cell">Loading COD orders...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PANEL 2: Payment Ledger & Bank Slips -->
        <div id="codPanelLedger" class="card orders-main-card hidden">
            <div class="orders-filter-bar">
                <div class="filter-group filter-group-search">
                    <label class="filter-mini-label">SEARCH PAYMENTS</label>
                    <div class="search-combo-box">
                        <span class="search-input-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
                        <input type="text" id="ledgerSearchInput" placeholder="Order #, customer, reference #..." style="padding-left:34px;">
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table orders-modern-table">
                    <thead>
                        <tr>
                            <th>DATE</th>
                            <th>ORDER &amp; CUSTOMER</th>
                            <th>TYPE / METHOD</th>
                            <th>REFERENCE #</th>
                            <th style="text-align:right;">AMOUNT</th>
                            <th style="text-align:center;">BANK SLIP</th>
                            <th style="text-align:center; width:90px;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="ledgerTableBody">
                        <tr><td colspan="7" class="empty-cell">Loading payment ledger...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

<!-- Record Payment & Bank Slip Upload Modal -->
<div id="paymentFormModal" class="modal hidden">
    <div class="modal-backdrop" id="paymentModalBackdrop"></div>
    <div class="modal-content" style="max-width:500px;">
        <div class="modal-header" style="padding:18px 22px; border-bottom:1px solid #eef0f4; display:flex; align-items:center; justify-content:space-between;">
            <h3 style="margin:0; font-size:17px; font-weight:700;">Record Payment / Upload Bank Slip</h3>
            <button type="button" class="icon-btn" id="btnClosePaymentModal" style="font-size:20px;">&times;</button>
        </div>
        <form id="paymentLedgerForm" enctype="multipart/form-data" style="padding:20px 22px;">
            <div class="form-group" style="margin-bottom:14px;">
                <label for="payOrderId" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Select Order *</label>
                <select id="payOrderId" name="order_id" class="form-control" required>
                    <option value="">-- Choose Order --</option>
                </select>
            </div>

            <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div class="form-group">
                    <label for="payAmount" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Amount (Rs.) *</label>
                    <input type="number" step="0.01" min="1" id="payAmount" name="amount" class="form-control" placeholder="e.g. 2500.00" required>
                </div>
                <div class="form-group">
                    <label for="payType" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Payment Type</label>
                    <select id="payType" name="payment_type" class="form-control">
                        <option value="advance">Advance Payment</option>
                        <option value="partial">Partial Payment</option>
                        <option value="full">Full Payment</option>
                        <option value="cod_settlement">COD Settlement</option>
                    </select>
                </div>
            </div>

            <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div class="form-group">
                    <label for="payMethod" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Payment Method</label>
                    <select id="payMethod" name="payment_method" class="form-control">
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="online">Online / PayHere</option>
                        <option value="cod">COD</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="payRef" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Bank Ref / Receipt #</label>
                    <input type="text" id="payRef" name="reference_no" class="form-control" placeholder="e.g. BOC-882910">
                </div>
            </div>

            <div class="form-group" style="margin-bottom:14px;">
                <label for="paySlipFile" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Bank Transfer Slip (JPG / PNG / PDF, max 5MB)</label>
                <input type="file" id="paySlipFile" name="slip_file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf" style="padding:7px;">
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label for="payNotes" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Notes</label>
                <input type="text" id="payNotes" name="notes" class="form-control" placeholder="Optional remarks (e.g. Received via WhatsApp)">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:12px; border-top:1px solid #eef0f4;">
                <button type="button" class="btn btn-secondary" id="btnCancelPaymentModal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btnSavePayment">Save Payment</button>
            </div>
        </form>
    </div>
</div>
