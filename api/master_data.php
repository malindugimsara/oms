<?php
/**
 * API Endpoint: Master Data for UI Dropdowns & Customer Phone Lookup
 * GET /api/master_data.php
 * Optional ?phone=077... for quick customer lookup
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth();
$companyId = (int) ($authUser['company_id'] ?? 1);

try {
    if (isset($_GET['phone'])) {
        $phone = trim((string) $_GET['phone']);
        $stmt  = $pdo->prepare('
            SELECT id, name, phone, alt_phone, address, city_id, rto_count
            FROM customers
            WHERE company_id = ? AND phone = ?
            LIMIT 1
        ');
        $stmt->execute([$companyId, $phone]);
        $customer = $stmt->fetch();

        echo json_encode([
            'status'   => 'success',
            'customer' => $customer ?: null,
        ], JSON_PRETTY_PRINT);
        exit;
    }

    $cities = $pdo->query('
        SELECT c.id, c.name, c.postal_code, d.name AS district_name
        FROM cities c
        INNER JOIN districts d ON d.id = c.district_id
        ORDER BY d.name ASC, c.name ASC
    ')->fetchAll();

    $prodStmt = $pdo->prepare('
        SELECT id, sku, name, selling_price, cost_price, weight_grams, stock_qty, reserved_qty, low_stock_threshold,
               (stock_qty - reserved_qty) AS available_qty
        FROM products
        WHERE company_id = ?
        ORDER BY name ASC
    ');
    $prodStmt->execute([$companyId]);
    $products = $prodStmt->fetchAll();

    $varStmt = $pdo->prepare('
        SELECT id, product_id, variant_name, size, color, sku, price_override, cost_override,
               stock_qty, reserved_qty, (stock_qty - reserved_qty) AS available_qty
        FROM product_variants
        WHERE company_id = ? AND is_active = 1
        ORDER BY id ASC
    ');
    $varStmt->execute([$companyId]);
    $varByProd = [];
    foreach ($varStmt->fetchAll() as $v) {
        $varByProd[(int) $v['product_id']][] = $v;
    }
    foreach ($products as &$p) {
        $p['variants'] = $varByProd[(int) $p['id']] ?? [];
    }

    $courStmt = $pdo->prepare('
        SELECT id, name, code FROM couriers WHERE company_id = ? AND is_active = 1 ORDER BY name ASC
    ');
    $courStmt->execute([$companyId]);
    $couriers = $courStmt->fetchAll();

    $custStmt = $pdo->prepare('
        SELECT c.id, c.reference_id, c.name, c.phone, c.alt_phone, c.email, c.address, c.city_id, c.rto_count,
               ct.name AS city_name
        FROM customers c
        LEFT JOIN cities ct ON ct.id = c.city_id
        WHERE c.company_id = ?
        ORDER BY c.name ASC
    ');
    $custStmt->execute([$companyId]);
    $customers = $custStmt->fetchAll();

    $userStmt = $pdo->prepare('
        SELECT id, name, role FROM users WHERE company_id = ? AND is_active = 1 ORDER BY name ASC
    ');
    $userStmt->execute([$companyId]);
    $users = $userStmt->fetchAll();

    echo json_encode([
        'status'    => 'success',
        'cities'    => $cities,
        'products'  => $products,
        'couriers'  => $couriers,
        'customers' => $customers,
        'users'     => $users,
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => 'Failed to load master data.']);
}
