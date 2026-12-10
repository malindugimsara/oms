<?php
/**
 * View: Company Profile & Invoice / Shipping Label Customization (Admin Only)
 */
?>
<section id="tab-settings" class="tab-panel active">
    <div class="orders-page-wrap">

        <!-- Top Page Header -->
        <div class="orders-page-header">
            <div class="orders-header-left">
                <h1 class="orders-main-title">Company &amp; Print Settings</h1>
                <p class="orders-sub-title">Customize your store name, logo, contact details, invoice footer, and 4&times;6 shipping label notes.</p>
            </div>
        </div>

        <form id="companySettingsForm" enctype="multipart/form-data">
            <div class="settings-grid-2">
                <!-- Left: Store Identity & Contact -->
                <div class="card orders-main-card px-surface-card">
                    <div class="px-card-head">
                        <div class="px-card-alert-head">
                            <span class="px-card-badge-ic px-ic-orange">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            </span>
                            <div>
                                <h3>Store Profile &amp; Contact Details</h3>
                                <span class="px-card-sub">Shown across sidebar, login, invoices &amp; 4&times;6 thermal waybills</span>
                            </div>
                        </div>
                    </div>
                    <div class="px-card-body">
                        <div class="form-group" style="margin-bottom:14px;">
                            <label for="setCompanyName" class="px-field-label">Store / Company Name *</label>
                            <input type="text" id="setCompanyName" name="name" class="form-control" placeholder="e.g. Hetxa Demo Store" required>
                        </div>

                        <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                            <div class="form-group">
                                <label for="setCompanyPhone" class="px-field-label">Phone / Hotline</label>
                                <input type="text" id="setCompanyPhone" name="phone" class="form-control" placeholder="e.g. 011 234 5678">
                            </div>
                            <div class="form-group">
                                <label for="setCompanyEmail" class="px-field-label">Support Email</label>
                                <input type="email" id="setCompanyEmail" name="email" class="form-control" placeholder="e.g. orders@hetxa.lk">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom:14px;">
                            <label for="setCompanyAddress" class="px-field-label">Business / Return Address</label>
                            <textarea id="setCompanyAddress" name="address" class="form-control" rows="2" placeholder="No 12, Galle Road, Colombo 03"></textarea>
                        </div>

                        <div class="form-group" style="margin-bottom:14px;">
                            <label for="setInvoiceFooter" class="px-field-label">Invoice Footer Message</label>
                            <input type="text" id="setInvoiceFooter" name="invoice_footer" class="form-control" placeholder="e.g. Thank you for shopping with us!">
                        </div>

                        <div class="form-group" style="margin-bottom:4px;">
                            <label for="setLabelNote" class="px-field-label">4&times;6 Label Default Footer / Handling Note</label>
                            <input type="text" id="setLabelNote" name="label_note" class="form-control" placeholder="e.g. Handle with care. Check parcel before accepting.">
                        </div>

                        <div class="px-settings-section-divider">
                            <div class="px-card-alert-head" style="margin-bottom:12px;">
                                <span class="px-card-badge-ic px-ic-slate">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                </span>
                                <div>
                                    <h3 style="margin:0; font-size:14px; font-weight:800; color:#111317;">SMS Gateway API</h3>
                                    <span class="px-card-sub">Optional &mdash; automatically uses Sandbox mode if left blank</span>
                                </div>
                            </div>
                            <div class="form-group" style="margin-bottom:12px;">
                                <label for="setSmsApiUrl" class="px-field-label">SMS Gateway URL (Text.lk / Notify.lk / Custom Webhook)</label>
                                <input type="text" id="setSmsApiUrl" name="sms_api_url" class="form-control" placeholder="https://app.notify.lk/api/v1/send?api_key={api_key}&amp;sender_id={sender_id}&amp;to={to}&amp;message={message}">
                            </div>
                            <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                <div class="form-group">
                                    <label for="setSmsApiKey" class="px-field-label">SMS API Key / Token</label>
                                    <input type="text" id="setSmsApiKey" name="sms_api_key" class="form-control" placeholder="Leave blank for Sandbox mode">
                                </div>
                                <div class="form-group">
                                    <label for="setSmsSenderId" class="px-field-label">Sender ID</label>
                                    <input type="text" id="setSmsSenderId" name="sms_sender_id" class="form-control" placeholder="HetxaOMS">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Brand Logo Upload & Live Preview -->
                <div class="card orders-main-card px-surface-card">
                    <div class="px-card-head">
                        <div class="px-card-alert-head">
                            <span class="px-card-badge-ic px-ic-amber">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            </span>
                            <div>
                                <h3>Brand Logo</h3>
                                <span class="px-card-sub">Used on Sidebar, Login &amp; Printed Invoices</span>
                            </div>
                        </div>
                    </div>
                    <div class="px-card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                        <div>
                            <div class="logo-preview-box">
                                <img id="setLogoPreview" src="assets/img/hetxa-logo.png" alt="Company Logo" style="max-height:72px; max-width:220px; object-fit:contain;">
                            </div>

                            <div class="form-group" style="margin-top:16px;">
                                <label for="setLogoFile" class="px-field-label">Upload New Logo (PNG, JPG, WEBP, SVG &mdash; Max 3MB)</label>
                                <input type="file" id="setLogoFile" name="logo_file" class="form-control" accept=".png,.jpg,.jpeg,.webp,.svg" style="padding:7px;">
                            </div>

                            <label style="display:inline-flex; align-items:center; gap:8px; margin-top:12px; font-size:12.5px; font-weight:600; color:#64748b; cursor:pointer;">
                                <input type="checkbox" id="setResetLogo" name="reset_logo" value="1">
                                Reset to default Hetxa logo
                            </label>
                        </div>

                        <div style="padding-top:18px; border-top:1px solid #f1f3f6; margin-top:22px; display:flex; justify-content:flex-end; gap:10px;">
                            <button type="submit" class="btn btn-add-order-hero" id="btnSaveSettings" style="padding:0 22px;">Save Company Settings</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- 1-Click Database Backup Card (Admin Only) -->
        <div class="card orders-main-card px-surface-card" id="dbBackupCard">
            <div class="px-card-head">
                <div class="px-card-alert-head">
                    <span class="px-card-badge-ic px-ic-green">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                    </span>
                    <div>
                        <h3>1-Click Database Backup (SQL Export)</h3>
                        <span class="px-card-sub">Download a complete MySQL / MariaDB snapshot of all orders, customers, stock, expenses &amp; settings</span>
                    </div>
                </div>
                <button type="button" class="btn btn-save-dark" id="btnDownloadSqlBackup">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Download SQL Backup (.sql)</span>
                </button>
            </div>
            <div class="px-card-body">
                <div class="kpi-grid-4">
                    <div class="px-sec-row" style="flex-direction:column; align-items:flex-start; gap:4px;">
                        <span style="font-size:10.5px; font-weight:800; color:#64748b; text-transform:uppercase;">Database Name</span>
                        <strong id="dbInfoName" style="font-family:var(--font-mono); font-size:15px;">oms</strong>
                    </div>
                    <div class="px-sec-row" style="flex-direction:column; align-items:flex-start; gap:4px;">
                        <span style="font-size:10.5px; font-weight:800; color:#64748b; text-transform:uppercase;">Tables &amp; Records</span>
                        <strong id="dbInfoTables" style="font-family:var(--font-mono); font-size:15px;">Loading...</strong>
                    </div>
                    <div class="px-sec-row" style="flex-direction:column; align-items:flex-start; gap:4px;">
                        <span style="font-size:10.5px; font-weight:800; color:#64748b; text-transform:uppercase;">Storage Size</span>
                        <strong id="dbInfoSize" style="font-family:var(--font-mono); font-size:15px;">0.00 MB</strong>
                    </div>
                    <div class="px-sec-row" style="flex-direction:column; align-items:flex-start; gap:4px;">
                        <span style="font-size:10.5px; font-weight:800; color:#64748b; text-transform:uppercase;">Last Backup</span>
                        <strong id="dbInfoLastBackup" style="font-size:13px;">Never exported</strong>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>
