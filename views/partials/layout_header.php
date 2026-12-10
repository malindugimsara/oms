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
    'returns'            => 'manage_returns',
    'cod-reconciliation' => 'manage_payments',
    'inventory'          => 'manage_inventory',
    'reports'            => 'view_reports',
    'courier-rates'      => 'manage_settings',
    'users'              => 'manage_users',
    'settings'           => 'manage_settings',
    'rate-calc'          => null,
];
$requiredPermission = $requiredPermission ?? ($pagePermMap[$pageKey] ?? null);
$currentUser        = requireAuth($requiredPermission);
$companySettings    = getCompanySettings($pdo, (int) ($currentUser['company_id'] ?? 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — Hetxa OMS</title>
    <link rel="icon" type="image/png" href="assets/img/fav.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        window.CURRENT_USER = <?= json_encode([
            'id'          => $currentUser['id'],
            'name'        => $currentUser['name'],
            'email'       => $currentUser['email'],
            'role'        => $currentUser['role'],
            'role_label'  => $currentUser['role_label'],
            'permissions' => $currentUser['permissions'],
        ]) ?>;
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
