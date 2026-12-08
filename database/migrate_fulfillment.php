<?php
/**
 * Migration: Order Fulfillment, Courier Tracking & Returns (RTO) Tables
 * Safe to run multiple times (idempotent).
 */

require_once __DIR__ . '/../config/db.php';

try {
    // 1. Add courier tracking sync columns to orders if missing
    $cols = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('courier_tracking_status', $cols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN courier_tracking_status VARCHAR(100) DEFAULT NULL AFTER tracking_number");
    }
    if (!in_array('courier_last_synced_at', $cols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN courier_last_synced_at TIMESTAMP NULL DEFAULT NULL AFTER courier_tracking_status");
    }

    // 2. Create order_returns table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_returns (
            id INT(11) NOT NULL AUTO_INCREMENT,
            company_id INT(11) NOT NULL DEFAULT 1,
            order_id INT(11) NOT NULL,
            resolution_type ENUM('rto_return','refund','exchange','store_credit') NOT NULL DEFAULT 'rto_return',
            return_reason VARCHAR(150) NOT NULL,
            refund_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            total_good_qty INT(11) NOT NULL DEFAULT 0,
            total_damaged_qty INT(11) NOT NULL DEFAULT 0,
            notes TEXT DEFAULT NULL,
            processed_by INT(11) DEFAULT NULL,
            processed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_returns_order (order_id),
            KEY idx_returns_company (company_id),
            CONSTRAINT fk_returns_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    // 3. Create order_return_items table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_return_items (
            id INT(11) NOT NULL AUTO_INCREMENT,
            return_id INT(11) NOT NULL,
            product_id INT(11) NOT NULL,
            ordered_qty INT(11) NOT NULL DEFAULT 0,
            good_qty INT(11) NOT NULL DEFAULT 0,
            damaged_qty INT(11) NOT NULL DEFAULT 0,
            restocked TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            KEY idx_ret_items_return (return_id),
            KEY idx_ret_items_product (product_id),
            CONSTRAINT fk_ret_items_return FOREIGN KEY (return_id) REFERENCES order_returns (id) ON DELETE CASCADE,
            CONSTRAINT fk_ret_items_product FOREIGN KEY (product_id) REFERENCES products (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    echo json_encode([
        'status'  => 'success',
        'message' => 'Fulfillment & Returns migration completed successfully.',
    ], JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()], JSON_PRETTY_PRINT) . PHP_EOL;
    exit(1);
}
