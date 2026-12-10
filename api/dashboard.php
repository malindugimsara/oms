<?php
/**
 * API Endpoint: Dashboard Analytics
 * GET /api/dashboard.php?period=today|7days|month|all
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth('view_dashboard');
$companyId = (int) ($authUser['company_id'] ?? 1);
$period    = (string) ($_GET['period'] ?? 'all');

$dateCond = '';
if ($period === 'today') {
    $dateCond = ' AND DATE(o.created_at) = CURDATE()';
} elseif ($period === '7days') {
    $dateCond = ' AND o.created_at >= (NOW() - INTERVAL 7 DAY)';
} elseif ($period === 'month') {
    $dateCond = ' AND YEAR(o.created_at) = YEAR(CURDATE()) AND MONTH(o.created_at) = MONTH(CURDATE())';
}

try {
    // 1. Order Summary & Sales Summary
    $sumSql = "
        SELECT
            COUNT(*) AS total_count,
            COALESCE(SUM(o.total_amount), 0) AS total_amount,

            SUM(CASE WHEN o.status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
            COALESCE(SUM(CASE WHEN o.status = 'pending' THEN o.total_amount ELSE 0 END), 0) AS pending_amount,

            SUM(CASE WHEN o.status IN ('confirmed','packing','ready_to_dispatch','dispatched','delivered') THEN 1 ELSE 0 END) AS converted_count,
            COALESCE(SUM(CASE WHEN o.status IN ('confirmed','packing','ready_to_dispatch','dispatched','delivered') THEN o.total_amount ELSE 0 END), 0) AS converted_amount,

            SUM(CASE WHEN o.status = 'cancelled' THEN 1 ELSE 0 END) AS lost_count,
            COALESCE(SUM(CASE WHEN o.status = 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS lost_amount,

            SUM(CASE WHEN o.status IN ('confirmed','packing','ready_to_dispatch','dispatched') THEN 1 ELSE 0 END) AS inprogress_count,
            COALESCE(SUM(CASE WHEN o.status IN ('confirmed','packing','ready_to_dispatch','dispatched') THEN o.total_amount ELSE 0 END), 0) AS inprogress_amount,

            SUM(CASE WHEN o.status = 'delivered' THEN 1 ELSE 0 END) AS delivered_count,
            COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN o.total_amount ELSE 0 END), 0) AS delivered_amount,

            SUM(CASE WHEN o.status = 'returned' THEN 1 ELSE 0 END) AS returned_count,
            COALESCE(SUM(CASE WHEN o.status = 'returned' THEN o.total_amount ELSE 0 END), 0) AS returned_amount
        FROM orders o
        WHERE o.company_id = ? {$dateCond}
    ";
    $stmt = $pdo->prepare($sumSql);
    $stmt->execute([$companyId]);
    $summary = $stmt->fetch();

    // 2. Top 10 Cities
    $cityStmt = $pdo->prepare("
        SELECT ct.name AS city_name, COUNT(*) AS order_count, COALESCE(SUM(o.total_amount), 0) AS total_amount
        FROM orders o
        INNER JOIN cities ct ON ct.id = o.city_id
        WHERE o.company_id = ? AND o.status != 'cancelled' {$dateCond}
        GROUP BY o.city_id, ct.name
        ORDER BY order_count DESC, total_amount DESC
        LIMIT 10
    ");
    $cityStmt->execute([$companyId]);
    $topCities = $cityStmt->fetchAll();

    // 3. Orders Based on Sources
    $srcStmt = $pdo->prepare("
        SELECT o.source_channel, COUNT(*) AS order_count
        FROM orders o
        WHERE o.company_id = ? {$dateCond}
        GROUP BY o.source_channel
        ORDER BY order_count DESC
    ");
    $srcStmt->execute([$companyId]);
    $sources = $srcStmt->fetchAll();

    // 4. Courier Distribution
    $courStmt = $pdo->prepare("
        SELECT COALESCE(cr.name, 'Unassigned') AS courier_name, COUNT(*) AS order_count, COALESCE(SUM(o.total_amount), 0) AS total_amount
        FROM orders o
        LEFT JOIN couriers cr ON cr.id = o.courier_id
        WHERE o.company_id = ? AND o.status != 'cancelled' {$dateCond}
        GROUP BY o.courier_id, cr.name
        ORDER BY total_amount DESC
    ");
    $courStmt->execute([$companyId]);
    $couriers = $courStmt->fetchAll();

    // 5. Sales by Payment Method
    $payStmt = $pdo->prepare("
        SELECT o.payment_method, COUNT(*) AS order_count, COALESCE(SUM(o.total_amount), 0) AS total_amount
        FROM orders o
        WHERE o.company_id = ? AND o.status != 'cancelled' {$dateCond}
        GROUP BY o.payment_method
        ORDER BY total_amount DESC
    ");
    $payStmt->execute([$companyId]);
    $payments = $payStmt->fetchAll();

    // 6. Category-wise Sales
    $catStmt = $pdo->prepare("
        SELECT COALESCE(NULLIF(p.category_name, ''), 'No Category') AS category_name,
               COALESCE(SUM(oi.line_total), 0) AS total_amount,
               SUM(oi.quantity) AS total_qty
        FROM order_items oi
        INNER JOIN orders o ON o.id = oi.order_id
        INNER JOIN products p ON p.id = oi.product_id
        WHERE o.company_id = ? AND o.status != 'cancelled' {$dateCond}
        GROUP BY category_name
        ORDER BY total_amount DESC
        LIMIT 8
    ");
    $catStmt->execute([$companyId]);
    $categories = $catStmt->fetchAll();

    // 7. Last 14 Days Order vs Sales Trend
    $trendStmt = $pdo->prepare("
        SELECT DATE(o.created_at) AS day,
               COUNT(*) AS total_orders,
               SUM(CASE WHEN o.status IN ('confirmed','packing','ready_to_dispatch','dispatched','delivered') THEN 1 ELSE 0 END) AS sales_orders
        FROM orders o
        WHERE o.company_id = ? AND o.created_at >= (CURDATE() - INTERVAL 13 DAY)
        GROUP BY DATE(o.created_at)
        ORDER BY day ASC
    ");
    $trendStmt->execute([$companyId]);
    $trendRaw = [];
    foreach ($trendStmt->fetchAll() as $row) {
        $trendRaw[$row['day']] = $row;
    }

    $trend = [];
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $trend[] = [
            'day'          => date('d M', strtotime($d)),
            'total_orders' => isset($trendRaw[$d]) ? (int) $trendRaw[$d]['total_orders'] : 0,
            'sales_orders' => isset($trendRaw[$d]) ? (int) $trendRaw[$d]['sales_orders'] : 0,
        ];
    }

    // 8. Profit & Financial Health Summary (Revenue, COGS, Net Profit, Margin %, Low Stock, Pending COD)
    $profitStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(oi.line_total), 0) AS item_revenue,
            COALESCE(SUM(oi.quantity * COALESCE(NULLIF(oi.unit_cost, 0), p.cost_price, 0)), 0) AS total_cogs
        FROM order_items oi
        INNER JOIN orders o ON o.id = oi.order_id
        INNER JOIN products p ON p.id = oi.product_id
        WHERE o.company_id = ?
          AND o.status IN ('confirmed','packing','ready_to_dispatch','dispatched','delivered')
          {$dateCond}
    ");
    $profitStmt->execute([$companyId]);
    $pRow = $profitStmt->fetch() ?: ['item_revenue' => 0, 'total_cogs' => 0];

    $discStmt = $pdo->prepare("
        SELECT COALESCE(SUM(o.discount), 0) AS total_discount
        FROM orders o
        WHERE o.company_id = ?
          AND o.status IN ('confirmed','packing','ready_to_dispatch','dispatched','delivered')
          {$dateCond}
    ");
    $discStmt->execute([$companyId]);
    $totalDiscount = (float) $discStmt->fetchColumn();

    $grossRevenue  = max(0.0, (float) $pRow['item_revenue'] - $totalDiscount);
    $totalCogs     = (float) $pRow['total_cogs'];
    $grossProfit   = round($grossRevenue - $totalCogs, 2);

    // Deduct operating expenses for true Net Profit
    $expDateCond = '';
    if ($period === 'today') {
        $expDateCond = ' AND expense_date = CURDATE()';
    } elseif ($period === '7days') {
        $expDateCond = ' AND expense_date >= (CURDATE() - INTERVAL 7 DAY)';
    } elseif ($period === 'month') {
        $expDateCond = ' AND YEAR(expense_date) = YEAR(CURDATE()) AND MONTH(expense_date) = MONTH(CURDATE())';
    }
    $totalExpenses = 0.0;
    try {
        $expStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE company_id = ? {$expDateCond}");
        $expStmt->execute([$companyId]);
        $totalExpenses = round((float) $expStmt->fetchColumn(), 2);
    } catch (Throwable $e) {
        $totalExpenses = 0.0;
    }

    $netProfit     = round($grossProfit - $totalExpenses, 2);
    $profitMargin  = $grossRevenue > 0 ? round(($netProfit / $grossRevenue) * 100, 1) : 0.0;

    $lowStockCount = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE company_id = {$companyId} AND (stock_qty - reserved_qty) <= low_stock_threshold")->fetchColumn();
    $codPendingAmt = (float) $pdo->query("SELECT COALESCE(SUM(GREATEST(0, COALESCE(NULLIF(cod_amount, 0), total_amount - paid_amount))), 0) FROM orders WHERE company_id = {$companyId} AND payment_method = 'cod' AND cod_settlement_status = 'pending' AND status NOT IN ('cancelled','returned')")->fetchColumn();

    // 9. Recent Orders Live Feed (Latest 6)
    $recStmt = $pdo->prepare('
        SELECT o.id, o.order_number, o.status, o.total_amount, o.payment_method, o.created_at,
               c.name AS customer_name, ct.name AS city_name
        FROM orders o
        INNER JOIN customers c ON c.id = o.customer_id
        LEFT JOIN cities ct ON ct.id = o.city_id
        WHERE o.company_id = ?
        ORDER BY o.id DESC
        LIMIT 6
    ');
    $recStmt->execute([$companyId]);
    $recentOrders = $recStmt->fetchAll();

    echo json_encode([
        'status'        => 'success',
        'period'        => $period,
        'summary'       => $summary,
        'profit'        => [
            'gross_revenue'      => round($grossRevenue, 2),
            'total_cogs'         => round($totalCogs, 2),
            'gross_profit'       => $grossProfit,
            'total_expenses'     => $totalExpenses,
            'net_profit'         => $netProfit,
            'profit_margin_pct'  => $profitMargin,
            'low_stock_count'    => $lowStockCount,
            'cod_pending_amount' => round($codPendingAmt, 2),
        ],
        'recent_orders' => $recentOrders,
        'top_cities'    => $topCities,
        'sources'       => $sources,
        'couriers'      => $couriers,
        'payments'      => $payments,
        'categories'    => $categories,
        'trend'         => $trend,
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => 'Failed to load dashboard data.']);
}
