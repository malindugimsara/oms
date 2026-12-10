<?php
/**
 * Migration: Customer Notifications (WhatsApp / SMS) & SMS Gateway Config
 * Safe to run multiple times (idempotent).
 */

require_once __DIR__ . '/../config/db.php';

try {
    $compCols = $pdo->query('SHOW COLUMNS FROM companies')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('sms_api_url', $compCols, true)) {
        $pdo->exec("ALTER TABLE companies ADD COLUMN sms_api_url VARCHAR(255) DEFAULT NULL AFTER label_note");
    }
    if (!in_array('sms_api_key', $compCols, true)) {
        $pdo->exec("ALTER TABLE companies ADD COLUMN sms_api_key VARCHAR(255) DEFAULT NULL AFTER sms_api_url");
    }
    if (!in_array('sms_sender_id', $compCols, true)) {
        $pdo->exec("ALTER TABLE companies ADD COLUMN sms_sender_id VARCHAR(50) DEFAULT 'HetxaOMS' AFTER sms_api_key");
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_notifications (
            id INT(11) NOT NULL AUTO_INCREMENT,
            company_id INT(11) NOT NULL DEFAULT 1,
            order_id INT(11) NOT NULL,
            channel ENUM('whatsapp','sms') NOT NULL DEFAULT 'whatsapp',
            template_key VARCHAR(60) NOT NULL DEFAULT 'custom',
            recipient_phone VARCHAR(40) NOT NULL,
            message_text TEXT NOT NULL,
            delivery_status ENUM('sent','opened_wa','sandbox','failed') NOT NULL DEFAULT 'sent',
            gateway_response VARCHAR(255) DEFAULT NULL,
            sent_by INT(11) DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_on_order (order_id),
            KEY idx_on_company (company_id),
            CONSTRAINT fk_on_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    echo json_encode([
        'status'  => 'success',
        'message' => 'Notifications & SMS gateway migration completed successfully.',
    ], JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()], JSON_PRETTY_PRINT) . PHP_EOL;
    exit(1);
}
