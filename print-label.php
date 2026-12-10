<?php
/**
 * Printable 4x6 Thermal Shipping Label / Waybill (Single & Batch Print)
 * URL: print-label.php?id={order_id}  OR  print-label.php?ids=1,2,3...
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
           ct.name AS city_name, ct.postal_code, d.name AS district_name,
           cr.name AS courier_name, cr.code AS courier_code,
           co.name AS company_name, co.phone AS company_phone, co.address AS company_address,
           co.label_note AS company_label_note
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

// Preserve requested order sequence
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
    SELECT oi.order_id, oi.quantity, oi.unit_price, oi.line_total, oi.variant_label, p.name AS product_name, p.sku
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
    ? ('Batch Labels (' . count($orders) . ') — Hetxa OMS')
    : ('Shipping Label — ' . $orders[0]['order_number']);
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
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background: #e2e8f0;
            color: #000;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
        }
        .no-print-bar {
            width: 100mm;
            max-width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
            background: #111317;
            color: #fff;
            padding: 10px 14px;
            border-radius: 12px;
            position: sticky;
            top: 12px;
            z-index: 20;
            box-shadow: 0 10px 24px -8px rgba(17, 19, 23, 0.35);
        }
        .btn {
            border: none;
            border-radius: 8px;
            padding: 7px 13px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-print { background: #ff5a00; color: #fff; }
        .btn-alt { background: #334155; color: #fff; }

        /* 4x6 Thermal Label (100mm x 150mm) */
        .label-sheet {
            width: 100mm;
            min-height: 150mm;
            background: #fff;
            border: 2px solid #000;
            padding: 4mm;
            margin-bottom: 18px;
            display: flex;
            flex-direction: column;
            gap: 3mm;
            box-shadow: 0 12px 30px rgba(0,0,0,0.16);
            page-break-after: always;
            break-after: page;
        }
        .label-sheet:last-of-type {
            margin-bottom: 0;
            page-break-after: auto;
            break-after: auto;
        }
        .lbl-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 2.5mm;
        }
        .lbl-courier {
            font-size: 15px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .lbl-store {
            font-size: 10px;
            text-align: right;
            line-height: 1.3;
        }
        .lbl-store strong { font-size: 11.5px; }

        .lbl-cod-bar {
            background: #000;
            color: #fff;
            padding: 2.5mm 3mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 900;
            font-size: 14px;
            letter-spacing: 0.03em;
        }
        .lbl-cod-bar.prepaid {
            background: #fff;
            color: #000;
            border: 2px solid #000;
        }

        .lbl-barcode-box {
            border: 1.5px solid #000;
            padding: 2.5mm 2mm 1.5mm;
            text-align: center;
        }
        .lbl-barcode-box svg {
            width: 100%;
            height: 16mm;
            display: block;
        }
        .lbl-barcode-text {
            font-family: "Courier New", monospace;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.12em;
            margin-top: 1mm;
        }

        .lbl-mid-grid {
            display: grid;
            grid-template-columns: 1fr 24mm;
            gap: 2.5mm;
            border-bottom: 1.5px dashed #000;
            padding-bottom: 3mm;
        }
        .lbl-to-box {
            display: flex;
            flex-direction: column;
            gap: 1mm;
        }
        .lbl-kicker {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .lbl-cust-name {
            font-size: 15px;
            font-weight: 900;
            line-height: 1.15;
        }
        .lbl-phone {
            font-size: 12.5px;
            font-weight: 800;
        }
        .lbl-address {
            font-size: 11px;
            line-height: 1.3;
        }
        .lbl-city-pill {
            display: inline-block;
            border: 1.5px solid #000;
            padding: 1mm 2.5mm;
            font-size: 11.5px;
            font-weight: 900;
            margin-top: 1mm;
            text-transform: uppercase;
        }
        .lbl-qr-box {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 1px solid #000;
            padding: 1.5mm;
        }
        .lbl-qr-box canvas, .lbl-qr-box img {
            width: 20mm;
            height: 20mm;
            display: block;
        }
        .lbl-qr-cap {
            font-size: 7.5px;
            font-weight: 700;
            margin-top: 1mm;
            text-transform: uppercase;
        }

        .lbl-meta-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 2mm;
            font-size: 9.5px;
            border-bottom: 1.5px solid #000;
            padding-bottom: 2.5mm;
        }
        .lbl-meta-cell strong {
            display: block;
            font-size: 11px;
        }

        .lbl-items {
            flex: 1;
            font-size: 10.5px;
        }
        .lbl-items-title {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 1.5mm;
        }
        .lbl-items ul {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 1mm;
        }
        .lbl-items li {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px dotted #999;
            padding-bottom: 0.8mm;
        }

        .lbl-notes {
            border: 1px solid #000;
            padding: 1.8mm 2.2mm;
            font-size: 10px;
            font-weight: 700;
        }

        .lbl-footer {
            border-top: 1.5px solid #000;
            padding-top: 2mm;
            font-size: 8.5px;
            display: flex;
            justify-content: space-between;
        }

        @page {
            size: 100mm 150mm;
            margin: 0;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print-bar { display: none !important; }
            .label-sheet {
                border: none;
                box-shadow: none;
                width: 100mm;
                min-height: 148mm;
                margin-bottom: 0;
            }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <strong style="font-size:12.5px;">
            <?= $isBatch ? ('Batch 4&times;6 Labels (' . count($orders) . ')') : '4&times;6 Thermal Label' ?>
        </strong>
        <div style="display:flex; gap:6px;">
            <a href="print-invoice.php?<?= $isBatch ? ('ids=' . urlencode($idsQuery)) : ('id=' . (int) $orders[0]['id']) ?>" class="btn btn-alt">
                <?= $isBatch ? 'Batch Invoices' : 'Invoice' ?>
            </a>
            <button type="button" class="btn btn-print" onclick="window.print()">
                <?= $isBatch ? ('Print All (' . count($orders) . ')') : 'Print Label' ?>
            </button>
        </div>
    </div>

    <?php foreach ($orders as $order):
        $oid          = (int) $order['id'];
        $items        = $itemsByOrder[$oid] ?? [];
        $barcodeValue = !empty($order['tracking_number']) ? $order['tracking_number'] : $order['order_number'];
        $weightKg     = number_format(((int) $order['total_weight_grams']) / 1000, 3);
        $isCod        = $order['payment_method'] === 'cod' && (float) $order['cod_amount'] > 0;
        $qrPayload    = implode(' | ', array_filter([
            'AWB:' . $barcodeValue,
            'ORD:' . $order['order_number'],
            'TO:' . $order['customer_name'],
            'TEL:' . $order['customer_phone'],
            'CITY:' . $order['city_name'],
            $isCod ? ('COD:Rs.' . number_format((float) $order['cod_amount'], 2)) : 'PREPAID',
        ]));
    ?>
    <div class="label-sheet">
        <div class="lbl-header">
            <div>
                <div class="lbl-courier"><?= htmlspecialchars($order['courier_name'] ?: 'STANDARD COURIER') ?></div>
                <div style="font-size:9.5px; font-weight:700;">ORD: <?= htmlspecialchars($order['order_number']) ?></div>
            </div>
            <div class="lbl-store">
                <strong><?= htmlspecialchars($order['company_name']) ?></strong><br>
                <?= htmlspecialchars($order['company_phone']) ?>
            </div>
        </div>

        <div class="lbl-cod-bar <?= $isCod ? '' : 'prepaid' ?>">
            <span><?= $isCod ? 'CASH ON DELIVERY' : 'PREPAID PARCEL' ?></span>
            <span><?= $isCod ? 'Rs. ' . number_format((float) $order['cod_amount'], 2) : 'Rs. 0.00' ?></span>
        </div>

        <div class="lbl-barcode-box">
            <svg class="lbl-barcode-svg" data-barcode="<?= htmlspecialchars($barcodeValue) ?>"></svg>
            <div class="lbl-barcode-text"><?= htmlspecialchars($barcodeValue) ?></div>
        </div>

        <div class="lbl-mid-grid">
            <div class="lbl-to-box">
                <div class="lbl-kicker">Deliver To:</div>
                <div class="lbl-cust-name"><?= htmlspecialchars($order['customer_name']) ?></div>
                <div class="lbl-phone">
                    Tel: <?= htmlspecialchars($order['customer_phone']) ?>
                    <?= !empty($order['customer_alt_phone']) ? ' / ' . htmlspecialchars($order['customer_alt_phone']) : '' ?>
                </div>
                <div class="lbl-address"><?= htmlspecialchars($order['shipping_address']) ?></div>
                <div>
                    <span class="lbl-city-pill">
                        <?= htmlspecialchars($order['city_name']) ?>
                        <?= !empty($order['postal_code']) ? ' · ' . htmlspecialchars($order['postal_code']) : '' ?>
                    </span>
                </div>
            </div>
            <div class="lbl-qr-box">
                <img alt="QR" src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&margin=2&data=<?= urlencode($qrPayload) ?>" onerror="this.style.display='none';">
                <div class="lbl-qr-cap">Scan AWB</div>
            </div>
        </div>

        <div class="lbl-meta-row">
            <div class="lbl-meta-cell">
                <span>District</span>
                <strong><?= htmlspecialchars($order['district_name']) ?></strong>
            </div>
            <div class="lbl-meta-cell">
                <span>Weight</span>
                <strong><?= $weightKg ?> kg</strong>
            </div>
            <div class="lbl-meta-cell">
                <span>Date</span>
                <strong><?= htmlspecialchars(substr($order['created_at'], 0, 10)) ?></strong>
            </div>
        </div>

        <div class="lbl-items">
            <div class="lbl-items-title">Package Contents (<?= count($items) ?> SKU)</div>
            <ul>
                <?php foreach ($items as $it): ?>
                    <li>
                        <span><?= (int) $it['quantity'] ?>&times; <?= htmlspecialchars($it['product_name']) ?><?= !empty($it['variant_label']) ? ' (' . htmlspecialchars($it['variant_label']) . ')' : '' ?></span>
                        <strong><?= htmlspecialchars($it['sku']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php if (!empty($order['notes'])): ?>
            <div class="lbl-notes">NOTE: <?= htmlspecialchars($order['notes']) ?></div>
        <?php endif; ?>

        <div class="lbl-footer">
            <span>Return: <?= htmlspecialchars($order['company_address']) ?></span>
            <span><?= htmlspecialchars(!empty($order['company_label_note']) ? $order['company_label_note'] : 'Hetxa OMS') ?></span>
        </div>
    </div>
    <?php endforeach; ?>

    <script>
        // Offline Pure-JS Code 128B SVG Barcode Renderer (Supports Single & Batch Sheets)
        (function renderAllBarcodes() {
            const PATTERNS = [
                "212222","222122","222221","121223","121322","131222","122213","122312","132212","221213",
                "221312","231212","112232","122132","122231","113222","123122","123221","223211","221132",
                "221231","213212","223112","312131","311222","321122","321221","312212","322112","322211",
                "212123","212321","232121","111323","131123","131321","112313","132113","132311","211313",
                "231113","231311","112133","112331","132131","113123","113321","133121","313121","211331",
                "231131","213113","213311","213131","311123","311321","331121","312113","312311","332111",
                "314111","221411","431111","111224","111422","121124","121421","141122","141221","112214",
                "112412","122114","122411","142112","142211","241211","221114","413111","241112","134111",
                "111242","121142","121241","114212","124112","124211","411212","421112","421211","212141",
                "214121","412121","111143","111341","131141","114113","114311","411113","411311","113141",
                "114131","311141","411131","211412","211214","211232","2331112"
            ];

            document.querySelectorAll('.lbl-barcode-svg').forEach(svg => {
                const text = svg.getAttribute('data-barcode') || '';
                const codes = [104]; // Start Code B
                let checksum = 104;
                for (let i = 0; i < text.length; i++) {
                    let c = text.charCodeAt(i) - 32;
                    if (c < 0 || c > 94) c = 0;
                    codes.push(c);
                    checksum += c * (i + 1);
                }
                codes.push(checksum % 103);
                codes.push(106); // Stop

                let x = 10;
                let rects = '';
                for (const code of codes) {
                    const pat = PATTERNS[code] || PATTERNS[0];
                    for (let j = 0; j < pat.length; j++) {
                        const w = parseInt(pat[j], 10);
                        if (j % 2 === 0) {
                            rects += `<rect x="${x}" y="0" width="${w}" height="60" fill="#000"/>`;
                        }
                        x += w;
                    }
                }
                x += 10;
                svg.setAttribute('viewBox', `0 0 ${x} 60`);
                svg.setAttribute('preserveAspectRatio', 'none');
                svg.innerHTML = rects;
            });
        })();
    </script>
</body>
</html>
