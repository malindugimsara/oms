<?php
/**
 * View: My Profile & Change Password (Available to All Logged-In Staff Roles)
 */
$roleKey   = $currentUser['role'] ?? 'operator';
$roleClass = 'role-' . preg_replace('/[^a-z]/', '', strtolower($roleKey));
?>
<section id="tab-profile" class="tab-panel active">
    <div class="orders-page-wrap">

        <!-- Top Page Header -->
        <div class="orders-page-header">
            <div class="orders-header-left">
                <h1 class="orders-main-title">My Profile &amp; Security</h1>
                <p class="orders-sub-title">Update your display name, email address, and keep your staff password secure.</p>
            </div>
            <div class="orders-header-right">
                <span class="role-pill <?= htmlspecialchars($roleClass) ?>" id="profHeaderRolePill">
                    <?= htmlspecialchars($currentUser['role_label'] ?? 'Staff') ?>
                </span>
            </div>
        </div>

        <div class="px-profile-grid">
            <!-- LEFT COLUMN: Account Overview + Edit Profile + Permissions -->
            <div class="px-profile-col">
                <div class="card px-surface-card">
                    <div class="px-card-head">
                        <div class="px-card-alert-head">
                            <span class="px-card-badge-ic px-ic-orange">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </span>
                            <div>
                                <h3>Account Details</h3>
                                <span class="px-card-sub">Personal identity shown in orders, logs &amp; workspace header</span>
                            </div>
                        </div>
                    </div>

                    <div class="px-card-body">
                        <div class="px-profile-hero-strip">
                            <div class="px-profile-big-avatar" id="profAvatarInitials">
                                <?= htmlspecialchars(getUserInitials($currentUser['name'] ?? 'U')) ?>
                            </div>
                            <div class="px-profile-hero-meta">
                                <strong id="profDisplayName"><?= htmlspecialchars($currentUser['name'] ?? 'User') ?></strong>
                                <span id="profDisplayEmail"><?= htmlspecialchars($currentUser['email'] ?? '') ?></span>
                                <div class="px-profile-meta-badges">
                                    <span class="px-kpi-pill px-pill-green">&#9679; Active Account</span>
                                    <span class="px-kpi-pill px-pill-neutral" id="profLastLogin">Last login: —</span>
                                </div>
                            </div>
                        </div>

                        <form id="profileDetailsForm" style="margin-top:18px;">
                            <div class="form-group" style="margin-bottom:14px;">
                                <label for="profName" class="px-field-label">Full Name *</label>
                                <input type="text" id="profName" class="form-control" value="<?= htmlspecialchars($currentUser['name'] ?? '') ?>" placeholder="Enter your full name" required minlength="2" maxlength="100">
                            </div>

                            <div class="form-group" style="margin-bottom:18px;">
                                <label for="profEmail" class="px-field-label">Email Address (Login ID) *</label>
                                <input type="email" id="profEmail" class="form-control" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>" placeholder="you@hetxa.lk" required>
                            </div>

                            <div style="display:flex; justify-content:flex-end; padding-top:14px; border-top:1px solid #f1f3f6;">
                                <button type="submit" class="btn btn-add-order-hero" id="btnSaveProfile">
                                    Save Profile Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Role Permissions Card -->
                <div class="card px-surface-card">
                    <div class="px-card-head">
                        <div class="px-card-alert-head">
                            <span class="px-card-badge-ic px-ic-slate">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </span>
                            <div>
                                <h3>Assigned Role Permissions</h3>
                                <span class="px-card-sub">Modules unlocked for your role (<?= htmlspecialchars($currentUser['role_label'] ?? 'Staff') ?>)</span>
                            </div>
                        </div>
                    </div>
                    <div class="px-card-body">
                        <div class="px-perm-chips-grid" id="profPermChips">
                            <?php foreach (($currentUser['permissions'] ?? []) as $perm): ?>
                                <span class="px-perm-chip">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#15803d" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $perm))) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Change Password + Session Security -->
            <div class="px-profile-col">
                <div class="card px-surface-card">
                    <div class="px-card-head">
                        <div class="px-card-alert-head">
                            <span class="px-card-badge-ic px-ic-amber">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <div>
                                <h3>Change Password</h3>
                                <span class="px-card-sub">Use at least 8 characters with numbers or symbols</span>
                            </div>
                        </div>
                    </div>

                    <div class="px-card-body">
                        <form id="profilePasswordForm">
                            <div class="form-group" style="margin-bottom:14px;">
                                <label for="profCurrentPwd" class="px-field-label">Current Password *</label>
                                <div class="px-pwd-input-wrap">
                                    <input type="password" id="profCurrentPwd" class="form-control" placeholder="Enter current password" autocomplete="current-password" required>
                                    <button type="button" class="px-pwd-eye" data-target="profCurrentPwd" title="Show / hide password" aria-label="Toggle visibility">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom:10px;">
                                <label for="profNewPwd" class="px-field-label">New Password *</label>
                                <div class="px-pwd-input-wrap">
                                    <input type="password" id="profNewPwd" class="form-control" placeholder="Minimum 8 characters" autocomplete="new-password" required minlength="8">
                                    <button type="button" class="px-pwd-eye" data-target="profNewPwd" title="Show / hide password" aria-label="Toggle visibility">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <div class="px-pwd-strength" id="pwdStrengthBox">
                                    <div class="px-pwd-bars">
                                        <span></span><span></span><span></span><span></span>
                                    </div>
                                    <small id="pwdStrengthText">Enter a new password</small>
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom:18px;">
                                <label for="profConfirmPwd" class="px-field-label">Confirm New Password *</label>
                                <div class="px-pwd-input-wrap">
                                    <input type="password" id="profConfirmPwd" class="form-control" placeholder="Re-enter new password" autocomplete="new-password" required minlength="8">
                                    <button type="button" class="px-pwd-eye" data-target="profConfirmPwd" title="Show / hide password" aria-label="Toggle visibility">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div style="display:flex; justify-content:flex-end; padding-top:14px; border-top:1px solid #f1f3f6;">
                                <button type="submit" class="btn btn-save-dark" id="btnChangePassword">
                                    Update Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Session & Security Status Card -->
                <div class="card px-surface-card">
                    <div class="px-card-head">
                        <div class="px-card-alert-head">
                            <span class="px-card-badge-ic px-ic-green">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            </span>
                            <div>
                                <h3>Session Security</h3>
                                <span class="px-card-sub">Active workspace protection status</span>
                            </div>
                        </div>
                    </div>
                    <div class="px-card-body">
                        <div class="px-sec-status-list">
                            <div class="px-sec-row">
                                <div>
                                    <strong>CSRF Token Protection</strong>
                                    <span>All API &amp; form writes verified per session</span>
                                </div>
                                <span class="px-kpi-pill px-pill-green">Protected</span>
                            </div>
                            <div class="px-sec-row">
                                <div>
                                    <strong>HTTPOnly &amp; SameSite Session</strong>
                                    <span>Protected against script cookie theft</span>
                                </div>
                                <span class="px-kpi-pill px-pill-green">Active</span>
                            </div>
                            <div class="px-sec-row">
                                <div>
                                    <strong>Sign Out of Workspace</strong>
                                    <span>End current session on this browser</span>
                                </div>
                                <a href="logout.php" class="btn btn-clean-ghost" style="height:32px; color:#dc2626 !important; border-color:#fecaca !important;">Sign Out</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>
