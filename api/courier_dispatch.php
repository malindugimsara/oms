<?php
/**
 * API Endpoint: Courier Tracking, Waybill Auto-Create, Status Sync & API Credentials
 * GET  /api/courier_dispatch.php   -> List couriers & API configuration status
 * POST /api/courier_dispatch.php   -> Actions: save_tracking | create_waybill | sync_status | save_courier_api
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../services/OrderService.php';
require_once __DIR__ . '/../services/CourierGateway.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $authUser  = requireApiAuth('dispatch_orders');
    $companyId = (int) ($authUser['company_id'] ?? 1);
    try {
        $stmt = $pdo->prepare('
            SELECT id, name, code, api_base_url, api_key, is_active
            FROM couriers
            WHERE company_id = ?
            ORDER BY name ASC
        ');
        $stmt->execute([$companyId]);
        $couriers = $stmt->fetchAll();
        foreach ($couriers as &$c) {
            $c['mode'] = (!empty($c['api_base_url']) && !empty($c['api_key'])) ? 'live' : 'sandbox';
        }
        echo json_encode(['status' => 'success', 'couriers' => $couriers], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to load couriers.']);
    }
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($input) || empty($input['action'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Action is required.']);
    exit;
}

$action    = (string) $input['action'];
$authUser  = requireApiAuth($action === 'save_courier_api' ? 'manage_courier_api' : 'dispatch_orders');
$companyId = (int) ($authUser['company_id'] ?? 1);
$gateway   = new CourierGateway();
$service   = new OrderService($pdo);

try {
    if ($action === 'save_courier_api') {
        $courierId = (int) ($input['courier_id'] ?? 0);
        $apiUrl    = trim((string) ($input['api_base_url'] ?? ''));
        $apiKey    = trim((string) ($input['api_key'] ?? ''));
        if ($courierId <= 0) {
            throw new InvalidArgumentException('Valid courier_id is required.');
        }

        $upd = $pdo->prepare('
            UPDATE couriers SET api_base_url = ?, api_key = ? WHERE id = ? AND company_id = ?
        ');
        $upd->execute([$apiUrl !== '' ? $apiUrl : null, $apiKey !== '' ? $apiKey : null, $courierId, $companyId]);
        echo json_encode([
            'status'  => 'success',
            'message' => 'Courier API settings saved (' . ($apiUrl !== '' && $apiKey !== '' ? 'Live Mode' : 'Sandbox Mode') . ').',
        ]);
        exit;
    }

    if ($action === 'save_tracking') {
        $orderId  = (int) ($input['order_id'] ?? 0);
        $tracking = trim((string) ($input['tracking_number'] ?? ''));
        $courId   = isset($input['courier_id']) && $input['courier_id'] !== '' ? (int) $input['courier_id'] : null;
        if ($orderId <= 0) {
            throw new InvalidArgumentException('Valid order_id is required.');
        }

        $upd = $pdo->prepare('
            UPDATE orders
            SET tracking_number = ?,
                courier_id = COALESCE(?, courier_id),
                courier_tracking_status = COALESCE(courier_tracking_status, "Tracking Assigned")
            WHERE id = ? AND company_id = ?
        ');
        $upd->execute([$tracking !== '' ? $tracking : null, $courId, $orderId, $companyId]);

        $pdo->prepare('
            INSERT INTO order_status_history (order_id, old_status, new_status, remark)
            SELECT id, status, status, ? FROM orders WHERE id = ?
        ')->execute(['Tracking updated: ' . ($tracking !== '' ? $tracking : 'Cleared'), $orderId]);

        echo json_encode(['status' => 'success', 'message' => 'Tracking number saved.', 'tracking_number' => $tracking]);
        exit;
    }

    if ($action === 'create_waybill') {
        $orderIds = [];
        if (!empty($input['order_ids']) && is_array($input['order_ids'])) {
            $orderIds = array_map('intval', $input['order_ids']);
        } elseif (!empty($input['order_id'])) {
            $orderIds = [(int) $input['order_id']];
        }
        if (empty($orderIds)) {
            throw new InvalidArgumentException('At least one order_id is required.');
        }

        $results = [];
        foreach ($orderIds as $oid) {
            $ord = fetchOrderWithCourier($pdo, $oid, $companyId);
            if (!$ord) {
                throw new InvalidArgumentException("Order ID {$oid} not found.");
            }
            if (empty($ord['courier_id'])) {
                throw new InvalidArgumentException("Order #{$ord['order_number']} has no courier assigned.");
            }

            $courier = [
                'id'           => $ord['courier_id'],
                'name'         => $ord['courier_name'],
                'code'         => $ord['courier_code'],
                'api_base_url' => $ord['api_base_url'],
                'api_key'      => $ord['api_key'],
            ];

            $res = $gateway->createWaybill($ord, $courier);

            $pdo->prepare('
                UPDATE orders
                SET tracking_number = ?, courier_tracking_status = ?, courier_last_synced_at = NOW()
                WHERE id = ? AND company_id = ?
            ')->execute([$res['tracking_number'], $res['courier_status'], $oid, $companyId]);

            if (in_array($ord['status'], ['pending', 'confirmed', 'packing'], true)) {
                $service->updateStatus($oid, 'ready_to_dispatch', "Waybill {$res['tracking_number']} created ({$res['mode']})");
            } else {
                $pdo->prepare('
                    INSERT INTO order_status_history (order_id, old_status, new_status, remark)
                    VALUES (?, ?, ?, ?)
                ')->execute([$oid, $ord['status'], $ord['status'], "Waybill {$res['tracking_number']} generated ({$res['mode']})"]);
            }

            $results[] = [
                'order_id'        => $oid,
                'order_number'    => $ord['order_number'],
                'tracking_number' => $res['tracking_number'],
                'mode'            => $res['mode'],
                'courier_status'  => $res['courier_status'],
            ];
        }

        echo json_encode([
            'status'  => 'success',
            'message' => count($results) === 1
                ? "Waybill {$results[0]['tracking_number']} created ({$results[0]['mode']})."
                : count($results) . ' waybill(s) created successfully.',
            'results' => $results,
        ], JSON_PRETTY_PRINT);
        exit;
    }

    if ($action === 'sync_status') {
        $orderId = (int) ($input['order_id'] ?? 0);
        if ($orderId <= 0) {
            throw new InvalidArgumentException('Valid order_id is required.');
        }
        $ord = fetchOrderWithCourier($pdo, $orderId, $companyId);
        if (!$ord) {
            throw new InvalidArgumentException('Order not found.');
        }

        $courier = [
            'id'           => $ord['courier_id'],
            'name'         => $ord['courier_name'],
            'code'         => $ord['courier_code'],
            'api_base_url' => $ord['api_base_url'],
            'api_key'      => $ord['api_key'],
        ];

        $sync = $gateway->syncTrackingStatus($ord, $courier);

        $pdo->prepare('
            UPDATE orders
            SET courier_tracking_status = ?, courier_last_synced_at = NOW()
            WHERE id = ? AND company_id = ?
        ')->execute([$sync['courier_status'], $orderId, $companyId]);

        if ($sync['oms_status'] !== $ord['status']) {
            $service->updateStatus($orderId, $sync['oms_status'], "Courier Sync ({$sync['mode']}): {$sync['courier_status']}");
        }

        echo json_encode([
            'status'  => 'success',
            'message' => "Synced: {$sync['courier_status']}",
            'data'    => $sync,
        ], JSON_PRETTY_PRINT);
        exit;
    }

    throw new InvalidArgumentException('Unsupported action.');
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
} catch (RuntimeException $e) {
    http_response_code(502);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => 'Courier dispatch operation failed.']);
}

function fetchOrderWithCourier(PDO $pdo, int $orderId, int $companyId): ?array
{
    $stmt = $pdo->prepare('
        SELECT o.*,
               c.name AS customer_name, c.phone AS customer_phone, c.alt_phone AS customer_alt_phone,
               ct.name AS city_name, d.name AS district_name,
               cr.name AS courier_name, cr.code AS courier_code, cr.api_base_url, cr.api_key
        FROM orders o
        INNER JOIN customers c ON c.id = o.customer_id
        INNER JOIN cities ct ON ct.id = o.city_id
        INNER JOIN districts d ON d.id = ct.district_id
        LEFT JOIN couriers cr ON cr.id = o.courier_id
        WHERE o.id = ? AND o.company_id = ?
        LIMIT 1
    ');
    $stmt->execute([$orderId, $companyId]);
    $row = $stmt->fetch();
    return $row ?: null;
}
