            <!-- VIEW 2: Add New Order (Structured with Clear Sub-Groups) -->
            <section id="view-create-order" class="view active">
                <form id="quickOrderForm" class="order-form-spacious">
                    <input type="hidden" id="editOrderId" value="<?= (int) ($_GET['edit'] ?? 0) ?>">
                    <!-- Page Sub-Header / Quick Bar -->
                    <div class="order-page-bar">
                        <div class="order-page-bar-left">
                            <h2 class="px-page-title" id="orderFormBreadcrumbCurrent"><?= !empty($_GET['edit']) ? 'Edit Order' : 'Create New Order' ?></h2>
                            <p class="order-page-subtitle" id="orderFormSubtitle">Organized step-by-step sub-groups for fast, error-free order entry.</p>
                        </div>
                        <div class="order-page-bar-right">
                            <button type="button" class="btn btn-smart-paste-pill" id="btnToggleSmartPaste">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                                <strong>Smart Paste</strong>
                                <span class="paste-hint">(WhatsApp / Messenger)</span>
                            </button>
                            <button type="button" class="btn btn-clean-ghost" id="btnClearOrderTop" title="Clear all fields">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M3 3v5h5"></path></svg>
                                Clear Form
                            </button>
                        </div>
                    </div>

                    <!-- Collapsible Smart Paste Panel -->
                    <div id="smartPasteBox" class="smart-paste-panel hidden">
                        <div class="smart-paste-header">
                            <div class="smart-paste-title">
                                <span class="zap-badge">&#9889;</span>
                                <strong>Smart Message Parser</strong>
                                <span class="ai-pill">Auto-Fill</span>
                            </div>
                            <span class="smart-paste-help">Paste raw customer text (e.g. <i>"Kasun Perera, 0771234567, No 45 High Level Rd, Nugegoda"</i>) to auto-fill customer &amp; city!</span>
                        </div>
                        <div class="smart-paste-row">
                            <textarea id="smartPasteText" class="input paste-textarea" rows="2" placeholder="Paste customer's WhatsApp or Messenger message here..."></textarea>
                            <button type="button" class="btn btn-primary btn-apply-auto" id="btnApplySmartPaste">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                Auto-Fill
                            </button>
                        </div>
                    </div>

                    <!-- SECTION 1: Customer & Delivery Details -->
                    <div class="card order-section-card">
                        <div class="card-header section-card-header">
                            <div class="section-title-wrap">
                                <div class="step-circle">1</div>
                                <div>
                                    <h3 class="section-heading-text">Customer &amp; Delivery Details</h3>
                                    <p class="section-sub-text">Divided into recipient contact info &amp; shipping destination</p>
                                </div>
                            </div>
                            <div class="section-toolbar-wrap">
                                <select id="orderCustomerId" class="input existing-cust-select">
                                    <option value="">Choose Existing Customer (Optional)...</option>
                                </select>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btnInlineAddCustomer" title="Add new customer profile">+ New Customer</button>
                            </div>
                        </div>

                        <div class="card-body section-card-body">
                            <div id="rtoWarning" class="alert alert-danger hidden"></div>
                            <div id="customerFoundPill" class="customer-found-pill hidden"></div>

                            <div class="sub-group-two-col">
                                <!-- Sub-Group 1A: Recipient Contact -->
                                <div class="sub-group-box">
                                    <div class="sub-group-header">
                                        <span class="sub-group-badge">1A</span>
                                        <span class="sub-group-title">Contact &amp; Recipient</span>
                                        <span class="sub-group-hint">Phone lookup or manual entry</span>
                                    </div>
                                    <div class="sub-group-grid-2">
                                        <div class="form-group">
                                            <label for="custPhoneInput">
                                                <span>Customer Phone <span class="req">*</span></span>
                                                <span class="field-hint">Primary Mobile</span>
                                            </label>
                                            <div class="input-with-action">
                                                <span class="field-icon">&#128222;</span>
                                                <input type="text" id="custPhoneInput" class="input field-input" placeholder="077 123 4567" required autocomplete="tel">
                                                <button type="button" class="btn btn-inline-lookup" id="btnLookupPhone" title="Search customer by phone">Lookup</button>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="custNameInput">
                                                <span>Customer Name <span class="req">*</span></span>
                                                <span class="field-hint">Full Name</span>
                                            </label>
                                            <div class="input-with-action">
                                                <span class="field-icon">&#128100;</span>
                                                <input type="text" id="custNameInput" class="input field-input" placeholder="e.g. Kasun Perera" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Sub-Group 1B: Shipping Destination -->
                                <div class="sub-group-box">
                                    <div class="sub-group-header">
                                        <span class="sub-group-badge">1B</span>
                                        <span class="sub-group-title">Shipping Destination</span>
                                        <span class="sub-group-hint">Required for courier rate</span>
                                    </div>
                                    <div class="sub-group-grid-2">
                                        <div class="form-group">
                                            <label for="citySearchInput">
                                                <span>Delivery City <span class="req">*</span></span>
                                                <span class="field-hint">All 25 Districts</span>
                                            </label>
                                            <div class="city-combobox" id="orderCityCombobox">
                                                <input type="hidden" id="cityId" value="">
                                                <div class="input-with-action">
                                                    <span class="field-icon">&#128205;</span>
                                                    <input type="text" id="citySearchInput" class="input field-input city-search-input" placeholder="Type city or district (e.g. Kandy, Nugegoda)..." autocomplete="off" required>
                                                    <button type="button" class="btn-city-clear hidden" id="btnClearCity" title="Clear city">&times;</button>
                                                </div>
                                                <div class="city-dropdown-menu hidden" id="cityDropdownMenu"></div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="shippingAddress">
                                                <span>Shipping Address <span class="req">*</span></span>
                                                <span class="field-hint">Street &amp; No</span>
                                            </label>
                                            <div class="input-with-action">
                                                <span class="field-icon">&#127968;</span>
                                                <input type="text" id="shippingAddress" class="input field-input" placeholder="No 45, High Level Road, Nugegoda" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="customer-mini-meta hidden" id="customerMiniMeta">
                                <div class="meta-tag"><span class="meta-lbl">Customer Ref:</span> <strong id="infoRefId">-</strong></div>
                                <div class="meta-tag"><span class="meta-lbl">Alt Phone:</span> <strong id="infoPhone2">-</strong></div>
                                <div class="meta-tag"><span class="meta-lbl">Email:</span> <strong id="infoEmail">-</strong></div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: Order Items & Products -->
                    <div class="card order-section-card">
                        <div class="card-header section-card-header">
                            <div class="section-title-wrap">
                                <div class="step-circle">2</div>
                                <div>
                                    <h3 class="section-heading-text">Order Items</h3>
                                    <p class="section-sub-text">Pick products from catalog and adjust quantities</p>
                                </div>
                            </div>
                            <div class="section-toolbar-wrap">
                                <select id="orderProductPicker" class="input catalog-picker-select">
                                    <option value="">+ Add from Product Catalog...</option>
                                </select>
                            </div>
                        </div>

                        <!-- 1-Click Quick Add Bar -->
                        <!-- <div class="quick-add-strip">
                            <div class="quick-add-label">
                                <span class="zap-icon">&#9889;</span>
                                <strong>Quick Add (1-Click):</strong>
                            </div>
                            <div id="quickProductChips" class="quick-product-chips-strip"></div>
                        </div> -->

                        <div class="card-body section-card-body sub-group-table-body">
                            <div class="sub-group-box sub-group-box-flush">
                                <div class="sub-group-header sub-group-header-flush">
                                    <span class="sub-group-badge">2A</span>
                                    <span class="sub-group-title">Selected Line Items</span>
                                    <span class="sub-group-hint">Unit price, qty stepper &amp; subtotal</span>
                                </div>
                                <div class="table-wrap section-table-wrap">
                                    <table class="data-table spacious-order-table">
                                        <thead>
                                            <tr>
                                                <th style="min-width:280px;">Product Name &amp; SKU</th>
                                                <th style="width:140px; text-align:center;">Quantity</th>
                                                <th style="width:140px; text-align:right;">Unit Price</th>
                                                <th style="width:150px; text-align:right;">Line Total</th>
                                                <th style="width:50px; text-align:center;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="orderItemsTableBody">
                                            <tr>
                                                <td colspan="5" class="empty-table-cell">
                                                    <div class="empty-cart-hint">
                                                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                                                        <p>No products added to this order yet</p>
                                                        <span>Choose a product from the catalog dropdown above to add items</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 3: Fulfillment & Courier Selection -->
                    <div class="card order-section-card">
                        <div class="card-header section-card-header">
                            <div class="section-title-wrap">
                                <div class="step-circle">3</div>
                                <div>
                                    <h3 class="section-heading-text">Fulfillment &amp; Courier Selection</h3>
                                    <p class="section-sub-text">Sales origin, payment terms, staff assignee &amp; live courier rates</p>
                                </div>
                            </div>
                            <span class="live-status-pill">&#9679; Live Rate Engine</span>
                        </div>
                        <div class="card-body section-card-body">
                            <div class="fulfillment-split-grid">
                                <!-- Left Side: 2 Stacked Sub-Groups -->
                                <div class="sub-group-stack">
                                    <!-- Sub-Group 3A: Channel & Payment Term -->
                                    <div class="sub-group-box">
                                        <div class="sub-group-header">
                                            <span class="sub-group-badge">3A</span>
                                            <span class="sub-group-title">Channel &amp; Payment Term</span>
                                            <span class="sub-group-hint">Origin &amp; collection type</span>
                                        </div>

                                        <div class="form-group" style="margin-bottom:14px;">
                                            <label>
                                                <span>Source Channel</span>
                                                <span class="field-hint">Where order came from</span>
                                            </label>
                                            <input type="hidden" id="sourceChannel" value="whatsapp">
                                            <div class="pill-selector" id="sourcePillGroup">
                                                <button type="button" class="seg-pill active" data-val="whatsapp">
                                                    <span class="ch-dot dot-wa"></span>WhatsApp
                                                </button>
                                                <button type="button" class="seg-pill" data-val="facebook">
                                                    <span class="ch-dot dot-fb"></span>Facebook
                                                </button>
                                                <button type="button" class="seg-pill" data-val="instagram">
                                                    <span class="ch-dot dot-ig"></span>Instagram
                                                </button>
                                                <button type="button" class="seg-pill" data-val="phone">
                                                    <span class="ch-dot dot-phone"></span>Phone
                                                </button>
                                                <button type="button" class="seg-pill" data-val="website">
                                                    <span class="ch-dot dot-web"></span>Website
                                                </button>
                                                <button type="button" class="seg-pill" data-val="pos">
                                                    <span class="ch-dot dot-pos"></span>POS
                                                </button>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label>
                                                <span>Payment Term</span>
                                                <span class="field-hint">Payment method</span>
                                            </label>
                                            <input type="hidden" id="paymentMethod" value="cod">
                                            <div class="pill-selector" id="paymentPillGroup">
                                                <button type="button" class="seg-pill active" data-val="cod">Cash on Delivery (COD)</button>
                                                <button type="button" class="seg-pill" data-val="bank_transfer">Bank Transfer</button>
                                                <button type="button" class="seg-pill" data-val="card">Card Payment</button>
                                                <button type="button" class="seg-pill" data-val="online">Online Gateway</button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Sub-Group 3B: Timestamp & Assignee -->
                                    <div class="sub-group-box">
                                        <div class="sub-group-header">
                                            <span class="sub-group-badge">3B</span>
                                            <span class="sub-group-title">Schedule &amp; Assignment</span>
                                            <span class="sub-group-hint">Handling staff member</span>
                                        </div>
                                        <div class="order-meta-grid">
                                            <div class="form-group">
                                                <label>Order Date &amp; Time</label>
                                                <input type="text" id="orderDateDisplay" class="input input-readonly-styled" readonly>
                                            </div>
                                            <div class="form-group">
                                                <label>Assignee / Operator <span class="req">*</span></label>
                                                <select id="orderAssignee" class="input" required>
                                                    <option value="">Select Assignee...</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Side: Sub-Group 3C Courier Comparison -->
                                <div class="sub-group-box sub-group-courier">
                                    <div class="sub-group-header">
                                        <span class="sub-group-badge">3C</span>
                                        <span class="sub-group-title">Courier Comparison</span>
                                        <span class="sub-group-hint">Click a courier to apply fee</span>
                                    </div>
                                    <input type="hidden" id="orderCourierId" value="">
                                    <div id="orderCourierCards" class="courier-cards-compact">
                                        <div class="empty-courier-hint">
                                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ff5a00" stroke-width="2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                                            <span>Select <strong>Delivery City</strong> and add <strong>Products</strong> to calculate courier rates automatically.</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 4: Custom Fields & Order Notes -->
                    <div class="card order-section-card">
                        <div class="card-header section-card-header custom-fields-head">
                            <div class="section-title-wrap">
                                <div class="step-circle">4</div>
                                <div>
                                    <h3 class="section-heading-text">Notes &amp; Custom Fields</h3>
                                    <p class="section-sub-text">Auto-generated product summary &amp; special delivery instructions</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body section-card-body">
                            <div class="sub-group-two-col">
                                <!-- Sub-Group 4A: Product Summary -->
                                <div class="sub-group-box">
                                    <div class="sub-group-header">
                                        <span class="sub-group-badge">4A</span>
                                        <span class="sub-group-title">Order Description</span>
                                        <span class="sub-group-hint">WhatsApp / Slip summary</span>
                                    </div>
                                    <div class="custom-field-top">
                                        <label class="check-label-styled">
                                            <input type="checkbox" id="autoGenProdDesc" checked>
                                            <span class="check-styled"></span>
                                            <strong>Auto-Generate Product Name</strong>
                                        </label>
                                        <span class="muted" style="font-size:12px;">Manual Edit Allowed</span>
                                    </div>
                                    <div class="textarea-container">
                                        <textarea id="orderDescription" class="input remark-box" rows="2" maxlength="500" placeholder="Auto-generated text will appear here..."></textarea>
                                        <button type="button" class="wa-fab-icon" title="Ready for WhatsApp notification">&#128172;</button>
                                        <div class="char-count-box"><span id="orderDescCount">0</span>/500</div>
                                    </div>
                                </div>

                                <!-- Sub-Group 4B: Delivery Remarks -->
                                <div class="sub-group-box">
                                    <div class="sub-group-header">
                                        <span class="sub-group-badge">4B</span>
                                        <span class="sub-group-title">Courier &amp; Packing Remark</span>
                                        <span class="sub-group-hint">Quick tags</span>
                                    </div>
                                    <div class="custom-field-top">
                                        <div class="remark-pills-bar">
                                            <button type="button" class="remark-pill" data-tag="Urgent">Urgent</button>
                                            <button type="button" class="remark-pill" data-tag="Fragile Item">Fragile Item</button>
                                            <button type="button" class="remark-pill" data-tag="High Priority">High Priority</button>
                                            <button type="button" class="remark-pill" data-tag="Keep Upright">Keep Upright</button>
                                        </div>
                                    </div>
                                    <div class="textarea-container">
                                        <textarea id="orderRemark" class="input remark-box" rows="2" maxlength="50" placeholder="Enter order remarks here..."></textarea>
                                        <div class="char-count-box"><span id="orderRemarkCount">0</span>/50</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 5: Payment & Final Checkout -->
                    <div class="card order-section-card checkout-section-card">
                        <div class="card-header section-card-header checkout-card-header">
                            <div class="section-title-wrap">
                                <div class="step-circle">5</div>
                                <div>
                                    <h3 class="section-heading-text">Payment &amp; Order Summary</h3>
                                    <p class="section-sub-text">Optional advance deposit on left &bull; Final payable totals on right</p>
                                </div>
                            </div>
                        </div>

                        <div class="card-body section-card-body">
                            <div class="payment-and-summary-grid">
                                <!-- Sub-Group 5A: Collapsible Advance Payment Box -->
                                <div class="sub-group-box sub-group-advance">
                                    <div class="sub-group-header sub-group-toggle" id="addPaymentHeader" title="Click to expand/collapse advance payment fields">
                                        <span class="sub-group-badge">5A</span>
                                        <span class="sub-group-title">Advance Payment (Optional)</span>
                                        <span class="sub-group-hint accordion-caret-wrap">
                                            <span class="accordion-caret" id="addPaymentCaret">&#9660;</span>
                                        </span>
                                    </div>

                                    <div class="payment-form-side" id="addPaymentBody">
                                        <div class="pay-form-row">
                                            <div class="form-group">
                                                <label for="payDate">Date</label>
                                                <input type="date" id="payDate" class="input">
                                            </div>
                                            <div class="form-group">
                                                <label for="payRefId">Reference ID</label>
                                                <input type="text" id="payRefId" class="input" placeholder="tDX6Y2zYSIWHXHX">
                                            </div>
                                        </div>

                                        <div class="pay-form-row">
                                            <div class="form-group">
                                                <label for="payMethod">Payment Method</label>
                                                <select id="payMethod" class="input">
                                                    <option value="">Select Method...</option>
                                                    <option value="cash">Cash</option>
                                                    <option value="bank_transfer">Bank Transfer</option>
                                                    <option value="card">Card</option>
                                                    <option value="online">Online Payment</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label for="payAmount">Paid Amount</label>
                                                <div class="prefix-group">
                                                    <span class="prefix-box">Rs</span>
                                                    <input type="number" id="payAmount" class="input" value="0" min="0" step="0.01" style="text-align:right;">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group" style="margin-top:2px;">
                                            <label for="payNote">Payment Note</label>
                                            <input type="text" id="payNote" class="input" placeholder="This Payment is for the order">
                                        </div>
                                    </div>
                                </div>

                                <!-- Sub-Group 5B: Totals & Balance Calculation -->
                                <div class="payment-summary-side">
                                    <div class="sub-group-header" style="margin-bottom:12px;">
                                        <span class="sub-group-badge">5B</span>
                                        <span class="sub-group-title">Order Cost Breakdown</span>
                                        <span class="sub-group-hint">Live totals</span>
                                    </div>
                                    <div class="summary-breakdown-box">
                                        <div class="summary-row">
                                            <span>Products Subtotal :</span>
                                            <strong id="sumSubtotal">Rs 0.00</strong>
                                        </div>
                                        <div class="summary-row">
                                            <span>Delivery Fee :</span>
                                            <div class="prefix-group mini-prefix-group">
                                                <span class="prefix-box">Rs</span>
                                                <input type="number" id="orderDeliveryFee" class="input" value="0" min="0" step="0.01" style="text-align:right;">
                                            </div>
                                        </div>
                                        <div class="summary-row">
                                            <span>Discount :</span>
                                            <div class="prefix-group mini-prefix-group">
                                                <span class="prefix-box">Rs</span>
                                                <input type="number" id="orderDiscount" class="input" value="0" min="0" step="0.01" style="text-align:right;">
                                            </div>
                                        </div>
                                        <div class="summary-row">
                                            <span>
                                                Weight (kg):
                                                <label class="manual-weight-tag">
                                                    <input type="checkbox" id="manualWeightToggle"> Manual
                                                </label>
                                            </span>
                                            <div class="weight-display-wrap">
                                                <input type="number" id="orderWeightKg" class="input weight-input" value="0.000" step="0.001" min="0.001" readonly> kg
                                            </div>
                                        </div>

                                        <div class="summary-divider"></div>

                                        <!-- Final Figures -->
                                        <div class="balance-line-highlight total-due">
                                            <span>Total Payable :</span>
                                            <strong id="sumTotal">Rs 0.00</strong>
                                        </div>
                                        <div class="balance-line-highlight paid-due">
                                            <span>Paid Amount :</span>
                                            <strong id="payPaidDisplay">Rs 0.00</strong>
                                        </div>
                                        <div class="balance-line-highlight balance-due">
                                            <span>Balance :</span>
                                            <strong id="payBalanceDisplay">Rs 0.00</strong>
                                        </div>
                                        <div id="codBalanceHint" class="cod-hint-text"></div>
                                        <span id="payTotalDisplay" class="hidden">Rs 0.00</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Buttons (Always Visible) -->
                            <div class="checkout-footer-bar">
                                <button type="button" class="btn btn-secondary btn-clear-bottom" id="btnClearOrder">Clear</button>
                                <button type="button" class="btn btn-save-as-sale" id="btnSaveAsSale">Save as Sale</button>
                                <button type="submit" class="btn btn-save-dark" id="btnSubmitOrder">Save Pending</button>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- High-RTO Customer Risk Warning Popup Modal -->
                <div id="rtoRiskModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="rtoRiskTitle">
                    <div class="modal-backdrop" id="rtoRiskBackdrop"></div>
                    <div class="modal-content" style="max-width:480px; overflow:hidden;">
                        <div class="px-rto-modal-head">
                            <div class="px-rto-modal-ic">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                            </div>
                            <div>
                                <h3 id="rtoRiskTitle" style="margin:0; font-size:17px; font-weight:800; color:#991b1b;">High-RTO Customer Alert</h3>
                                <p id="rtoRiskSubtitle" style="margin:2px 0 0; font-size:12.5px; color:#b91c1c;">Previous returned parcel(s) detected on this phone number.</p>
                            </div>
                        </div>
                        <div style="padding:18px 22px;" id="rtoRiskBody"></div>
                        <div style="padding:14px 22px; background:#faf9f7; border-top:1px solid #f1f3f6; display:flex; justify-content:flex-end; gap:9px; flex-wrap:wrap;">
                            <button type="button" class="btn btn-clean-ghost" id="btnRtoDismiss">Proceed Anyway</button>
                            <button type="button" class="btn btn-add-order-hero" id="btnRtoRequireAdvance">Require Advance Deposit</button>
                        </div>
                    </div>
                </div>
            </section>
