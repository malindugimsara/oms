<?php
/**
 * Barcode Scanner Quick-Pack & Dispatch API
 * POST /api/scan_pack.php
 *   Body (scan): { "code": "ORD-... or AWB...", "mode": "packing|ready_to_dispatch|dispatched|verify" }
 *   Body (undo): { "action": "undo", "order_id": 12, "previous_status": "confirmed" }
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth('update_order_status');
$companyId = (int) ($authUser['company_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Invalid JSON payload.']);
    exit;
}

$action = trim((string) ($input['action'] ?? 'scan'));

try {
    if ($action === 'undo') {
        $orderId    = (int) ($input['order_id'] ?? 0);
        $prevStatus = trim((string) ($input['previous_status'] ?? ''));
        $allowed    = ['pending', 'confirmed', 'packing', 'ready_to_dispatch', 'dispatched', 'delivered'];

        if ($orderId <= 0 || !in_array($prevStatus, $allowed, true)) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'error' => 'Invalid undo parameters.']);
            exit;
        }

        $upd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND company_id = ?');
        $upd->execute([$prevStatus, $orderId, $companyId]);
        logAudit($pdo, 'orders', 'scan_status_undo', 'order', $orderId, 'Order #' . $orderId, 'Reverted scanned status to ' . $prevStatus, $authUser);

        echo json_encode([
            'status'  => 'ok',
            'message' => 'Status reverted to ' . str_replace('_', ' ', $prevStatus) . '.',
        ]);
        exit;
    }

    // Parse scanned barcode or QR payload (e.g., "AWB:KMB-123 | ORD:OMS-2026...")
    $rawCode = trim((string) ($input['code'] ?? ''));
    $mode    = trim((string) ($input['mode'] ?? 'packing'));
    $validModes = ['packing', 'ready_to_dispatch', 'dispatched', 'verify'];

    if ($rawCode === '') {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'Please scan or enter an Order # or Tracking / Waybill #.']);
        exit;
    }
    if (!in_array($mode, $validModes, true)) {
        $mode = 'packing';
    }

    $candidates = [$rawCode];
    if (preg_match('/AWB:([^|\s]+)/i', $rawCode, $m)) {
        $candidates[] = trim($m[1]);
    }
    if (preg_match('/ORD:([^|\s]+)/i', $rawCode, $m)) {
        $candidates[] = trim($m[1]);
    }
    // Strip leading '#' if typed manually
    if (str_starts_with($rawCode, '#')) {
        $candidates[] = ltrim($rawCode, '#');
    }
    $candidates = array_values(array_unique(array_filter($candidates)));

    $ph = implode(',', array_fill(0, count($candidates), '?'));
    $sql = "
        SELECT o.id, o.order_number, o.tracking_number, o.status, o.payment_method,
               o.total_amount, o.cod_amount, o.total_weight_grams, o.notes, o.shipping_address, o.created_at,
               c.name AS customer_name, c.phone AS customer_phone, c.rto_count,
               ct.name AS city_name, d.name AS district_name,
               cr.name AS courier_name
        FROM orders o
        INNER JOIN customers c ON c.id = o.customer_id
        INNER JOIN cities ct ON ct.id = o.city_id
        INNER JOIN districts d ON d.id = ct.district_id
        LEFT JOIN couriers cr ON cr.id = o.courier_id
        WHERE o.company_id = ?
          AND (o.tracking_number IN ({$ph}) OR o.order_number IN ({$ph}))
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$companyId], $candidates, $candidates));
    $order = $stmt->fetch();

    if (!$order) {
        http_response_code(404);
        echo json_encode([
            'status' => 'error',
            'code'   => 'not_found',
            'error'  => "No order found matching barcode \"{$rawCode}\".",
        ]);
        exit;
    }

    $orderId = (int) $order['id'];
    $itemsStmt = $pdo->prepare('
        SELECT oi.quantity, oi.variant_label, p.name AS product_name, p.sku
        FROM order_items oi
        INNER JOIN products p ON p.id = oi.product_id
        WHERE oi.order_id = ?
    ');
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll();

    $previousStatus = (string) $order['status'];
    $newStatus      = $previousStatus;
    $outcome        = 'verified';
    $message        = "Order {$order['order_number']} verified.";

    if ($mode !== 'verify') {
        if (in_array($previousStatus, ['cancelled', 'returned'], true)) {
            http_response_code(409);
            echo json_encode([
                'status'  => 'warning',
                'code'    => 'blocked_status',
                'error'   => "STOP! Order {$order['order_number']} is marked as " . strtoupper($previousStatus) . " — do not pack/dispatch!",
                'order'   => array_merge($order, ['items' => $items]),
            ]);
            exit;
        }

        if ($previousStatus === $mode) {
            $outcome = 'duplicate';
            $message = "Already marked as " . strtoupper(str_replace('_', ' ', $mode)) . ".";
        } else {
            $upd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND company_id = ?');
            $upd->execute([$mode, $orderId, $companyId]);
            $newStatus = $mode;
            $outcome   = 'updated';
            $message   = "Updated: " . str_replace('_', ' ', $previousStatus) . " → " . str_replace('_', ' ', $newStatus);
            logAudit($pdo, 'orders', 'barcode_scan_update', 'order', $orderId, (string) $order['order_number'], $message, $authUser);
        }
    }

    $order['status']          = $newStatus;
    $order['previous_status'] = $previousStatus;
    $order['items']           = $items;

    echo json_encode([
        'status'  => 'ok',
        'outcome' => $outcome,
        'message' => $message,
        'order'   => $order,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
}
