<?php
/**
 * View: Warehouse Barcode Scanner Quick-Pack & Dispatch Mode
 */
?>
<section id="tab-scan-pack" class="tab-panel active">
    <div class="orders-page-wrap">

        <!-- Top Page Header -->
        <div class="orders-page-header">
            <div class="orders-header-left">
                <h1 class="orders-main-title">Barcode Scan &amp; Quick-Pack</h1>
                <p class="orders-sub-title">Scan any Order # or Waybill barcode with a USB/Bluetooth scanner to verify contents and update status instantly.</p>
            </div>
            <div class="orders-header-right">
                <div class="header-metrics-pills">
                    <div class="metric-chip win">
                        <span class="metric-label">SCANNED</span>
                        <strong id="scanStatSuccess">0</strong>
                    </div>
                    <div class="metric-chip risk">
                        <span class="metric-label">ALERTS</span>
                        <strong id="scanStatAlerts">0</strong>
                    </div>
                </div>
                <button type="button" class="btn btn-clean-ghost" id="btnToggleScanSound" title="Toggle scanner audio chime">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>
                    <span id="scanSoundLabel">Sound: ON</span>
                </button>
            </div>
        </div>

        <!-- Target Scan Mode Selector + Options -->
        <div class="px-scan-mode-bar">
            <div class="subtab-bar" id="scanModeTabs">
                <button type="button" class="subtab-btn active" data-scanmode="packing">Pack Order (Packing)</button>
                <button type="button" class="subtab-btn" data-scanmode="ready_to_dispatch">Ready to Dispatch</button>
                <button type="button" class="subtab-btn" data-scanmode="dispatched">Mark Dispatched</button>
                <button type="button" class="subtab-btn" data-scanmode="verify">Verify Only</button>
            </div>

            <div class="px-scan-toggles">
                <label class="px-scan-check">
                    <input type="checkbox" id="scanKeepFocus" checked>
                    <span>Keep Scanner Focus Locked</span>
                </label>
                <label class="px-scan-check">
                    <input type="checkbox" id="scanAutoPrint">
                    <span>Auto-Open 4&times;6 Label</span>
                </label>
            </div>
        </div>

        <!-- Big High-Contrast Scanner Input Card -->
        <div class="card px-surface-card px-scanner-hero-card">
            <form id="scanPackForm" class="px-scanner-form" autocomplete="off">
                <div class="px-scanner-icon-badge" id="scanReadyIcon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" y1="8" x2="7" y2="16"/><line x1="11" y1="8" x2="11" y2="16"/><line x1="15" y1="8" x2="15" y2="16"/><line x1="17" y1="8" x2="17" y2="16"/></svg>
                </div>
                <input
                    type="text"
                    id="scanBarcodeInput"
                    class="px-scanner-input"
                    placeholder="Scan Waybill / Order Barcode here (or type ORD-... and press Enter)..."
                    autofocus
                >
                <button type="submit" class="btn btn-add-order-hero px-scanner-submit" id="btnScanSubmit">
                    Scan &amp; Update
                </button>
            </form>
            <div class="px-scanner-hint-row">
                <span class="px-scan-live-dot"></span>
                <span id="scanStatusHint">Scanner Ready &mdash; Next scan will mark order as <strong>Packing</strong></span>
            </div>
        </div>

        <!-- 2-Column Warehouse Cockpit -->
        <div class="px-scan-grid">
            <!-- Left: Live Scanned Parcel Verification Card -->
            <div class="card px-surface-card" id="scanResultCard">
                <div class="px-card-head">
                    <div>
                        <h3>Last Scanned Parcel</h3>
                        <span class="px-card-sub">Verify items, variant &amp; COD amount before sealing</span>
                    </div>
                    <div id="scanCardQuickActions" style="display:flex; gap:6px;"></div>
                </div>
                <div class="px-card-body" id="scanResultBody">
                    <div class="px-scan-empty-state">
                        <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.6"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="8" y1="8" x2="8" y2="16"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="16" y1="8" x2="16" y2="16"/></svg>
                        <strong>Ready to Scan</strong>
                        <span>Point your USB/Bluetooth barcode scanner at any 4&times;6 thermal label or waybill, or type an Order ID above.</span>
                    </div>
                </div>
            </div>

            <!-- Right: Session Scan Log + 1-Click Batch Print Scanned -->
            <div class="card px-surface-card">
                <div class="px-card-head">
                    <div>
                        <h3>Session Scan Log</h3>
                        <span class="px-card-sub" id="scanLogSub">0 parcels scanned this session</span>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm hidden" id="btnBatchPrintScanned">
                        Batch Print Labels
                    </button>
                </div>
                <div class="px-card-body" style="padding:10px 14px;">
                    <div id="scanSessionLog" class="px-scan-log-list">
                        <div class="muted" style="text-align:center; padding:28px 12px; font-size:12.5px;">
                            Scanned parcels will appear here for quick audit &amp; batch printing.
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>
