<?php
/**
 * CourierGateway Service
 * Supports Koombiyo Delivery, Domex, and PromptX waybill creation & status sync.
 * Uses Live HTTP API when courier.api_base_url & courier.api_key are configured;
 * automatically falls back to Sandbox mode for local testing when keys are empty.
 */

class CourierGateway
{
    public function createWaybill(array $order, array $courier): array
    {
        $code   = strtolower((string) ($courier['code'] ?? 'courier'));
        $apiUrl = trim((string) ($courier['api_base_url'] ?? ''));
        $apiKey = trim((string) ($courier['api_key'] ?? ''));

        $payload = [
            'order_reference' => $order['order_number'],
            'receiver_name'   => $order['customer_name'],
            'receiver_phone'  => $order['customer_phone'],
            'receiver_alt'    => $order['customer_alt_phone'] ?? '',
            'address'         => $order['shipping_address'],
            'city'            => $order['city_name'],
            'district'        => $order['district_name'] ?? '',
            'weight_kg'       => round(((int) $order['total_weight_grams']) / 1000, 3),
            'cod_amount'      => $order['payment_method'] === 'cod' ? (float) $order['cod_amount'] : 0.0,
            'notes'           => $order['notes'] ?? '',
        ];

        // Live API call if credentials are configured
        if ($apiUrl !== '' && $apiKey !== '' && function_exists('curl_init')) {
            $endpoint = rtrim($apiUrl, '/') . '/waybills';
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'Authorization: Bearer ' . $apiKey,
                    'X-API-Key: ' . $apiKey,
                ],
                CURLOPT_POSTFIELDS     => json_encode($payload),
            ]);
            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr  = curl_error($ch);
            curl_close($ch);

            if ($curlErr === '' && $httpCode >= 200 && $httpCode < 300 && $response) {
                $decoded = json_decode($response, true);
                $tracking = $decoded['tracking_number'] ?? $decoded['waybill_id'] ?? $decoded['awb'] ?? null;
                if ($tracking) {
                    return [
                        'mode'            => 'live',
                        'tracking_number' => (string) $tracking,
                        'courier_status'  => (string) ($decoded['status'] ?? 'Waybill Created (Live API)'),
                    ];
                }
            }
            throw new RuntimeException("Live Courier API error (HTTP {$httpCode}): " . ($curlErr ?: 'Invalid response'));
        }

        // Sandbox Mode: generate realistic carrier-prefixed waybill number
        $prefixMap = [
            'koombiyo' => 'KMB',
            'domex'    => 'DMX',
            'promptx'  => 'PMX',
        ];
        $prefix   = $prefixMap[$code] ?? strtoupper(substr(preg_replace('/[^a-z]/', '', $code), 0, 3) ?: 'AWB');
        $tracking = sprintf('%s-%s-%05d', $prefix, date('Ymd'), ((int) $order['id'] * 100) + random_int(10, 99));

        return [
            'mode'            => 'sandbox',
            'tracking_number' => $tracking,
            'courier_status'  => 'Waybill Created (Sandbox)',
        ];
    }

    public function syncTrackingStatus(array $order, array $courier): array
    {
        $tracking = trim((string) ($order['tracking_number'] ?? ''));
        if ($tracking === '') {
            throw new InvalidArgumentException('No tracking number assigned to this order yet.');
        }

        $apiUrl = trim((string) ($courier['api_base_url'] ?? ''));
        $apiKey = trim((string) ($courier['api_key'] ?? ''));

        if ($apiUrl !== '' && $apiKey !== '' && function_exists('curl_init')) {
            $endpoint = rtrim($apiUrl, '/') . '/track?waybill=' . urlencode($tracking);
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_HTTPHEADER     => [
                    'Accept: application/json',
                    'Authorization: Bearer ' . $apiKey,
                    'X-API-Key: ' . $apiKey,
                ],
            ]);
            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr  = curl_error($ch);
            curl_close($ch);

            if ($curlErr === '' && $httpCode >= 200 && $httpCode < 300 && $response) {
                $decoded = json_decode($response, true);
                $rawStatus = strtolower((string) ($decoded['status'] ?? ''));
                $mapped    = $this->mapExternalStatus($rawStatus, $order['status']);
                return [
                    'mode'           => 'live',
                    'courier_status' => (string) ($decoded['status_label'] ?? $decoded['status'] ?? 'Synced'),
                    'oms_status'     => $mapped,
                ];
            }
            throw new RuntimeException("Courier Tracking API error (HTTP {$httpCode}): " . ($curlErr ?: 'Invalid response'));
        }

        // Sandbox progression for testing
        $current = (string) $order['status'];
        if (in_array($current, ['pending', 'confirmed', 'packing', 'ready_to_dispatch'], true)) {
            return [
                'mode'           => 'sandbox',
                'courier_status' => 'Picked Up & In Transit (Sandbox)',
                'oms_status'     => 'dispatched',
            ];
        }
        if ($current === 'dispatched') {
            return [
                'mode'           => 'sandbox',
                'courier_status' => 'Delivered to Recipient (Sandbox)',
                'oms_status'     => 'delivered',
            ];
        }

        return [
            'mode'           => 'sandbox',
            'courier_status' => 'Status Up To Date (' . ucfirst(str_replace('_', ' ', $current)) . ')',
            'oms_status'     => $current,
        ];
    }

    private function mapExternalStatus(string $raw, string $fallback): string
    {
        if (strpos($raw, 'deliver') !== false) return 'delivered';
        if (strpos($raw, 'return') !== false || strpos($raw, 'rto') !== false) return 'returned';
        if (strpos($raw, 'transit') !== false || strpos($raw, 'dispatch') !== false || strpos($raw, 'pickup') !== false) {
            return 'dispatched';
        }
        return $fallback;
    }
}
