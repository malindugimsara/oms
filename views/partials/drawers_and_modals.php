    <!-- Add / Edit Product Slide-Over Drawer -->
    <div id="productDrawer" class="drawer-overlay hidden">
        <div class="drawer-backdrop" id="drawerBackdrop"></div>
        <button type="button" class="drawer-outside-close" id="btnCloseDrawer" title="Close">&times;</button>
        <aside class="drawer-panel">
            <div class="drawer-header">
                <h3 id="drawerTitle">Add New Product</h3>
            </div>
            <form id="productForm" class="drawer-body" enctype="multipart/form-data">
                <input type="hidden" id="prodId" name="id">
                <div class="drawer-card">
                    <div class="drawer-card-title">Primary Details</div>

                    <div class="drawer-form-grid">
                        <div class="drawer-field-row">
                            <label>Product Name <span class="req">*</span></label>
                            <input type="text" id="prodName" name="name" class="input" required>
                        </div>
                        <div class="drawer-field-row">
                            <label>Unit <span class="req">*</span></label>
                            <div class="input-group">
                                <select id="prodUnit" name="unit_name" class="input" required>
                                    <option value="Pieces">Pieces</option>
                                    <option value="Kg">Kg</option>
                                    <option value="Gram">Gram</option>
                                    <option value="Box">Box</option>
                                    <option value="Pack">Pack</option>
                                    <option value="Liter">Liter</option>
                                </select>
                                <button type="button" class="btn btn-secondary btn-sm" id="btnAddUnit" title="Add custom unit">+</button>
                            </div>
                        </div>

                        <div class="drawer-field-row">
                            <label>Brand <span class="req">*</span></label>
                            <select id="prodBrand" name="brand_name" class="input" required>
                                <option value="No Brand">No Brand</option>
                                <option value="Hetxa">Hetxa</option>
                                <option value="Ceylon Spice">Ceylon Spice</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="drawer-field-row">
                            <label>Category <span class="req">*</span></label>
                            <select id="prodCategory" name="category_name" class="input" required>
                                <option value="No Category">No Category</option>
                                <option value="Apparel">Apparel</option>
                                <option value="Electronics">Electronics</option>
                                <option value="Accessories">Accessories</option>
                                <option value="Spices &amp; Food">Spices &amp; Food</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="drawer-field-row">
                            <label>SKU</label>
                            <input type="text" id="prodSku" name="sku" class="input" placeholder="e.g. SKU-001">
                        </div>
                        <div class="drawer-field-row">
                            <label>Selling Price <span class="req">*</span></label>
                            <input type="number" id="prodPrice" name="selling_price" class="input" step="0.01" min="0.01" required>
                        </div>

                        <div class="drawer-field-row">
                            <label>Share Online</label>
                            <div>
                                <input type="checkbox" id="prodShareOnline" name="share_online" value="1">
                            </div>
                        </div>
                        <div class="drawer-field-row">
                            <label>Weight</label>
                            <div class="suffix-group">
                                <input type="number" id="prodWeightKg" name="weight_kg" class="input" step="0.001" min="0.001" placeholder="0.500">
                                <span class="suffix-box">Kg</span>
                            </div>
                        </div>

                        <div class="drawer-field-row">
                            <label>Cost Price (Rs.)</label>
                            <input type="number" id="prodCostPrice" name="cost_price" class="input" step="0.01" min="0" value="0" placeholder="Purchase / Cost price">
                        </div>
                        <div class="drawer-field-row">
                            <label>Low Stock Alert</label>
                            <input type="number" id="prodLowStock" name="low_stock_threshold" class="input" min="0" value="5" placeholder="Alert when <= qty">
                        </div>

                        <div class="drawer-field-row">
                            <label>Stock Qty</label>
                            <input type="number" id="prodStockQty" name="stock_qty" class="input" min="0" value="0">
                        </div>
                        <div></div>
                    </div>

                    <!-- Product Variants (Size / Color) -->
                    <div class="drawer-field-full" style="margin-top:14px; padding:12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px;">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                            <label style="margin:0; font-weight:700; color:#0f172a;">Variants (Size / Color Stock)</label>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddProdVariant" style="padding:3px 10px; font-size:11.5px;">+ Add Variant</button>
                        </div>
                        <div id="prodVariantsWrap" style="display:flex; flex-direction:column; gap:8px;">
                            <div class="muted" style="font-size:12px;">No variants added. Single product stock will be used.</div>
                        </div>
                        <input type="hidden" id="prodVariantsJson" name="variants_json" value="[]">
                    </div>

                    <div class="drawer-field-full">
                        <label>Product Images</label>
                        <div class="image-upload-grid" id="imageUploadGrid">
                            <label class="upload-slot"><input type="file" name="images[]" accept="image/*" class="hidden-file"><span class="slot-preview">+<small>click to upload</small><small>Max 5MB</small></span></label>
                            <label class="upload-slot"><input type="file" name="images[]" accept="image/*" class="hidden-file"><span class="slot-preview">+<small>click to upload</small><small>Max 5MB</small></span></label>
                            <label class="upload-slot"><input type="file" name="images[]" accept="image/*" class="hidden-file"><span class="slot-preview">+<small>click to upload</small><small>Max 5MB</small></span></label>
                            <label class="upload-slot"><input type="file" name="images[]" accept="image/*" class="hidden-file"><span class="slot-preview">+<small>click to upload</small><small>Max 5MB</small></span></label>
                            <label class="upload-slot"><input type="file" name="images[]" accept="image/*" class="hidden-file"><span class="slot-preview">+<small>click to upload</small><small>Max 5MB</small></span></label>
                        </div>
                    </div>

                    <div class="drawer-field-full">
                        <label>Description</label>
                        <div class="desc-editor">
                            <div class="desc-toolbar">
                                <span><b>B</b></span><span><i>I</i></span><span><u>U</u></span><span><s>S</s></span>
                            </div>
                            <textarea id="prodDescription" name="description" rows="4" maxlength="200" placeholder="Enter product description..."></textarea>
                            <div class="desc-count"><span id="descCharCount">0</span>/200</div>
                        </div>
                    </div>
                </div>
            </form>
            <div class="drawer-footer">
                <button type="button" class="btn btn-drawer-back" id="btnBackProductDrawer" title="Go back">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    <span>Back</span>
                </button>
                <button type="button" class="btn btn-secondary" id="btnClearProduct">Clear</button>
                <button type="submit" form="productForm" class="btn btn-primary" id="btnSaveProduct">Save</button>
            </div>
        </aside>
    </div>

    <!-- Add / Edit / View Customer Slide-Over Drawer -->
    <div id="customerDrawer" class="drawer-overlay hidden">
        <div class="drawer-backdrop" id="custDrawerBackdrop"></div>
        <button type="button" class="drawer-outside-close" id="btnCloseCustDrawer" title="Close">&times;</button>
        <aside class="drawer-panel">
            <div class="drawer-header">
                <h3 id="custDrawerTitle">Add New Customer</h3>
            </div>
            <form id="customerForm" class="drawer-body">
                <input type="hidden" id="editCustId">
                <div class="drawer-card">
                    <div class="drawer-card-title">Customer Details</div>

                    <div class="drawer-form-grid">
                        <div class="drawer-field-row">
                            <label>Customer Name <span class="req">*</span></label>
                            <input type="text" id="editCustName" class="input" required>
                        </div>
                        <div class="drawer-field-row">
                            <label>Contact ID</label>
                            <input type="text" id="editCustRefId" class="input" placeholder="Auto (e.g. CU00001)">
                        </div>

                        <div class="drawer-field-row">
                            <label>Contact No.1 <span class="req">*</span></label>
                            <div class="prefix-group">
                                <span class="prefix-box">+94</span>
                                <input type="text" id="editCustPhone1" class="input" placeholder="771234567" required>
                            </div>
                        </div>
                        <div class="drawer-field-row">
                            <label>Contact No.2</label>
                            <div class="prefix-group">
                                <span class="prefix-box">+94</span>
                                <input type="text" id="editCustPhone2" class="input" placeholder="Optional">
                            </div>
                        </div>
                    </div>

                    <div class="drawer-field-full">
                        <label>Shipping Address <span class="req">*</span></label>
                        <input type="text" id="editCustAddress" class="input" required>
                    </div>

                    <div class="drawer-form-grid" style="margin-top:14px;">
                        <div class="drawer-field-row">
                            <label>City</label>
                            <select id="editCustCity" class="input">
                                <option value="">Select City...</option>
                            </select>
                        </div>
                        <div class="drawer-field-row">
                            <label>Email</label>
                            <input type="email" id="editCustEmail" class="input" placeholder="customer@example.com">
                        </div>
                    </div>
                </div>
            </form>
            <div class="drawer-footer">
                <button type="button" class="btn btn-drawer-back" id="btnBackCustomerDrawer" title="Go back">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    <span>Back</span>
                </button>
                <button type="button" class="btn btn-secondary" id="btnClearCustomer">Clear</button>
                <button type="submit" form="customerForm" class="btn btn-primary" id="btnSaveCustomer">Save</button>
                <button type="button" class="btn btn-secondary hidden" id="btnCloseCustomerView">Close</button>
            </div>
        </aside>
    </div>

    <!-- Order Details Modal -->
    <div id="orderModal" class="modal hidden">
        <div class="modal-backdrop" id="modalBackdrop"></div>
        <div class="modal-dialog modal-dialog-lg">
            <div class="modal-header">
                <div class="modal-header-meta">
                    <h3 id="modalOrderTitle">Order Details</h3>
                    <div id="modalOrderSubtitle" class="modal-header-sub"></div>
                </div>
                <button type="button" class="btn-close" id="btnCloseModal" title="Close modal">&times;</button>
            </div>
            <div class="modal-body modal-body-scrollable" id="modalOrderBody"></div>
        </div>
    </div>

    <!-- WhatsApp / SMS Customer Notification Modal -->
    <div id="notifyModal" class="modal hidden">
        <div class="modal-backdrop" id="notifyModalBackdrop"></div>
        <div class="modal-content" style="max-width:560px;">
            <div class="modal-header">
                <div>
                    <h3 id="notifyModalTitle" style="margin:0; font-size:17px; font-weight:800;">Customer Notification</h3>
                    <div id="notifyModalSub" style="font-size:12px; color:#64748b; margin-top:2px;">1-Click WhatsApp &amp; SMS Gateway</div>
                </div>
                <button type="button" class="icon-btn" id="btnCloseNotifyModal" title="Close">&times;</button>
            </div>
            <div style="padding:18px 22px;">
                <input type="hidden" id="notifyOrderId" value="0">
                <input type="hidden" id="notifyTemplateKey" value="confirmed">

                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:11.5px; font-weight:700; color:#475569; margin-bottom:6px;">QUICK MESSAGE TEMPLATES</label>
                    <div id="notifyTemplateTabs" style="display:flex; flex-wrap:wrap; gap:6px;"></div>
                </div>

                <div class="form-group" style="margin-bottom:12px;">
                    <label for="notifyPhone" style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Recipient Phone *</label>
                    <input type="text" id="notifyPhone" class="form-control" placeholder="0771234567" required>
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="notifyMessage" style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Message Preview (Editable) *</label>
                    <textarea id="notifyMessage" class="form-control" rows="6" style="line-height:1.5; font-size:13px;"></textarea>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding-top:12px; border-top:1px solid var(--border);">
                    <span id="notifySmsModeBadge" class="brand-tag-pill" style="font-size:11px;">SMS Mode: Sandbox</span>
                    <div style="display:flex; gap:8px;">
                        <button type="button" class="btn btn-secondary" id="btnSendSmsNotify">&#128233; Send SMS</button>
                        <button type="button" class="btn btn-primary" id="btnSendWaNotify" style="background:#16a34a;">&#128172; Send via WhatsApp</button>
                    </div>
                </div>

                <div id="notifyHistoryWrap" style="margin-top:16px; padding-top:12px; border-top:1px dashed var(--border);">
                    <div style="font-size:11px; font-weight:800; color:#64748b; text-transform:uppercase; margin-bottom:6px;">Recent Notification Log</div>
                    <div id="notifyHistoryList" style="display:flex; flex-direction:column; gap:6px; max-height:150px; overflow-y:auto;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="toast-container"></div>
