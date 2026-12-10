<?php
/**
 * API Endpoint: WhatsApp & SMS Customer Notifications
 * GET  /api/notifications.php?order_id=X  -> Pre-built message templates + notification history for order
 * POST /api/notifications.php             -> Send/Log WhatsApp or SMS notification (Live Gateway or Sandbox)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth('view_orders');
$companyId = (int) ($authUser['company_id'] ?? 1);
$method    = $_SERVER['REQUEST_METHOD'];

function normalizeSriLankaPhone(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (str_starts_with($digits, '94') && strlen($digits) >= 11) {
        return $digits;
    }
    if (str_starts_with($digits, '0') && strlen($digits) === 10) {
        return '94' . substr($digits, 1);
    }
    if (strlen($digits) === 9) {
        return '94' . $digits;
    }
    return $digits;
}

function getCourierTrackingUrl(?string $courierCode, string $trackingNo): string
{
    if ($trackingNo === '') return '';
    $code = strtolower(trim((string) $courierCode));
    if (str_contains($code, 'koombiyo')) {
        return 'https://koombiyodelivery.lk/track?tracking=' . urlencode($trackingNo);
    }
    if (str_contains($code, 'domex')) {
        return 'https://www.domex.lk/track-parcel?awb=' . urlencode($trackingNo);
    }
    if (str_contains($code, 'prompt')) {
        return 'https://promptxpress.lk/track/' . urlencode($trackingNo);
    }
    return 'Tracking Ref: ' . $trackingNo;
}

function buildOrderTemplates(array $order, array $company): array
{
    $storeName = $company['name'] ?? 'Hetxa Store';
    $storeTel  = !empty($company['phone']) ? " ({$company['phone']})" : '';
    $custName  = $order['customer_name'] ?? 'Customer';
    $ordNo     = $order['order_number'];
    $totalFmt  = 'Rs. ' . number_format((float) $order['total_amount'], 2);
    $codFmt    = 'Rs. ' . number_format((float) $order['cod_amount'], 2);
    $payText   = ($order['payment_method'] === 'cod' && (float) $order['cod_amount'] > 0)
        ? "COD Amount: {$codFmt}"
        : 'Payment: Prepaid / Settled';
    $courier   = $order['courier_name'] ?: 'Courier Partner';
    $tracking  = (string) ($order['tracking_number'] ?? '');
    $trackUrl  = $tracking !== '' ? getCourierTrackingUrl($order['courier_code'] ?? '', $tracking) : 'Pending dispatch';

    return [
        [
            'key'   => 'confirmed',
            'label' => 'Order Confirmed',
            'text'  => "Hi {$custName},\n\nYour order *{$ordNo}* at *{$storeName}* has been CONFIRMED!\nTotal: {$totalFmt} ({$payText})\nDelivery to: {$order['city_name']}.\n\nThank you for shopping with us!{$storeTel}",
        ],
        [
            'key'   => 'packing',
            'label' => 'Packed & Ready',
            'text'  => "Hi {$custName},\n\nGood news! Your order *{$ordNo}* from *{$storeName}* is packed and ready for handover to *{$courier}*.\n{$payText}\n\nWe will share your tracking number shortly.",
        ],
        [
            'key'   => 'dispatched',
            'label' => 'Dispatched + Tracking',
            'text'  => "Hi {$custName},\n\nYour order *{$ordNo}* from *{$storeName}* has been DISPATCHED via *{$courier}*!\nTracking #: *{$tracking}*\nTrack here: {$trackUrl}\n{$payText}\n\nPlease keep your phone reachable for the delivery rider.{$storeTel}",
        ],
        [
            'key'   => 'delivered',
            'label' => 'Delivered / Thank You',
            'text'  => "Hi {$custName},\n\nYour order *{$ordNo}* has been DELIVERED! Thank you for choosing *{$storeName}*.\nWe would love your feedback. Reply anytime if you need help!{$storeTel}",
        ],
    ];
}

if ($method === 'GET') {
    $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
    if ($orderId <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Valid order_id is required.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare('
            SELECT o.*, c.name AS customer_name, c.phone AS customer_phone,
                   ct.name AS city_name, cr.name AS courier_name, cr.code AS courier_code
            FROM orders o
            INNER JOIN customers c ON c.id = o.customer_id
            INNER JOIN cities ct ON ct.id = o.city_id
            LEFT JOIN couriers cr ON cr.id = o.courier_id
            WHERE o.id = ? AND o.company_id = ?
            LIMIT 1
        ');
        $stmt->execute([$orderId, $companyId]);
        $order = $stmt->fetch();
        if (!$order) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'error' => 'Order not found.']);
            exit;
        }

        $company   = getCompanySettings($pdo, $companyId);
        $templates = buildOrderTemplates($order, $company);

        $logStmt = $pdo->prepare('
            SELECT n.*, u.name AS sent_by_name
            FROM order_notifications n
            LEFT JOIN users u ON u.id = n.sent_by
            WHERE n.order_id = ? AND n.company_id = ?
            ORDER BY n.id DESC
            LIMIT 25
        ');
        $logStmt->execute([$orderId, $companyId]);
        $logs = $logStmt->fetchAll();

        echo json_encode([
            'status'      => 'success',
            'order'       => [
                'id'              => (int) $order['id'],
                'order_number'    => $order['order_number'],
                'status'          => $order['status'],
                'customer_name'   => $order['customer_name'],
                'customer_phone'  => $order['customer_phone'],
                'wa_phone'        => normalizeSriLankaPhone($order['customer_phone']),
                'tracking_number' => $order['tracking_number'],
                'courier_name'    => $order['courier_name'],
            ],
            'sms_mode'    => !empty($company['sms_api_url']) ? 'live' : 'sandbox',
            'templates'   => $templates,
            'logs'        => $logs,
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to load notifications.']);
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

    $orderId     = (int) ($input['order_id'] ?? 0);
    $channel     = ($input['channel'] ?? 'whatsapp') === 'sms' ? 'sms' : 'whatsapp';
    $templateKey = trim((string) ($input['template_key'] ?? 'custom'));
    $phone       = trim((string) ($input['recipient_phone'] ?? ''));
    $message     = trim((string) ($input['message_text'] ?? ''));

    if ($orderId <= 0 || $phone === '' || $message === '') {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'Order, recipient phone, and message are required.']);
        exit;
    }

    $normPhone = normalizeSriLankaPhone($phone);
    $company   = getCompanySettings($pdo, $companyId);

    $deliveryStatus  = 'opened_wa';
    $gatewayResponse = null;
    $waUrl           = null;

    if ($channel === 'whatsapp') {
        $waUrl           = 'https://wa.me/' . $normPhone . '?text=' . rawurlencode($message);
        $gatewayResponse = 'WhatsApp Web link opened';
    } else {
        $smsUrl = trim((string) ($company['sms_api_url'] ?? ''));
        $smsKey = trim((string) ($company['sms_api_key'] ?? ''));
        $sender = trim((string) ($company['sms_sender_id'] ?? 'HetxaOMS')) ?: 'HetxaOMS';

        if ($smsUrl === '') {
            $deliveryStatus  = 'sandbox';
            $gatewayResponse = 'Sandbox SMS logged (configure SMS Gateway URL in Company Settings for live SMS)';
        } else {
            // Support placeholder URL or JSON POST
            if (str_contains($smsUrl, '{to}') || str_contains($smsUrl, '{message}')) {
                $callUrl = str_replace(
                    ['{api_key}', '{sender_id}', '{to}', '{message}'],
                    [urlencode($smsKey), urlencode($sender), urlencode($normPhone), urlencode($message)],
                    $smsUrl
                );
                $ch = curl_init($callUrl);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12]);
            } else {
                $ch = curl_init($smsUrl);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                    CURLOPT_POSTFIELDS     => json_encode([
                        'api_key'   => $smsKey,
                        'sender_id' => $sender,
                        'to'        => $normPhone,
                        'message'   => $message,
                    ]),
                    CURLOPT_TIMEOUT => 12,
                ]);
            }
            $resp = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err  = curl_error($ch);
            curl_close($ch);

            if ($err || $code < 200 || $code >= 300) {
                $deliveryStatus  = 'failed';
                $gatewayResponse = substr($err ?: "HTTP {$code}: {$resp}", 0, 240);
            } else {
                $deliveryStatus  = 'sent';
                $gatewayResponse = substr("HTTP {$code}: " . (string) $resp, 0, 240);
            }
        }
    }

    try {
        $ins = $pdo->prepare('
            INSERT INTO order_notifications
                (company_id, order_id, channel, template_key, recipient_phone, message_text, delivery_status, gateway_response, sent_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $companyId,
            $orderId,
            $channel,
            $templateKey,
            $phone,
            $message,
            $deliveryStatus,
            $gatewayResponse,
            (int) $authUser['id'],
        ]);

        echo json_encode([
            'status'          => $deliveryStatus === 'failed' ? 'error' : 'success',
            'delivery_status' => $deliveryStatus,
            'gateway_response'=> $gatewayResponse,
            'wa_url'          => $waUrl,
            'error'           => $deliveryStatus === 'failed' ? $gatewayResponse : null,
            'message'         => $channel === 'whatsapp'
                ? 'WhatsApp notification prepared & logged.'
                : ($deliveryStatus === 'sandbox'
                    ? 'SMS logged in Sandbox mode.'
                    : ($deliveryStatus === 'sent' ? 'SMS sent successfully!' : 'SMS delivery failed.')),
        ]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to log notification.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
