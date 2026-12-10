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
                <div class="card orders-main-card" style="padding:22px;">
                    <h2 style="margin:0 0 16px; font-size:16px; font-weight:700; color:#111317;">Store Profile &amp; Contact Details</h2>

                    <div class="form-group" style="margin-bottom:14px;">
                        <label for="setCompanyName" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Store / Company Name *</label>
                        <input type="text" id="setCompanyName" name="name" class="form-control" placeholder="e.g. Hetxa Demo Store" required>
                    </div>

                    <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                        <div class="form-group">
                            <label for="setCompanyPhone" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Phone / Hotline</label>
                            <input type="text" id="setCompanyPhone" name="phone" class="form-control" placeholder="e.g. 011 234 5678">
                        </div>
                        <div class="form-group">
                            <label for="setCompanyEmail" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Support Email</label>
                            <input type="email" id="setCompanyEmail" name="email" class="form-control" placeholder="e.g. orders@hetxa.lk">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:14px;">
                        <label for="setCompanyAddress" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Business / Return Address</label>
                        <textarea id="setCompanyAddress" name="address" class="form-control" rows="2" placeholder="No 12, Galle Road, Colombo 03"></textarea>
                    </div>

                    <div class="form-group" style="margin-bottom:14px;">
                        <label for="setInvoiceFooter" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Invoice Footer Message</label>
                        <input type="text" id="setInvoiceFooter" name="invoice_footer" class="form-control" placeholder="e.g. Thank you for shopping with us!">
                    </div>

                    <div class="form-group" style="margin-bottom:16px;">
                        <label for="setLabelNote" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">4&times;6 Label Default Footer / Handling Note</label>
                        <input type="text" id="setLabelNote" name="label_note" class="form-control" placeholder="e.g. Handle with care. Check parcel before accepting.">
                    </div>

                    <div style="padding-top:14px; border-top:1px dashed var(--border);">
                        <h3 style="margin:0 0 10px; font-size:14px; font-weight:700; color:#111317;">SMS Gateway API (Optional — Sandbox if Blank)</h3>
                        <div class="form-group" style="margin-bottom:10px;">
                            <label for="setSmsApiUrl" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">SMS Gateway URL (Text.lk / Notify.lk / Custom Webhook)</label>
                            <input type="text" id="setSmsApiUrl" name="sms_api_url" class="form-control" placeholder="https://app.notify.lk/api/v1/send?api_key={api_key}&amp;sender_id={sender_id}&amp;to={to}&amp;message={message}">
                        </div>
                        <div class="form-row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                            <div class="form-group">
                                <label for="setSmsApiKey" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">SMS API Key / Token</label>
                                <input type="text" id="setSmsApiKey" name="sms_api_key" class="form-control" placeholder="Leave blank for Sandbox mode">
                            </div>
                            <div class="form-group">
                                <label for="setSmsSenderId" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Sender ID</label>
                                <input type="text" id="setSmsSenderId" name="sms_sender_id" class="form-control" placeholder="HetxaOMS">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Brand Logo Upload & Live Preview -->
                <div class="card orders-main-card" style="padding:22px; display:flex; flex-direction:column; justify-content:space-between;">
                    <div>
                        <h2 style="margin:0 0 16px; font-size:16px; font-weight:700; color:#111317;">Brand Logo (Sidebar, Login &amp; Invoice)</h2>

                        <div class="logo-preview-box">
                            <img id="setLogoPreview" src="assets/img/hetxa-logo.png" alt="Company Logo" style="max-height:72px; max-width:220px; object-fit:contain;">
                        </div>

                        <div class="form-group" style="margin-top:14px;">
                            <label for="setLogoFile" style="display:block; font-size:12px; font-weight:700; margin-bottom:5px; color:#334155;">Upload New Logo (PNG, JPG, WEBP, SVG — Max 3MB)</label>
                            <input type="file" id="setLogoFile" name="logo_file" class="form-control" accept=".png,.jpg,.jpeg,.webp,.svg" style="padding:7px;">
                        </div>

                        <label style="display:inline-flex; align-items:center; gap:7px; margin-top:10px; font-size:12.5px; color:#64748b; cursor:pointer;">
                            <input type="checkbox" id="setResetLogo" name="reset_logo" value="1">
                            Reset to default Hetxa logo
                        </label>
                    </div>

                    <div style="padding-top:18px; border-top:1px solid #eef0f4; margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                        <button type="submit" class="btn btn-primary" id="btnSaveSettings" style="padding:10px 22px;">Save Company Settings</button>
                    </div>
                </div>
            </div>
        </form>

    </div>
</section>
