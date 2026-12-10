            <!-- VIEW 5: Standalone Rate Calculator -->
            <section id="view-rate-calc" class="view active">
                <div class="orders-page-wrap">
                    <div class="orders-page-header">
                        <div class="orders-header-left">
                            <h1 class="orders-main-title">Courier Rate Calculator</h1>
                            <p class="orders-sub-title">Compare live delivery fees, extra weight surcharges, and COD commissions across all Sri Lankan couriers.</p>
                        </div>
                        <div class="orders-header-right">
                            <?php if (hasPermission('manage_settings')): ?>
                                <a href="courier-rates.php" class="btn btn-outline-primary">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09c-.66 0-1.25.4-1.51 1z"/></svg>
                                    <span>Edit Rate Slabs</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="px-rate-grid">
                        <!-- Left: Shipment Parameters -->
                        <div class="card px-surface-card">
                            <div class="px-card-head">
                                <div>
                                    <h3>Shipment Parameters</h3>
                                    <span class="px-card-sub">Destination, weight &amp; COD value</span>
                                </div>
                            </div>
                            <div class="px-card-body" style="display:flex; flex-direction:column; gap:14px;">
                                <div class="form-group">
                                    <label for="calcCityId" class="px-field-label">Destination City</label>
                                    <select id="calcCityId" class="input" style="width:100%; height:40px;"></select>
                                </div>
                                <div class="form-group">
                                    <label for="calcWeight" class="px-field-label">Parcel Weight (grams)</label>
                                    <input type="number" id="calcWeight" class="input" value="1000" min="1" style="width:100%; height:40px;">
                                </div>
                                <div class="form-group">
                                    <label for="calcCod" class="px-field-label">COD Amount (LKR)</label>
                                    <input type="number" id="calcCod" class="input" value="3500" min="0" style="width:100%; height:40px;">
                                </div>
                                <button type="button" class="btn btn-add-order-hero" id="btnRunCalc" style="width:100%; margin-top:4px;">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                    <span>Calculate Courier Rates</span>
                                </button>
                            </div>
                        </div>

                        <!-- Right: Comparison Results -->
                        <div class="card px-surface-card">
                            <div class="px-card-head">
                                <div>
                                    <h3>Live Courier Comparison</h3>
                                    <span class="px-card-sub">Sorted from lowest to highest total fee</span>
                                </div>
                            </div>
                            <div class="px-card-body">
                                <div id="standaloneRatesResult" class="rates-list">
                                    <div class="muted" style="text-align:center; padding:34px 12px; font-size:13px;">
                                        Select a destination city and click <strong>Calculate Courier Rates</strong> to compare options.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
