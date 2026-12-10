<?php
/**
 * API Endpoint: COD Settlement Reconciliation
 * GET  /api/cod_reconciliation.php -> List COD orders, KPIs, couriers & eligible orders for payment recording
 * POST /api/cod_reconciliation.php -> Update COD settlement status (single or bulk: pending -> received -> settled)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth('manage_payments');
$companyId = (int) ($authUser['company_id'] ?? 1);
$method    = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        $codStatus = trim((string) ($_GET['cod_status'] ?? ''));
        $courierId = isset($_GET['courier_id']) && $_GET['courier_id'] !== '' ? (int) $_GET['courier_id'] : 0;
        $search    = trim((string) ($_GET['search'] ?? ''));

        $where  = ["o.company_id = ?", "o.payment_method = 'cod'", "o.status NOT IN ('cancelled','returned')"];
        $params = [$companyId];

        if ($codStatus !== '' && in_array($codStatus, ['pending', 'received', 'settled'], true)) {
            $where[]  = 'o.cod_settlement_status = ?';
            $params[] = $codStatus;
        }
        if ($courierId > 0) {
            $where[]  = 'o.courier_id = ?';
            $params[] = $courierId;
        }
        if ($search !== '') {
            $like     = '%' . $search . '%';
            $where[]  = '(o.order_number LIKE ? OR o.tracking_number LIKE ? OR o.cod_settlement_ref LIKE ? OR c.name LIKE ? OR c.phone LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql = '
            SELECT
                o.id, o.order_number, o.tracking_number, o.status,
                o.total_amount, o.paid_amount, o.cod_amount,
                o.cod_settlement_status, o.cod_settlement_ref, o.cod_settled_at, o.created_at,
                c.name AS customer_name, c.phone AS customer_phone,
                cr.name AS courier_name,
                GREATEST(0, COALESCE(NULLIF(o.cod_amount, 0), o.total_amount - o.paid_amount)) AS cod_collectible
            FROM orders o
            INNER JOIN customers c ON c.id = o.customer_id
            LEFT JOIN couriers cr ON cr.id = o.courier_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY FIELD(o.cod_settlement_status, "pending", "received", "settled"), o.id DESC
            LIMIT 200
        ';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        // KPI Totals across all non-cancelled/non-returned COD orders
        $kpiStmt = $pdo->prepare("
            SELECT
                SUM(CASE WHEN cod_settlement_status = 'pending'  THEN 1 ELSE 0 END) AS pending_count,
                COALESCE(SUM(CASE WHEN cod_settlement_status = 'pending'  THEN GREATEST(0, COALESCE(NULLIF(cod_amount, 0), total_amount - paid_amount)) ELSE 0 END), 0) AS pending_amount,
                SUM(CASE WHEN cod_settlement_status = 'received' THEN 1 ELSE 0 END) AS received_count,
                COALESCE(SUM(CASE WHEN cod_settlement_status = 'received' THEN GREATEST(0, COALESCE(NULLIF(cod_amount, 0), total_amount - paid_amount)) ELSE 0 END), 0) AS received_amount,
                SUM(CASE WHEN cod_settlement_status = 'settled'  THEN 1 ELSE 0 END) AS settled_count,
                COALESCE(SUM(CASE WHEN cod_settlement_status = 'settled'  THEN GREATEST(0, COALESCE(NULLIF(cod_amount, 0), total_amount - paid_amount)) ELSE 0 END), 0) AS settled_amount
            FROM orders
            WHERE company_id = ? AND payment_method = 'cod' AND status NOT IN ('cancelled','returned')
        ");
        $kpiStmt->execute([$companyId]);
        $kpis = $kpiStmt->fetch() ?: [];

        // Total advance / ledger payments recorded
        $paySumStmt = $pdo->prepare('
            SELECT COUNT(*) AS payment_count, COALESCE(SUM(amount), 0) AS total_recorded
            FROM order_payments
            WHERE company_id = ?
        ');
        $paySumStmt->execute([$companyId]);
        $paySummary = $paySumStmt->fetch() ?: ['payment_count' => 0, 'total_recorded' => 0];

        // Recent orders list for "Record Payment" dropdown
        $ordListStmt = $pdo->prepare("
            SELECT o.id, o.order_number, o.total_amount, o.paid_amount, o.payment_method, c.name AS customer_name
            FROM orders o
            INNER JOIN customers c ON c.id = o.customer_id
            WHERE o.company_id = ? AND o.status != 'cancelled'
            ORDER BY o.id DESC
            LIMIT 100
        ");
        $ordListStmt->execute([$companyId]);
        $recentOrders = $ordListStmt->fetchAll();

        echo json_encode([
            'status'        => 'success',
            'orders'        => $orders,
            'kpis'          => array_merge($kpis, $paySummary),
            'recent_orders' => $recentOrders,
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to load COD reconciliation data.']);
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

    $orderIds = [];
    if (!empty($input['order_ids']) && is_array($input['order_ids'])) {
        $orderIds = array_values(array_unique(array_filter(array_map('intval', $input['order_ids']), fn($v) => $v > 0)));
    } elseif (!empty($input['order_id'])) {
        $orderIds = [(int) $input['order_id']];
    }

    $newStatus = trim((string) ($input['cod_settlement_status'] ?? ''));
    $ref       = trim((string) ($input['settlement_ref'] ?? ''));

    if (empty($orderIds)) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'Select at least one COD order.']);
        exit;
    }
    if (!in_array($newStatus, ['pending', 'received', 'settled'], true)) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'Invalid COD settlement status.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $settledAt = $newStatus === 'settled' ? date('Y-m-d H:i:s') : null;
        $upd       = $pdo->prepare('
            UPDATE orders
            SET cod_settlement_status = ?,
                cod_settlement_ref = COALESCE(NULLIF(?, ""), cod_settlement_ref),
                cod_settled_at = CASE WHEN ? = "settled" THEN COALESCE(cod_settled_at, ?) ELSE NULL END
            WHERE id = ? AND company_id = ? AND payment_method = "cod"
        ');

        $updated = 0;
        foreach ($orderIds as $oid) {
            $upd->execute([$newStatus, $ref, $newStatus, $settledAt, $oid, $companyId]);
            if ($upd->rowCount() > 0) {
                $updated++;
            }
        }

        $pdo->commit();
        logAudit($pdo, 'cod', 'cod_status_' . $newStatus, 'order', implode(',', array_slice($orderIds, 0, 10)), "{$updated} COD order(s)", "Marked {$updated} COD order(s) as {$newStatus}" . ($ref ? " (Ref: {$ref})" : ''), $authUser);
        echo json_encode([
            'status'        => 'success',
            'updated_count' => $updated,
            'message'       => "Updated {$updated} COD order(s) to " . ucfirst($newStatus) . '.',
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to update COD settlement status.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
