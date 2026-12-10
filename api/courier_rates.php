<?php
/**
 * API Endpoint: Courier Rate Slab Editor (Admin Only)
 * GET  /api/courier_rates.php -> List couriers with their zones & rate slabs
 * POST /api/courier_rates.php -> Update courier active flags & rate slabs (1st kg, extra kg, COD %, fixed fee)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth('manage_settings');
$companyId = (int) ($authUser['company_id'] ?? 1);
$method    = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        $cStmt = $pdo->prepare('
            SELECT id, name, code, is_active
            FROM couriers
            WHERE company_id = ?
            ORDER BY id ASC
        ');
        $cStmt->execute([$companyId]);
        $couriers = $cStmt->fetchAll();

        $rStmt = $pdo->prepare('
            SELECT rt.id, rt.courier_id, rt.zone_id, cz.zone_name,
                   rt.base_weight_grams, rt.base_rate,
                   rt.extra_weight_grams, rt.extra_rate,
                   rt.cod_percentage, rt.cod_fixed_fee
            FROM courier_rates rt
            INNER JOIN courier_zones cz ON cz.id = rt.zone_id
            WHERE rt.courier_id = ?
            ORDER BY cz.id ASC
        ');

        foreach ($couriers as &$cr) {
            $rStmt->execute([(int) $cr['id']]);
            $cr['slabs'] = $rStmt->fetchAll();
        }

        echo json_encode([
            'status'   => 'success',
            'couriers' => $couriers,
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to load courier rate slabs.']);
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

    $slabs    = is_array($input['slabs'] ?? null) ? $input['slabs'] : [];
    $couriers = is_array($input['couriers'] ?? null) ? $input['couriers'] : [];

    if (empty($slabs) && empty($couriers)) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'No rate slab updates provided.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        if (!empty($couriers)) {
            $updCour = $pdo->prepare('UPDATE couriers SET is_active = ? WHERE id = ? AND company_id = ?');
            foreach ($couriers as $c) {
                $cid = (int) ($c['id'] ?? 0);
                if ($cid <= 0) continue;
                $updCour->execute([!empty($c['is_active']) ? 1 : 0, $cid, $companyId]);
            }
        }

        $updSlab = $pdo->prepare('
            UPDATE courier_rates rt
            INNER JOIN couriers cr ON cr.id = rt.courier_id
            SET rt.base_weight_grams = ?,
                rt.base_rate = ?,
                rt.extra_weight_grams = ?,
                rt.extra_rate = ?,
                rt.cod_percentage = ?,
                rt.cod_fixed_fee = ?
            WHERE rt.id = ? AND cr.company_id = ?
        ');

        $updated = 0;
        foreach ($slabs as $s) {
            $id        = (int) ($s['id'] ?? 0);
            $baseW     = max(100, (int) ($s['base_weight_grams'] ?? 1000));
            $baseR     = max(0.0, (float) ($s['base_rate'] ?? 0));
            $extraW    = max(100, (int) ($s['extra_weight_grams'] ?? 1000));
            $extraR    = max(0.0, (float) ($s['extra_rate'] ?? 0));
            $codPct    = min(25.0, max(0.0, (float) ($s['cod_percentage'] ?? 0)));
            $codFixed  = max(0.0, (float) ($s['cod_fixed_fee'] ?? 0));
            if ($id <= 0) continue;

            $updSlab->execute([$baseW, $baseR, $extraW, $extraR, $codPct, $codFixed, $id, $companyId]);
            $updated++;
        }

        $pdo->commit();
        echo json_encode([
            'status'        => 'success',
            'updated_slabs' => $updated,
            'message'       => 'Courier rate slabs updated! Live Rate Calculator & Order rates reflect these changes immediately.',
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to save courier rate slabs.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
