<?php
/**
 * OrderService
 * Handles order creation, stock reservation, customer lookup/upsert,
 * RTO risk / duplicate checks, and status transitions.
 */

require_once __DIR__ . '/RateCalculator.php';

class OrderService
{
    private PDO $pdo;

    public const VALID_CHANNELS = ['website', 'whatsapp', 'facebook', 'instagram', 'phone', 'pos'];
    public const VALID_PAYMENTS = ['cod', 'bank_transfer', 'card', 'online'];
    public const VALID_STATUSES = [
        'pending', 'confirmed', 'packing', 'ready_to_dispatch',
        'dispatched', 'delivered', 'returned', 'cancelled',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Create a new order inside a database transaction.
     *
     * @param array $data
     * @return array
     * @throws InvalidArgumentException|RuntimeException
     */
    public function createOrder(array $data): array
    {
        $companyId      = (int) ($data['company_id'] ?? 1);
        $sourceChannel  = (string) ($data['source_channel'] ?? 'whatsapp');
        $paymentMethod  = (string) ($data['payment_method'] ?? 'cod');
        $cityId         = (int) ($data['city_id'] ?? 0);
        $courierId      = isset($data['courier_id']) && $data['courier_id'] !== '' ? (int) $data['courier_id'] : null;
        $discount       = max(0.0, (float) ($data['discount'] ?? 0));
        $notes          = trim((string) ($data['notes'] ?? ''));
        $createdBy      = isset($data['created_by']) ? (int) $data['created_by'] : null;

        $customerName   = trim((string) ($data['customer_name'] ?? ''));
        $customerPhone  = trim((string) ($data['customer_phone'] ?? ''));
        $altPhone       = trim((string) ($data['alt_phone'] ?? ''));
        $shippingAddr   = trim((string) ($data['shipping_address'] ?? ''));
        $items          = $data['items'] ?? [];

        if (!in_array($sourceChannel, self::VALID_CHANNELS, true)) {
            throw new InvalidArgumentException('Invalid source_channel.');
        }
        if (!in_array($paymentMethod, self::VALID_PAYMENTS, true)) {
            throw new InvalidArgumentException('Invalid payment_method.');
        }
        if ($cityId <= 0) {
            throw new InvalidArgumentException('city_id is required.');
        }
        if ($customerName === '' || $customerPhone === '' || $shippingAddr === '') {
            throw new InvalidArgumentException('customer_name, customer_phone, and shipping_address are required.');
        }
        if (!is_array($items) || count($items) === 0) {
            throw new InvalidArgumentException('At least one order item is required.');
        }

        $this->pdo->beginTransaction();

        try {
            // 1. Lookup or create customer by phone
            $custStmt = $this->pdo->prepare('SELECT id, rto_count FROM customers WHERE company_id = ? AND phone = ? LIMIT 1');
            $custStmt->execute([$companyId, $customerPhone]);
            $existingCustomer = $custStmt->fetch();

            $rtoCount = 0;
            if ($existingCustomer) {
                $customerId = (int) $existingCustomer['id'];
                $rtoCount   = (int) $existingCustomer['rto_count'];
                $updCust    = $this->pdo->prepare('
                    UPDATE customers SET name = ?, address = ?, city_id = ?, alt_phone = COALESCE(NULLIF(?, ""), alt_phone)
                    WHERE id = ?
                ');
                $updCust->execute([$customerName, $shippingAddr, $cityId, $altPhone, $customerId]);
            } else {
                $insCust = $this->pdo->prepare('
                    INSERT INTO customers (company_id, name, phone, alt_phone, address, city_id, rto_count)
                    VALUES (?, ?, ?, ?, ?, ?, 0)
                ');
                $insCust->execute([
                    $companyId,
                    $customerName,
                    $customerPhone,
                    $altPhone !== '' ? $altPhone : null,
                    $shippingAddr,
                    $cityId,
                ]);
                $customerId = (int) $this->pdo->lastInsertId();
            }

            // Check recent duplicate orders in last 24h for this customer
            $dupStmt = $this->pdo->prepare('
                SELECT COUNT(*) FROM orders
                WHERE company_id = ? AND customer_id = ? AND status != "cancelled"
                  AND created_at >= (NOW() - INTERVAL 1 DAY)
            ');
            $dupStmt->execute([$companyId, $customerId]);
            $recentOrderCount = (int) $dupStmt->fetchColumn();

            // 2. Validate products (and optional variants), lock rows for stock check, calculate totals
            $prodStmt = $this->pdo->prepare('
                SELECT id, name, selling_price, cost_price, weight_grams, stock_qty, reserved_qty
                FROM products
                WHERE id = ? AND company_id = ?
                FOR UPDATE
            ');
            $varStmt = $this->pdo->prepare('
                SELECT id, variant_name, price_override, cost_override, stock_qty, reserved_qty
                FROM product_variants
                WHERE id = ? AND product_id = ? AND is_active = 1
                FOR UPDATE
            ');
            $reserveStmt = $this->pdo->prepare('
                UPDATE products SET reserved_qty = reserved_qty + ? WHERE id = ?
            ');
            $reserveVarStmt = $this->pdo->prepare('
                UPDATE product_variants SET reserved_qty = reserved_qty + ? WHERE id = ?
            ');

            $subtotal         = 0.0;
            $totalWeightGrams = 0;
            $preparedItems    = [];

            foreach ($items as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $variantId = !empty($item['variant_id']) ? (int) $item['variant_id'] : null;
                $qty       = (int) ($item['quantity'] ?? 0);

                if ($productId <= 0 || $qty <= 0) {
                    throw new InvalidArgumentException('Each item must have a valid product_id and quantity > 0.');
                }

                $prodStmt->execute([$productId, $companyId]);
                $product = $prodStmt->fetch();
                if (!$product) {
                    throw new InvalidArgumentException("Product ID {$productId} not found.");
                }

                $variantLabel = null;
                $unitCost     = (float) ($product['cost_price'] ?? 0);
                $defaultPrice = (float) $product['selling_price'];

                if ($variantId !== null) {
                    $varStmt->execute([$variantId, $productId]);
                    $variant = $varStmt->fetch();
                    if (!$variant) {
                        throw new InvalidArgumentException("Selected variant not found for '{$product['name']}'.");
                    }
                    $varAvail = (int) $variant['stock_qty'] - (int) $variant['reserved_qty'];
                    if ($varAvail < $qty) {
                        throw new RuntimeException("Insufficient stock for '{$product['name']} ({$variant['variant_name']})' (available: {$varAvail}, requested: {$qty}).");
                    }
                    $variantLabel = $variant['variant_name'];
                    if ($variant['price_override'] !== null) $defaultPrice = (float) $variant['price_override'];
                    if ($variant['cost_override'] !== null) $unitCost = (float) $variant['cost_override'];
                } else {
                    $available = (int) $product['stock_qty'] - (int) $product['reserved_qty'];
                    if ($available < $qty) {
                        throw new RuntimeException("Insufficient stock for '{$product['name']}' (available: {$available}, requested: {$qty}).");
                    }
                }

                $unitPrice   = isset($item['unit_price']) ? (float) $item['unit_price'] : $defaultPrice;
                $unitWeight  = (int) $product['weight_grams'];
                $lineTotal   = round($unitPrice * $qty, 2);

                $subtotal         += $lineTotal;
                $totalWeightGrams += $unitWeight * $qty;

                $preparedItems[] = [
                    'product_id'        => $productId,
                    'variant_id'        => $variantId,
                    'variant_label'     => $variantLabel,
                    'quantity'          => $qty,
                    'unit_price'        => $unitPrice,
                    'unit_cost'         => $unitCost,
                    'unit_weight_grams' => $unitWeight,
                    'line_total'        => $lineTotal,
                    'balance_after'     => max(0, (int) $product['stock_qty'] - (int) $product['reserved_qty'] - $qty),
                ];

                $reserveStmt->execute([$qty, $productId]);
                if ($variantId !== null) {
                    $reserveVarStmt->execute([$qty, $variantId]);
                }
            }

            $subtotal         = round($subtotal, 2);
            if (!empty($data['manual_weight_grams']) && (int) $data['manual_weight_grams'] > 0) {
                $totalWeightGrams = (int) $data['manual_weight_grams'];
            } else {
                $totalWeightGrams = max(1, $totalWeightGrams);
            }

            // 3. Calculate delivery fee if courier_id provided (or explicit override)
            $deliveryFee = isset($data['delivery_fee']) && $data['delivery_fee'] !== ''
                ? round((float) $data['delivery_fee'], 2)
                : 0.00;

            if ($courierId !== null && !isset($data['delivery_fee'])) {
                $estCod = $paymentMethod === 'cod' ? max(0, $subtotal - $discount) : 0.0;
                $calc   = new RateCalculator($this->pdo);
                $rates  = $calc->calculate($companyId, $cityId, $totalWeightGrams, $estCod);
                foreach ($rates['rates'] as $rateRow) {
                    if ($rateRow['courier_id'] === $courierId) {
                        $deliveryFee = $rateRow['total_fee'];
                        break;
                    }
                }
            }

            $totalAmount   = round(max(0, $subtotal - $discount + $deliveryFee), 2);
            $paidAmount    = max(0.0, (float) ($data['paid_amount'] ?? 0));
            $balanceDue    = round(max(0, $totalAmount - $paidAmount), 2);
            $codAmount     = $paymentMethod === 'cod' ? $balanceDue : 0.00;
            $codStatus     = ($paymentMethod === 'cod' && $balanceDue > 0) ? 'pending' : 'not_applicable';
            $initialStatus = (isset($data['initial_status']) && $data['initial_status'] === 'confirmed') ? 'confirmed' : 'pending';

            // 4. Generate unique order number (e.g. OMS-20261126-1001)
            $orderNumber = $this->generateOrderNumber($companyId);

            // 5. Insert order
            $insOrder = $this->pdo->prepare('
                INSERT INTO orders (
                    company_id, order_number, source_channel, customer_id, shipping_address, city_id,
                    subtotal, discount, delivery_fee, total_amount, paid_amount, payment_method, cod_amount,
                    cod_settlement_status, courier_id, total_weight_grams, status, notes, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $insOrder->execute([
                $companyId, $orderNumber, $sourceChannel, $customerId, $shippingAddr, $cityId,
                $subtotal, $discount, $deliveryFee, $totalAmount, $paidAmount, $paymentMethod, $codAmount,
                $codStatus, $courierId, $totalWeightGrams, $initialStatus, $notes !== '' ? $notes : null, $createdBy,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();

            // 6. Insert order items + log stock movement
            $insItem = $this->pdo->prepare('
                INSERT INTO order_items (order_id, product_id, variant_id, variant_label, quantity, unit_price, unit_cost, unit_weight_grams, line_total)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $insMove = $this->pdo->prepare('
                INSERT INTO stock_movements (company_id, product_id, variant_id, movement_type, qty_change, balance_after, unit_cost, reference_type, reference_id, note, created_by)
                VALUES (?, ?, ?, "sale", ?, ?, ?, "order", ?, ?, ?)
            ');
            foreach ($preparedItems as $pItem) {
                $insItem->execute([
                    $orderId,
                    $pItem['product_id'],
                    $pItem['variant_id'],
                    $pItem['variant_label'],
                    $pItem['quantity'],
                    $pItem['unit_price'],
                    $pItem['unit_cost'],
                    $pItem['unit_weight_grams'],
                    $pItem['line_total'],
                ]);
                $insMove->execute([
                    $companyId,
                    $pItem['product_id'],
                    $pItem['variant_id'],
                    -$pItem['quantity'],
                    $pItem['balance_after'],
                    $pItem['unit_cost'],
                    $orderId,
                    "Reserved for order {$orderNumber}" . ($pItem['variant_label'] ? " ({$pItem['variant_label']})" : ''),
                    $createdBy,
                ]);
            }

            // Record initial advance payment in order_payments if paid_amount > 0
            if ($paidAmount > 0) {
                $this->pdo->prepare('
                    INSERT INTO order_payments (company_id, order_id, amount, payment_method, payment_type, notes, recorded_by)
                    VALUES (?, ?, ?, ?, "advance", "Initial advance recorded at order creation", ?)
                ')->execute([$companyId, $orderId, $paidAmount, $paymentMethod === 'cod' ? 'bank_transfer' : $paymentMethod, $createdBy]);
            }

            // 7. Log initial status history
            $insHist = $this->pdo->prepare('
                INSERT INTO order_status_history (order_id, old_status, new_status, remark, changed_by)
                VALUES (?, NULL, ?, ?, ?)
            ');
            $insHist->execute([
                $orderId,
                $initialStatus,
                $initialStatus === 'confirmed' ? 'Order saved as sale' : 'Order created',
                $createdBy,
            ]);

            $this->pdo->commit();

            $warnings = [];
            if ($rtoCount > 0) {
                $warnings[] = "High RTO Risk: Customer has {$rtoCount} previous returned order(s).";
            }
            if ($recentOrderCount > 0) {
                $warnings[] = "Duplicate Alert: Customer already placed {$recentOrderCount} order(s) in the last 24 hours.";
            }

            return [
                'order_id'           => $orderId,
                'order_number'       => $orderNumber,
                'status'             => $initialStatus,
                'subtotal'           => $subtotal,
                'discount'           => $discount,
                'delivery_fee'       => $deliveryFee,
                'total_amount'       => $totalAmount,
                'cod_amount'         => $codAmount,
                'total_weight_grams' => $totalWeightGrams,
                'warnings'           => $warnings,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Update an existing editable order (items, address, city, courier, discount, fees, notes)
     * while accurately adjusting reserved stock inside a transaction.
     */
    public function updateOrder(int $orderId, array $data): array
    {
        $companyId     = (int) ($data['company_id'] ?? 1);
        $sourceChannel = (string) ($data['source_channel'] ?? 'whatsapp');
        $paymentMethod = (string) ($data['payment_method'] ?? 'cod');
        $cityId        = (int) ($data['city_id'] ?? 0);
        $courierId     = isset($data['courier_id']) && $data['courier_id'] !== '' ? (int) $data['courier_id'] : null;
        $discount      = max(0.0, (float) ($data['discount'] ?? 0));
        $notes         = trim((string) ($data['notes'] ?? ''));
        $createdBy     = isset($data['created_by']) && $data['created_by'] !== '' ? (int) $data['created_by'] : null;

        $customerName  = trim((string) ($data['customer_name'] ?? ''));
        $customerPhone = trim((string) ($data['customer_phone'] ?? ''));
        $shippingAddr  = trim((string) ($data['shipping_address'] ?? ''));
        $items         = $data['items'] ?? [];

        if ($orderId <= 0) {
            throw new InvalidArgumentException('Valid order_id is required.');
        }
        if (!in_array($sourceChannel, self::VALID_CHANNELS, true)) {
            throw new InvalidArgumentException('Invalid source_channel.');
        }
        if (!in_array($paymentMethod, self::VALID_PAYMENTS, true)) {
            throw new InvalidArgumentException('Invalid payment_method.');
        }
        if ($cityId <= 0) {
            throw new InvalidArgumentException('city_id is required.');
        }
        if ($customerName === '' || $customerPhone === '' || $shippingAddr === '') {
            throw new InvalidArgumentException('customer_name, customer_phone, and shipping_address are required.');
        }
        if (!is_array($items) || count($items) === 0) {
            throw new InvalidArgumentException('At least one order item is required.');
        }

        $this->pdo->beginTransaction();

        try {
            $ordStmt = $this->pdo->prepare('
                SELECT id, order_number, status, customer_id
                FROM orders
                WHERE id = ? AND company_id = ?
                FOR UPDATE
            ');
            $ordStmt->execute([$orderId, $companyId]);
            $existingOrder = $ordStmt->fetch();

            if (!$existingOrder) {
                throw new InvalidArgumentException('Order not found.');
            }

            $editableStatuses = ['pending', 'confirmed', 'packing', 'ready_to_dispatch'];
            if (!in_array($existingOrder['status'], $editableStatuses, true)) {
                throw new RuntimeException("Order #{$existingOrder['order_number']} cannot be edited once it is '{$existingOrder['status']}'.");
            }

            // 1. Update customer details
            $customerId = (int) $existingOrder['customer_id'];
            $updCust = $this->pdo->prepare('
                UPDATE customers SET name = ?, phone = ?, address = ?, city_id = ? WHERE id = ? AND company_id = ?
            ');
            $updCust->execute([$customerName, $customerPhone, $shippingAddr, $cityId, $customerId, $companyId]);

            // 2. Release previous reserved stock
            $this->releaseReservedStock($orderId);

            // 3. Validate and reserve new items (including optional product variants)
            $prodStmt = $this->pdo->prepare('
                SELECT id, name, selling_price, cost_price, weight_grams, stock_qty, reserved_qty
                FROM products
                WHERE id = ? AND company_id = ?
                FOR UPDATE
            ');
            $varStmt = $this->pdo->prepare('
                SELECT id, variant_name, price_override, cost_override, stock_qty, reserved_qty
                FROM product_variants
                WHERE id = ? AND product_id = ? AND is_active = 1
                FOR UPDATE
            ');
            $reserveStmt = $this->pdo->prepare('
                UPDATE products SET reserved_qty = reserved_qty + ? WHERE id = ?
            ');
            $reserveVarStmt = $this->pdo->prepare('
                UPDATE product_variants SET reserved_qty = reserved_qty + ? WHERE id = ?
            ');

            $subtotal         = 0.0;
            $totalWeightGrams = 0;
            $preparedItems    = [];

            foreach ($items as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $variantId = !empty($item['variant_id']) ? (int) $item['variant_id'] : null;
                $qty       = (int) ($item['quantity'] ?? 0);

                if ($productId <= 0 || $qty <= 0) {
                    throw new InvalidArgumentException('Each item must have a valid product_id and quantity > 0.');
                }

                $prodStmt->execute([$productId, $companyId]);
                $product = $prodStmt->fetch();
                if (!$product) {
                    throw new InvalidArgumentException("Product ID {$productId} not found.");
                }

                $variantLabel = null;
                $unitCost     = (float) ($product['cost_price'] ?? 0);
                $defaultPrice = (float) $product['selling_price'];

                if ($variantId !== null) {
                    $varStmt->execute([$variantId, $productId]);
                    $variant = $varStmt->fetch();
                    if (!$variant) {
                        throw new InvalidArgumentException("Selected variant not found for '{$product['name']}'.");
                    }
                    $varAvail = (int) $variant['stock_qty'] - (int) $variant['reserved_qty'];
                    if ($varAvail < $qty) {
                        throw new RuntimeException("Insufficient stock for '{$product['name']} ({$variant['variant_name']})' (available: {$varAvail}, requested: {$qty}).");
                    }
                    $variantLabel = $variant['variant_name'];
                    if ($variant['price_override'] !== null) $defaultPrice = (float) $variant['price_override'];
                    if ($variant['cost_override'] !== null) $unitCost = (float) $variant['cost_override'];
                } else {
                    $available = (int) $product['stock_qty'] - (int) $product['reserved_qty'];
                    if ($available < $qty) {
                        throw new RuntimeException("Insufficient stock for '{$product['name']}' (available: {$available}, requested: {$qty}).");
                    }
                }

                $unitPrice  = isset($item['unit_price']) ? (float) $item['unit_price'] : $defaultPrice;
                $unitWeight = (int) $product['weight_grams'];
                $lineTotal  = round($unitPrice * $qty, 2);

                $subtotal         += $lineTotal;
                $totalWeightGrams += $unitWeight * $qty;

                $preparedItems[] = [
                    'product_id'        => $productId,
                    'variant_id'        => $variantId,
                    'variant_label'     => $variantLabel,
                    'quantity'          => $qty,
                    'unit_price'        => $unitPrice,
                    'unit_cost'         => $unitCost,
                    'unit_weight_grams' => $unitWeight,
                    'line_total'        => $lineTotal,
                ];

                $reserveStmt->execute([$qty, $productId]);
                if ($variantId !== null) {
                    $reserveVarStmt->execute([$qty, $variantId]);
                }
            }

            $subtotal = round($subtotal, 2);
            if (!empty($data['manual_weight_grams']) && (int) $data['manual_weight_grams'] > 0) {
                $totalWeightGrams = (int) $data['manual_weight_grams'];
            } else {
                $totalWeightGrams = max(1, $totalWeightGrams);
            }

            $deliveryFee = isset($data['delivery_fee']) && $data['delivery_fee'] !== ''
                ? round((float) $data['delivery_fee'], 2)
                : 0.00;

            $totalAmount = round(max(0, $subtotal - $discount + $deliveryFee), 2);
            $paidAmount  = max(0.0, (float) ($data['paid_amount'] ?? 0));
            $balanceDue  = round(max(0, $totalAmount - $paidAmount), 2);
            $codAmount   = $paymentMethod === 'cod' ? $balanceDue : 0.00;
            $codStatus   = ($paymentMethod === 'cod' && $balanceDue > 0) ? 'pending' : 'na';

            // 4. Update order record
            $updOrder = $this->pdo->prepare('
                UPDATE orders
                SET source_channel = ?, shipping_address = ?, city_id = ?,
                    subtotal = ?, discount = ?, delivery_fee = ?, total_amount = ?,
                    payment_method = ?, cod_amount = ?, cod_settlement_status = ?,
                    courier_id = ?, total_weight_grams = ?, notes = ?,
                    created_by = COALESCE(?, created_by)
                WHERE id = ? AND company_id = ?
            ');
            $updOrder->execute([
                $sourceChannel, $shippingAddr, $cityId,
                $subtotal, $discount, $deliveryFee, $totalAmount,
                $paymentMethod, $codAmount, $codStatus,
                $courierId, $totalWeightGrams, $notes !== '' ? $notes : null,
                $createdBy, $orderId, $companyId,
            ]);

            // 5. Replace order_items
            $this->pdo->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$orderId]);
            $insItem = $this->pdo->prepare('
                INSERT INTO order_items (order_id, product_id, variant_id, variant_label, quantity, unit_price, unit_cost, unit_weight_grams, line_total)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            foreach ($preparedItems as $pItem) {
                $insItem->execute([
                    $orderId,
                    $pItem['product_id'],
                    $pItem['variant_id'],
                    $pItem['variant_label'],
                    $pItem['quantity'],
                    $pItem['unit_price'],
                    $pItem['unit_cost'],
                    $pItem['unit_weight_grams'],
                    $pItem['line_total'],
                ]);
            }

            // 6. Log edit event in history
            $insHist = $this->pdo->prepare('
                INSERT INTO order_status_history (order_id, old_status, new_status, remark, changed_by)
                VALUES (?, ?, ?, ?, ?)
            ');
            $insHist->execute([
                $orderId,
                $existingOrder['status'],
                $existingOrder['status'],
                'Order details / items updated',
                $createdBy,
            ]);

            $this->pdo->commit();

            return [
                'order_id'           => $orderId,
                'order_number'       => $existingOrder['order_number'],
                'status'             => $existingOrder['status'],
                'subtotal'           => $subtotal,
                'discount'           => $discount,
                'delivery_fee'       => $deliveryFee,
                'total_amount'       => $totalAmount,
                'cod_amount'         => $codAmount,
                'total_weight_grams' => $totalWeightGrams,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Update an order's status and log to order_status_history.
     */
    public function updateStatus(int $orderId, string $newStatus, string $remark = '', ?int $changedBy = null): array
    {
        if (!in_array($newStatus, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid order status.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT id, status FROM orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new InvalidArgumentException('Order not found.');
            }

            $oldStatus = $order['status'];
            if ($oldStatus === $newStatus) {
                $this->pdo->commit();
                return ['order_id' => $orderId, 'old_status' => $oldStatus, 'new_status' => $newStatus];
            }

            // Release reserved stock if cancelling from a non-cancelled/non-dispatched state
            if ($newStatus === 'cancelled' && in_array($oldStatus, ['pending', 'confirmed', 'packing', 'ready_to_dispatch'], true)) {
                $this->releaseReservedStock($orderId);
            }
            // Deduct actual stock & reserved stock when dispatched
            if ($newStatus === 'dispatched' && in_array($oldStatus, ['pending', 'confirmed', 'packing', 'ready_to_dispatch'], true)) {
                $this->deductStockOnDispatch($orderId);
            }

            $upd = $this->pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $upd->execute([$newStatus, $orderId]);

            $hist = $this->pdo->prepare('
                INSERT INTO order_status_history (order_id, old_status, new_status, remark, changed_by)
                VALUES (?, ?, ?, ?, ?)
            ');
            $hist->execute([$orderId, $oldStatus, $newStatus, $remark !== '' ? $remark : null, $changedBy]);

            $this->pdo->commit();

            return [
                'order_id'   => $orderId,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function releaseReservedStock(int $orderId): void
    {
        $items = $this->pdo->prepare('SELECT product_id, variant_id, quantity FROM order_items WHERE order_id = ?');
        $items->execute([$orderId]);
        $upd    = $this->pdo->prepare('UPDATE products SET reserved_qty = GREATEST(0, reserved_qty - ?) WHERE id = ?');
        $updVar = $this->pdo->prepare('UPDATE product_variants SET reserved_qty = GREATEST(0, reserved_qty - ?) WHERE id = ?');
        foreach ($items->fetchAll() as $row) {
            $qty = (int) $row['quantity'];
            $upd->execute([$qty, (int) $row['product_id']]);
            if (!empty($row['variant_id'])) {
                $updVar->execute([$qty, (int) $row['variant_id']]);
            }
        }
    }

    private function deductStockOnDispatch(int $orderId): void
    {
        $items = $this->pdo->prepare('SELECT product_id, variant_id, quantity FROM order_items WHERE order_id = ?');
        $items->execute([$orderId]);
        $upd = $this->pdo->prepare('
            UPDATE products
            SET stock_qty = GREATEST(0, stock_qty - ?),
                reserved_qty = GREATEST(0, reserved_qty - ?)
            WHERE id = ?
        ');
        $updVar = $this->pdo->prepare('
            UPDATE product_variants
            SET stock_qty = GREATEST(0, stock_qty - ?),
                reserved_qty = GREATEST(0, reserved_qty - ?)
            WHERE id = ?
        ');
        foreach ($items->fetchAll() as $row) {
            $qty = (int) $row['quantity'];
            $upd->execute([$qty, $qty, (int) $row['product_id']]);
            if (!empty($row['variant_id'])) {
                $updVar->execute([$qty, $qty, (int) $row['variant_id']]);
            }
        }
    }

    private function generateOrderNumber(int $companyId): string
    {
        $prefix = 'OMS-' . date('Ymd') . '-';
        $stmt   = $this->pdo->prepare('
            SELECT COUNT(*) FROM orders WHERE company_id = ? AND order_number LIKE ?
        ');
        $stmt->execute([$companyId, $prefix . '%']);
        $seq = (int) $stmt->fetchColumn() + 1;
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
