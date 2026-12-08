<?php
/**
 * Courier Handover CSV Export & Printable Dispatch Manifest
 * GET /api/export_manifest.php?format=koombiyo|domex|promptx|standard&courier_id=&status=&ids=1,2,3&print=0|1
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireAuth('dispatch_orders');
$companyId = (int) ($authUser['company_id'] ?? 1);
$format    = strtolower(trim((string) ($_GET['format'] ?? 'standard')));
$courierId = isset($_GET['courier_id']) && $_GET['courier_id'] !== '' ? (int) $_GET['courier_id'] : 0;
$status    = trim((string) ($_GET['status'] ?? ''));
$idsRaw    = trim((string) ($_GET['ids'] ?? ''));
$isPrint   = !empty($_GET['print']);

$where  = ['o.company_id = ?'];
$params = [$companyId];

if ($idsRaw !== '') {
    $idList = array_values(array_filter(array_map('intval', explode(',', $idsRaw)), fn($v) => $v > 0));
    if (!empty($idList)) {
        $placeholders = implode(',', array_fill(0, count($idList), '?'));
        $where[]      = "o.id IN ({$placeholders})";
        $params       = array_merge($params, $idList);
    }
} else {
    if ($courierId > 0) {
        $where[]  = 'o.courier_id = ?';
        $params[] = $courierId;
    }
    if ($status !== '') {
        $where[]  = 'o.status = ?';
        $params[] = $status;
    } else {
        $where[] = "o.status IN ('confirmed','packing','ready_to_dispatch','dispatched')";
    }
}

$sql = '
    SELECT o.id, o.order_number, o.tracking_number, o.status, o.payment_method,
           o.subtotal, o.discount, o.delivery_fee, o.total_amount, o.cod_amount,
           o.total_weight_grams, o.shipping_address, o.notes, o.created_at,
           c.name AS customer_name, c.phone AS customer_phone, c.alt_phone AS customer_alt_phone,
           ct.name AS city_name, d.name AS district_name,
           cr.name AS courier_name, cr.code AS courier_code,
           co.name AS company_name, co.phone AS company_phone
    FROM orders o
    INNER JOIN customers c ON c.id = o.customer_id
    INNER JOIN cities ct ON ct.id = o.city_id
    INNER JOIN districts d ON d.id = ct.district_id
    INNER JOIN companies co ON co.id = o.company_id
    LEFT JOIN couriers cr ON cr.id = o.courier_id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY o.id DESC
';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Printable HTML Handover Manifest
if ($isPrint) {
    $totalCod    = array_reduce($orders, fn($s, $r) => $s + ($r['payment_method'] === 'cod' ? (float) $r['cod_amount'] : 0.0), 0.0);
    $totalWeight = array_reduce($orders, fn($s, $r) => $s + (int) $r['total_weight_grams'], 0);
    $companyName = $orders[0]['company_name'] ?? 'Hetxa Demo Store';
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Courier Handover Manifest — <?= date('Y-m-d') ?></title>
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; padding: 24px; background: #f8fafc; }
            .bar { max-width: 960px; margin: 0 auto 14px; display: flex; justify-content: space-between; align-items: center; background: #111317; color: #fff; padding: 12px 18px; border-radius: 10px; }
            .btn { border: none; border-radius: 7px; padding: 8px 16px; background: #ff5a00; color: #fff; font-weight: 700; cursor: pointer; }
            .sheet { max-width: 960px; margin: 0 auto; background: #fff; padding: 28px 32px; border-radius: 12px; border: 1px solid #e2e8f0; }
            .head { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 14px; margin-bottom: 18px; }
            .head h1 { font-size: 20px; }
            .meta { font-size: 12.5px; color: #475569; text-align: right; line-height: 1.5; }
            table { width: 100%; border-collapse: collapse; font-size: 12.5px; margin-bottom: 24px; }
            th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
            th { background: #f1f5f9; font-weight: 800; text-transform: uppercase; font-size: 11px; }
            .sig-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 28px; margin-top: 34px; font-size: 12.5px; }
            .sig-line { border-top: 1px solid #0f172a; padding-top: 6px; margin-top: 36px; text-align: center; font-weight: 600; }
            @media print { body { background: #fff; padding: 0; } .bar { display: none; } .sheet { border: none; padding: 10px; max-width: 100%; } }
        </style>
    </head>
    <body>
        <div class="bar">
            <strong>Courier Handover Manifest (<?= count($orders) ?> Parcels)</strong>
            <button type="button" class="btn" onclick="window.print()">&#128424; Print Manifest</button>
        </div>
        <div class="sheet">
            <div class="head">
                <div>
                    <h1>COURIER HANDOVER MANIFEST</h1>
                    <div style="font-size:13px; color:#475569; margin-top:3px;"><?= htmlspecialchars($companyName) ?></div>
                </div>
                <div class="meta">
                    Date: <strong><?= date('Y-m-d H:i') ?></strong><br>
                    Total Parcels: <strong><?= count($orders) ?></strong> &bull;
                    Total Weight: <strong><?= number_format($totalWeight / 1000, 3) ?> kg</strong><br>
                    Total COD Collectible: <strong>Rs. <?= number_format($totalCod, 2) ?></strong>
                </div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width:32px;">#</th>
                        <th>Order ID</th>
                        <th>Tracking / Waybill</th>
                        <th>Courier</th>
                        <th>Customer &amp; Phone</th>
                        <th>City</th>
                        <th style="text-align:right;">Weight</th>
                        <th style="text-align:right;">COD (LKR)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="8" style="text-align:center; padding:24px; color:#64748b;">No orders matched for manifest.</td></tr>
                    <?php else: foreach ($orders as $i => $o): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><strong><?= htmlspecialchars($o['order_number']) ?></strong></td>
                            <td style="font-family:monospace;"><?= htmlspecialchars($o['tracking_number'] ?: '—') ?></td>
                            <td><?= htmlspecialchars($o['courier_name'] ?: 'Unassigned') ?></td>
                            <td><?= htmlspecialchars($o['customer_name']) ?><br><small><?= htmlspecialchars($o['customer_phone']) ?></small></td>
                            <td><?= htmlspecialchars($o['city_name']) ?></td>
                            <td style="text-align:right;"><?= number_format(((int) $o['total_weight_grams']) / 1000, 2) ?> kg</td>
                            <td style="text-align:right; font-weight:700;"><?= $o['payment_method'] === 'cod' ? number_format((float) $o['cod_amount'], 2) : 'PREPAID' ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
            <div class="sig-grid">
                <div><div class="sig-line">Prepared By (OMS Operator)</div></div>
                <div><div class="sig-line">Handed Over By (Warehouse)</div></div>
                <div><div class="sig-line">Received By (Courier Rider / NIC)</div></div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// CSV Export
$filename = sprintf('manifest_%s_%s.csv', preg_replace('/[^a-z0-9_]/', '', $format) ?: 'standard', date('Ymd_His'));
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel

if ($format === 'koombiyo') {
    fputcsv($out, ['Waybill ID', 'Order No', 'Receiver Name', 'Receiver Street', 'Receiver City', 'District', 'Receiver Phone', 'Alt Phone', 'COD Amount', 'Weight (kg)', 'Notes']);
    foreach ($orders as $o) {
        fputcsv($out, [
            $o['tracking_number'] ?: '',
            $o['order_number'],
            $o['customer_name'],
            $o['shipping_address'],
            $o['city_name'],
            $o['district_name'],
            $o['customer_phone'],
            $o['customer_alt_phone'] ?: '',
            $o['payment_method'] === 'cod' ? number_format((float) $o['cod_amount'], 2, '.', '') : '0.00',
            number_format(((int) $o['total_weight_grams']) / 1000, 3, '.', ''),
            $o['notes'] ?: '',
        ]);
    }
} elseif ($format === 'domex') {
    fputcsv($out, ['Reference No', 'Waybill No', 'Consignee Name', 'Address', 'City', 'Mobile', 'Weight (g)', 'COD Value', 'Remark']);
    foreach ($orders as $o) {
        fputcsv($out, [
            $o['order_number'],
            $o['tracking_number'] ?: '',
            $o['customer_name'],
            $o['shipping_address'],
            $o['city_name'],
            $o['customer_phone'],
            (int) $o['total_weight_grams'],
            $o['payment_method'] === 'cod' ? number_format((float) $o['cod_amount'], 2, '.', '') : '0.00',
            $o['notes'] ?: '',
        ]);
    }
} elseif ($format === 'promptx') {
    fputcsv($out, ['AWB', 'Order ID', 'Customer Name', 'Contact', 'Delivery Address', 'City', 'COD', 'Weight (kg)', 'Remarks']);
    foreach ($orders as $o) {
        fputcsv($out, [
            $o['tracking_number'] ?: '',
            $o['order_number'],
            $o['customer_name'],
            $o['customer_phone'],
            $o['shipping_address'],
            $o['city_name'],
            $o['payment_method'] === 'cod' ? number_format((float) $o['cod_amount'], 2, '.', '') : '0.00',
            number_format(((int) $o['total_weight_grams']) / 1000, 3, '.', ''),
            $o['notes'] ?: '',
        ]);
    }
} else {
    fputcsv($out, ['Date', 'Order ID', 'Tracking No', 'Courier', 'Status', 'Customer Name', 'Phone', 'Address', 'City', 'District', 'Weight (kg)', 'Payment', 'Total (LKR)', 'COD (LKR)', 'Notes']);
    foreach ($orders as $o) {
        fputcsv($out, [
            substr($o['created_at'], 0, 16),
            $o['order_number'],
            $o['tracking_number'] ?: '',
            $o['courier_name'] ?: '',
            $o['status'],
            $o['customer_name'],
            $o['customer_phone'],
            $o['shipping_address'],
            $o['city_name'],
            $o['district_name'],
            number_format(((int) $o['total_weight_grams']) / 1000, 3, '.', ''),
            strtoupper($o['payment_method']),
            number_format((float) $o['total_amount'], 2, '.', ''),
            $o['payment_method'] === 'cod' ? number_format((float) $o['cod_amount'], 2, '.', '') : '0.00',
            $o['notes'] ?: '',
        ]);
    }
}

fclose($out);
