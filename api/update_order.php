<?php
/**
 * API Endpoint: Update Existing Order
 * POST /api/update_order.php
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../services/OrderService.php';

$authUser = requireApiAuth('edit_order');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Method not allowed. Use POST.']);
    exit;
}

$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody ?: '', true);

if (!is_array($input) || empty($input['order_id'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Valid JSON payload with order_id is required.']);
    exit;
}

try {
    $service = new OrderService($pdo);
    $result  = $service->updateOrder((int) $input['order_id'], $input);
    logAudit($pdo, 'orders', 'order_edited', 'order', (int) $input['order_id'], (string) ($result['order_number'] ?? ('Order #' . (int) $input['order_id'])), 'Order items/details updated — Total Rs. ' . number_format((float) ($result['total_amount'] ?? 0), 2), $authUser);

    echo json_encode([
        'status'  => 'success',
        'message' => "Order {$result['order_number']} updated successfully.",
        'data'    => $result,
    ], JSON_PRETTY_PRINT);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()], JSON_PRETTY_PRINT);
} catch (RuntimeException $e) {
    http_response_code(409);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => 'Failed to update order.'], JSON_PRETTY_PRINT);
}
