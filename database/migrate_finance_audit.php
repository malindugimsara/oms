<?php
/**
 * Migration: Expenses Tracker & Activity Audit Logs
 * Safe to run multiple times (idempotent).
 */
require_once __DIR__ . '/../config/db.php';

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS expenses (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            expense_date DATE NOT NULL,
            category VARCHAR(50) NOT NULL DEFAULT 'other',
            title VARCHAR(180) NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            payment_method VARCHAR(40) NOT NULL DEFAULT 'cash',
            reference_no VARCHAR(100) DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            created_by INT UNSIGNED DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_exp_company_date (company_id, expense_date),
            INDEX idx_exp_category (company_id, category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS audit_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            user_id INT UNSIGNED DEFAULT NULL,
            user_name VARCHAR(120) NOT NULL DEFAULT 'System',
            user_role VARCHAR(40) NOT NULL DEFAULT 'system',
            module VARCHAR(40) NOT NULL,
            action VARCHAR(60) NOT NULL,
            entity_type VARCHAR(40) DEFAULT NULL,
            entity_id VARCHAR(40) DEFAULT NULL,
            entity_label VARCHAR(160) DEFAULT NULL,
            details TEXT DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_company_date (company_id, created_at),
            INDEX idx_audit_module (company_id, module),
            INDEX idx_audit_user (company_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    echo "Migration OK: expenses & audit_logs tables ready.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
    exit(1);
}
