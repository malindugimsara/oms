<?php
/**
 * API Endpoint: Create Order
 * POST /api/create_order.php
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../services/OrderService.php';

$authUser = requireApiAuth('create_order');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Method not allowed. Use POST.']);
    exit;
}

$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody ?: '', true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Invalid JSON payload.']);
    exit;
}

try {
    $service = new OrderService($pdo);
    $result  = $service->createOrder($input);
    logAudit($pdo, 'orders', 'order_created', 'order', $result['order_id'] ?? null, (string) ($result['order_number'] ?? 'New Order'), 'Total Rs. ' . number_format((float) ($result['total_amount'] ?? 0), 2), $authUser);

    http_response_code(201);
    echo json_encode([
        'status' => 'success',
        'data'   => $result,
    ], JSON_PRETTY_PRINT);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()], JSON_PRETTY_PRINT);
} catch (RuntimeException $e) {
    http_response_code(409);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => 'Failed to create order.'], JSON_PRETTY_PRINT);
}
