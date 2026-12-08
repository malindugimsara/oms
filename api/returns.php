<?php
/**
 * API Endpoint: Returns (RTO), Restocking (Good vs Damaged) & Refund / Exchange
 * GET  /api/returns.php         -> List processed returns + KPI stats + eligible orders for return
 * POST /api/returns.php         -> Process a return: split items into good_qty (restocked) & damaged_qty,
 *                                  set order status to 'returned', increment customer rto_count if RTO.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../services/OrderService.php';

$authUser  = requireApiAuth('manage_returns');
$method    = $_SERVER['REQUEST_METHOD'];
$companyId = (int) ($authUser['company_id'] ?? 1);

if ($method === 'GET') {
    try {
        $stmt = $pdo->prepare('
            SELECT r.*,
                   o.order_number, o.total_amount, o.status AS order_status,
                   c.name AS customer_name, c.phone AS customer_phone,
                   cr.name AS courier_name
            FROM order_returns r
            INNER JOIN orders o ON o.id = r.order_id
            INNER JOIN customers c ON c.id = o.customer_id
            LEFT JOIN couriers cr ON cr.id = o.courier_id
            WHERE r.company_id = ?
            ORDER BY r.id DESC
            LIMIT 100
        ');
        $stmt->execute([$companyId]);
        $returns = $stmt->fetchAll();

        $itemStmt = $pdo->prepare('
            SELECT ri.*, p.name AS product_name, p.sku
            FROM order_return_items ri
            INNER JOIN products p ON p.id = ri.product_id
            WHERE ri.return_id = ?
        ');
        foreach ($returns as &$r) {
            $itemStmt->execute([(int) $r['id']]);
            $r['items'] = $itemStmt->fetchAll();
        }

        $statsStmt = $pdo->prepare('
            SELECT
                COUNT(*) AS total_returns,
                COALESCE(SUM(total_good_qty), 0) AS total_good_qty,
                COALESCE(SUM(total_damaged_qty), 0) AS total_damaged_qty,
                COALESCE(SUM(refund_amount), 0) AS total_refunded
            FROM order_returns
            WHERE company_id = ?
        ');
        $statsStmt->execute([$companyId]);
        $stats = $statsStmt->fetch();

        // Eligible orders (not cancelled and not already having a return record)
        $eligStmt = $pdo->prepare('
            SELECT o.id, o.order_number, o.status, o.total_amount, c.name AS customer_name, c.phone AS customer_phone
            FROM orders o
            INNER JOIN customers c ON c.id = o.customer_id
            LEFT JOIN order_returns r ON r.order_id = o.id
            WHERE o.company_id = ?
              AND o.status IN ("confirmed","packing","ready_to_dispatch","dispatched","delivered","returned")
              AND r.id IS NULL
            ORDER BY o.id DESC
            LIMIT 100
        ');
        $eligStmt->execute([$companyId]);

        echo json_encode([
            'status'          => 'success',
            'stats'           => $stats,
            'returns'         => $returns,
            'eligible_orders' => $eligStmt->fetchAll(),
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to load returns.']);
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

    $orderId        = (int) ($input['order_id'] ?? 0);
    $resolutionType = (string) ($input['resolution_type'] ?? 'rto_return');
    $returnReason   = trim((string) ($input['return_reason'] ?? ''));
    $refundAmount   = max(0.0, (float) ($input['refund_amount'] ?? 0));
    $notes          = trim((string) ($input['notes'] ?? ''));
    $items          = $input['items'] ?? [];

    $validResolutions = ['rto_return', 'refund', 'exchange', 'store_credit'];
    if ($orderId <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Valid order_id is required.']);
        exit;
    }
    if (!in_array($resolutionType, $validResolutions, true)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Invalid resolution_type.']);
        exit;
    }
    if ($returnReason === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Return reason is required.']);
        exit;
    }
    if (!is_array($items) || count($items) === 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'At least one item breakdown is required.']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        $ordStmt = $pdo->prepare('
            SELECT id, order_number, status, customer_id
            FROM orders
            WHERE id = ? AND company_id = ?
            FOR UPDATE
        ');
        $ordStmt->execute([$orderId, $companyId]);
        $order = $ordStmt->fetch();
        if (!$order) {
            throw new InvalidArgumentException('Order not found.');
        }

        $dupCheck = $pdo->prepare('SELECT COUNT(*) FROM order_returns WHERE order_id = ?');
        $dupCheck->execute([$orderId]);
        if ((int) $dupCheck->fetchColumn() > 0) {
            throw new RuntimeException('A return has already been processed for this order.');
        }

        $totalGood    = 0;
        $totalDamaged = 0;
        $cleanItems   = [];

        foreach ($items as $it) {
            $pid        = (int) ($it['product_id'] ?? 0);
            $orderedQty = max(0, (int) ($it['ordered_qty'] ?? 0));
            $goodQty    = max(0, (int) ($it['good_qty'] ?? 0));
            $damagedQty = max(0, (int) ($it['damaged_qty'] ?? 0));

            if ($pid <= 0) continue;
            if ($goodQty + $damagedQty > $orderedQty && $orderedQty > 0) {
                throw new InvalidArgumentException('Good + Damaged quantity cannot exceed ordered quantity.');
            }
            $totalGood    += $goodQty;
            $totalDamaged += $damagedQty;
            $cleanItems[]  = [
                'product_id'  => $pid,
                'ordered_qty' => $orderedQty,
                'good_qty'    => $goodQty,
                'damaged_qty' => $damagedQty,
            ];
        }

        if ($totalGood + $totalDamaged <= 0) {
            throw new InvalidArgumentException('Enter at least 1 Good or Damaged unit to process return.');
        }

        // Insert return header
        $insRet = $pdo->prepare('
            INSERT INTO order_returns (
                company_id, order_id, resolution_type, return_reason,
                refund_amount, total_good_qty, total_damaged_qty, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $insRet->execute([
            $companyId, $orderId, $resolutionType, $returnReason,
            $refundAmount, $totalGood, $totalDamaged, $notes !== '' ? $notes : null,
        ]);
        $returnId = (int) $pdo->lastInsertId();

        // Insert return items & restock Good Qty (or release reserved if order wasn't dispatched yet)
        $wasDispatched = in_array($order['status'], ['dispatched', 'delivered', 'returned'], true);
        $insRetItem    = $pdo->prepare('
            INSERT INTO order_return_items (return_id, product_id, ordered_qty, good_qty, damaged_qty, restocked)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $restockStmt = $pdo->prepare('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ? AND company_id = ?');
        $releaseStmt = $pdo->prepare('UPDATE products SET reserved_qty = GREATEST(0, reserved_qty - ?) WHERE id = ? AND company_id = ?');
        $damagePreDispatchStmt = $pdo->prepare('UPDATE products SET stock_qty = GREATEST(0, stock_qty - ?), reserved_qty = GREATEST(0, reserved_qty - ?) WHERE id = ? AND company_id = ?');

        foreach ($cleanItems as $ci) {
            $insRetItem->execute([
                $returnId,
                $ci['product_id'],
                $ci['ordered_qty'],
                $ci['good_qty'],
                $ci['damaged_qty'],
                $ci['good_qty'] > 0 ? 1 : 0,
            ]);

            if ($wasDispatched) {
                // Already deducted from stock_qty on dispatch -> add good_qty back to stock_qty
                if ($ci['good_qty'] > 0) {
                    $restockStmt->execute([$ci['good_qty'], $ci['product_id'], $companyId]);
                    $bal = (int) $pdo->query("SELECT stock_qty FROM products WHERE id = " . (int) $ci['product_id'])->fetchColumn();
                    $pdo->prepare('
                        INSERT INTO stock_movements (company_id, product_id, movement_type, qty_change, balance_after, reference_type, reference_id, note, created_by)
                        VALUES (?, ?, "return_restock", ?, ?, "return", ?, ?, ?)
                    ')->execute([$companyId, $ci['product_id'], $ci['good_qty'], $bal, $returnId, "RTO/Return good stock restock ({$order['order_number']})", (int) $authUser['id']]);
                }
            } else {
                // Still reserved -> release good_qty reservation, deduct damaged_qty from stock+reserved
                if ($ci['good_qty'] > 0) {
                    $releaseStmt->execute([$ci['good_qty'], $ci['product_id'], $companyId]);
                }
                if ($ci['damaged_qty'] > 0) {
                    $damagePreDispatchStmt->execute([$ci['damaged_qty'], $ci['damaged_qty'], $ci['product_id'], $companyId]);
                }
            }
        }

        // Update order status to 'returned' & log history
        $oldStatus = $order['status'];
        $pdo->prepare('UPDATE orders SET status = "returned" WHERE id = ?')->execute([$orderId]);

        $remark = sprintf(
            'Return (%s): %s | Good restocked: %d, Damaged: %d%s',
            strtoupper(str_replace('_', ' ', $resolutionType)),
            $returnReason,
            $totalGood,
            $totalDamaged,
            $refundAmount > 0 ? (' | Refund: Rs. ' . number_format($refundAmount, 2)) : ''
        );
        $pdo->prepare('
            INSERT INTO order_status_history (order_id, old_status, new_status, remark)
            VALUES (?, ?, "returned", ?)
        ')->execute([$orderId, $oldStatus, $remark]);

        // Increment customer RTO count for RTO returns
        if ($resolutionType === 'rto_return') {
            $pdo->prepare('UPDATE customers SET rto_count = rto_count + 1 WHERE id = ?')->execute([(int) $order['customer_id']]);
        }

        $pdo->commit();

        echo json_encode([
            'status'    => 'success',
            'message'   => "Return processed for #{$order['order_number']} ({$totalGood} restocked, {$totalDamaged} damaged).",
            'return_id' => $returnId,
        ], JSON_PRETTY_PRINT);
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(409);
        echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to process return.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
