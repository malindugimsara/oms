<?php
/**
 * Shared Layout Header (Auth Guard, HTML head, Sidebar, Main wrapper, Topbar)
 * Expects $pageKey and $pageTitle to be set before requiring.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

$pageKey   = $pageKey ?? 'dashboard';
$pageTitle = $pageTitle ?? 'Hetxa OMS';

$pagePermMap = [
    'dashboard'          => 'view_dashboard',
    'orders'             => 'view_orders',
    'create-order'       => !empty($_GET['edit']) ? 'edit_order' : 'create_order',
    'products'           => 'view_products',
    'customers'          => 'view_customers',
    'dispatch'           => 'dispatch_orders',
    'scan-pack'          => 'update_order_status',
    'returns'            => 'manage_returns',
    'cod-reconciliation' => 'manage_payments',
    'expenses'           => 'manage_payments',
    'inventory'          => 'manage_inventory',
    'reports'            => 'view_reports',
    'courier-rates'      => 'manage_settings',
    'users'              => 'manage_users',
    'audit-log'          => 'manage_users',
    'settings'           => 'manage_settings',
    'rate-calc'          => null,
    'profile'            => null,
];
$requiredPermission = $requiredPermission ?? ($pagePermMap[$pageKey] ?? null);
$currentUser        = requireAuth($requiredPermission);
$companySettings    = getCompanySettings($pdo, (int) ($currentUser['company_id'] ?? 1));
$csrfToken          = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <title><?= htmlspecialchars($pageTitle) ?> — Hetxa OMS</title>
    <link rel="icon" type="image/png" href="assets/img/fav.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        window.OMS_CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
        window.CURRENT_USER = <?= json_encode([
            'id'          => $currentUser['id'],
            'name'        => $currentUser['name'],
            'email'       => $currentUser['email'],
            'role'        => $currentUser['role'],
            'role_label'  => $currentUser['role_label'],
            'permissions' => $currentUser['permissions'],
        ]) ?>;

        // Global Same-Origin CSRF Header Injector for all state-changing fetch() calls
        (function () {
            if (!window.fetch || window.__OMS_CSRF_FETCH_WRAPPED__) return;
            window.__OMS_CSRF_FETCH_WRAPPED__ = true;
            const origFetch = window.fetch.bind(window);
            window.fetch = function (input, init) {
                const reqInit = init ? Object.assign({}, init) : {};
                const method = String(
                    reqInit.method || (input && typeof input === 'object' && input.method) || 'GET'
                ).toUpperCase();

                if (method !== 'GET' && method !== 'HEAD' && method !== 'OPTIONS') {
                    const urlStr = typeof input === 'string' ? input : (input && input.url ? input.url : '');
                    const isSameOrigin = !/^https?:\/\//i.test(urlStr) || urlStr.startsWith(window.location.origin);
                    if (isSameOrigin && window.OMS_CSRF_TOKEN) {
                        const headers = new Headers(
                            reqInit.headers || (input && typeof input === 'object' && input.headers ? input.headers : undefined)
                        );
                        if (!headers.has('X-CSRF-Token')) {
                            headers.set('X-CSRF-Token', window.OMS_CSRF_TOKEN);
                        }
                        reqInit.headers = headers;
                    }
                }
                return origFetch(input, reqInit);
            };
        })();
    </script>
</head>
<body data-page="<?= htmlspecialchars($pageKey) ?>">
    <script>
        try {
            if (localStorage.getItem('oms_sidebar_collapsed') === '1') {
                document.body.classList.add('sidebar-is-collapsed');
            }
        } catch (e) {}
    </script>
    <div class="mobile-sidebar-backdrop" id="mobileSidebarBackdrop"></div>
    <div class="app-layout">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <?php require __DIR__ . '/topbar.php'; ?>
