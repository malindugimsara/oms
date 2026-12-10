            <!-- VIEW 1: Orders Workspace (Table + Kanban Board + Split-Pane Inspector) -->
            <section id="view-orders" class="view active">
                <div class="orders-page-wrap">
                    <!-- Top Header with Metrics, View Toggle & "+ Add New Order" Button -->
                    <div class="order-list-top-header">
                        <div class="order-list-title-col">
                            <div class="breadcrumb-mini">
                                <a href="index.php">Dashboard</a>
                                <span>&rsaquo;</span>
                                <strong>Orders Workspace</strong>
                            </div>
                            <div class="title-and-metrics">
                                <h2 class="section-heading" style="margin:0;">Orders</h2>
                                <div class="header-metrics-pills">
                                    <div class="metric-chip">
                                        <span class="metric-label">TOTAL ORDERS</span>
                                        <strong id="statTotal">0</strong>
                                    </div>
                                    <div class="metric-chip win">
                                        <span class="metric-label">WIN ORDERS</span>
                                        <strong id="statWin">0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="order-list-cta-col" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                            <div class="view-mode-switch" role="group" aria-label="Orders View Mode">
                                <button type="button" class="view-mode-btn active" id="btnOrdersTableView" title="Table View">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                                    <span>Table</span>
                                </button>
                                <button type="button" class="view-mode-btn" id="btnOrdersKanbanView" title="Kanban Pipeline Board">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="5" height="18" rx="1"/><rect x="10" y="3" width="5" height="12" rx="1"/><rect x="17" y="3" width="4" height="15" rx="1"/></svg>
                                    <span>Kanban Board</span>
                                </button>
                            </div>
                            <a href="add-order.php" class="btn btn-add-order-hero" id="btnAddOrderTop">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                <span>Add New Order</span>
                            </a>
                        </div>
                    </div>

                    <!-- Dedicated Filter Bar Card ABOVE the Workspace -->
                    <div class="orders-filter-bar-card">
                        <div class="filter-bar-left">
                            <div class="filter-field-group search-group">
                                <label class="filter-mini-label" for="filterSearch">Search Orders</label>
                                <div class="search-wrap search-wrap-clean">
                                    <select id="orderFilterBy" class="search-select">
                                        <option value="all" selected>All Fields</option>
                                        <option value="order_number">Order ID</option>
                                        <option value="name">Customer Name</option>
                                        <option value="phone">Phone</option>
                                    </select>
                                    <div class="search-input-box">
                                        <svg class="search-icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                        <input type="text" id="filterSearch" class="search-input" placeholder="Search order ID, name, phone or city...">
                                    </div>
                                </div>
                            </div>

                            <div class="filter-field-group status-group">
                                <label class="filter-mini-label" for="filterStatus">Order Status</label>
                                <select id="filterStatus" class="input filter-select-clean">
                                    <option value="">All Statuses</option>
                                    <option value="pending">Pending</option>
                                    <option value="confirmed">Confirmed</option>
                                    <option value="packing">Packing</option>
                                    <option value="ready_to_dispatch">Ready to Dispatch</option>
                                    <option value="dispatched">Dispatched</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="returned">Returned</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <input type="hidden" id="filterChannel" value="">
                        </div>

                        <div class="filter-bar-right">
                            <button type="button" class="btn btn-outline-primary" id="btnOrdersBatchLabels" title="Batch print 4x6 thermal labels for selected (or all visible) orders">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                <span id="btnOrdersBatchLabelsTxt">Batch Labels</span>
                            </button>
                            <button type="button" class="btn btn-clean-ghost" id="btnOrdersBatchInvoices" title="Batch print A4/PDF invoices for selected (or all visible) orders">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                <span id="btnOrdersBatchInvoicesTxt">Batch Invoices</span>
                            </button>
                            <button type="button" class="btn btn-reset-filters" id="btnResetOrderFilters" title="Reset all filters">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M3 3v5h5"></path></svg>
                                <span>Reset</span>
                            </button>

                            <div class="filter-field-group pagesize-group">
                                <label class="filter-mini-label" for="orderPageSize">Show</label>
                                <select id="orderPageSize" class="input filter-select-clean" style="width:82px;">
                                    <option value="10" selected>10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Master-Detail Workspace Grid (List/Kanban on Left + Split-Pane Inspector on Right) -->
                    <div class="orders-workspace-grid" id="ordersWorkspaceGrid">
                        <div id="ordersListPane">
                            <!-- Table View -->
                            <div class="card orders-table-card" id="ordersTableCard">
                                <div class="px-batch-bar hidden" id="ordersBatchBar">
                                    <div class="px-batch-bar-left">
                                        <span class="px-batch-count" id="ordersSelectedCountBadge">0 selected</span>
                                        <span class="muted" style="font-size:12px;">Ready for 1-click batch thermal print</span>
                                    </div>
                                    <div class="px-batch-bar-actions">
                                        <button type="button" class="btn btn-add-order-hero btn-sm" id="btnOrdersBarLabels" style="height:32px;">Print 4&times;6 Labels</button>
                                        <button type="button" class="btn btn-save-dark btn-sm" id="btnOrdersBarInvoices" style="height:32px;">Print Invoices (PDF)</button>
                                        <button type="button" class="btn btn-clean-ghost btn-sm" id="btnOrdersClearSel" style="height:32px;">Clear</button>
                                    </div>
                                </div>
                                <div class="table-wrap">
                                    <table class="data-table orders-table-divided">
                                        <thead>
                                            <tr>
                                                <th style="width:40px; text-align:center;"><input type="checkbox" id="selectAllOrders" title="Select all visible orders"></th>
                                                <th style="width:130px;">DATE</th>
                                                <th style="width:190px;">ORDER ID</th>
                                                <th>CUSTOMER NAME</th>
                                                <th style="width:155px; text-align:right;">TOTAL (LKR)</th>
                                                <th style="width:170px; text-align:center;">STATUS</th>
                                                <th style="width:124px; text-align:center;">ACTION</th>
                                            </tr>
                                        </thead>
                                        <tbody id="ordersTableBody">
                                            <tr><td colspan="7" style="padding:18px;"><div class="skeleton-line"></div></td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Kanban Pipeline Board -->
                            <div id="ordersKanbanBoard" class="kanban-board hidden"></div>
                        </div>

                        <!-- Right Split-Pane Order Inspector -->
                        <aside class="split-inspector-pane hidden" id="orderSplitInspector">
                            <div class="split-inspector-head">
                                <div>
                                    <div style="font-size:11px; font-weight:800; color:#ff5a00; letter-spacing:0.06em;">LIVE INSPECTOR</div>
                                    <strong id="inspectorOrderNum" style="font-family:var(--font-mono); font-size:15px;">#OMS-...</strong>
                                </div>
                                <div style="display:flex; gap:6px;">
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnExpandOrderModal" title="Open Full Modal View">Expand</button>
                                    <button type="button" class="icon-btn" id="btnCloseSplitInspector" title="Close Inspector" style="font-size:18px;">&times;</button>
                                </div>
                            </div>
                            <div class="split-inspector-body" id="splitInspectorBody">
                                <div class="skeleton-line" style="margin-bottom:10px;"></div>
                                <div class="skeleton-line" style="width:75%;"></div>
                            </div>
                            <div class="split-inspector-foot" id="splitInspectorFoot"></div>
                        </aside>
                    </div>
                </div>
            </section>
