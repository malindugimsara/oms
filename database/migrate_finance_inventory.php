<?php
/**
 * Migration: Payments & COD Reconciliation + Cost/Profit, Product Variants & Stock Movements
 * Safe to run multiple times (idempotent).
 */

require_once __DIR__ . '/../config/db.php';

try {
    // 1. Orders table: COD settlement metadata & paid_amount
    $orderCols = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('cod_settlement_status', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN cod_settlement_status ENUM('not_applicable','pending','received','settled') NOT NULL DEFAULT 'pending'");
    } else {
        $pdo->exec("ALTER TABLE orders MODIFY COLUMN cod_settlement_status ENUM('not_applicable','pending','received','settled') NOT NULL DEFAULT 'pending'");
    }
    if (!in_array('cod_settlement_ref', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN cod_settlement_ref VARCHAR(100) DEFAULT NULL AFTER cod_settlement_status");
    }
    if (!in_array('cod_settled_at', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN cod_settled_at TIMESTAMP NULL DEFAULT NULL AFTER cod_settlement_ref");
    }
    if (!in_array('paid_amount', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER total_amount");
    }

    // Normalize non-COD orders to not_applicable if still pending
    $pdo->exec("UPDATE orders SET cod_settlement_status = 'not_applicable' WHERE payment_method != 'cod' AND cod_settlement_status = 'pending'");

    // 2. Order Payments Ledger (with bank slip image support)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_payments (
            id INT(11) NOT NULL AUTO_INCREMENT,
            company_id INT(11) NOT NULL DEFAULT 1,
            order_id INT(11) NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            payment_method ENUM('bank_transfer','cash','card','cod','online') NOT NULL DEFAULT 'bank_transfer',
            payment_type ENUM('advance','partial','full','cod_settlement') NOT NULL DEFAULT 'advance',
            reference_no VARCHAR(120) DEFAULT NULL,
            slip_path VARCHAR(255) DEFAULT NULL,
            paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            notes VARCHAR(255) DEFAULT NULL,
            recorded_by INT(11) DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_op_order (order_id),
            KEY idx_op_company (company_id),
            CONSTRAINT fk_op_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    // 3. Products table: cost_price & low_stock_threshold
    $prodCols = $pdo->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('cost_price', $prodCols, true)) {
        $pdo->exec("ALTER TABLE products ADD COLUMN cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER selling_price");
    }
    if (!in_array('low_stock_threshold', $prodCols, true)) {
        $pdo->exec("ALTER TABLE products ADD COLUMN low_stock_threshold INT(11) NOT NULL DEFAULT 5 AFTER reserved_qty");
    }

    // Backfill realistic default cost_price (65% of selling_price) only for existing products where cost_price = 0
    $pdo->exec("UPDATE products SET cost_price = ROUND(selling_price * 0.65, 2) WHERE cost_price = 0 AND selling_price > 0");

    // 4. Product Variants table (Size / Color individual stock)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS product_variants (
            id INT(11) NOT NULL AUTO_INCREMENT,
            company_id INT(11) NOT NULL DEFAULT 1,
            product_id INT(11) NOT NULL,
            variant_name VARCHAR(120) NOT NULL,
            size VARCHAR(40) DEFAULT NULL,
            color VARCHAR(40) DEFAULT NULL,
            sku VARCHAR(80) DEFAULT NULL,
            price_override DECIMAL(12,2) DEFAULT NULL,
            cost_override DECIMAL(12,2) DEFAULT NULL,
            stock_qty INT(11) NOT NULL DEFAULT 0,
            reserved_qty INT(11) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_pv_product (product_id),
            KEY idx_pv_company (company_id),
            CONSTRAINT fk_pv_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    // 5. Order Items: variant_id, variant_label & unit_cost snapshot
    $itemCols = $pdo->query("SHOW COLUMNS FROM order_items")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('variant_id', $itemCols, true)) {
        $pdo->exec("ALTER TABLE order_items ADD COLUMN variant_id INT(11) DEFAULT NULL AFTER product_id");
    }
    if (!in_array('variant_label', $itemCols, true)) {
        $pdo->exec("ALTER TABLE order_items ADD COLUMN variant_label VARCHAR(120) DEFAULT NULL AFTER variant_id");
    }
    if (!in_array('unit_cost', $itemCols, true)) {
        $pdo->exec("ALTER TABLE order_items ADD COLUMN unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER unit_price");
    }

    // Backfill unit_cost on historical order items where unit_cost = 0
    $pdo->exec("
        UPDATE order_items oi
        INNER JOIN products p ON p.id = oi.product_id
        SET oi.unit_cost = p.cost_price
        WHERE oi.unit_cost = 0 AND p.cost_price > 0
    ");

    // 6. Stock Movement Log table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS stock_movements (
            id INT(11) NOT NULL AUTO_INCREMENT,
            company_id INT(11) NOT NULL DEFAULT 1,
            product_id INT(11) NOT NULL,
            variant_id INT(11) DEFAULT NULL,
            movement_type ENUM('initial','purchase','sale','return_restock','damaged_return','adjustment','order_cancel') NOT NULL DEFAULT 'adjustment',
            qty_change INT(11) NOT NULL,
            balance_after INT(11) NOT NULL DEFAULT 0,
            unit_cost DECIMAL(12,2) DEFAULT NULL,
            reference_type VARCHAR(40) DEFAULT NULL,
            reference_id INT(11) DEFAULT NULL,
            note VARCHAR(255) DEFAULT NULL,
            created_by INT(11) DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_sm_product (product_id),
            KEY idx_sm_variant (variant_id),
            KEY idx_sm_company_date (company_id, created_at),
            CONSTRAINT fk_sm_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    // Seed initial stock movement entries once if stock_movements is empty
    $smCount = (int) $pdo->query("SELECT COUNT(*) FROM stock_movements")->fetchColumn();
    if ($smCount === 0) {
        $pdo->exec("
            INSERT INTO stock_movements (company_id, product_id, movement_type, qty_change, balance_after, unit_cost, reference_type, note)
            SELECT company_id, id, 'initial', stock_qty, stock_qty, cost_price, 'opening', 'Opening stock balance'
            FROM products
            WHERE stock_qty > 0
        ");
    }

    echo json_encode([
        'status'  => 'success',
        'message' => 'Finance (COD/Payments) & Inventory (Cost/Variants/Stock Movements) migration completed successfully.',
    ], JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()], JSON_PRETTY_PRINT) . PHP_EOL;
    exit(1);
}
