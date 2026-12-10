<?php
/**
 * Printable Sales Invoice (A4 / Save as PDF — Single & Batch Print)
 * URL: print-invoice.php?id={order_id}  OR  print-invoice.php?ids=1,2,3...
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
$authUser  = requireAuth('view_orders');
$companyId = (int) ($authUser['company_id'] ?? 1);

$orderIds = [];
if (!empty($_GET['ids'])) {
    foreach (explode(',', (string) $_GET['ids']) as $rawId) {
        $id = (int) trim($rawId);
        if ($id > 0 && !in_array($id, $orderIds, true)) {
            $orderIds[] = $id;
        }
    }
} elseif (!empty($_GET['id'])) {
    $id = (int) $_GET['id'];
    if ($id > 0) $orderIds[] = $id;
}

if (empty($orderIds)) {
    http_response_code(400);
    die('Invalid or missing Order ID(s).');
}
if (count($orderIds) > 100) {
    $orderIds = array_slice($orderIds, 0, 100);
}

$placeholders = implode(',', array_fill(0, count($orderIds), '?'));
$params = array_merge([$companyId], $orderIds);

$stmt = $pdo->prepare("
    SELECT o.*,
           c.name AS customer_name, c.phone AS customer_phone, c.alt_phone AS customer_alt_phone,
           c.email AS customer_email, c.reference_id AS customer_ref,
           ct.name AS city_name, d.name AS district_name,
           cr.name AS courier_name,
           co.name AS company_name, co.phone AS company_phone, co.email AS company_email, co.address AS company_address,
           co.logo_path AS company_logo, co.invoice_footer AS company_invoice_footer
    FROM orders o
    INNER JOIN customers c ON c.id = o.customer_id
    INNER JOIN cities ct ON ct.id = o.city_id
    INNER JOIN districts d ON d.id = ct.district_id
    INNER JOIN companies co ON co.id = o.company_id
    LEFT JOIN couriers cr ON cr.id = o.courier_id
    WHERE o.company_id = ? AND o.id IN ({$placeholders})
");
$stmt->execute($params);
$fetchedOrders = $stmt->fetchAll();

if (empty($fetchedOrders)) {
    http_response_code(404);
    die('No matching orders found.');
}

$byId = [];
foreach ($fetchedOrders as $o) {
    $byId[(int) $o['id']] = $o;
}
$orders = [];
foreach ($orderIds as $oid) {
    if (isset($byId[$oid])) {
        $orders[] = $byId[$oid];
    }
}

$matchedIds = array_map(fn($o) => (int) $o['id'], $orders);
$itemPh     = implode(',', array_fill(0, count($matchedIds), '?'));
$itemsStmt  = $pdo->prepare("
    SELECT oi.order_id, oi.quantity, oi.unit_price, oi.line_total, oi.variant_label, p.name AS product_name, p.sku, p.unit_name
    FROM order_items oi
    INNER JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id IN ({$itemPh})
");
$itemsStmt->execute($matchedIds);
$itemsByOrder = [];
foreach ($itemsStmt->fetchAll() as $it) {
    $itemsByOrder[(int) $it['order_id']][] = $it;
}

$isBatch   = count($orders) > 1;
$idsQuery  = implode(',', $matchedIds);
$pageTitle = $isBatch
    ? ('Batch Invoices (' . count($orders) . ') — Hetxa OMS')
    : ('Invoice — ' . $orders[0]['order_number']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="assets/img/fav.png">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            padding: 24px;
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #111317;
            color: #fff;
            padding: 12px 18px;
            border-radius: 12px;
            position: sticky;
            top: 12px;
            z-index: 20;
            box-shadow: 0 10px 24px -8px rgba(17, 19, 23, 0.35);
        }
        .btn {
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-primary { background: linear-gradient(135deg, #ffa800, #ff5a00); color: #fff; }
        .btn-secondary { background: #334155; color: #fff; }

        .invoice-page {
            max-width: 820px;
            margin: 0 auto 24px;
            background: #fff;
            border-radius: 14px;
            padding: 36px 40px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
            page-break-after: always;
            break-after: page;
        }
        .invoice-page:last-of-type {
            margin-bottom: 0;
            page-break-after: auto;
            break-after: auto;
        }
        .inv-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 22px;
            border-bottom: 2px solid #f1f5f9;
            margin-bottom: 24px;
        }
        .inv-logo { max-width: 155px; height: auto; margin-bottom: 8px; }
        .inv-company-info { font-size: 12.5px; color: #475569; line-height: 1.5; }
        .inv-title-box { text-align: right; }
        .inv-title { font-size: 28px; font-weight: 900; color: #ff5a00; letter-spacing: 0.04em; }
        .inv-num { font-size: 15px; font-weight: 700; color: #0f172a; font-family: monospace; margin-top: 4px; }
        .inv-meta { font-size: 12.5px; color: #64748b; margin-top: 4px; line-height: 1.5; }

        .inv-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 26px;
        }
        .inv-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 16px 18px;
            font-size: 13px;
            line-height: 1.55;
        }
        .inv-card-label {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
            margin-bottom: 6px;
        }
        .inv-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        .inv-table th {
            background: #111317;
            color: #fff;
            padding: 11px 14px;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: left;
        }
        .inv-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13.5px;
        }
        .inv-totals-wrap {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
        }
        .inv-notes-box {
            flex: 1;
            background: #fffaf5;
            border: 1px solid #fed7aa;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 12.5px;
            color: #7c2d12;
        }
        .inv-totals {
            width: 300px;
            background: #f8fafc;
            border: 1.5px solid #fed7aa;
            border-radius: 10px;
            padding: 16px 18px;
        }
        .tot-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            font-size: 13.5px;
            color: #334155;
        }
        .tot-divider { height: 1px; background: #fed7aa; margin: 8px 0; }
        .tot-grand {
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
        }
        .tot-grand strong { color: #ff5a00; }

        .inv-footer {
            margin-top: 32px;
            padding-top: 16px;
            border-top: 1px dashed #cbd5e1;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .invoice-page {
                box-shadow: none;
                border: none;
                padding: 14px;
                max-width: 100%;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <strong>
            <?= $isBatch
                ? ('Batch Sales Invoices (' . count($orders) . ' Orders)')
                : ('Sales Invoice &mdash; ' . htmlspecialchars($orders[0]['order_number'])) ?>
        </strong>
        <div style="display:flex; gap:8px;">
            <a href="print-label.php?<?= $isBatch ? ('ids=' . urlencode($idsQuery)) : ('id=' . (int) $orders[0]['id']) ?>" class="btn btn-secondary">
                <?= $isBatch ? ('4&times;6 Labels (' . count($orders) . ')') : '4&times;6 Label' ?>
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <?= $isBatch ? ('Print All (' . count($orders) . ') / Save PDF') : 'Print / Save PDF' ?>
            </button>
        </div>
    </div>

    <?php foreach ($orders as $order):
        $oid   = (int) $order['id'];
        $items = $itemsByOrder[$oid] ?? [];
    ?>
    <div class="invoice-page">
        <div class="inv-header">
            <div>
                <img src="<?= htmlspecialchars(!empty($order['company_logo']) ? $order['company_logo'] : 'assets/img/hetxa-logo.png') ?>" alt="<?= htmlspecialchars($order['company_name']) ?>" class="inv-logo">
                <div class="inv-company-info">
                    <strong><?= htmlspecialchars($order['company_name']) ?></strong><br>
                    <?= htmlspecialchars($order['company_address']) ?><br>
                    Tel: <?= htmlspecialchars($order['company_phone']) ?> &bull; <?= htmlspecialchars($order['company_email']) ?>
                </div>
            </div>
            <div class="inv-title-box">
                <div class="inv-title">INVOICE</div>
                <div class="inv-num">#<?= htmlspecialchars($order['order_number']) ?></div>
                <div class="inv-meta">
                    Date: <strong><?= htmlspecialchars(substr($order['created_at'], 0, 16)) ?></strong><br>
                    Status: <strong style="text-transform:uppercase;"><?= htmlspecialchars(str_replace('_', ' ', $order['status'])) ?></strong>
                </div>
            </div>
        </div>

        <div class="inv-grid">
            <div class="inv-card">
                <div class="inv-card-label">Billed &amp; Shipped To</div>
                <strong style="font-size:15px;"><?= htmlspecialchars($order['customer_name']) ?></strong><br>
                <?= htmlspecialchars($order['shipping_address']) ?><br>
                <?= htmlspecialchars($order['city_name']) ?>, <?= htmlspecialchars($order['district_name']) ?><br>
                Tel: <strong><?= htmlspecialchars($order['customer_phone']) ?></strong>
                <?= !empty($order['customer_alt_phone']) ? ' / ' . htmlspecialchars($order['customer_alt_phone']) : '' ?>
            </div>
            <div class="inv-card">
                <div class="inv-card-label">Fulfillment &amp; Payment</div>
                Courier: <strong><?= htmlspecialchars($order['courier_name'] ?: 'Unassigned') ?></strong><br>
                Tracking / AWB: <strong><?= htmlspecialchars($order['tracking_number'] ?: 'Pending') ?></strong><br>
                Payment Method: <strong style="text-transform:uppercase;"><?= htmlspecialchars(str_replace('_', ' ', $order['payment_method'])) ?></strong><br>
                Package Weight: <strong><?= number_format(((int) $order['total_weight_grams']) / 1000, 3) ?> kg</strong>
            </div>
        </div>

        <table class="inv-table">
            <thead>
                <tr>
                    <th style="width:45px;">#</th>
                    <th>Product Description</th>
                    <th style="width:110px;">SKU</th>
                    <th style="width:90px; text-align:center;">Qty</th>
                    <th style="width:130px; text-align:right;">Unit Price</th>
                    <th style="width:140px; text-align:right;">Amount (LKR)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $idx => $it): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td>
                            <strong><?= htmlspecialchars($it['product_name']) ?></strong>
                            <?php if (!empty($it['variant_label'])): ?>
                                <span style="font-size:11.5px; color:#64748b;">(<?= htmlspecialchars($it['variant_label']) ?>)</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-family:monospace; font-size:12px; color:#64748b;"><?= htmlspecialchars($it['sku']) ?></td>
                        <td style="text-align:center; font-weight:700;"><?= (int) $it['quantity'] ?></td>
                        <td style="text-align:right;">Rs. <?= number_format((float) $it['unit_price'], 2) ?></td>
                        <td style="text-align:right; font-weight:700;">Rs. <?= number_format((float) $it['line_total'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="inv-totals-wrap">
            <div class="inv-notes-box">
                <strong>Order Remarks / Notes:</strong><br>
                <?= !empty($order['notes']) ? nl2br(htmlspecialchars($order['notes'])) : 'Thank you for shopping with us!' ?>
            </div>

            <div class="inv-totals">
                <div class="tot-row"><span>Subtotal:</span><span>Rs. <?= number_format((float) $order['subtotal'], 2) ?></span></div>
                <div class="tot-row"><span>Delivery Fee:</span><span>Rs. <?= number_format((float) $order['delivery_fee'], 2) ?></span></div>
                <?php if ((float) $order['discount'] > 0): ?>
                    <div class="tot-row"><span>Discount:</span><span style="color:#dc2626;">- Rs. <?= number_format((float) $order['discount'], 2) ?></span></div>
                <?php endif; ?>
                <div class="tot-divider"></div>
                <div class="tot-row tot-grand"><span>Total Amount:</span><strong>Rs. <?= number_format((float) $order['total_amount'], 2) ?></strong></div>
                <?php if ($order['payment_method'] === 'cod'): ?>
                    <div class="tot-row" style="font-size:12px; color:#64748b;">
                        <span>COD Collectible:</span>
                        <strong>Rs. <?= number_format((float) $order['cod_amount'], 2) ?></strong>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="inv-footer">
            <?= htmlspecialchars(!empty($order['company_invoice_footer']) ? $order['company_invoice_footer'] : 'Thank you for shopping with us!') ?>
            &mdash; <strong><?= htmlspecialchars($order['company_name']) ?></strong>
        </div>
    </div>
    <?php endforeach; ?>
</body>
</html>
