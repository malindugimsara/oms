<?php
/**
 * API Endpoint: Orders List, Detail & Status Update
 * GET  /api/orders.php                -> List orders + summary stats (optional ?status=&channel=&q=&id=)
 * POST /api/orders.php                -> Update order status (JSON: {order_id, status, remark})
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../services/OrderService.php';

$method    = $_SERVER['REQUEST_METHOD'];
$authUser  = requireApiAuth($method === 'POST' ? 'update_order_status' : 'view_orders');
$companyId = (int) ($authUser['company_id'] ?? 1);

if ($method === 'GET') {
    try {
        // Single order detail
        if (isset($_GET['id'])) {
            $orderId = (int) $_GET['id'];
            $stmt = $pdo->prepare('
                SELECT o.*, c.name AS customer_name, c.phone AS customer_phone, c.rto_count,
                       ct.name AS city_name, cr.name AS courier_name
                FROM orders o
                INNER JOIN customers c ON c.id = o.customer_id
                INNER JOIN cities ct ON ct.id = o.city_id
                LEFT JOIN couriers cr ON cr.id = o.courier_id
                WHERE o.id = ? AND o.company_id = ?
            ');
            $stmt->execute([$orderId, $companyId]);
            $order = $stmt->fetch();

            if (!$order) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'error' => 'Order not found.']);
                exit;
            }

            $itemsStmt = $pdo->prepare('
                SELECT oi.*, p.sku, p.name AS product_name
                FROM order_items oi
                INNER JOIN products p ON p.id = oi.product_id
                WHERE oi.order_id = ?
            ');
            $itemsStmt->execute([$orderId]);
            $order['items'] = $itemsStmt->fetchAll();

            $histStmt = $pdo->prepare('
                SELECT * FROM order_status_history WHERE order_id = ? ORDER BY changed_at DESC, id DESC
            ');
            $histStmt->execute([$orderId]);
            $order['history'] = $histStmt->fetchAll();

            echo json_encode(['status' => 'success', 'data' => $order], JSON_PRETTY_PRINT);
            exit;
        }

        // List orders with filters
        $where  = ['o.company_id = ?'];
        $params = [$companyId];

        if (!empty($_GET['status'])) {
            $where[]  = 'o.status = ?';
            $params[] = $_GET['status'];
        }
        if (!empty($_GET['channel'])) {
            $where[]  = 'o.source_channel = ?';
            $params[] = $_GET['channel'];
        }
        if (!empty($_GET['courier_id'])) {
            $where[]  = 'o.courier_id = ?';
            $params[] = (int) $_GET['courier_id'];
        }
        if (!empty($_GET['q'])) {
            $q        = '%' . trim($_GET['q']) . '%';
            $filterBy = $_GET['filter_by'] ?? 'all';
            if ($filterBy === 'order_number') {
                $where[]  = 'o.order_number LIKE ?';
                $params[] = $q;
            } elseif ($filterBy === 'name') {
                $where[]  = 'c.name LIKE ?';
                $params[] = $q;
            } elseif ($filterBy === 'phone') {
                $where[]  = '(c.phone LIKE ? OR c.alt_phone LIKE ?)';
                $params[] = $q;
                $params[] = $q;
            } else {
                $where[]  = '(o.order_number LIKE ? OR c.name LIKE ? OR c.phone LIKE ? OR c.alt_phone LIKE ? OR ct.name LIKE ?)';
                $params[] = $q;
                $params[] = $q;
                $params[] = $q;
                $params[] = $q;
                $params[] = $q;
            }
        }

        $pageSize = isset($_GET['page_size']) ? min(200, max(1, (int) $_GET['page_size'])) : 100;

        $sql = '
            SELECT o.id, o.order_number, o.source_channel, o.status, o.payment_method,
                   o.courier_id, o.tracking_number, o.courier_tracking_status,
                   o.total_amount, o.cod_amount, o.delivery_fee, o.total_weight_grams, o.created_at,
                   c.name AS customer_name, c.phone AS customer_phone, c.alt_phone AS customer_alt_phone, c.rto_count,
                   ct.name AS city_name, cr.name AS courier_name
            FROM orders o
            INNER JOIN customers c ON c.id = o.customer_id
            INNER JOIN cities ct ON ct.id = o.city_id
            LEFT JOIN couriers cr ON cr.id = o.courier_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY o.id DESC
            LIMIT ' . $pageSize . '
        ';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        // Summary stats
        $statsStmt = $pdo->prepare('
            SELECT
                COUNT(*) AS total_orders,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) AS pending_orders,
                SUM(CASE WHEN status = "dispatched" THEN 1 ELSE 0 END) AS dispatched_orders,
                SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) AS win_orders,
                COALESCE(SUM(CASE WHEN status != "cancelled" THEN total_amount ELSE 0 END), 0) AS total_revenue
            FROM orders
            WHERE company_id = ?
        ');
        $statsStmt->execute([$companyId]);
        $stats = $statsStmt->fetch();

        echo json_encode([
            'status' => 'success',
            'stats'  => $stats,
            'orders' => $orders,
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to fetch orders.']);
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

    $newStatus = (string) ($input['status'] ?? '');
    $remark    = trim((string) ($input['remark'] ?? ''));

    try {
        $service = new OrderService($pdo);
        if (!empty($input['order_ids']) && is_array($input['order_ids'])) {
            $updated = [];
            foreach ($input['order_ids'] as $oid) {
                $updated[] = $service->updateStatus((int) $oid, $newStatus, $remark);
            }
            logAudit($pdo, 'orders', 'bulk_status_update', 'order', implode(',', array_slice($input['order_ids'], 0, 10)), count($updated) . ' orders', "Bulk updated status to {$newStatus}", $authUser);
            echo json_encode(['status' => 'success', 'updated_count' => count($updated)], JSON_PRETTY_PRINT);
            exit;
        }

        $orderId = (int) ($input['order_id'] ?? 0);
        $result  = $service->updateStatus($orderId, $newStatus, $remark);
        logAudit($pdo, 'orders', 'status_updated', 'order', $orderId, (string) ($result['order_number'] ?? ('Order #' . $orderId)), "Status changed to {$newStatus}" . ($remark !== '' ? " ({$remark})" : ''), $authUser);
        echo json_encode(['status' => 'success', 'data' => $result], JSON_PRETTY_PRINT);
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to update order status.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
