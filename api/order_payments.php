<?php
/**
 * API Endpoint: Order Payment Ledger & Bank Transfer Slip Upload
 * GET    /api/order_payments.php[?order_id=X] -> List payments (all recent or for a specific order)
 * POST   /api/order_payments.php              -> Record payment (multipart/form-data with optional slip_file or JSON)
 * DELETE /api/order_payments.php?id=X         -> Delete payment record & recalculate order paid_amount
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth('manage_payments');
$companyId = (int) ($authUser['company_id'] ?? 1);
$method    = $_SERVER['REQUEST_METHOD'];

function recalculateOrderPaidAmount(PDO $pdo, int $orderId): float
{
    $sumStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM order_payments WHERE order_id = ?');
    $sumStmt->execute([$orderId]);
    $paidTotal = (float) $sumStmt->fetchColumn();

    $upd = $pdo->prepare('
        UPDATE orders
        SET paid_amount = ?,
            cod_amount = CASE WHEN payment_method = "cod" THEN GREATEST(0, total_amount - ?) ELSE cod_amount END
        WHERE id = ?
    ');
    $upd->execute([$paidTotal, $paidTotal, $orderId]);
    return $paidTotal;
}

if ($method === 'GET') {
    try {
        $orderId = isset($_GET['order_id']) && $_GET['order_id'] !== '' ? (int) $_GET['order_id'] : 0;
        $search  = trim((string) ($_GET['search'] ?? ''));

        $where  = ['op.company_id = ?'];
        $params = [$companyId];

        if ($orderId > 0) {
            $where[]  = 'op.order_id = ?';
            $params[] = $orderId;
        }
        if ($search !== '') {
            $like     = '%' . $search . '%';
            $where[]  = '(o.order_number LIKE ? OR op.reference_no LIKE ? OR c.name LIKE ? OR op.notes LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $sql = '
            SELECT
                op.*,
                o.order_number, o.total_amount, o.paid_amount, o.payment_method AS order_payment_method,
                c.name AS customer_name, c.phone AS customer_phone,
                u.name AS recorded_by_name
            FROM order_payments op
            INNER JOIN orders o ON o.id = op.order_id
            INNER JOIN customers c ON c.id = o.customer_id
            LEFT JOIN users u ON u.id = op.recorded_by
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY op.id DESC
            LIMIT 200
        ';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $payments = $stmt->fetchAll();

        echo json_encode([
            'status'   => 'success',
            'payments' => $payments,
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to load payment ledger.']);
    }
    exit;
}

if ($method === 'POST') {
    // Support both multipart/form-data (for file upload) and JSON
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $input = json_decode(file_get_contents('php://input') ?: '', true) ?: [];
    } else {
        $input = $_POST;
    }

    $orderId       = (int) ($input['order_id'] ?? 0);
    $amount        = (float) ($input['amount'] ?? 0);
    $paymentMethod = trim((string) ($input['payment_method'] ?? 'bank_transfer'));
    $paymentType   = trim((string) ($input['payment_type'] ?? 'advance'));
    $referenceNo   = trim((string) ($input['reference_no'] ?? ''));
    $notes         = trim((string) ($input['notes'] ?? ''));
    $paidAtRaw     = trim((string) ($input['paid_at'] ?? ''));

    $allowedMethods = ['bank_transfer', 'cash', 'card', 'cod', 'online'];
    $allowedTypes   = ['advance', 'partial', 'full', 'cod_settlement'];

    if ($orderId <= 0 || $amount <= 0) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'Valid order and payment amount (> 0) are required.']);
        exit;
    }
    if (!in_array($paymentMethod, $allowedMethods, true)) $paymentMethod = 'bank_transfer';
    if (!in_array($paymentType, $allowedTypes, true)) $paymentType = 'advance';

    $paidAt = $paidAtRaw !== '' ? date('Y-m-d H:i:s', strtotime($paidAtRaw)) : date('Y-m-d H:i:s');

    // Verify order exists
    $ordStmt = $pdo->prepare('SELECT id, order_number, total_amount FROM orders WHERE id = ? AND company_id = ? LIMIT 1');
    $ordStmt->execute([$orderId, $companyId]);
    $order = $ordStmt->fetch();
    if (!$order) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'error' => 'Order not found.']);
        exit;
    }

    // Handle optional bank transfer slip image upload
    $slipPath = null;
    if (!empty($_FILES['slip_file']) && $_FILES['slip_file']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['slip_file']['tmp_name'];
        $orig    = $_FILES['slip_file']['name'];
        $size    = (int) $_FILES['slip_file']['size'];

        if ($size > 5 * 1024 * 1024) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'error' => 'Slip file must be smaller than 5MB.']);
            exit;
        }

        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'error' => 'Only JPG, PNG, WEBP, or PDF bank slips are allowed.']);
            exit;
        }

        $uploadDir = __DIR__ . '/../uploads/slips';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        $safeName = 'slip_' . $orderId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $dest     = $uploadDir . '/' . $safeName;
        if (!move_uploaded_file($tmpName, $dest)) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'error' => 'Failed to save uploaded slip file.']);
            exit;
        }
        $slipPath = 'uploads/slips/' . $safeName;
    }

    try {
        $pdo->beginTransaction();

        $ins = $pdo->prepare('
            INSERT INTO order_payments
                (company_id, order_id, amount, payment_method, payment_type, reference_no, slip_path, paid_at, notes, recorded_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $companyId,
            $orderId,
            $amount,
            $paymentMethod,
            $paymentType,
            $referenceNo !== '' ? $referenceNo : null,
            $slipPath,
            $paidAt,
            $notes !== '' ? $notes : null,
            (int) $authUser['id'],
        ]);

        $newPaidTotal = recalculateOrderPaidAmount($pdo, $orderId);
        $pdo->commit();

        echo json_encode([
            'status'      => 'success',
            'message'     => 'Payment recorded successfully.',
            'paid_amount' => $newPaidTotal,
            'slip_path'   => $slipPath,
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to record payment.']);
    }
    exit;
}

if ($method === 'DELETE') {
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Valid payment ID is required.']);
        exit;
    }

    try {
        $pdo->beginTransaction();
        $find = $pdo->prepare('SELECT id, order_id, slip_path FROM order_payments WHERE id = ? AND company_id = ? LIMIT 1');
        $find->execute([$id, $companyId]);
        $row = $find->fetch();
        if (!$row) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['status' => 'error', 'error' => 'Payment record not found.']);
            exit;
        }

        $pdo->prepare('DELETE FROM order_payments WHERE id = ?')->execute([$id]);
        recalculateOrderPaidAmount($pdo, (int) $row['order_id']);
        $pdo->commit();

        if (!empty($row['slip_path'])) {
            $fullPath = __DIR__ . '/../' . $row['slip_path'];
            if (is_file($fullPath)) @unlink($fullPath);
        }

        echo json_encode(['status' => 'success', 'message' => 'Payment entry removed.']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to delete payment.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
