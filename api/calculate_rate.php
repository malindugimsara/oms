<?php
/**
 * API Endpoint: Courier Rate Calculator
 * GET or POST /api/calculate_rate.php
 *
 * Params (JSON body or query string):
 * - company_id (int, optional, default 1)
 * - city_id (int, required)
 * - weight_grams (int, required unless weight_kg provided)
 * - weight_kg (float, optional alternative to weight_grams)
 * - cod_amount (float, optional, default 0)
 * - length_cm, width_cm, height_cm (float, optional for volumetric weight)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../services/RateCalculator.php';

$authUser = requireApiAuth();

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Method not allowed. Use GET or POST.']);
    exit;
}

// Parse JSON body (if POST) merged with query/form params
$input = $_GET;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawBody = file_get_contents('php://input');
    if ($rawBody !== false && trim($rawBody) !== '') {
        $decoded = json_decode($rawBody, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'error' => 'Invalid JSON payload.']);
            exit;
        }
        $input = array_merge($input, $decoded);
    } else {
        $input = array_merge($input, $_POST);
    }
}

$companyId = isset($input['company_id']) ? (int) $input['company_id'] : 1;
$cityId    = isset($input['city_id']) ? (int) $input['city_id'] : 0;
$codAmount = isset($input['cod_amount']) ? (float) $input['cod_amount'] : 0.0;

if (isset($input['weight_grams'])) {
    $weightGrams = (int) $input['weight_grams'];
} elseif (isset($input['weight_kg'])) {
    $weightGrams = (int) round((float) $input['weight_kg'] * 1000);
} else {
    $weightGrams = 0;
}

$dimensions = [
    'length_cm' => $input['length_cm'] ?? 0,
    'width_cm'  => $input['width_cm'] ?? 0,
    'height_cm' => $input['height_cm'] ?? 0,
];

try {
    $calculator = new RateCalculator($pdo);
    $result     = $calculator->calculate($companyId, $cityId, $weightGrams, $codAmount, $dimensions);

    echo json_encode(array_merge(['status' => 'success'], $result), JSON_PRETTY_PRINT);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'error'  => $e->getMessage(),
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'error'  => 'Failed to calculate courier rates.',
    ], JSON_PRETTY_PRINT);
}
