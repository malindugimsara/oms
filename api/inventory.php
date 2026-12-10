<?php
/**
 * API Endpoint: Inventory Valuation, Low Stock Alerts & Stock Movement Log
 * GET  /api/inventory.php -> KPI stats, low-stock alerts, stock movement log, and products+variants list
 * POST /api/inventory.php -> Record stock purchase / adjustment / damaged write-off (updates product & optional variant)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth('manage_inventory');
$companyId = (int) ($authUser['company_id'] ?? 1);
$method    = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        $type   = trim((string) ($_GET['type'] ?? ''));
        $search = trim((string) ($_GET['search'] ?? ''));

        // 1. Low Stock Products
        $lowStmt = $pdo->prepare('
            SELECT id, sku, name, brand_name, unit_name, selling_price, cost_price,
                   stock_qty, reserved_qty, low_stock_threshold,
                   (stock_qty - reserved_qty) AS available_qty
            FROM products
            WHERE company_id = ? AND (stock_qty - reserved_qty) <= low_stock_threshold
            ORDER BY (stock_qty - reserved_qty) ASC, name ASC
        ');
        $lowStmt->execute([$companyId]);
        $lowStockProducts = $lowStmt->fetchAll();

        // 2. Inventory Valuation & Summary Stats
        $statStmt = $pdo->prepare('
            SELECT
                COUNT(*) AS total_products,
                SUM(CASE WHEN (stock_qty - reserved_qty) <= low_stock_threshold AND (stock_qty - reserved_qty) > 0 THEN 1 ELSE 0 END) AS low_stock_count,
                SUM(CASE WHEN (stock_qty - reserved_qty) <= 0 THEN 1 ELSE 0 END) AS out_of_stock_count,
                COALESCE(SUM(stock_qty * cost_price), 0) AS total_cost_value,
                COALESCE(SUM(stock_qty * selling_price), 0) AS total_retail_value
            FROM products
            WHERE company_id = ?
        ');
        $statStmt->execute([$companyId]);
        $stats = $statStmt->fetch() ?: [];

        // 3. Stock Movements Log
        $where  = ['sm.company_id = ?'];
        $params = [$companyId];

        $validTypes = ['initial', 'purchase', 'sale', 'return_restock', 'damaged_return', 'adjustment', 'order_cancel'];
        if ($type !== '' && in_array($type, $validTypes, true)) {
            $where[]  = 'sm.movement_type = ?';
            $params[] = $type;
        }
        if ($search !== '') {
            $like     = '%' . $search . '%';
            $where[]  = '(p.name LIKE ? OR p.sku LIKE ? OR sm.note LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $mvStmt = $pdo->prepare('
            SELECT
                sm.*,
                p.name AS product_name, p.sku AS product_sku, p.unit_name,
                pv.variant_name,
                u.name AS created_by_name
            FROM stock_movements sm
            INNER JOIN products p ON p.id = sm.product_id
            LEFT JOIN product_variants pv ON pv.id = sm.variant_id
            LEFT JOIN users u ON u.id = sm.created_by
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY sm.id DESC
            LIMIT 200
        ');
        $mvStmt->execute($params);
        $movements = $mvStmt->fetchAll();

        // 4. Products + active variants for the Adjustment modal
        $prodStmt = $pdo->prepare('
            SELECT id, sku, name, cost_price, selling_price, stock_qty, reserved_qty, low_stock_threshold,
                   (stock_qty - reserved_qty) AS available_qty
            FROM products
            WHERE company_id = ?
            ORDER BY name ASC
        ');
        $prodStmt->execute([$companyId]);
        $products = $prodStmt->fetchAll();

        $varStmt = $pdo->prepare('
            SELECT id, product_id, variant_name, size, color, stock_qty, reserved_qty
            FROM product_variants
            WHERE company_id = ? AND is_active = 1
            ORDER BY id ASC
        ');
        $varStmt->execute([$companyId]);
        $varMap = [];
        foreach ($varStmt->fetchAll() as $v) {
            $varMap[(int) $v['product_id']][] = $v;
        }
        foreach ($products as &$p) {
            $p['variants'] = $varMap[(int) $p['id']] ?? [];
        }

        echo json_encode([
            'status'             => 'success',
            'stats'              => $stats,
            'low_stock_products' => $lowStockProducts,
            'movements'          => $movements,
            'products'           => $products,
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to load inventory data.']);
    }
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Invalid JSON payload.']);
        exit;
    }

    $productId    = (int) ($input['product_id'] ?? 0);
    $variantId    = !empty($input['variant_id']) ? (int) $input['variant_id'] : null;
    $movementType = trim((string) ($input['movement_type'] ?? 'purchase'));
    $qty          = (int) ($input['qty'] ?? 0);
    $direction    = trim((string) ($input['direction'] ?? 'in')); // 'in' or 'out' for adjustments
    $unitCost     = isset($input['unit_cost']) && $input['unit_cost'] !== '' ? (float) $input['unit_cost'] : null;
    $note         = trim((string) ($input['note'] ?? ''));

    $allowed = ['purchase', 'adjustment', 'return_restock', 'damaged_return'];
    if ($productId <= 0 || $qty <= 0 || !in_array($movementType, $allowed, true)) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'Valid product, movement type, and quantity (> 0) are required.']);
        exit;
    }

    // Determine signed qty_change
    if ($movementType === 'purchase' || $movementType === 'return_restock') {
        $qtyChange = abs($qty);
    } elseif ($movementType === 'damaged_return') {
        $qtyChange = -abs($qty);
    } else {
        $qtyChange = $direction === 'out' ? -abs($qty) : abs($qty);
    }

    try {
        $pdo->beginTransaction();

        $pStmt = $pdo->prepare('SELECT id, name, stock_qty, cost_price FROM products WHERE id = ? AND company_id = ? FOR UPDATE');
        $pStmt->execute([$productId, $companyId]);
        $product = $pStmt->fetch();
        if (!$product) {
            throw new RuntimeException('Product not found.');
        }

        $newStock = max(0, (int) $product['stock_qty'] + $qtyChange);
        $pdo->prepare('UPDATE products SET stock_qty = ? WHERE id = ?')->execute([$newStock, $productId]);

        // Optionally update cost_price on purchase if provided
        if ($movementType === 'purchase' && $unitCost !== null && $unitCost > 0) {
            $pdo->prepare('UPDATE products SET cost_price = ? WHERE id = ?')->execute([$unitCost, $productId]);
        }

        if ($variantId !== null) {
            $vStmt = $pdo->prepare('SELECT id, stock_qty FROM product_variants WHERE id = ? AND product_id = ? FOR UPDATE');
            $vStmt->execute([$variantId, $productId]);
            $variant = $vStmt->fetch();
            if ($variant) {
                $newVarStock = max(0, (int) $variant['stock_qty'] + $qtyChange);
                $pdo->prepare('UPDATE product_variants SET stock_qty = ? WHERE id = ?')->execute([$newVarStock, $variantId]);
            }
        }

        $pdo->prepare('
            INSERT INTO stock_movements
                (company_id, product_id, variant_id, movement_type, qty_change, balance_after, unit_cost, reference_type, note, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, "manual", ?, ?)
        ')->execute([
            $companyId,
            $productId,
            $variantId,
            $movementType,
            $qtyChange,
            $newStock,
            $unitCost ?? (float) $product['cost_price'],
            $note !== '' ? $note : ucfirst(str_replace('_', ' ', $movementType)),
            (int) $authUser['id'],
        ]);

        $pdo->commit();
        logAudit($pdo, 'inventory', 'stock_' . $movementType, 'product', $productId, (string) $product['name'], sprintf('Qty change %+d -> New balance: %d (%s)', $qtyChange, $newStock, $note !== '' ? $note : $movementType), $authUser);
        echo json_encode([
            'status'        => 'success',
            'message'       => "Stock updated for {$product['name']} (New Stock: {$newStock}).",
            'balance_after' => $newStock,
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => $e->getMessage() ?: 'Failed to record stock movement.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
