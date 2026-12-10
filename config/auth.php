<?php
/**
 * Authentication & Role-Based Access Control (RBAC) Helper
 * Roles: admin, operator, packing, accounts
 */

const OMS_ROLE_LABELS = [
    'admin'    => 'Admin',
    'operator' => 'Order Operator',
    'packing'  => 'Packing Staff',
    'accounts' => 'Accounts',
];

const OMS_ROLE_PERMISSIONS = [
    'admin' => [
        'view_dashboard', 'view_orders', 'create_order', 'edit_order', 'update_order_status',
        'dispatch_orders', 'manage_returns', 'view_products', 'manage_products', 'delete_products',
        'view_customers', 'manage_customers', 'delete_customers', 'manage_courier_api', 'manage_users',
        'manage_payments', 'manage_inventory', 'manage_settings', 'view_reports',
    ],
    'operator' => [
        'view_dashboard', 'view_orders', 'create_order', 'edit_order', 'update_order_status',
        'dispatch_orders', 'manage_returns', 'view_products', 'manage_products',
        'view_customers', 'manage_customers', 'manage_payments', 'manage_inventory', 'view_reports',
    ],
    'packing' => [
        'view_orders', 'update_order_status', 'dispatch_orders', 'manage_returns', 'view_products',
        'manage_inventory',
    ],
    'accounts' => [
        'view_dashboard', 'view_orders', 'manage_returns', 'view_products', 'view_customers',
        'manage_payments', 'view_reports',
    ],
];

function startOmsSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function getRolePermissions(string $role): array
{
    return OMS_ROLE_PERMISSIONS[$role] ?? [];
}

function getRoleLabel(string $role): string
{
    return OMS_ROLE_LABELS[$role] ?? ucfirst($role);
}

function getDefaultLandingPage(string $role): string
{
    return in_array('view_dashboard', getRolePermissions($role), true) ? 'index.php' : 'orders.php';
}

function currentUser(): ?array
{
    startOmsSession();
    if (empty($_SESSION['oms_user']) || !is_array($_SESSION['oms_user'])) {
        return null;
    }
    $u = $_SESSION['oms_user'];
    $u['role_label']  = getRoleLabel((string) ($u['role'] ?? 'operator'));
    $u['permissions'] = getRolePermissions((string) ($u['role'] ?? 'operator'));
    return $u;
}

function hasPermission(string $permission, ?array $user = null): bool
{
    $u = $user ?? currentUser();
    if (!$u) return false;
    return in_array($permission, $u['permissions'] ?? [], true);
}

function getUserInitials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    if (count($parts) >= 2) {
        return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    }
    return strtoupper(substr($parts[0] ?? 'U', 0, 2));
}

/**
 * Guard for HTML pages: redirects to login.php if unauthenticated,
 * renders 403 Access Denied if missing required permission.
 */
function requireAuth(?string $permission = null): array
{
    $user = currentUser();
    if (!$user) {
        $next = urlencode($_SERVER['REQUEST_URI'] ?? 'index.php');
        header('Location: login.php?next=' . $next);
        exit;
    }

    if ($permission !== null && !hasPermission($permission, $user)) {
        http_response_code(403);
        $fallback = getDefaultLandingPage($user['role']);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Access Denied — Hetxa OMS</title>';
        echo '<link rel="stylesheet" href="assets/css/style.css"></head><body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;">';
        echo '<div class="card" style="max-width:460px;width:100%;padding:32px;text-align:center;">';
        echo '<div style="font-size:40px;margin-bottom:10px;">&#128274;</div>';
        echo '<h2 style="margin-bottom:8px;">Access Denied (403)</h2>';
        echo '<p class="muted" style="margin-bottom:18px;">Your role (<strong>' . htmlspecialchars($user['role_label']) . '</strong>) does not have permission to view this page.</p>';
        echo '<a href="' . htmlspecialchars($fallback) . '" class="btn btn-primary">Go Back to Allowed Page</a>';
        echo '</div></body></html>';
        exit;
    }

    return $user;
}

/**
 * Guard for JSON API endpoints: returns 401/403 JSON instead of HTML redirect.
 */
function requireApiAuth(?string $permission = null): array
{
    $user = currentUser();
    if (!$user) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'error' => 'Authentication required. Please log in.']);
        exit;
    }

    if ($permission !== null && !hasPermission($permission, $user)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'error'  => "Access denied: role '{$user['role_label']}' lacks '{$permission}' permission.",
        ]);
        exit;
    }

    return $user;
}


/**
 * Load company profile & invoice/label customization settings with safe defaults.
 */
function getCompanySettings(PDO $pdo, int $companyId = 1): array
{
    static $cache = [];
    if (isset($cache[$companyId])) {
        return $cache[$companyId];
    }

    $defaults = [
        'id'             => $companyId,
        'name'           => 'Hetxa Demo Store',
        'phone'          => '',
        'email'          => '',
        'address'        => '',
        'logo_path'      => 'assets/img/hetxa-logo.png',
        'invoice_footer' => 'Thank you for shopping with us!',
        'label_note'     => 'Handle with care. Check parcel before accepting.',
    ];

    try {
        $stmt = $pdo->prepare('
            SELECT id, name, phone, email, address, logo_path, invoice_footer, label_note,
                   sms_api_url, sms_api_key, sms_sender_id
            FROM companies
            WHERE id = ?
            LIMIT 1
        ');
        $stmt->execute([$companyId]);
        $row = $stmt->fetch();
        if ($row) {
            foreach ($defaults as $k => $v) {
                if (!isset($row[$k]) || $row[$k] === null || $row[$k] === '') {
                    $row[$k] = $v;
                }
            }
            $cache[$companyId] = $row;
            return $row;
        }
    } catch (Throwable $e) {
        // Fallback to defaults if migration not yet run
    }

    $cache[$companyId] = $defaults;
    return $defaults;
}
