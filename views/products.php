            <!-- VIEW 3: Products Management (Clean Divided Table + Full View & Delete) -->
            <section id="view-products" class="view active">
                <div class="orders-page-wrap">
                    <!-- Top Header with Metrics & Prominent "+ Add New Product" Button -->
                    <div class="order-list-top-header">
                        <div class="order-list-title-col">
                            <div class="breadcrumb-mini">
                                <a href="index.php">Dashboard</a>
                                <span>&rsaquo;</span>
                                <strong>Product List</strong>
                            </div>
                            <div class="title-and-metrics">
                                <h2 class="section-heading" style="margin:0;">All Products</h2>
                                <div class="header-metrics-pills">
                                    <div class="metric-chip">
                                        <span class="metric-label">TOTAL PRODUCTS</span>
                                        <strong id="prodStatTotal">0</strong>
                                    </div>
                                    <div class="metric-chip win">
                                        <span class="metric-label">TOTAL UNITS</span>
                                        <strong id="prodStatUnits">0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="order-list-cta-col">
                            <button type="button" class="btn btn-add-order-hero" id="btnOpenAddProduct">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                <span>Add New Product</span>
                            </button>
                        </div>
                    </div>

                    <!-- Dedicated Filter Bar Card ABOVE the Table -->
                    <div class="orders-filter-bar-card">
                        <div class="filter-bar-left">
                            <div class="filter-field-group search-group">
                                <label class="filter-mini-label" for="prodSearch">Search Products</label>
                                <div class="search-wrap search-wrap-clean">
                                    <span class="search-tag">Product</span>
                                    <div class="search-input-box">
                                        <svg class="search-icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                        <input type="text" id="prodSearch" class="search-input" placeholder="Search by product name, SKU, brand or category...">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="filter-bar-right">
                            <button type="button" class="btn btn-reset-filters" id="btnResetProdFilters" title="Clear search filter">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M3 3v5h5"></path></svg>
                                <span>Reset</span>
                            </button>

                            <div class="filter-field-group pagesize-group">
                                <label class="filter-mini-label" for="prodPageSize">Show</label>
                                <select id="prodPageSize" class="input filter-select-clean" style="width:82px;">
                                    <option value="10" selected>10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Clean Divided Table Card (Product Name, Brand Name, Available Stock, Price, Action) -->
                    <div class="card orders-table-card">
                        <div class="table-wrap">
                            <table class="data-table orders-table-divided products-table-clean">
                                <thead>
                                    <tr>
                                        <th>PRODUCT NAME</th>
                                        <th style="width:190px;">BRAND NAME</th>
                                        <th style="width:165px; text-align:center;">AVAILABLE STOCK</th>
                                        <th style="width:165px; text-align:right;">PRICE (LKR)</th>
                                        <th style="width:148px; text-align:center;">ACTION</th>
                                    </tr>
                                </thead>
                                <tbody id="productsTableBody">
                                    <tr><td colspan="5" class="text-center muted" style="padding:36px;">Loading products...</td></tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="pagination-bar">
                            <div id="prodShowingText" class="muted">Showing 0 to 0 of 0 entries</div>
                            <div id="prodPagination" class="pagination-btns"></div>
                        </div>
                    </div>
                </div>
            </section>
