<?php
/**
 * API Endpoint: Company Profile & Invoice/Label Settings (Admin Only)
 * GET  /api/settings.php  -> Fetch current company settings
 * POST /api/settings.php  -> Update company settings & optional logo upload (multipart/form-data or JSON)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth('manage_settings');
$companyId = (int) ($authUser['company_id'] ?? 1);
$method    = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    echo json_encode([
        'status'   => 'success',
        'settings' => getCompanySettings($pdo, $companyId),
    ], JSON_PRETTY_PRINT);
    exit;
}

if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $input = json_decode(file_get_contents('php://input') ?: '', true) ?: [];
    } else {
        $input = $_POST;
    }

    $name          = trim((string) ($input['name'] ?? ''));
    $phone         = trim((string) ($input['phone'] ?? ''));
    $email         = trim((string) ($input['email'] ?? ''));
    $address       = trim((string) ($input['address'] ?? ''));
    $invoiceFooter = trim((string) ($input['invoice_footer'] ?? ''));
    $labelNote     = trim((string) ($input['label_note'] ?? ''));
    $smsApiUrl     = trim((string) ($input['sms_api_url'] ?? ''));
    $smsApiKey     = trim((string) ($input['sms_api_key'] ?? ''));
    $smsSenderId   = trim((string) ($input['sms_sender_id'] ?? 'HetxaOMS')) ?: 'HetxaOMS';
    $resetLogo     = !empty($input['reset_logo']);

    if ($name === '') {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'Company / Store Name is required.']);
        exit;
    }

    try {
        $curStmt = $pdo->prepare('SELECT logo_path FROM companies WHERE id = ? LIMIT 1');
        $curStmt->execute([$companyId]);
        $logoPath = $curStmt->fetchColumn() ?: null;

        if ($resetLogo) {
            $logoPath = null;
        }

        if (!empty($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['logo_file']['tmp_name'];
            $orig    = $_FILES['logo_file']['name'];
            $size    = (int) $_FILES['logo_file']['size'];

            if ($size > 3 * 1024 * 1024) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'Logo image must be smaller than 3MB.']);
                exit;
            }

            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'], true)) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'Allowed logo formats: PNG, JPG, WEBP, SVG.']);
                exit;
            }

            $uploadDir = __DIR__ . '/../uploads/company';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $fileName = 'logo_' . $companyId . '_' . time() . '.' . $ext;
            if (!move_uploaded_file($tmpName, $uploadDir . '/' . $fileName)) {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'error' => 'Failed to upload company logo.']);
                exit;
            }
            $logoPath = 'uploads/company/' . $fileName;
        }

        $upd = $pdo->prepare('
            UPDATE companies
            SET name = ?, phone = ?, email = ?, address = ?, logo_path = ?, invoice_footer = ?, label_note = ?,
                sms_api_url = ?, sms_api_key = ?, sms_sender_id = ?
            WHERE id = ?
        ');
        $upd->execute([
            $name,
            $phone !== '' ? $phone : null,
            $email !== '' ? $email : null,
            $address !== '' ? $address : null,
            $logoPath,
            $invoiceFooter !== '' ? $invoiceFooter : null,
            $labelNote !== '' ? $labelNote : null,
            $smsApiUrl !== '' ? $smsApiUrl : null,
            $smsApiKey !== '' ? $smsApiKey : null,
            $smsSenderId,
            $companyId,
        ]);

        logAudit($pdo, 'settings', 'company_settings_updated', 'company', $companyId, $name, 'Updated store profile, invoice/label or SMS settings', $authUser);

        echo json_encode([
            'status'   => 'success',
            'message'  => 'Company settings saved successfully.',
            'settings' => getCompanySettings($pdo, $companyId),
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to save company settings.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
