            <!-- VIEW 6: Dispatch Manifest, Courier API & Bulk CSV Export -->
            <section id="view-dispatch" class="view active">
                <div class="orders-page-wrap">
                    <!-- Top Header -->
                    <div class="order-list-top-header">
                        <div class="order-list-title-col">
                            <div class="breadcrumb-mini">
                                <a href="index.php">Dashboard</a>
                                <span>&rsaquo;</span>
                                <strong>Dispatch &amp; Courier Hub</strong>
                            </div>
                            <div class="title-and-metrics">
                                <h2 class="section-heading" style="margin:0;">Dispatch &amp; Courier Manifest</h2>
                                <div class="header-metrics-pills">
                                    <div class="metric-chip">
                                        <span class="metric-label">READY / QUEUED</span>
                                        <strong id="dispStatReady">0</strong>
                                    </div>
                                    <div class="metric-chip win">
                                        <span class="metric-label">WITH WAYBILL</span>
                                        <strong id="dispStatTracked">0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="order-list-cta-col">
                            <button type="button" class="btn btn-clean-ghost" id="btnToggleCourierApiBox">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09c-.66 0-1.25.4-1.51 1z"/></svg>
                                <span>Courier API Keys</span>
                            </button>
                            <button type="button" class="btn btn-outline-primary" id="btnPrintManifest">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                <span>Print Manifest</span>
                            </button>
                            <button type="button" class="btn btn-add-order-hero" id="btnExportManifestCsv">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                <span>Export Handover CSV</span>
                            </button>
                        </div>
                    </div>

                    <!-- Collapsible Courier API Credentials Panel -->
                    <div id="courierApiPanel" class="card order-section-card hidden">
                        <div class="card-header section-card-header">
                            <div class="section-title-wrap">
                                <div class="step-circle">&#9881;</div>
                                <div>
                                    <h3 class="section-heading-text">Courier API Integration Settings (Koombiyo / Domex / PromptX)</h3>
                                    <p class="section-sub-text">Leave blank to use Sandbox Mode for instant waybill testing, or enter live API URL &amp; Key.</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body section-card-body">
                            <div id="courierApiList" class="courier-api-grid">
                                <div class="muted">Loading courier configurations...</div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter & Bulk Dispatch Bar -->
                    <div class="orders-filter-bar-card">
                        <div class="filter-bar-left">
                            <div class="filter-field-group status-group">
                                <label class="filter-mini-label" for="dispFilterCourier">Courier Partner</label>
                                <select id="dispFilterCourier" class="input filter-select-clean">
                                    <option value="">All Couriers</option>
                                </select>
                            </div>
                            <div class="filter-field-group status-group">
                                <label class="filter-mini-label" for="dispFilterStatus">Order Status</label>
                                <select id="dispFilterStatus" class="input filter-select-clean">
                                    <option value="">Ready &amp; Active (All)</option>
                                    <option value="confirmed">Confirmed</option>
                                    <option value="packing">Packing</option>
                                    <option value="ready_to_dispatch">Ready to Dispatch</option>
                                    <option value="dispatched">Dispatched</option>
                                </select>
                            </div>
                            <div class="filter-field-group status-group">
                                <label class="filter-mini-label" for="dispCsvFormat">CSV Export Format</label>
                                <select id="dispCsvFormat" class="input filter-select-clean">
                                    <option value="koombiyo">Koombiyo Bulk CSV</option>
                                    <option value="domex">Domex Bulk CSV</option>
                                    <option value="promptx">PromptX Bulk CSV</option>
                                    <option value="standard">Standard Manifest CSV</option>
                                </select>
                            </div>
                        </div>

                        <div class="filter-bar-right">
                            <button type="button" class="btn btn-outline-primary" id="btnBulkPrintLabels" style="height:38px;" title="Batch print 4x6 labels for selected (or all visible) dispatch orders">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                <span>4&times;6 Labels</span>
                            </button>
                            <button type="button" class="btn btn-clean-ghost" id="btnBulkPrintInvoices" style="height:38px;" title="Batch print invoices for selected (or all visible) dispatch orders">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                <span>Invoices</span>
                            </button>
                            <button type="button" class="btn btn-primary" id="btnBulkCreateWaybill" style="height:38px; border-radius:11px; display:inline-flex; align-items:center; gap:6px;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                                <span>Auto-Create Waybills</span>
                            </button>
                            <button type="button" class="btn btn-purple" id="btnBulkMarkDispatched" style="height:38px; border-radius:11px; display:inline-flex; align-items:center; gap:6px;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                <span>Mark Dispatched</span>
                            </button>
                        </div>
                    </div>

                    <!-- Dispatch Table -->
                    <div class="card orders-table-card">
                        <div class="table-wrap">
                            <table class="data-table orders-table-divided">
                                <thead>
                                    <tr>
                                        <th style="width:44px; text-align:center;"><input type="checkbox" id="selectAllDispatch"></th>
                                        <th style="width:165px;">ORDER ID</th>
                                        <th>CUSTOMER &amp; CITY</th>
                                        <th style="width:165px;">COURIER</th>
                                        <th style="width:190px;">WAYBILL / TRACKING</th>
                                        <th style="width:120px; text-align:right;">COD (LKR)</th>
                                        <th style="width:130px; text-align:center;">STATUS</th>
                                        <th style="width:145px; text-align:center;">ACTION</th>
                                    </tr>
                                </thead>
                                <tbody id="dispatchTableBody">
                                    <tr><td colspan="8" class="text-center muted" style="padding:36px;">Loading dispatch queue...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
