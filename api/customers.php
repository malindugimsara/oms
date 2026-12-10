<?php
/**
 * API Endpoint: Customer Management
 * GET    /api/customers.php       -> List customers (search, filter_by, pagination, or ?id= for single)
 * POST   /api/customers.php       -> Create or update customer (JSON)
 * DELETE /api/customers.php?id=X  -> Delete customer (blocks if customer has orders)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$perm   = $method === 'DELETE' ? 'delete_customers' : ($method === 'POST' ? 'manage_customers' : 'view_customers');
$authUser  = requireApiAuth($perm);
$companyId = (int) ($authUser['company_id'] ?? 1);

if ($method === 'GET') {
    try {
        if (isset($_GET['id'])) {
            $custId = (int) $_GET['id'];
            $stmt = $pdo->prepare('
                SELECT c.*, ct.name AS city_name, d.name AS district_name,
                       (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS total_orders,
                       (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.status = "delivered") AS delivered_orders,
                       (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.status = "returned") AS returned_orders,
                       (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.status = "cancelled") AS cancelled_orders,
                       (SELECT COALESCE(SUM(total_amount), 0) FROM orders o WHERE o.customer_id = c.id AND o.status NOT IN ("cancelled", "returned")) AS lifetime_spend
                FROM customers c
                LEFT JOIN cities ct ON ct.id = c.city_id
                LEFT JOIN districts d ON d.id = ct.district_id
                WHERE c.id = ? AND c.company_id = ?
            ');
            $stmt->execute([$custId, $companyId]);
            $customer = $stmt->fetch();
            if (!$customer) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'error' => 'Customer not found.']);
                exit;
            }

            $totalOrders    = (int) ($customer['total_orders'] ?? 0);
            $returnedOrders = max((int) ($customer['rto_count'] ?? 0), (int) ($customer['returned_orders'] ?? 0));
            $customer['returned_orders'] = $returnedOrders;
            $customer['rto_rate_pct']    = $totalOrders > 0 ? round(($returnedOrders / $totalOrders) * 100, 1) : 0.0;

            $ordStmt = $pdo->prepare('
                SELECT o.id, o.order_number, o.status, o.total_amount, o.cod_amount, o.payment_method,
                       o.tracking_number, o.created_at, cr.name AS courier_name,
                       (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count,
                       (SELECT GROUP_CONCAT(CONCAT(oi.quantity, "x ", p.name) SEPARATOR ", ")
                        FROM order_items oi
                        INNER JOIN products p ON p.id = oi.product_id
                        WHERE oi.order_id = o.id) AS items_preview
                FROM orders o
                LEFT JOIN couriers cr ON cr.id = o.courier_id
                WHERE o.customer_id = ? AND o.company_id = ?
                ORDER BY o.id DESC
                LIMIT 50
            ');
            $ordStmt->execute([$custId, $companyId]);
            $customer['orders'] = $ordStmt->fetchAll();

            echo json_encode(['status' => 'success', 'data' => $customer], JSON_PRETTY_PRINT);
            exit;
        }

        $q        = trim((string) ($_GET['q'] ?? ''));
        $filterBy = (string) ($_GET['filter_by'] ?? 'all');
        $page     = max(1, (int) ($_GET['page'] ?? 1));
        $pageSize = min(100, max(1, (int) ($_GET['page_size'] ?? 10)));
        $offset   = ($page - 1) * $pageSize;

        $where  = ['c.company_id = ?'];
        $params = [$companyId];

        if ($q !== '') {
            $like = '%' . $q . '%';
            switch ($filterBy) {
                case 'reference_id':
                    $where[]  = 'c.reference_id LIKE ?';
                    $params[] = $like;
                    break;
                case 'name':
                    $where[]  = 'c.name LIKE ?';
                    $params[] = $like;
                    break;
                case 'phone':
                    $where[]  = '(c.phone LIKE ? OR c.alt_phone LIKE ?)';
                    $params[] = $like;
                    $params[] = $like;
                    break;
                case 'email':
                    $where[]  = 'c.email LIKE ?';
                    $params[] = $like;
                    break;
                default:
                    $where[]  = '(c.reference_id LIKE ? OR c.name LIKE ? OR c.phone LIKE ? OR c.alt_phone LIKE ? OR c.email LIKE ? OR ct.name LIKE ?)';
                    array_push($params, $like, $like, $like, $like, $like, $like);
                    break;
            }
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c LEFT JOIN cities ct ON ct.id = c.city_id WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT c.*, ct.name AS city_name
            FROM customers c
            LEFT JOIN cities ct ON ct.id = c.city_id
            WHERE {$whereSql}
            ORDER BY c.id DESC
            LIMIT {$pageSize} OFFSET {$offset}
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $statsStmt = $pdo->prepare('
            SELECT
                COUNT(*) AS total_customers,
                SUM(CASE WHEN rto_count > 0 THEN 1 ELSE 0 END) AS rto_risk_count
            FROM customers
            WHERE company_id = ?
        ');
        $statsStmt->execute([$companyId]);
        $stats = $statsStmt->fetch();

        echo json_encode([
            'status'    => 'success',
            'total'     => $total,
            'page'      => $page,
            'page_size' => $pageSize,
            'stats'     => $stats,
            'customers' => $stmt->fetchAll(),
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to fetch customers.']);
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

    $customerId  = isset($input['id']) && $input['id'] !== '' ? (int) $input['id'] : null;
    $referenceId = trim((string) ($input['reference_id'] ?? ''));
    $name        = trim((string) ($input['name'] ?? ''));
    $phone       = trim((string) ($input['phone'] ?? ''));
    $altPhone    = trim((string) ($input['alt_phone'] ?? ''));
    $email       = trim((string) ($input['email'] ?? ''));
    $address     = trim((string) ($input['address'] ?? ''));
    $cityId      = isset($input['city_id']) && $input['city_id'] !== '' ? (int) $input['city_id'] : null;

    if ($name === '' || $phone === '' || $address === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Customer Name, Contact No.1, and Shipping Address are required.']);
        exit;
    }

    try {
        if ($customerId) {
            $stmt = $pdo->prepare('
                UPDATE customers
                SET reference_id = COALESCE(NULLIF(?, ""), reference_id),
                    name = ?, phone = ?, alt_phone = ?, email = ?, address = ?, city_id = ?
                WHERE id = ? AND company_id = ?
            ');
            $stmt->execute([
                $referenceId,
                $name,
                $phone,
                $altPhone !== '' ? $altPhone : null,
                $email !== '' ? $email : null,
                $address,
                $cityId,
                $customerId,
                $companyId,
            ]);
            echo json_encode(['status' => 'success', 'message' => 'Customer updated successfully.', 'customer_id' => $customerId]);
        } else {
            $stmt = $pdo->prepare('
                INSERT INTO customers (company_id, reference_id, name, phone, alt_phone, email, address, city_id, rto_count)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)
            ');
            $stmt->execute([
                $companyId,
                $referenceId !== '' ? $referenceId : null,
                $name,
                $phone,
                $altPhone !== '' ? $altPhone : null,
                $email !== '' ? $email : null,
                $address,
                $cityId,
            ]);
            $newId = (int) $pdo->lastInsertId();

            if ($referenceId === '') {
                $autoRef = 'CU' . str_pad((string) $newId, 5, '0', STR_PAD_LEFT);
                $pdo->prepare('UPDATE customers SET reference_id = ? WHERE id = ?')->execute([$autoRef, $newId]);
            }

            http_response_code(201);
            echo json_encode(['status' => 'success', 'message' => 'Customer created successfully.', 'customer_id' => $newId]);
        }
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to save customer.']);
    }
    exit;
}

if ($method === 'DELETE') {
    $customerId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($customerId <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Valid customer id is required.']);
        exit;
    }

    try {
        $ordCheck = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = ? AND company_id = ?');
        $ordCheck->execute([$customerId, $companyId]);
        $orderCount = (int) $ordCheck->fetchColumn();

        if ($orderCount > 0) {
            http_response_code(409);
            echo json_encode([
                'status' => 'error',
                'error'  => "Cannot delete customer because they have {$orderCount} existing order(s).",
            ]);
            exit;
        }

        $del = $pdo->prepare('DELETE FROM customers WHERE id = ? AND company_id = ?');
        $del->execute([$customerId, $companyId]);

        if ($del->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'error' => 'Customer not found.']);
            exit;
        }

        echo json_encode(['status' => 'success', 'message' => 'Customer deleted successfully.']);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to delete customer.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
