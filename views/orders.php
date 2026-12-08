            <!-- VIEW 1: Orders Dashboard (Order List) -->
            <section id="view-orders" class="view active">
                <div class="orders-page-wrap">
                    <!-- Top Header with Metrics & Prominent "+ Add New Order" Button -->
                    <div class="order-list-top-header">
                        <div class="order-list-title-col">
                            <div class="breadcrumb-mini">
                                <a href="index.php">Dashboard</a>
                                <span>&rsaquo;</span>
                                <strong>Order List</strong>
                            </div>
                            <div class="title-and-metrics">
                                <h2 class="section-heading" style="margin:0;">Order List</h2>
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
                        <div class="order-list-cta-col">
                            <a href="add-order.php" class="btn btn-add-order-hero" id="btnAddOrderTop">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                <span>Add New Order</span>
                            </a>
                        </div>
                    </div>

                    <!-- Dedicated Filter Bar Card ABOVE the Table (Status + Search + Utility Controls) -->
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

                    <!-- Clean Divided Table Card -->
                    <div class="card orders-table-card">
                        <div class="table-wrap">
                            <table class="data-table orders-table-divided">
                                <thead>
                                    <tr>
                                        <th style="width:136px;">DATE</th>
                                        <th style="width:194px;">ORDER ID</th>
                                        <th>CUSTOMER NAME</th>
                                        <th style="width:160px; text-align:right;">TOTAL (LKR)</th>
                                        <th style="width:174px; text-align:center;">STATUS</th>
                                        <th style="width:124px; text-align:center;">ACTION</th>
                                    </tr>
                                </thead>
                                <tbody id="ordersTableBody">
                                    <tr><td colspan="6" class="text-center muted" style="padding:36px;">Loading orders...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
