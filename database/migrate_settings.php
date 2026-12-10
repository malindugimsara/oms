<?php
/**
 * Migration: Company Profile & Invoice / Label Customization Columns
 * Safe to run multiple times (idempotent).
 */

require_once __DIR__ . '/../config/db.php';

try {
    $cols = $pdo->query('SHOW COLUMNS FROM companies')->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('phone', $cols, true)) {
        $pdo->exec("ALTER TABLE companies ADD COLUMN phone VARCHAR(40) DEFAULT NULL AFTER name");
    }
    if (!in_array('email', $cols, true)) {
        $pdo->exec("ALTER TABLE companies ADD COLUMN email VARCHAR(120) DEFAULT NULL AFTER phone");
    }
    if (!in_array('address', $cols, true)) {
        $pdo->exec("ALTER TABLE companies ADD COLUMN address VARCHAR(255) DEFAULT NULL AFTER email");
    }
    if (!in_array('logo_path', $cols, true)) {
        $pdo->exec("ALTER TABLE companies ADD COLUMN logo_path VARCHAR(255) DEFAULT NULL AFTER address");
    }
    if (!in_array('invoice_footer', $cols, true)) {
        $pdo->exec("ALTER TABLE companies ADD COLUMN invoice_footer VARCHAR(255) DEFAULT NULL AFTER logo_path");
    }
    if (!in_array('label_note', $cols, true)) {
        $pdo->exec("ALTER TABLE companies ADD COLUMN label_note VARCHAR(255) DEFAULT NULL AFTER invoice_footer");
    }

    // Ensure default values are sensible if empty
    $pdo->exec("
        UPDATE companies
        SET invoice_footer = COALESCE(NULLIF(invoice_footer, ''), 'Thank you for shopping with us!'),
            label_note     = COALESCE(NULLIF(label_note, ''), 'Handle with care. Check parcel before accepting.')
        WHERE id = 1
    ");

    echo json_encode([
        'status'  => 'success',
        'message' => 'Company settings migration completed successfully.',
    ], JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()], JSON_PRETTY_PRINT) . PHP_EOL;
    exit(1);
}
