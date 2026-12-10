<?php
/**
 * API Endpoint: Reports & CSV/Excel Export Center
 * GET /api/reports.php?type=sales|profit_loss|cod_settlement|product_velocity
 *                      &from_date=YYYY-MM-DD&to_date=YYYY-MM-DD&courier_id=&status=&export=csv
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$type      = trim((string) ($_GET['type'] ?? 'sales'));
$fromDate  = trim((string) ($_GET['from_date'] ?? ''));
$toDate    = trim((string) ($_GET['to_date'] ?? ''));
$courierId = isset($_GET['courier_id']) && $_GET['courier_id'] !== '' ? (int) $_GET['courier_id'] : 0;
$status    = trim((string) ($_GET['status'] ?? ''));
$exportCsv = !empty($_GET['export']) && $_GET['export'] === 'csv';

if ($exportCsv) {
    $authUser = requireAuth('view_reports');
} else {
    header('Content-Type: application/json; charset=utf-8');
    $authUser = requireApiAuth('view_reports');
}

$companyId = (int) ($authUser['company_id'] ?? 1);

$where  = ['o.company_id = ?'];
$params = [$companyId];

if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $where[]  = 'DATE(o.created_at) >= ?';
    $params[] = $fromDate;
}
if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $where[]  = 'DATE(o.created_at) <= ?';
    $params[] = $toDate;
}
if ($courierId > 0) {
    $where[]  = 'o.courier_id = ?';
    $params[] = $courierId;
}
if ($status !== '') {
    $where[]  = 'o.status = ?';
    $params[] = $status;
}

$whereSql = implode(' AND ', $where);

function sendCsvDownload(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM for clean Excel opening
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $r) {
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

try {
    if ($type === 'profit_loss') {
        $sql = "
            SELECT
                o.id, o.order_number, DATE(o.created_at) AS order_date, o.status,
                c.name AS customer_name,
                o.subtotal, o.discount, o.delivery_fee, o.total_amount,
                COALESCE(SUM(oi.quantity * COALESCE(NULLIF(oi.unit_cost, 0), p.cost_price, 0)), 0) AS total_cogs,
                GREATEST(0, o.subtotal - o.discount) AS net_sales,
                (GREATEST(0, o.subtotal - o.discount) - COALESCE(SUM(oi.quantity * COALESCE(NULLIF(oi.unit_cost, 0), p.cost_price, 0)), 0)) AS net_profit
            FROM orders o
            INNER JOIN customers c ON c.id = o.customer_id
            LEFT JOIN order_items oi ON oi.order_id = o.id
            LEFT JOIN products p ON p.id = oi.product_id
            WHERE {$whereSql} AND o.status != 'cancelled'
            GROUP BY o.id
            ORDER BY o.id DESC
            LIMIT 500
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $totSales = 0.0;
        $totDisc  = 0.0;
        $totCogs  = 0.0;
        $totProf  = 0.0;
        foreach ($rows as &$r) {
            $r['margin_pct'] = (float) $r['net_sales'] > 0 ? round(((float) $r['net_profit'] / (float) $r['net_sales']) * 100, 1) : 0.0;
            $totSales += (float) $r['net_sales'];
            $totDisc  += (float) $r['discount'];
            $totCogs  += (float) $r['total_cogs'];
            $totProf  += (float) $r['net_profit'];
        }

        if ($exportCsv) {
            $csvRows = array_map(fn($r) => [
                $r['order_date'], $r['order_number'], $r['customer_name'], $r['status'],
                number_format((float) $r['subtotal'], 2, '.', ''),
                number_format((float) $r['discount'], 2, '.', ''),
                number_format((float) $r['net_sales'], 2, '.', ''),
                number_format((float) $r['total_cogs'], 2, '.', ''),
                number_format((float) $r['net_profit'], 2, '.', ''),
                $r['margin_pct'] . '%',
            ], $rows);
            sendCsvDownload(
                'hetxa_profit_loss_' . date('Ymd') . '.csv',
                ['Date', 'Order #', 'Customer', 'Status', 'Subtotal (LKR)', 'Discount', 'Net Sales', 'COGS', 'Net Profit', 'Margin %'],
                $csvRows
            );
        }

        // Fetch operating expenses for the same date range
        $expW = ['company_id = ?'];
        $expP = [$companyId];
        if (!empty($fromDate)) {
            $expW[] = 'expense_date >= ?';
            $expP[] = $fromDate;
        }
        if (!empty($toDate)) {
            $expW[] = 'expense_date <= ?';
            $expP[] = $toDate;
        }
        $totExpenses = 0.0;
        try {
            $eStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE ' . implode(' AND ', $expW));
            $eStmt->execute($expP);
            $totExpenses = round((float) $eStmt->fetchColumn(), 2);
        } catch (Throwable $e) {
            $totExpenses = 0.0;
        }
        $trueNetProfit = round($totProf - $totExpenses, 2);

        echo json_encode([
            'status' => 'success',
            'type'   => 'profit_loss',
            'kpis'   => [
                ['label' => 'NET SALES REVENUE', 'value' => round($totSales, 2), 'is_money' => true],
                ['label' => 'GROSS PROFIT (AFTER COGS)', 'value' => round($totProf, 2), 'is_money' => true],
                ['label' => 'OPERATING EXPENSES', 'value' => $totExpenses, 'is_money' => true],
                ['label' => 'TRUE NET PROFIT', 'value' => $trueNetProfit, 'is_money' => true],
            ],
            'rows'   => $rows,
        ], JSON_PRETTY_PRINT);
        exit;
    }

    if ($type === 'cod_settlement') {
        $sql = "
            SELECT
                COALESCE(cr.name, 'Unassigned') AS courier_name,
                COUNT(*) AS total_cod_orders,
                COALESCE(SUM(GREATEST(0, COALESCE(NULLIF(o.cod_amount, 0), o.total_amount - o.paid_amount))), 0) AS total_cod_amount,
                SUM(CASE WHEN o.cod_settlement_status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
                COALESCE(SUM(CASE WHEN o.cod_settlement_status = 'pending' THEN GREATEST(0, COALESCE(NULLIF(o.cod_amount, 0), o.total_amount - o.paid_amount)) ELSE 0 END), 0) AS pending_amount,
                SUM(CASE WHEN o.cod_settlement_status = 'received' THEN 1 ELSE 0 END) AS received_count,
                COALESCE(SUM(CASE WHEN o.cod_settlement_status = 'received' THEN GREATEST(0, COALESCE(NULLIF(o.cod_amount, 0), o.total_amount - o.paid_amount)) ELSE 0 END), 0) AS received_amount,
                SUM(CASE WHEN o.cod_settlement_status = 'settled' THEN 1 ELSE 0 END) AS settled_count,
                COALESCE(SUM(CASE WHEN o.cod_settlement_status = 'settled' THEN GREATEST(0, COALESCE(NULLIF(o.cod_amount, 0), o.total_amount - o.paid_amount)) ELSE 0 END), 0) AS settled_amount
            FROM orders o
            LEFT JOIN couriers cr ON cr.id = o.courier_id
            WHERE {$whereSql} AND o.payment_method = 'cod' AND o.status NOT IN ('cancelled','returned')
            GROUP BY cr.id, cr.name
            ORDER BY total_cod_amount DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $totCod = 0.0; $totPend = 0.0; $totRec = 0.0; $totSet = 0.0;
        foreach ($rows as $r) {
            $totCod  += (float) $r['total_cod_amount'];
            $totPend += (float) $r['pending_amount'];
            $totRec  += (float) $r['received_amount'];
            $totSet  += (float) $r['settled_amount'];
        }

        if ($exportCsv) {
            $csvRows = array_map(fn($r) => [
                $r['courier_name'], (int) $r['total_cod_orders'],
                number_format((float) $r['total_cod_amount'], 2, '.', ''),
                (int) $r['pending_count'], number_format((float) $r['pending_amount'], 2, '.', ''),
                (int) $r['received_count'], number_format((float) $r['received_amount'], 2, '.', ''),
                (int) $r['settled_count'], number_format((float) $r['settled_amount'], 2, '.', ''),
            ], $rows);
            sendCsvDownload(
                'hetxa_cod_settlement_' . date('Ymd') . '.csv',
                ['Courier', 'COD Orders', 'Total COD (LKR)', 'Pending Cnt', 'Pending (LKR)', 'Received Cnt', 'Received (LKR)', 'Settled Cnt', 'Settled (LKR)'],
                $csvRows
            );
        }

        echo json_encode([
            'status' => 'success',
            'type'   => 'cod_settlement',
            'kpis'   => [
                ['label' => 'TOTAL COD VOLUME', 'value' => round($totCod, 2), 'is_money' => true],
                ['label' => 'PENDING WITH COURIERS', 'value' => round($totPend, 2), 'is_money' => true],
                ['label' => 'RECEIVED FROM COURIERS', 'value' => round($totRec, 2), 'is_money' => true],
                ['label' => 'SETTLED TO BANK', 'value' => round($totSet, 2), 'is_money' => true],
            ],
            'rows'   => $rows,
        ], JSON_PRETTY_PRINT);
        exit;
    }

    if ($type === 'product_velocity') {
        $orderJoinCond = "o.id = oi.order_id AND o.company_id = ? AND o.status != 'cancelled'";
        $pParams       = [$companyId];
        if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $orderJoinCond .= ' AND DATE(o.created_at) >= ?';
            $pParams[]      = $fromDate;
        }
        if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $orderJoinCond .= ' AND DATE(o.created_at) <= ?';
            $pParams[]      = $toDate;
        }
        $pParams[] = $companyId;

        $sql = "
            SELECT
                p.id, p.name AS product_name, p.sku, p.category_name, p.selling_price, p.cost_price,
                (p.stock_qty - p.reserved_qty) AS available_qty,
                COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN oi.quantity ELSE 0 END), 0) AS units_sold,
                COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN oi.line_total ELSE 0 END), 0) AS revenue,
                COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN oi.quantity * COALESCE(NULLIF(oi.unit_cost, 0), p.cost_price, 0) ELSE 0 END), 0) AS cogs
            FROM products p
            LEFT JOIN order_items oi ON oi.product_id = p.id
            LEFT JOIN orders o ON {$orderJoinCond}
            WHERE p.company_id = ?
            GROUP BY p.id
            ORDER BY units_sold DESC, revenue DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($pParams);
        $rows = $stmt->fetchAll();

        $totalUnits = 0; $fastCount = 0; $slowCount = 0; $totalRev = 0.0;
        foreach ($rows as &$r) {
            $u = (int) $r['units_sold'];
            $r['profit']   = round((float) $r['revenue'] - (float) $r['cogs'], 2);
            $r['velocity'] = $u >= 5 ? 'Fast Moving' : ($u >= 1 ? 'Normal' : 'Slow / No Sales');
            $totalUnits   += $u;
            $totalRev     += (float) $r['revenue'];
            if ($u >= 5) $fastCount++;
            if ($u === 0) $slowCount++;
        }

        if ($exportCsv) {
            $csvRows = array_map(fn($r) => [
                $r['sku'], $r['product_name'], $r['category_name'],
                (int) $r['units_sold'],
                number_format((float) $r['revenue'], 2, '.', ''),
                number_format((float) $r['cogs'], 2, '.', ''),
                number_format((float) $r['profit'], 2, '.', ''),
                (int) $r['available_qty'],
                $r['velocity'],
            ], $rows);
            sendCsvDownload(
                'hetxa_product_velocity_' . date('Ymd') . '.csv',
                ['SKU', 'Product', 'Category', 'Units Sold', 'Revenue (LKR)', 'COGS (LKR)', 'Profit (LKR)', 'Available Stock', 'Velocity'],
                $csvRows
            );
        }

        echo json_encode([
            'status' => 'success',
            'type'   => 'product_velocity',
            'kpis'   => [
                ['label' => 'TOTAL UNITS SOLD', 'value' => $totalUnits, 'is_money' => false],
                ['label' => 'PRODUCT REVENUE', 'value' => round($totalRev, 2), 'is_money' => true],
                ['label' => 'FAST MOVING SKUS', 'value' => $fastCount, 'is_money' => false],
                ['label' => 'ZERO SALES (SLOW)', 'value' => $slowCount, 'is_money' => false],
            ],
            'rows'   => $rows,
        ], JSON_PRETTY_PRINT);
        exit;
    }

    // Default: Sales Report
    $sql = "
        SELECT
            o.id, o.order_number, DATE(o.created_at) AS order_date, o.status,
            o.source_channel, o.payment_method, o.tracking_number,
            o.subtotal, o.discount, o.delivery_fee, o.total_amount, o.paid_amount, o.cod_amount,
            c.name AS customer_name, c.phone AS customer_phone,
            ct.name AS city_name, COALESCE(cr.name, 'Unassigned') AS courier_name
        FROM orders o
        INNER JOIN customers c ON c.id = o.customer_id
        INNER JOIN cities ct ON ct.id = o.city_id
        LEFT JOIN couriers cr ON cr.id = o.courier_id
        WHERE {$whereSql}
        ORDER BY o.id DESC
        LIMIT 500
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $ordCount = count($rows);
    $totAmt   = 0.0; $totDeliv = 0.0; $totDisc = 0.0;
    foreach ($rows as $r) {
        if ($r['status'] !== 'cancelled') {
            $totAmt   += (float) $r['total_amount'];
            $totDeliv += (float) $r['delivery_fee'];
            $totDisc  += (float) $r['discount'];
        }
    }

    if ($exportCsv) {
        $csvRows = array_map(fn($r) => [
            $r['order_date'], $r['order_number'], $r['customer_name'], $r['customer_phone'],
            $r['city_name'], $r['courier_name'], $r['tracking_number'] ?: '-',
            strtoupper($r['payment_method']), strtoupper($r['status']),
            number_format((float) $r['subtotal'], 2, '.', ''),
            number_format((float) $r['discount'], 2, '.', ''),
            number_format((float) $r['delivery_fee'], 2, '.', ''),
            number_format((float) $r['total_amount'], 2, '.', ''),
        ], $rows);
        sendCsvDownload(
            'hetxa_sales_report_' . date('Ymd') . '.csv',
            ['Date', 'Order #', 'Customer', 'Phone', 'City', 'Courier', 'Tracking #', 'Payment', 'Status', 'Subtotal', 'Discount', 'Delivery Fee', 'Total Amount'],
            $csvRows
        );
    }

    echo json_encode([
        'status' => 'success',
        'type'   => 'sales',
        'kpis'   => [
            ['label' => 'ORDERS IN RANGE', 'value' => $ordCount, 'is_money' => false],
            ['label' => 'GROSS SALES VALUE', 'value' => round($totAmt, 2), 'is_money' => true],
            ['label' => 'TOTAL DELIVERY FEES', 'value' => round($totDeliv, 2), 'is_money' => true],
            ['label' => 'TOTAL DISCOUNTS', 'value' => round($totDisc, 2), 'is_money' => true],
        ],
        'rows'   => $rows,
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => 'Failed to generate report.']);
}
