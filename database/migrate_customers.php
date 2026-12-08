<?php
/**
 * Migration: Extend `customers` table with `reference_id` and `email`,
 * and backfill `CU0000X` reference IDs for existing rows.
 */

require_once __DIR__ . '/../config/db.php';

$columns = $pdo->query("SHOW COLUMNS FROM customers")->fetchAll(PDO::FETCH_COLUMN);

$added = [];
if (!in_array('reference_id', $columns, true)) {
    $pdo->exec("ALTER TABLE customers ADD COLUMN reference_id VARCHAR(50) NULL AFTER company_id");
    $added[] = 'reference_id';
}
if (!in_array('email', $columns, true)) {
    $pdo->exec("ALTER TABLE customers ADD COLUMN email VARCHAR(120) NULL AFTER alt_phone");
    $added[] = 'email';
}

// Backfill reference_id where NULL
$rows = $pdo->query("SELECT id FROM customers WHERE reference_id IS NULL OR reference_id = '' ORDER BY id ASC")->fetchAll();
$upd  = $pdo->prepare("UPDATE customers SET reference_id = ? WHERE id = ?");
foreach ($rows as $row) {
    $ref = 'CU' . str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT);
    $upd->execute([$ref, $row['id']]);
}

echo json_encode([
    'status'         => 'success',
    'added_columns'  => $added,
    'backfilled_ids' => count($rows),
], JSON_PRETTY_PRINT) . PHP_EOL;
