<?php
/**
 * Migration: Extend `products` table for Unit, Brand, Category, Share Online, Description & Images.
 */

require_once __DIR__ . '/../config/db.php';

$columns = $pdo->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN);

$alterations = [
    'unit_name'     => "ALTER TABLE products ADD COLUMN unit_name VARCHAR(50) NOT NULL DEFAULT 'Pieces' AFTER name",
    'brand_name'    => "ALTER TABLE products ADD COLUMN brand_name VARCHAR(100) NOT NULL DEFAULT 'No Brand' AFTER unit_name",
    'category_name' => "ALTER TABLE products ADD COLUMN category_name VARCHAR(100) NOT NULL DEFAULT 'No Category' AFTER brand_name",
    'share_online'  => "ALTER TABLE products ADD COLUMN share_online TINYINT(1) NOT NULL DEFAULT 0 AFTER weight_grams",
    'description'   => "ALTER TABLE products ADD COLUMN description TEXT NULL AFTER share_online",
    'images_json'   => "ALTER TABLE products ADD COLUMN images_json TEXT NULL AFTER description",
];

$added = [];
foreach ($alterations as $col => $sql) {
    if (!in_array($col, $columns, true)) {
        $pdo->exec($sql);
        $added[] = $col;
    }
}

echo json_encode([
    'status' => 'success',
    'added_columns' => $added,
], JSON_PRETTY_PRINT) . PHP_EOL;
