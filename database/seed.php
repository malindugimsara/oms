<?php
/**
 * Hetxa OMS - Seed Data Script
 * Run once on an empty `oms` database to populate master & sample data.
 */

require_once __DIR__ . '/../config/db.php';

try {
    // Prevent duplicate seeding if companies already exist
    $existingCompanies = (int) $pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn();
    if ($existingCompanies > 0) {
        echo json_encode([
            'status'  => 'skipped',
            'message' => 'Seed data already exists (companies table is not empty).',
        ], JSON_PRETTY_PRINT) . PHP_EOL;
        exit(0);
    }

    $pdo->beginTransaction();

    // 1. Default Company
    $stmt = $pdo->prepare('
        INSERT INTO companies (name, phone, email, address, api_key)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        'Hetxa Demo Store',
        '0112345678',
        'admin@hetxa.lk',
        'No 123, Galle Road, Colombo 03',
        'hetxa_demo_api_key_001',
    ]);
    $companyId = (int) $pdo->lastInsertId();

    // 2. Users (default password: password123)
    $passwordHash = password_hash('password123', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare('
        INSERT INTO users (company_id, name, email, password_hash, role, is_active)
        VALUES (?, ?, ?, ?, ?, 1)
    ');
    $stmt->execute([$companyId, 'System Admin', 'admin@hetxa.lk', $passwordHash, 'admin']);
    $stmt->execute([$companyId, 'Order Operator', 'operator@hetxa.lk', $passwordHash, 'operator']);

    // 3. Sri Lankan Districts (All 25)
    $districts = [
        'Colombo', 'Gampaha', 'Kalutara', 'Kandy', 'Matale',
        'Nuwara Eliya', 'Galle', 'Matara', 'Hambantota', 'Jaffna',
        'Kilinochchi', 'Mannar', 'Vavuniya', 'Mullaitivu', 'Batticaloa',
        'Ampara', 'Trincomalee', 'Kurunegala', 'Puttalam', 'Anuradhapura',
        'Polonnaruwa', 'Badulla', 'Monaragala', 'Ratnapura', 'Kegalle',
    ];
    $districtIds = [];
    $stmt = $pdo->prepare('INSERT INTO districts (name) VALUES (?)');
    foreach ($districts as $districtName) {
        $stmt->execute([$districtName]);
        $districtIds[$districtName] = (int) $pdo->lastInsertId();
    }

    // 4. Sri Lankan Cities across all 25 Districts (with Zone tier: 1 = Colombo/Suburbs, 2 = Major Cities, 3 = Outstation)
    $citiesData = [
        ['Colombo', 'Colombo 01 - Fort', '00100', 1],
        ['Colombo', 'Colombo 03 - Kollupitiya', '00300', 1],
        ['Colombo', 'Colombo 05 - Havelock Town', '00500', 1],
        ['Colombo', 'Dehiwala', '10350', 1],
        ['Colombo', 'Nugegoda', '10250', 1],
        ['Colombo', 'Maharagama', '10280', 1],
        ['Colombo', 'Kottawa', '10230', 1],
        ['Colombo', 'Moratuwa', '10400', 1],
        ['Colombo', 'Homagama', '10200', 1],
        ['Colombo', 'Malabe', '10115', 1],
        ['Colombo', 'Piliyandala', '10300', 1],
        ['Gampaha', 'Negombo', '11500', 2],
        ['Gampaha', 'Gampaha', '11000', 2],
        ['Gampaha', 'Kadawatha', '11850', 1],
        ['Gampaha', 'Kelaniya', '11600', 1],
        ['Gampaha', 'Ja-Ela', '11350', 1],
        ['Gampaha', 'Wattala', '11300', 1],
        ['Gampaha', 'Kiribathgoda', '11600', 1],
        ['Gampaha', 'Minuwangoda', '11550', 2],
        ['Kalutara', 'Panadura', '12500', 2],
        ['Kalutara', 'Kalutara', '12000', 2],
        ['Kalutara', 'Horana', '12400', 2],
        ['Kalutara', 'Beruwala', '12070', 2],
        ['Kalutara', 'Matugama', '12100', 3],
        ['Kandy', 'Kandy', '20000', 2],
        ['Kandy', 'Peradeniya', '20400', 2],
        ['Kandy', 'Katugastota', '20800', 2],
        ['Kandy', 'Gampola', '20500', 2],
        ['Matale', 'Matale', '21000', 2],
        ['Matale', 'Dambulla', '21100', 2],
        ['Nuwara Eliya', 'Nuwara Eliya', '22200', 3],
        ['Nuwara Eliya', 'Hatton', '22000', 3],
        ['Galle', 'Galle', '80000', 2],
        ['Galle', 'Ambalangoda', '80300', 2],
        ['Galle', 'Hikkaduwa', '80240', 2],
        ['Matara', 'Matara', '81000', 3],
        ['Matara', 'Weligama', '81700', 3],
        ['Matara', 'Akuressa', '81400', 3],
        ['Hambantota', 'Hambantota', '82000', 3],
        ['Hambantota', 'Tangalle', '82200', 3],
        ['Hambantota', 'Tissamaharama', '82600', 3],
        ['Jaffna', 'Jaffna', '40000', 3],
        ['Jaffna', 'Chavakachcheri', '40100', 3],
        ['Kilinochchi', 'Kilinochchi', '44000', 3],
        ['Mannar', 'Mannar', '41000', 3],
        ['Vavuniya', 'Vavuniya', '43000', 3],
        ['Mullaitivu', 'Mullaitivu', '42000', 3],
        ['Batticaloa', 'Batticaloa', '30000', 3],
        ['Batticaloa', 'Kattankudy', '30100', 3],
        ['Ampara', 'Ampara', '32000', 3],
        ['Ampara', 'Kalmunai', '32300', 3],
        ['Ampara', 'Akkaraipattu', '32400', 3],
        ['Trincomalee', 'Trincomalee', '31000', 3],
        ['Trincomalee', 'Kinniya', '31100', 3],
        ['Kurunegala', 'Kurunegala', '60000', 2],
        ['Kurunegala', 'Kuliyapitiya', '60200', 2],
        ['Kurunegala', 'Narammala', '60100', 2],
        ['Puttalam', 'Puttalam', '61300', 3],
        ['Puttalam', 'Chilaw', '61000', 2],
        ['Puttalam', 'Wennappuwa', '61170', 2],
        ['Anuradhapura', 'Anuradhapura', '50000', 3],
        ['Anuradhapura', 'Kekirawa', '50100', 3],
        ['Polonnaruwa', 'Polonnaruwa', '51000', 3],
        ['Polonnaruwa', 'Kaduruwela', '51000', 3],
        ['Badulla', 'Badulla', '90000', 3],
        ['Badulla', 'Bandarawela', '90100', 3],
        ['Badulla', 'Welimada', '90200', 3],
        ['Monaragala', 'Monaragala', '91000', 3],
        ['Monaragala', 'Wellawaya', '91200', 3],
        ['Ratnapura', 'Ratnapura', '70000', 3],
        ['Ratnapura', 'Embilipitiya', '70200', 3],
        ['Ratnapura', 'Balangoda', '70100', 3],
        ['Kegalle', 'Kegalle', '71000', 2],
        ['Kegalle', 'Mawanella', '71500', 2],
        ['Kegalle', 'Warakapola', '71600', 2],
    ];
    $cityRecords = [];
    $stmt = $pdo->prepare('INSERT INTO cities (district_id, name, postal_code) VALUES (?, ?, ?)');
    foreach ($citiesData as [$districtName, $cityName, $postal, $tier]) {
        $stmt->execute([$districtIds[$districtName], $cityName, $postal]);
        $cityRecords[$cityName] = [
            'id'   => (int) $pdo->lastInsertId(),
            'tier' => $tier,
        ];
    }

    // 5. Sample Products
    $productsData = [
        ['HX-TSHIRT-BLK-M', 'Cotton Crew Neck T-Shirt (Black, M)', 2500.00, 250, 50],
        ['HX-WATCH-SLV', 'Classic Analog Wrist Watch', 6800.00, 180, 25],
        ['HX-EARBUD-PRO', 'Wireless Bluetooth Earbuds Pro', 8500.00, 150, 40],
        ['HX-BACKPACK-01', 'Waterproof Laptop Backpack 15.6"', 7200.00, 850, 20],
        ['HX-BOTTLE-1L', 'Insulated Stainless Steel Bottle 1L', 3200.00, 450, 60],
    ];
    $stmt = $pdo->prepare('
        INSERT INTO products (company_id, sku, name, selling_price, weight_grams, stock_qty, reserved_qty)
        VALUES (?, ?, ?, ?, ?, ?, 0)
    ');
    foreach ($productsData as [$sku, $name, $price, $weight, $stock]) {
        $stmt->execute([$companyId, $sku, $name, $price, $weight, $stock]);
    }

    // 6. Couriers, Zones, City-Zone Mappings & Rates
    $couriersData = [
        [
            'name'  => 'Koombiyo Delivery',
            'code'  => 'koombiyo',
            'rates' => [
                1 => [1000, 300.00, 1000, 100.00, 0.00, 0.00],
                2 => [1000, 350.00, 1000, 120.00, 0.00, 0.00],
                3 => [1000, 420.00, 1000, 150.00, 0.00, 0.00],
            ],
        ],
        [
            'name'  => 'Domex',
            'code'  => 'domex',
            'rates' => [
                1 => [1000, 320.00, 1000, 110.00, 1.50, 0.00],
                2 => [1000, 380.00, 1000, 130.00, 1.50, 0.00],
                3 => [1000, 450.00, 1000, 160.00, 1.50, 0.00],
            ],
        ],
        [
            'name'  => 'PromptX',
            'code'  => 'promptx',
            'rates' => [
                1 => [1000, 290.00, 1000, 95.00, 0.00, 50.00],
                2 => [1000, 360.00, 1000, 115.00, 0.00, 50.00],
                3 => [1000, 430.00, 1000, 145.00, 0.00, 50.00],
            ],
        ],
    ];

    $zoneNames = [
        1 => 'Zone 1 - Colombo & Suburbs',
        2 => 'Zone 2 - Major Cities',
        3 => 'Zone 3 - Outstation',
    ];

    $insertCourier = $pdo->prepare('INSERT INTO couriers (company_id, name, code, is_active) VALUES (?, ?, ?, 1)');
    $insertZone    = $pdo->prepare('INSERT INTO courier_zones (courier_id, zone_name) VALUES (?, ?)');
    $insertMap     = $pdo->prepare('INSERT INTO city_zone_map (courier_id, city_id, zone_id) VALUES (?, ?, ?)');
    $insertRate    = $pdo->prepare('
        INSERT INTO courier_rates (courier_id, zone_id, base_weight_grams, base_rate, extra_weight_grams, extra_rate, cod_percentage, cod_fixed_fee)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ');

    foreach ($couriersData as $cData) {
        $insertCourier->execute([$companyId, $cData['name'], $cData['code']]);
        $courierId = (int) $pdo->lastInsertId();

        $zoneIdsByTier = [];
        foreach ($zoneNames as $tier => $zName) {
            $insertZone->execute([$courierId, $zName]);
            $zoneId = (int) $pdo->lastInsertId();
            $zoneIdsByTier[$tier] = $zoneId;

            [$baseW, $baseR, $extraW, $extraR, $codPct, $codFix] = $cData['rates'][$tier];
            $insertRate->execute([$courierId, $zoneId, $baseW, $baseR, $extraW, $extraR, $codPct, $codFix]);
        }

        foreach ($cityRecords as $cityInfo) {
            $insertMap->execute([$courierId, $cityInfo['id'], $zoneIdsByTier[$cityInfo['tier']]]);
        }
    }

    // 7. Sample Customers
    $customersData = [
        ['Kasun Perera', '0771234567', null, '45/2 High Level Road, Nugegoda', $cityRecords['Nugegoda']['id'], 0],
        ['Nimali Silva', '0719876543', '0112854321', '18 Temple Road, Kandy', $cityRecords['Kandy']['id'], 0],
        ['Ruwan Fernando', '0765554433', null, '92 Station Road, Negombo', $cityRecords['Negombo']['id'], 2],
    ];
    $stmt = $pdo->prepare('
        INSERT INTO customers (company_id, name, phone, alt_phone, address, city_id, rto_count)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    foreach ($customersData as [$name, $phone, $altPhone, $address, $cityId, $rtoCount]) {
        $stmt->execute([$companyId, $name, $phone, $altPhone, $address, $cityId, $rtoCount]);
    }

    $pdo->commit();

    echo json_encode([
        'status'  => 'success',
        'message' => 'Seed data inserted successfully.',
        'counts'  => [
            'companies'     => 1,
            'users'         => 2,
            'districts'     => count($districts),
            'cities'        => count($citiesData),
            'products'      => count($productsData),
            'couriers'      => count($couriersData),
            'courier_zones' => count($couriersData) * 3,
            'courier_rates' => count($couriersData) * 3,
            'city_zone_map' => count($couriersData) * count($citiesData),
            'customers'     => count($customersData),
        ],
    ], JSON_PRETTY_PRINT) . PHP_EOL;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'error'  => $e->getMessage(),
    ], JSON_PRETTY_PRINT) . PHP_EOL;
    exit(1);
}
