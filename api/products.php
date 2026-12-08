<?php
/**
 * API Endpoint: Product Management
 * GET    /api/products.php           -> List products (search, pagination, or ?id= for single)
 * POST   /api/products.php           -> Create or update product (supports multipart/form-data for images or JSON)
 * DELETE /api/products.php?id=       -> Delete product (blocked if referenced in order_items)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$perm   = $method === 'DELETE' ? 'delete_products' : ($method === 'POST' ? 'manage_products' : 'view_products');
$authUser  = requireApiAuth($perm);
$companyId = (int) ($authUser['company_id'] ?? 1);

if ($method === 'GET') {
    try {
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare('
                SELECT *, (stock_qty - reserved_qty) AS available_qty
                FROM products
                WHERE id = ? AND company_id = ?
            ');
            $stmt->execute([(int) $_GET['id'], $companyId]);
            $product = $stmt->fetch();
            if (!$product) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'error' => 'Product not found.']);
                exit;
            }
            $product['images'] = $product['images_json'] ? json_decode($product['images_json'], true) : [];
            $vStmt = $pdo->prepare('
                SELECT id, variant_name, size, color, sku, price_override, cost_override, stock_qty, reserved_qty,
                       (stock_qty - reserved_qty) AS available_qty
                FROM product_variants
                WHERE product_id = ? AND is_active = 1
                ORDER BY id ASC
            ');
            $vStmt->execute([(int) $product['id']]);
            $product['variants'] = $vStmt->fetchAll();
            echo json_encode(['status' => 'success', 'data' => $product], JSON_PRETTY_PRINT);
            exit;
        }

        $q        = trim((string) ($_GET['q'] ?? ''));
        $page     = max(1, (int) ($_GET['page'] ?? 1));
        $pageSize = min(100, max(1, (int) ($_GET['page_size'] ?? 10)));
        $offset   = ($page - 1) * $pageSize;

        $where  = ['company_id = ?'];
        $params = [$companyId];

        if ($q !== '') {
            $like     = '%' . $q . '%';
            $where[]  = '(name LIKE ? OR sku LIKE ? OR brand_name LIKE ? OR category_name LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT *, (stock_qty - reserved_qty) AS available_qty
            FROM products
            WHERE {$whereSql}
            ORDER BY id DESC
            LIMIT {$pageSize} OFFSET {$offset}
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $vListStmt = $pdo->prepare('
            SELECT id, variant_name, size, color, sku, price_override, cost_override, stock_qty, reserved_qty,
                   (stock_qty - reserved_qty) AS available_qty
            FROM product_variants
            WHERE product_id = ? AND is_active = 1
            ORDER BY id ASC
        ');
        foreach ($rows as &$r) {
            $r['images'] = $r['images_json'] ? json_decode($r['images_json'], true) : [];
            $vListStmt->execute([(int) $r['id']]);
            $r['variants'] = $vListStmt->fetchAll();
        }

        $statsStmt = $pdo->prepare('
            SELECT
                COUNT(*) AS total_products,
                COALESCE(SUM(stock_qty - reserved_qty), 0) AS total_available_units,
                SUM(CASE WHEN (stock_qty - reserved_qty) <= low_stock_threshold THEN 1 ELSE 0 END) AS low_stock_count
            FROM products
            WHERE company_id = ?
        ');
        $statsStmt->execute([$companyId]);
        $stats = $statsStmt->fetch();

        echo json_encode([
            'status'    => 'success',
            'total'     => $total,
            'page'      => $page,
            'page_size' => $pageSize,
            'stats'     => $stats,
            'products'  => $rows,
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to fetch products.']);
    }
    exit;
}

if ($method === 'POST') {
    try {
        // Support both JSON and multipart/form-data
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $input = json_decode(file_get_contents('php://input') ?: '', true);
            if (!is_array($input)) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'error' => 'Invalid JSON payload.']);
                exit;
            }
        } else {
            $input = $_POST;
        }

        $productId    = isset($input['id']) && $input['id'] !== '' ? (int) $input['id'] : null;
        $name         = trim((string) ($input['name'] ?? ''));
        $unitName     = trim((string) ($input['unit_name'] ?? 'Pieces')) ?: 'Pieces';
        $brandName    = trim((string) ($input['brand_name'] ?? 'No Brand')) ?: 'No Brand';
        $categoryName = trim((string) ($input['category_name'] ?? 'No Category')) ?: 'No Category';
        $sku          = trim((string) ($input['sku'] ?? ''));
        $sellingPrice = (float) ($input['selling_price'] ?? 0);
        $costPrice    = max(0.0, (float) ($input['cost_price'] ?? 0));
        $lowStockThr  = max(0, (int) ($input['low_stock_threshold'] ?? 5));
        $shareOnline  = !empty($input['share_online']) && $input['share_online'] !== '0' ? 1 : 0;
        $description  = trim((string) ($input['description'] ?? ''));
        $stockQty     = max(0, (int) ($input['stock_qty'] ?? 0));

        // Optional variants array (JSON string or array)
        $variantsInput = [];
        if (!empty($input['variants_json'])) {
            $decodedVar = is_string($input['variants_json']) ? json_decode($input['variants_json'], true) : $input['variants_json'];
            if (is_array($decodedVar)) {
                $variantsInput = $decodedVar;
            }
        }
        // If variants provided, parent stock_qty equals sum of variant stock_qty
        $cleanVariants = [];
        foreach ($variantsInput as $v) {
            $vSize  = trim((string) ($v['size'] ?? ''));
            $vColor = trim((string) ($v['color'] ?? ''));
            $vName  = trim((string) ($v['variant_name'] ?? ''));
            if ($vName === '') {
                $parts = array_filter([$vColor, $vSize], fn($x) => $x !== '');
                $vName = implode(' / ', $parts);
            }
            if ($vName === '') continue;
            $cleanVariants[] = [
                'id'             => isset($v['id']) ? (int) $v['id'] : 0,
                'variant_name'   => $vName,
                'size'           => $vSize !== '' ? $vSize : null,
                'color'          => $vColor !== '' ? $vColor : null,
                'sku'            => trim((string) ($v['sku'] ?? '')) ?: null,
                'price_override' => isset($v['price_override']) && $v['price_override'] !== '' ? (float) $v['price_override'] : null,
                'cost_override'  => isset($v['cost_override']) && $v['cost_override'] !== '' ? (float) $v['cost_override'] : null,
                'stock_qty'      => max(0, (int) ($v['stock_qty'] ?? 0)),
            ];
        }
        if (!empty($cleanVariants)) {
            $stockQty = array_sum(array_column($cleanVariants, 'stock_qty'));
        }

        // Weight comes in Kg from the drawer UI, convert to grams for DB
        if (isset($input['weight_kg']) && $input['weight_kg'] !== '') {
            $weightGrams = max(1, (int) round((float) $input['weight_kg'] * 1000));
        } elseif (isset($input['weight_grams']) && $input['weight_grams'] !== '') {
            $weightGrams = max(1, (int) $input['weight_grams']);
        } else {
            $weightGrams = 500;
        }

        if ($name === '') {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'error' => 'Product Name is required.']);
            exit;
        }
        if ($sellingPrice <= 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'error' => 'Selling Price must be greater than 0.']);
            exit;
        }
        if ($sku === '') {
            $sku = 'SKU-' . strtoupper(substr(uniqid(), -6));
        }

        // Handle uploaded images (up to 5, max 5MB each)
        $uploadedImages = [];
        if ($productId) {
            $existingStmt = $pdo->prepare('SELECT images_json FROM products WHERE id = ? AND company_id = ?');
            $existingStmt->execute([$productId, $companyId]);
            $existingRow = $existingStmt->fetch();
            if (!$existingRow) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'error' => 'Product not found.']);
                exit;
            }
            if (!empty($existingRow['images_json'])) {
                $uploadedImages = json_decode($existingRow['images_json'], true) ?: [];
            }
        }

        if (!empty($_FILES['images']['name']) && is_array($_FILES['images']['name'])) {
            $uploadDir = __DIR__ . '/../uploads/products';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            foreach ($_FILES['images']['name'] as $idx => $origName) {
                if ($_FILES['images']['error'][$idx] !== UPLOAD_ERR_OK) {
                    continue;
                }
                if ($_FILES['images']['size'][$idx] > 5 * 1024 * 1024) {
                    http_response_code(400);
                    echo json_encode(['status' => 'error', 'error' => "Image '{$origName}' exceeds 5MB limit."]);
                    exit;
                }
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExts, true)) {
                    continue;
                }
                $newFile = 'prod_' . time() . '_' . $idx . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                if (move_uploaded_file($_FILES['images']['tmp_name'][$idx], $uploadDir . '/' . $newFile)) {
                    $uploadedImages[] = 'uploads/products/' . $newFile;
                }
            }
            $uploadedImages = array_slice($uploadedImages, 0, 5);
        }

        $imagesJson = !empty($uploadedImages) ? json_encode($uploadedImages) : null;
        $prevStock  = 0;

        if ($productId) {
            $prevStmt = $pdo->prepare('SELECT stock_qty FROM products WHERE id = ? AND company_id = ?');
            $prevStmt->execute([$productId, $companyId]);
            $prevStock = (int) $prevStmt->fetchColumn();

            $stmt = $pdo->prepare('
                UPDATE products
                SET sku = ?, name = ?, unit_name = ?, brand_name = ?, category_name = ?,
                    selling_price = ?, cost_price = ?, weight_grams = ?, share_online = ?, description = ?,
                    images_json = ?, stock_qty = ?, low_stock_threshold = ?
                WHERE id = ? AND company_id = ?
            ');
            $stmt->execute([
                $sku, $name, $unitName, $brandName, $categoryName,
                $sellingPrice, $costPrice, $weightGrams, $shareOnline, $description !== '' ? $description : null,
                $imagesJson, $stockQty, $lowStockThr, $productId, $companyId,
            ]);
            $message = 'Product updated successfully.';

            $diff = $stockQty - $prevStock;
            if ($diff !== 0) {
                $pdo->prepare('
                    INSERT INTO stock_movements (company_id, product_id, movement_type, qty_change, balance_after, unit_cost, reference_type, note, created_by)
                    VALUES (?, ?, "adjustment", ?, ?, ?, "product_edit", "Stock updated from product editor", ?)
                ')->execute([$companyId, $productId, $diff, $stockQty, $costPrice, (int) $authUser['id']]);
            }
        } else {
            $stmt = $pdo->prepare('
                INSERT INTO products (
                    company_id, sku, name, unit_name, brand_name, category_name,
                    selling_price, cost_price, weight_grams, share_online, description, images_json, stock_qty, reserved_qty, low_stock_threshold
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)
            ');
            $stmt->execute([
                $companyId, $sku, $name, $unitName, $brandName, $categoryName,
                $sellingPrice, $costPrice, $weightGrams, $shareOnline, $description !== '' ? $description : null,
                $imagesJson, $stockQty, $lowStockThr,
            ]);
            $productId = (int) $pdo->lastInsertId();
            $message   = 'Product created successfully.';

            if ($stockQty > 0) {
                $pdo->prepare('
                    INSERT INTO stock_movements (company_id, product_id, movement_type, qty_change, balance_after, unit_cost, reference_type, note, created_by)
                    VALUES (?, ?, "initial", ?, ?, ?, "product_create", "Initial stock on product creation", ?)
                ')->execute([$companyId, $productId, $stockQty, $stockQty, $costPrice, (int) $authUser['id']]);
            }
        }

        // Sync product variants if provided
        if (array_key_exists('variants_json', $input)) {
            $keepIds = [];
            foreach ($cleanVariants as $cv) {
                if ($cv['id'] > 0) {
                    $pdo->prepare('
                        UPDATE product_variants
                        SET variant_name = ?, size = ?, color = ?, sku = ?, price_override = ?, cost_override = ?, stock_qty = ?, is_active = 1
                        WHERE id = ? AND product_id = ?
                    ')->execute([
                        $cv['variant_name'], $cv['size'], $cv['color'], $cv['sku'],
                        $cv['price_override'], $cv['cost_override'], $cv['stock_qty'],
                        $cv['id'], $productId,
                    ]);
                    $keepIds[] = $cv['id'];
                } else {
                    $pdo->prepare('
                        INSERT INTO product_variants (company_id, product_id, variant_name, size, color, sku, price_override, cost_override, stock_qty, reserved_qty, is_active)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 1)
                    ')->execute([
                        $companyId, $productId, $cv['variant_name'], $cv['size'], $cv['color'],
                        $cv['sku'], $cv['price_override'], $cv['cost_override'], $cv['stock_qty'],
                    ]);
                    $keepIds[] = (int) $pdo->lastInsertId();
                }
            }
            if (empty($keepIds)) {
                $pdo->prepare('UPDATE product_variants SET is_active = 0 WHERE product_id = ?')->execute([$productId]);
            } else {
                $ph = implode(',', array_fill(0, count($keepIds), '?'));
                $pdo->prepare("UPDATE product_variants SET is_active = 0 WHERE product_id = ? AND id NOT IN ({$ph})")
                    ->execute(array_merge([$productId], $keepIds));
            }
        }

        http_response_code($input['id'] ?? null ? 200 : 201);
        echo json_encode([
            'status'     => 'success',
            'message'    => $message,
            'product_id' => $productId,
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to save product.']);
    }
    exit;
}

if ($method === 'DELETE') {
    $productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($productId <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Valid product id is required.']);
        exit;
    }

    try {
        $usageCheck = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
        $usageCheck->execute([$productId]);
        $usageCount = (int) $usageCheck->fetchColumn();

        if ($usageCount > 0) {
            http_response_code(409);
            echo json_encode([
                'status' => 'error',
                'error'  => "Cannot delete product because it is referenced in {$usageCount} existing order item(s).",
            ]);
            exit;
        }

        $del = $pdo->prepare('DELETE FROM products WHERE id = ? AND company_id = ?');
        $del->execute([$productId, $companyId]);

        if ($del->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'error' => 'Product not found.']);
            exit;
        }

        echo json_encode(['status' => 'success', 'message' => 'Product deleted successfully.']);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to delete product.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
