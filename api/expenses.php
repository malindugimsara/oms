<?php
/**
 * API Endpoint: Operating Expenses Tracker & True Net Profit
 * GET    /api/expenses.php?from_date=&to_date=&category=&q=
 * POST   /api/expenses.php   -> Create or update expense
 * DELETE /api/expenses.php?id=X -> Delete expense
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$method    = $_SERVER['REQUEST_METHOD'];
$authUser  = requireApiAuth('manage_payments');
$companyId = (int) ($authUser['company_id'] ?? 1);

const EXPENSE_CATEGORIES = [
    'marketing_ads'  => 'FB / TikTok Ads',
    'packaging'      => 'Packaging Material',
    'return_courier' => 'Return Courier Charges',
    'salaries'       => 'Staff Salaries',
    'rent_utilities' => 'Rent & Utilities',
    'software_tools' => 'Software & Hosting',
    'other'          => 'Other Expenses',
];

try {
    if ($method === 'GET') {
        $fromDate = trim((string) ($_GET['from_date'] ?? ''));
        $toDate   = trim((string) ($_GET['to_date'] ?? ''));
        $category = trim((string) ($_GET['category'] ?? ''));
        $q        = trim((string) ($_GET['q'] ?? ''));

        $where  = ['e.company_id = ?'];
        $params = [$companyId];

        if ($fromDate !== '') {
            $where[]  = 'e.expense_date >= ?';
            $params[] = $fromDate;
        }
        if ($toDate !== '') {
            $where[]  = 'e.expense_date <= ?';
            $params[] = $toDate;
        }
        if ($category !== '' && isset(EXPENSE_CATEGORIES[$category])) {
            $where[]  = 'e.category = ?';
            $params[] = $category;
        }
        if ($q !== '') {
            $like     = '%' . $q . '%';
            $where[]  = '(e.title LIKE ? OR e.reference_no LIKE ? OR e.notes LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);

        $stmt = $pdo->prepare("
            SELECT e.*, COALESCE(u.name, 'Admin') AS created_by_name
            FROM expenses e
            LEFT JOIN users u ON u.id = e.created_by
            WHERE {$whereSql}
            ORDER BY e.expense_date DESC, e.id DESC
            LIMIT 300
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Period totals (for date range, regardless of single-category filter for True Net Profit)
        $expWhere  = ['company_id = ?'];
        $expParams = [$companyId];
        $ordWhere  = ['o.company_id = ?', "o.status IN ('confirmed','packing','ready_to_dispatch','dispatched','delivered')"];
        $ordParams = [$companyId];

        if ($fromDate !== '') {
            $expWhere[]  = 'expense_date >= ?';
            $expParams[] = $fromDate;
            $ordWhere[]  = 'DATE(o.created_at) >= ?';
            $ordParams[] = $fromDate;
        }
        if ($toDate !== '') {
            $expWhere[]  = 'expense_date <= ?';
            $expParams[] = $toDate;
            $ordWhere[]  = 'DATE(o.created_at) <= ?';
            $ordParams[] = $toDate;
        }

        $expWhereSql = implode(' AND ', $expWhere);
        $catStmt = $pdo->prepare("
            SELECT category, COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS total
            FROM expenses
            WHERE {$expWhereSql}
            GROUP BY category
            ORDER BY total DESC
        ");
        $catStmt->execute($expParams);
        $catBreakdown = $catStmt->fetchAll();

        $totalExpenses = 0.0;
        $adsTotal      = 0.0;
        foreach ($catBreakdown as &$cb) {
            $cb['label'] = EXPENSE_CATEGORIES[$cb['category']] ?? ucfirst((string) $cb['category']);
            $cb['total'] = round((float) $cb['total'], 2);
            $cb['cnt']   = (int) $cb['cnt'];
            $totalExpenses += $cb['total'];
            if ($cb['category'] === 'marketing_ads') {
                $adsTotal = $cb['total'];
            }
        }

        // Gross Product Profit for the exact same date range
        $ordWhereSql = implode(' AND ', $ordWhere);
        $profStmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(oi.line_total), 0) AS item_revenue,
                COALESCE(SUM(oi.quantity * COALESCE(NULLIF(oi.unit_cost, 0), p.cost_price, 0)), 0) AS total_cogs
            FROM order_items oi
            INNER JOIN orders o ON o.id = oi.order_id
            INNER JOIN products p ON p.id = oi.product_id
            WHERE {$ordWhereSql}
        ");
        $profStmt->execute($ordParams);
        $pRow = $profStmt->fetch() ?: ['item_revenue' => 0, 'total_cogs' => 0];

        $discStmt = $pdo->prepare("SELECT COALESCE(SUM(o.discount), 0) FROM orders o WHERE {$ordWhereSql}");
        $discStmt->execute($ordParams);
        $totalDiscount = (float) $discStmt->fetchColumn();

        $grossSales  = max(0.0, (float) $pRow['item_revenue'] - $totalDiscount);
        $grossProfit = round($grossSales - (float) $pRow['total_cogs'], 2);
        $trueNet     = round($grossProfit - $totalExpenses, 2);

        echo json_encode([
            'status'     => 'success',
            'categories' => EXPENSE_CATEGORIES,
            'kpis'       => [
                'total_expenses'   => round($totalExpenses, 2),
                'marketing_ads'    => round($adsTotal, 2),
                'gross_profit'     => $grossProfit,
                'true_net_profit'  => $trueNet,
                'expense_count'    => count($rows),
            ],
            'breakdown'  => $catBreakdown,
            'expenses'   => $rows,
        ]);
        exit;
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input') ?: '', true);
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'error' => 'Invalid JSON payload.']);
            exit;
        }

        $id            = isset($input['id']) ? (int) $input['id'] : 0;
        $expenseDate   = trim((string) ($input['expense_date'] ?? date('Y-m-d')));
        $category      = trim((string) ($input['category'] ?? 'other'));
        $title         = trim((string) ($input['title'] ?? ''));
        $amount        = (float) ($input['amount'] ?? 0);
        $paymentMethod = trim((string) ($input['payment_method'] ?? 'cash'));
        $referenceNo   = trim((string) ($input['reference_no'] ?? ''));
        $notes         = trim((string) ($input['notes'] ?? ''));

        if ($title === '' || $amount <= 0) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'error' => 'Title and an amount greater than 0 are required.']);
            exit;
        }
        if (!isset(EXPENSE_CATEGORIES[$category])) {
            $category = 'other';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expenseDate)) {
            $expenseDate = date('Y-m-d');
        }

        if ($id > 0) {
            $upd = $pdo->prepare('
                UPDATE expenses
                SET expense_date = ?, category = ?, title = ?, amount = ?, payment_method = ?, reference_no = ?, notes = ?
                WHERE id = ? AND company_id = ?
            ');
            $upd->execute([$expenseDate, $category, $title, $amount, $paymentMethod, $referenceNo ?: null, $notes ?: null, $id, $companyId]);

            logAudit($pdo, 'expenses', 'expense_updated', 'expense', $id, $title, sprintf('Updated %s expense to Rs. %.2f (%s)', EXPENSE_CATEGORIES[$category], $amount, $expenseDate), $authUser);
            echo json_encode(['status' => 'success', 'id' => $id, 'message' => 'Expense updated.']);
            exit;
        }

        $ins = $pdo->prepare('
            INSERT INTO expenses (company_id, expense_date, category, title, amount, payment_method, reference_no, notes, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $companyId, $expenseDate, $category, $title, $amount, $paymentMethod,
            $referenceNo ?: null, $notes ?: null, (int) ($authUser['id'] ?? 0) ?: null,
        ]);
        $newId = (int) $pdo->lastInsertId();

        logAudit($pdo, 'expenses', 'expense_created', 'expense', $newId, $title, sprintf('Recorded %s expense: Rs. %.2f (%s)', EXPENSE_CATEGORIES[$category], $amount, $expenseDate), $authUser);
        echo json_encode(['status' => 'success', 'id' => $newId, 'message' => 'Expense recorded successfully.']);
        exit;
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'error' => 'Invalid expense ID.']);
            exit;
        }

        $chk = $pdo->prepare('SELECT title, amount, category FROM expenses WHERE id = ? AND company_id = ? LIMIT 1');
        $chk->execute([$id, $companyId]);
        $row = $chk->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'error' => 'Expense not found.']);
            exit;
        }

        $pdo->prepare('DELETE FROM expenses WHERE id = ? AND company_id = ?')->execute([$id, $companyId]);
        logAudit($pdo, 'expenses', 'expense_deleted', 'expense', $id, (string) $row['title'], sprintf('Deleted expense Rs. %.2f', (float) $row['amount']), $authUser);

        echo json_encode(['status' => 'success', 'message' => 'Expense deleted.']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
}
