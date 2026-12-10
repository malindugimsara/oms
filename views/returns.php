            <!-- VIEW 7: Returns (RTO), Restocking & Refund / Exchange Management -->
            <section id="view-returns" class="view active">
                <div class="orders-page-wrap">
                    <!-- Top Header -->
                    <div class="order-list-top-header">
                        <div class="order-list-title-col">
                            <div class="breadcrumb-mini">
                                <a href="index.php">Dashboard</a>
                                <span>&rsaquo;</span>
                                <strong>Returns &amp; RTO</strong>
                            </div>
                            <div class="title-and-metrics">
                                <h2 class="section-heading" style="margin:0;">Returns (RTO) &amp; Stock Inspection</h2>
                                <div class="header-metrics-pills">
                                    <div class="metric-chip">
                                        <span class="metric-label">TOTAL RETURNS</span>
                                        <strong id="retStatTotal">0</strong>
                                    </div>
                                    <div class="metric-chip win">
                                        <span class="metric-label">RESTOCKED (GOOD)</span>
                                        <strong id="retStatGood">0</strong>
                                    </div>
                                    <div class="metric-chip risk">
                                        <span class="metric-label">DAMAGED</span>
                                        <strong id="retStatDamaged">0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="order-list-cta-col">
                            <button type="button" class="btn btn-add-order-hero" id="btnToggleReturnForm">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>
                                <span>Process Return / RTO</span>
                            </button>
                        </div>
                    </div>

                    <!-- Process Return Form Card -->
                    <div id="processReturnCard" class="card order-section-card <?= !empty($_GET['order_id']) ? '' : 'hidden' ?>">
                        <div class="card-header section-card-header">
                            <div class="section-title-wrap">
                                <div class="step-circle">&#8617;</div>
                                <div>
                                    <h3 class="section-heading-text">Inspect Returned Parcel &amp; Restock</h3>
                                    <p class="section-sub-text">Split returned units into Good Stock (auto-restocked) vs Damaged Stock (write-off)</p>
                                </div>
                            </div>
                            <button type="button" class="btn btn-clean-ghost" id="btnCloseReturnForm">Close</button>
                        </div>
                        <div class="card-body section-card-body">
                            <form id="returnProcessForm">
                                <input type="hidden" id="preselectReturnOrderId" value="<?= (int) ($_GET['order_id'] ?? 0) ?>">
                                <div class="sub-group-two-col" style="margin-bottom:16px;">
                                    <div class="sub-group-box">
                                        <div class="sub-group-header">
                                            <span class="sub-group-badge">A</span>
                                            <span class="sub-group-title">Select Order &amp; Resolution</span>
                                        </div>
                                        <div class="sub-group-grid-2">
                                            <div class="form-group">
                                                <label for="retOrderSelect">Order <span class="req">*</span></label>
                                                <select id="retOrderSelect" class="input" required>
                                                    <option value="">Select Order to Return...</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label for="retResolution">Resolution Type <span class="req">*</span></label>
                                                <select id="retResolution" class="input" required>
                                                    <option value="rto_return">RTO Return (Courier Undelivered)</option>
                                                    <option value="refund">Customer Refund</option>
                                                    <option value="exchange">Product Exchange</option>
                                                    <option value="store_credit">Store Credit</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="sub-group-box">
                                        <div class="sub-group-header">
                                            <span class="sub-group-badge">B</span>
                                            <span class="sub-group-title">Reason &amp; Refund</span>
                                        </div>
                                        <div class="sub-group-grid-2">
                                            <div class="form-group">
                                                <label for="retReason">Return Reason <span class="req">*</span></label>
                                                <select id="retReason" class="input" required>
                                                    <option value="Customer Unreachable / No Answer">Customer Unreachable / No Answer</option>
                                                    <option value="Customer Refused Delivery">Customer Refused Delivery</option>
                                                    <option value="Wrong / Incomplete Address">Wrong / Incomplete Address</option>
                                                    <option value="Damaged in Transit">Damaged in Transit</option>
                                                    <option value="Wrong Item / Size Exchange">Wrong Item / Size Exchange</option>
                                                    <option value="Other">Other</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label for="retRefundAmount">Refund Amount (LKR)</label>
                                                <div class="prefix-group">
                                                    <span class="prefix-box">Rs</span>
                                                    <input type="number" id="retRefundAmount" class="input" value="0" min="0" step="0.01" style="text-align:right;">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Item Inspection Split Table -->
                                <div class="sub-group-box sub-group-box-flush" style="margin-bottom:16px;">
                                    <div class="sub-group-header sub-group-header-flush">
                                        <span class="sub-group-badge">C</span>
                                        <span class="sub-group-title">Item Stock Inspection (Good vs Damaged)</span>
                                        <span class="sub-group-hint">Good units automatically return to available stock</span>
                                    </div>
                                    <div class="table-wrap">
                                        <table class="data-table spacious-order-table">
                                            <thead>
                                                <tr>
                                                    <th>Product &amp; SKU</th>
                                                    <th style="width:110px; text-align:center;">Ordered Qty</th>
                                                    <th style="width:160px; text-align:center;">Good Stock (Restock)</th>
                                                    <th style="width:160px; text-align:center;">Damaged (Write-off)</th>
                                                </tr>
                                            </thead>
                                            <tbody id="retItemsInspectBody">
                                                <tr><td colspan="4" class="text-center muted" style="padding:24px;">Select an order above to inspect its items.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div style="display:flex; gap:14px; align-items:flex-end; flex-wrap:wrap;">
                                    <div class="form-group" style="flex:1; min-width:260px;">
                                        <label for="retNotes">Inspection Notes</label>
                                        <input type="text" id="retNotes" class="input" placeholder="Optional parcel condition / exchange notes...">
                                    </div>
                                    <button type="submit" class="btn btn-save-dark" id="btnSubmitReturn">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                        <span>Confirm Return &amp; Update Stock</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Processed Returns History Table -->
                    <div class="card orders-table-card">
                        <div class="table-wrap">
                            <table class="data-table orders-table-divided">
                                <thead>
                                    <tr>
                                        <th style="width:130px;">DATE</th>
                                        <th style="width:165px;">ORDER ID</th>
                                        <th>CUSTOMER &amp; REASON</th>
                                        <th style="width:140px; text-align:center;">RESOLUTION</th>
                                        <th style="width:165px; text-align:center;">STOCK SPLIT</th>
                                        <th style="width:135px; text-align:right;">REFUND (LKR)</th>
                                    </tr>
                                </thead>
                                <tbody id="returnsTableBody">
                                    <tr><td colspan="6" class="text-center muted" style="padding:36px;">Loading returns history...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
