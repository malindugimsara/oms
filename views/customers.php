            <!-- VIEW 4: Customers Management (Clean Divided Table + Full View Modal) -->
            <section id="view-customers" class="view active">
                <div class="orders-page-wrap">
                    <!-- Top Header with Metrics & Prominent "+ Add New Customer" Button -->
                    <div class="order-list-top-header">
                        <div class="order-list-title-col">
                            <div class="breadcrumb-mini">
                                <a href="index.php">Dashboard</a>
                                <span>&rsaquo;</span>
                                <strong>Customer List</strong>
                            </div>
                            <div class="title-and-metrics">
                                <h2 class="section-heading" style="margin:0;">All Customers</h2>
                                <div class="header-metrics-pills">
                                    <div class="metric-chip">
                                        <span class="metric-label">TOTAL CUSTOMERS</span>
                                        <strong id="custStatTotal">0</strong>
                                    </div>
                                    <div class="metric-chip risk">
                                        <span class="metric-label">RTO RISK</span>
                                        <strong id="custStatRto">0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="order-list-cta-col">
                            <button type="button" class="btn btn-add-order-hero" id="btnOpenAddCustomer">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                <span>Add New Customer</span>
                            </button>
                        </div>
                    </div>

                    <!-- Dedicated Filter Bar Card ABOVE the Table -->
                    <div class="orders-filter-bar-card">
                        <div class="filter-bar-left">
                            <div class="filter-field-group search-group">
                                <label class="filter-mini-label" for="custSearch">Search Customers</label>
                                <div class="search-wrap search-wrap-clean">
                                    <select id="custFilterBy" class="search-select">
                                        <option value="all" selected>All Fields</option>
                                        <option value="reference_id">Reference ID</option>
                                        <option value="name">Customer Name</option>
                                        <option value="phone">Phone</option>
                                        <option value="email">Email</option>
                                    </select>
                                    <div class="search-input-box">
                                        <svg class="search-icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                        <input type="text" id="custSearch" class="search-input" placeholder="Search name, phone, ref ID, email or city...">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="filter-bar-right">
                            <button type="button" class="btn btn-reset-filters" id="btnResetCustFilters" title="Clear search filter">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M3 3v5h5"></path></svg>
                                <span>Reset</span>
                            </button>

                            <div class="filter-field-group pagesize-group">
                                <label class="filter-mini-label" for="custPageSize">Show</label>
                                <select id="custPageSize" class="input filter-select-clean" style="width:82px;">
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
                            <table class="data-table orders-table-divided customers-table-clean">
                                <thead>
                                    <tr>
                                        <th style="width:128px;">REF ID</th>
                                        <th>CUSTOMER NAME</th>
                                        <th style="width:185px;">CONTACT</th>
                                        <th style="width:165px;">CITY</th>
                                        <th style="width:140px; text-align:center;">RTO STATUS</th>
                                        <th style="width:148px; text-align:center;">ACTION</th>
                                    </tr>
                                </thead>
                                <tbody id="customersTableBody">
                                    <tr><td colspan="6" class="text-center muted" style="padding:36px;">Loading customers...</td></tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="pagination-bar">
                            <div id="custShowingText" class="muted">Showing 0 to 0 of 0 entries</div>
                            <div id="custPagination" class="pagination-btns"></div>
                        </div>
                    </div>
                </div>
            </section>
