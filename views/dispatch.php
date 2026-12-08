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
                        <div class="order-list-cta-col" style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button type="button" class="btn btn-clean-ghost" id="btnToggleCourierApiBox">
                                &#9881; Courier API Keys
                            </button>
                            <button type="button" class="btn btn-outline-primary" id="btnPrintManifest">
                                &#128424; Print Manifest
                            </button>
                            <button type="button" class="btn btn-add-order-hero" id="btnExportManifestCsv">
                                &#128229; Export Handover CSV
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
                            <button type="button" class="btn btn-primary" id="btnBulkCreateWaybill" style="height:38px; border-radius:9px;">
                                &#9889; Auto-Create Waybills
                            </button>
                            <button type="button" class="btn btn-purple" id="btnBulkMarkDispatched" style="height:38px; border-radius:9px;">
                                &#128666; Mark Dispatched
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
