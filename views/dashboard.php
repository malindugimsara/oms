            <!-- VIEW 0: Analytics Dashboard -->
            <section id="view-dashboard" class="view active">
                <div class="dash-grid">
                    <!-- Left Column -->
                    <div class="dash-left">
                        <!-- Order Summary -->
                        <div class="card">
                            <div class="card-header">
                                <h3>Order Summary</h3>
                                <select id="dashPeriod" class="input" style="width:140px; padding:5px 9px;">
                                    <option value="all" selected>All Time</option>
                                    <option value="today">Today</option>
                                    <option value="7days">Last 7 Days</option>
                                    <option value="month">This Month</option>
                                </select>
                            </div>
                            <div class="card-body">
                                <div class="kpi-cards-grid" id="orderSummaryCards"></div>
                            </div>
                        </div>

                        <!-- Sales Summary -->
                        <div class="card">
                            <div class="card-header">
                                <h3>Sales Summary</h3>
                                <span class="muted" id="salesPeriodLabel" style="font-size:12px;">All Time</span>
                            </div>
                            <div class="card-body">
                                <div class="kpi-cards-grid" id="salesSummaryCards"></div>
                            </div>
                        </div>

                        <!-- Profit & Financial Health -->
                        <div class="card">
                            <div class="card-header">
                                <h3>Net Profit &amp; Alerts</h3>
                                <div style="display:flex; gap:8px; align-items:center;">
                                    <a href="inventory.php" id="dashLowStockBadge" class="low-stock-alert-pill hidden">0 Low Stock</a>
                                    <a href="cod-reconciliation.php" id="dashCodPendingBadge" class="cod-alert-pill hidden">COD Pending</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="kpi-cards-grid" id="profitSummaryCards"></div>
                            </div>
                        </div>

                        <!-- Trend & Sources -->
                        <div class="dash-sub-grid">
                            <div class="card">
                                <div class="card-header">
                                    <h3>Order vs Sales Orders</h3>
                                    <span class="muted" style="font-size:12px;">Last 14 Days</span>
                                </div>
                                <div class="card-body">
                                    <div class="trend-legend">
                                        <span><i class="dot dot-amber"></i> Orders</span>
                                        <span><i class="dot dot-orange"></i> Sales Orders</span>
                                    </div>
                                    <div id="dashTrendChart"></div>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header"><h3>Orders Based on Sources</h3></div>
                                <div class="card-body" id="dashSourcesList"></div>
                            </div>
                        </div>

                        <!-- Category-wise Sales -->
                        <div class="card">
                            <div class="card-header"><h3>Category-wise Sales</h3></div>
                            <div class="card-body" id="dashCategoryChart"></div>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="dash-right">
                        <div class="card">
                            <div class="card-header"><h3>Top 10 Cities of Sales Order Count</h3></div>
                            <div class="card-body" id="dashTopCities"></div>
                        </div>

                        <div class="card">
                            <div class="card-header"><h3>Courier Company wise Sales Distribution</h3></div>
                            <div class="card-body" id="dashCourierDist"></div>
                        </div>

                        <div class="card">
                            <div class="card-header"><h3>Sales by Payment Method</h3></div>
                            <div class="card-body" id="dashPaymentDist"></div>
                        </div>
                    </div>
                </div>
            </section>
