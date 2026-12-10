            <!-- VIEW 0: Clean Executive Operations Dashboard -->
            <section id="view-dashboard" class="view active">
                <div class="px-dash-wrap">

                    <!-- Compact Period Toolbar -->
                    <div class="px-dash-toolbar">
                        <div>
                            <h2 class="px-dash-heading">Business Overview</h2>
                            <p class="px-dash-sub">Real-time sales, profit margin, fulfillment &amp; courier COD health</p>
                        </div>
                        <div class="px-dash-controls">
                            <div class="px-period-pills" id="dashPeriodPills" role="group" aria-label="Dashboard Period">
                                <button type="button" class="px-period-btn active" data-period="all">All Time</button>
                                <button type="button" class="px-period-btn" data-period="today">Today</button>
                                <button type="button" class="px-period-btn" data-period="7days">7 Days</button>
                                <button type="button" class="px-period-btn" data-period="month">This Month</button>
                            </div>
                            <input type="hidden" id="dashPeriod" value="all">
                            <?php if (hasPermission('view_reports')): ?>
                            <a href="reports.php" class="px-dash-link-btn">Reports &rarr;</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ROW 1: 4 Essential Executive KPI Cards -->
                    <div class="px-kpi-row">
                        <!-- 1. Total Revenue -->
                        <div class="px-kpi-card">
                            <div class="px-kpi-top">
                                <span class="px-kpi-title">Total Revenue</span>
                                <span class="px-kpi-icon px-ic-orange">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                                </span>
                            </div>
                            <div class="px-kpi-num" id="kpiTotalRevenue">Rs. 0.00</div>
                            <div class="px-kpi-foot">
                                <span class="px-kpi-pill px-pill-neutral" id="kpiConvertedOrders">0 orders</span>
                                <span class="px-kpi-note" id="kpiDeliveredRate">0% delivered</span>
                            </div>
                        </div>

                        <!-- 2. Net Profit -->
                        <div class="px-kpi-card">
                            <div class="px-kpi-top">
                                <span class="px-kpi-title">Net Profit</span>
                                <span class="px-kpi-icon px-ic-green">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                                </span>
                            </div>
                            <div class="px-kpi-num" id="kpiNetProfit">Rs. 0.00</div>
                            <div class="px-kpi-foot">
                                <span class="px-kpi-pill px-pill-green" id="kpiProfitMargin">0% margin</span>
                                <span class="px-kpi-note" id="kpiCogsNote">COGS: Rs. 0</span>
                            </div>
                        </div>

                        <!-- 3. Pending & Active Orders -->
                        <div class="px-kpi-card">
                            <div class="px-kpi-top">
                                <span class="px-kpi-title">Active Queue</span>
                                <span class="px-kpi-icon px-ic-slate">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                                </span>
                            </div>
                            <div class="px-kpi-num" id="kpiActiveCount">0</div>
                            <div class="px-kpi-foot">
                                <a href="orders.php?status=pending" class="px-kpi-pill px-pill-amber" id="kpiPendingPill">0 pending</a>
                                <span class="px-kpi-note" id="kpiInProgressNote">0 in progress</span>
                            </div>
                        </div>

                        <!-- 4. Pending COD & Stock Health -->
                        <div class="px-kpi-card">
                            <div class="px-kpi-top">
                                <span class="px-kpi-title">COD Pending</span>
                                <span class="px-kpi-icon px-ic-amber">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                                </span>
                            </div>
                            <div class="px-kpi-num" id="kpiCodPending">Rs. 0.00</div>
                            <div class="px-kpi-foot">
                                <a href="inventory.php" class="px-kpi-pill px-pill-red hidden" id="dashLowStockBadge">0 Low Stock</a>
                                <a href="cod-reconciliation.php" class="px-kpi-pill px-pill-orange" id="dashCodReconcileLink">Reconcile &rarr;</a>
                            </div>
                        </div>
                    </div>

                    <!-- ROW 2: 14-Day Trend + Pipeline (Left) & Recent Orders Live Feed (Right) -->
                    <div class="px-dash-main-grid">
                        <div class="px-dash-card">
                            <div class="px-card-head">
                                <div>
                                    <h3>Orders &amp; Sales Trend</h3>
                                    <span class="px-card-sub">Last 14 days activity</span>
                                </div>
                                <div class="px-legend-inline">
                                    <span><i class="px-leg-dot" style="background:#cbd5e1;"></i> All Orders</span>
                                    <span><i class="px-leg-dot" style="background:#ff5a00;"></i> Sales</span>
                                </div>
                            </div>
                            <div class="px-card-body">
                                <div id="dashTrendChart"></div>
                                <!-- Compact Fulfillment Pipeline Summary -->
                                <div class="px-pipeline-strip" id="dashPipelineStrip"></div>
                            </div>
                        </div>

                        <div class="px-dash-card">
                            <div class="px-card-head">
                                <div>
                                    <h3>Recent Orders</h3>
                                    <span class="px-card-sub">Latest incoming activity</span>
                                </div>
                                <a href="orders.php" class="px-card-link">View all &rarr;</a>
                            </div>
                            <div class="px-card-body" style="padding:10px 14px;">
                                <div id="dashRecentOrders" class="px-recent-list">
                                    <div class="skeleton-line" style="margin:10px 0;"></div>
                                    <div class="skeleton-line" style="width:75%; margin:10px 0;"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ROW 3: 3 Essential Operational Insight Cards -->
                    <div class="px-dash-bottom-grid">
                        <div class="px-dash-card">
                            <div class="px-card-head">
                                <h3>Courier Performance</h3>
                                <span class="px-card-sub" id="dashCourierSub">By sales value</span>
                            </div>
                            <div class="px-card-body" id="dashCourierDist"></div>
                        </div>

                        <div class="px-dash-card">
                            <div class="px-card-head">
                                <h3>Top Delivery Cities</h3>
                                <span class="px-card-sub">Highest volume</span>
                            </div>
                            <div class="px-card-body" id="dashTopCities"></div>
                        </div>

                        <div class="px-dash-card">
                            <div class="px-card-head">
                                <h3>Payment &amp; Channels</h3>
                                <span class="px-card-sub">Breakdown</span>
                            </div>
                            <div class="px-card-body">
                                <div id="dashPaymentDist"></div>
                                <div class="px-sources-chips" id="dashSourcesList"></div>
                            </div>
                        </div>
                    </div>

                </div>
            </section>
